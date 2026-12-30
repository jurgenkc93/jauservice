<?php

namespace Tests\Feature\Concerns;

use App\Models\CreativeCampaign;
use App\Services\Creative\CommercialValidator;
use App\Services\Creative\Studio;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Support\Facades\DB;

trait EditorialStudio
{
    private function assisted(int $count = 12, array $extra = []): void
    {
        $base = route('creative.store', $this->brand);
        $input = $extra + ['name' => 'Campaña de prueba', 'objective' => 'Promover ventas', 'starts' => today()->toDateString(),
            'ends' => today()->addDays(30)->toDateString()];
        $this->post($base, $input)->assertOk()->assertSee('Revisa la estrategia');
        $this->post($base, $input + ['count' => $count, 'accept' => 1])->assertRedirect();
        $this->campaign = CreativeCampaign::latest('id')->firstOrFail();
        $this->url = $base.'/'.$this->campaign->uuid;
    }

    private function localPolicy(): void
    {
        $this->brand->policies()->create(['author_id' => auth()->id(), 'revision' => 1, 'settings' => [
            'local' => true, 'text' => true, 'commercial' => true, 'visual' => true, 'images' => true, 'feedback' => true]]);
    }

    public function test_strategy_revision_only_changes_new_grids(): void
    {
        $this->assisted(3);
        $old = $this->campaign->brief;
        $plan = $this->campaign->marketingCampaign;
        $base = route('creative.store', $this->brand);
        $this->get($base.'?campana='.$plan->uuid.'&editar=1')->assertOk()->assertSee('Guardar estrategia');
        $input = ['campana' => $plan->uuid, 'strategy_revision' => 1, 'update_strategy' => 1, 'accept' => 1,
            'name' => 'Nueva versión', 'objective' => 'Nuevo objetivo', 'starts' => $old['starts'], 'ends' => $old['ends']];
        $this->postJson($base, $input)->assertRedirect();
        $this->postJson($base, $input)->assertConflict();
        $this->assertSame($old, $this->campaign->refresh()->brief);
        $this->postJson($base, ['campana' => $plan->uuid, 'count' => 6, 'starts' => $old['starts'], 'ends' => $old['ends']])->assertRedirect();
        $this->assertSame('Nuevo objetivo', $plan->grids()->latest('id')->first()->brief['objective']);
    }

    public function test_dynamic_planning_reordering_and_batch_selection(): void
    {
        foreach ([3, 6, 9, 12, 15, 18, 19] as $count) {
            $this->assisted($count);
            $this->assertCount(2 * $count, $this->campaign->cards);
            $this->assertCount($count, $this->campaign->order());
            $this->assertSame((int) ceil($count / 3), collect($this->campaign->brief['pieces'])->where('show_price', true)->count());
        }
        $cards = $this->campaign->cards;
        $this->change('move', '', ['piece' => 'P18', 'position' => 0])->assertRedirect();
        $this->assertSame('P18', $this->campaign->order()[0]);
        $this->assertSame($cards, $this->campaign->refresh()->cards);
        $this->get($this->url)->assertOk()->assertSee('P18A')->assertSee('Comparación');
        $this->enable();
        $this->allowBatches();
        $preview = $this->previewBatch(['mode' => 'selected', 'slots' => ['P18B', 'P12A']]);
        $this->assertSame([], $preview['issues']);
        $this->assertCount(2, $preview['lines']);
        $this->confirmBatch($preview)->assertRedirect();
        $this->assertSame('queued', $this->campaign->refresh()->cards['P18B']['state']);
        $this->postJson($this->url.'/lotes/previa', ['kind' => 'image', 'mode' => 'selected', 'slots' => ['P99A']])->assertUnprocessable();
    }

    public function test_preview_protection_restore_and_feedback(): void
    {
        $this->localPolicy();
        $this->assisted(3, ['instructions' => 'Sin precios']);
        $this->change('select')->assertRedirect();
        $review = $this->get($this->url)->assertOk()->viewData('reviews')['P01A'];
        $this->assertEmpty($review['errors']);
        $this->change('approve', 'P01A', ['fingerprint' => $review['fingerprint'], 'reviewed' => 1])->assertRedirect();
        $this->change('changes', '', ['note' => 'Utiliza una panadería en lugar de una florería'])->assertRedirect();
        $preview = $this->get($this->url)->assertOk()->viewData('preview');
        $this->assertArrayNotHasKey('P01A', $preview['changes']);
        $this->assertSame('Escena de panadería', $preview['changes']['P02A']['scene']);
        $this->assertSame(1, $this->campaign->refresh()->cards['P02A']['version']);
        $this->change('apply', '', ['proposal' => $preview['token']])->assertRedirect();
        $this->assertSame(2, $this->campaign->refresh()->cards['P02A']['version']);
        $this->assertSame('approved', $this->campaign->cards['P01A']['state']);
        $this->change('apply', '', ['proposal' => $preview['token']])->assertConflict();
        $this->change('restore', 'P02A', ['restore' => 1])->assertRedirect();
        $preview = $this->get($this->url)->assertOk()->viewData('preview');
        $this->change('apply', '', ['proposal' => $preview['token']])->assertRedirect();
        $this->assertSame(3, $this->campaign->refresh()->cards['P02A']['version']);
        $this->assertSame($this->campaign->brief['pieces'][1]['visual'], $this->campaign->cards['P02A']['scene']);
        $this->change('suggest', 'P03A')->assertRedirect();
        $this->assertDatabaseHas('brand_preferences', ['brand_id' => $this->brand->id, 'status' => 'proposed', 'origin' => 'feedback']);
    }

    public function test_commercial_sources_are_brand_specific_and_approvals_expire(): void
    {
        $this->localPolicy();
        $other = $this->brand->project->brands()->create(['name' => 'Otra', 'profile' => [], 'guidelines' => [], 'status' => 'active']);
        $other->policies()->create(['author_id' => auth()->id(), 'revision' => 1, 'settings' => ['local' => true, 'commercial' => true]]);
        $id = DB::table('business_products')->insertGetId(['user_id' => auth()->id(), 'project_id' => $this->brand->project_id,
            'client_id' => 'demo', 'price_cents' => 12345, 'content' => json_encode(['name' => 'Artículo de prueba'])]);
        $post = fn ($op, $data) => $this->postJson(route('creative.commercial', $this->brand), $data +
            ['operation' => $op, 'brand_revision' => $this->brand->revision, 'confirm' => 1]);
        $post('link', ['source' => 'product-'.$id, 'currency' => 'MXN'])->assertRedirect();
        $this->assertEmpty(CommercialValidator::catalog($other)['products']);
        $this->assisted(3);
        $product = 'business/'.$id;
        $card = $this->campaign->cards['P01A'];
        $this->assertSame($product, $card['product']);
        $review = fn ($overrides) => CommercialValidator::review($overrides + $card, CommercialValidator::catalog($this->brand), $this->campaign->brief);
        $this->assertSame('$123.45 MXN', $review([])['price']);
        $this->assertEmpty($review(['apoyo' => '$123.45 MXN'])['errors']);
        $this->assertNotEmpty($review(['apoyo' => '$123.46 MXN'])['errors']);
        $this->assertNotEmpty($review(['apoyo' => 'Promoción válida hoy'])['errors']);
        $this->assertNotEmpty($review(['promotion' => 999])['errors']);
        $post('propose', ['product' => $product, 'terms' => 'Condiciones de prueba', 'starts_on' => today()->subDay()->toDateString(),
            'ends_on' => today()->addDay()->toDateString()])->assertRedirect();
        $promo = ['promotion' => DB::table('catalog_promotions')->value('id')];
        $this->assertNotEmpty($review($promo)['errors']);
        $post('approve', $promo)->assertRedirect();
        $this->assertEmpty($review($promo)['errors']);
        $this->assertNotEmpty($review($promo + ['date' => today()->addDays(2)->toDateString()])['errors']);
        $post('revoke', $promo)->assertRedirect();
        $this->assertNotEmpty($review($promo)['errors']);
        $this->change('select')->assertRedirect();
        $before = $this->get($this->url)->assertOk()->viewData('reviews')['P01A'];
        $this->change('approve', 'P01A', ['fingerprint' => $before['fingerprint'], 'reviewed' => 1])->assertRedirect();
        DB::table('business_products')->where('id', $id)->update(['price_cents' => 22345]);
        $this->assertSame('review', $this->get($this->url)->assertOk()->viewData('cards')['P01A']['state']);
        $this->change('approve', 'P01A', ['fingerprint' => $before['fingerprint'], 'reviewed' => 1])->assertUnprocessable();
    }

    public function test_assisted_context_excludes_unapproved_preferences_and_accepts_art_suggestions(): void
    {
        $this->localPolicy();
        $this->brand->audiences()->create(['name' => 'Público de prueba', 'profile' => ['channels' => 'Instagram']]);
        foreach (['approved' => 'Fondo claro', 'proposed' => 'Fondo oscuro'] as $state => $note) {
            $this->brand->preferences()->make()->forceFill(['status' => $state, 'created_by' => auth()->id(),
                'approved_by' => $state === 'approved' ? auth()->id() : null, 'approved_at' => $state === 'approved' ? now() : null,
                'name' => $note, 'description' => $note, 'category' => 'composition', 'priority' => 'medium', 'origin' => 'manual'])->save();
        }
        $this->assisted(6);
        $this->assertSame('Instagram', $this->campaign->brief['channel']);
        $this->assertSame('Público de prueba', $this->campaign->brief['audience']);
        $this->assertSame(0, $this->campaign->cards['P01A']['layout']['tone']);
        $this->assertCount(1, $this->campaign->brief['preference_ids']);
        $this->enable();
        $this->order('P01A', [], 'text')->assertRedirect();
        $claim = $this->claim('P01A');
        $copy = array_intersect_key($this->campaign->cards['P01A'], Studio::LIMITS);
        $copy['estrategia'] = ['audiencia' => 'Prueba', 'objetivo' => 'Prueba', 'propuesta' => 'Prueba', 'indicador' => 'Prueba'];
        $this->deliver($claim + ['status' => 'ok', 'copy' => $copy + ['direccion' => 'X']])->assertUnprocessable();
        $this->deliver($claim + ['status' => 'ok', 'copy' => $copy + ['direccion' => 'B']])->assertOk();
        $card = $this->campaign->refresh()->cards['P01A'];
        $this->assertSame('B', $card['direccion']);
        $this->assertSame('D', $card['layout']['direction']);
        $this->assertNull($card['approval']);
    }

    public function test_catalog_administration_and_visibility(): void
    {
        $this->localPolicy();
        $this->seed(ServiceCatalogSeeder::class);
        $family = DB::table('service_catalogs')->where('code', 'sitios')->value('id');
        $input = ['source' => 'catalog-'.$family, 'currency' => 'MXN', 'confirm' => 1, 'operation' => 'link', 'brand_revision' => $this->brand->revision];
        $url = route('creative.commercial', $this->brand);
        $this->postJson($url, $input)->assertForbidden();
        auth()->user()->forceFill(['is_superadmin' => true])->save();
        $this->postJson($url, $input)->assertRedirect();
        $products = CommercialValidator::catalog($this->brand)['products'];
        $this->assertNotEmpty($products);
        $this->assertTrue(collect($products)->contains(fn ($p) => $p['display'] && $p['extras']));
        DB::table('catalog_packages')->where('catalog_id',$family)->update(['is_visible' => false]);
        $this->assertEmpty(CommercialValidator::catalog($this->brand)['products']);
    }
}
