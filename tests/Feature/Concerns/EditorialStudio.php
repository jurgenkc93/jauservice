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
        $this->post($base, $input + ['count' => $count, 'variants'=>2, 'provider'=>'gemini', 'accept' => 1])->assertRedirect();
        $this->campaign = CreativeCampaign::latest('id')->firstOrFail();
        $this->url = $base.'/'.$this->campaign->uuid;
    }

    private function localPolicy(): void
    {
        $this->brand->policies()->create(['author_id' => auth()->id(), 'revision' => 1, 'settings' => [
            'local' => true, 'text' => true, 'commercial' => true, 'visual' => true, 'images' => true, 'feedback' => true]]);
    }

    public function test_alternative_keeps_original_approval_and_only_requests_one_image(): void
    {
        $this->assisted(12, ['variants' => 1, 'instructions' => 'Sin precios']);
        $this->enable();
        $this->order('P05A')->assertRedirect();
        $claim = $this->claim('P05A');
        $this->deliver(['status' => 'ok', 'image' => $this->png()] + $claim)->assertOk();
        $this->change('select', 'P05A')->assertRedirect();
        $fingerprint = $this->get($this->url)->assertOk()->viewData('reviews')['P05A']['fingerprint'];
        $this->change('approve', 'P05A', compact('fingerprint') + ['reviewed' => 1])->assertRedirect();
        $this->allowBatches($claim['job']);
        $original = $this->campaign->refresh()->cards;
        $revision = $this->campaign->revision;
        $jobs = DB::table('creative_jobs')->count();
        $this->change('add_variant', 'P05A')->assertRedirect($this->url.'#P05B');
        $this->change('add_variant', 'P05A', compact('revision'))->assertConflict();
        $this->assertDatabaseCount('creative_jobs', $jobs);
        $cards = $this->campaign->refresh()->cards;
        $this->assertCount(13, $cards);
        $this->assertSame($original, array_diff_key($cards, ['P05B' => true]));
        $this->assertSame('approved', $cards['P05A']['state']);
        $this->assertSame('P05A', $cards['P05B']['based_on']);
        $this->assertSame('review', $cards['P05B']['state']);
        $this->assertSame(1, $cards['P05B']['version']);
        $this->assertSame(0, $cards['P05B']['cost']);
        $this->assertFalse($cards['P05B']['selected']);
        $this->assertNull($cards['P05B']['approval']);
        $this->assertNull($cards['P05B']['image']);
        $this->assertArrayNotHasKey('request', $cards['P05B']);
        $this->assertSame($cards['P05A']['texto'], $cards['P05B']['texto']);
        $this->assertNotSame($cards['P05A']['prompt'], $cards['P05B']['prompt']);
        $page = $this->get($this->url)->assertOk()->assertSee('13 propuestas')->assertSee('Revisar generación de P05B');
        $this->assertSame('P05A', $page->viewData('feed')['P05']);
        $this->assertCount(12, $page->viewData('feed'));
        $this->get($this->url.'/P05A/fondo?v=2')->assertOk();
        $this->get($this->url.'/P05B/fondo?v=1')->assertNotFound();
        $this->get(route('creative.index', [$this->brand, 'campana' => $this->campaign->marketingCampaign->uuid]))
            ->assertOk()->assertSee('1 variante adicional')->assertSee('13 propuestas');
        $this->postJson($this->url.'/lotes/previa', ['kind' => 'image', 'mode' => 'selected', 'slots' => ['P05B']])
            ->assertOk()->assertSee('Autorizar solo P05B')->assertSee('máximo 1 llamada');
        $batch = $this->oneBatch('P05B');
        $this->assertSame(['P05B'], array_keys($batch['lines']));
        $this->assertSame(1, DB::table('creative_jobs')->where('batch', $batch['uuid'])->count());
        $this->change('add_variant', 'P05B')->assertUnprocessable();
        $lease = $this->nextJob()->assertOk()->json();
        $this->sendJob($lease)->assertOk();
        $this->deliver(['status' => 'ok', 'image' => $this->png()] + $lease)->assertOk();
        $this->get($this->url.'/P05B/fondo?v=2')->assertOk();
        $this->assertSame($original, array_diff_key($this->campaign->refresh()->cards, ['P05B' => true]));
        $this->change('select', 'P05B')->assertUnprocessable();
        $this->change('select', 'P05B', ['replace' => 1])->assertRedirect();
        $this->assertSame('P05B', $this->get($this->url)->viewData('feed')['P05']);
    }

    public function test_alternatives_follow_only_the_chosen_piece_after_reordering(): void
    {
        $this->assisted(3, ['variants' => 1, 'subjects' => 'Bordado']);
        $this->change('move', '', ['piece' => 'P03', 'position' => 0])->assertRedirect();
        $this->change('add_variant', 'P03B')->assertNotFound();
        $this->change('add_variant', 'P03A', ['version' => 90])->assertConflict();
        $this->change('add_variant', 'P03A')->assertRedirect();
        $this->change('changes', 'P03B', ['note' => 'Titular: Una alternativa'])->assertRedirect();
        $preview = $this->get($this->url)->viewData('preview');
        $this->change('apply', '', ['proposal' => $preview['token']])->assertRedirect();
        $this->change('add_variant', 'P03B')->assertRedirect();
        $this->change('add_variant', 'P03C')->assertRedirect();
        $this->change('add_variant', 'P03D')->assertUnprocessable();
        $cards = $this->campaign->refresh()->cards;
        $this->assertSame(['P03','P01','P02'], $this->campaign->order());
        $this->assertCount(6, $cards);
        $this->assertSame('Una alternativa', $cards['P03C']['titular']);
        $this->assertSame('Bordado', $cards['P03D']['subject']);
        $this->assertSame(2, $cards['P03C']['source_version']);
        $this->assertCount(4, collect($cards)->filter(fn ($c, $s) => str_starts_with($s, 'P03'))->pluck('prompt')->unique());
        $this->change('select', 'P03D')->assertRedirect();
        $this->change('changes', '', ['note' => 'Utiliza una panadería'])->assertRedirect();
        $this->assertSame(['P03D', 'P01A', 'P02A'], array_keys($this->get($this->url)->viewData('preview')['changes']));
    }

    public function test_variants_control_feed_revisions_and_batch_slots(): void
    {
        $this->assertSame(['A', 'B'], Studio::variants([]));
        foreach ([1, 2, 3, 4] as $count) {
            $this->assisted(3, ['variants' => $count, 'instructions' => 'Sin precios']);
            $cards = $this->campaign->cards;
            $this->assertCount(3 * $count, $cards);
            $this->assertCount($count, array_unique(array_column(array_slice($cards, 0, $count), 'prompt')));
            $slot = 'P01'.'ABCD'[$count - 1];
            $this->change('select', $slot)->assertRedirect();
            $page = $this->get($this->url)->assertOk();
            $this->assertSame($slot, $page->viewData('feed')['P01']);
            $this->assertSame(3 * $count, substr_count($page->getContent(), 'data-card='));
            $this->change('changes', '', ['note' => 'Utiliza una panadería'])->assertRedirect();
            $changes = $this->get($this->url)->assertOk()->viewData('preview')['changes'];
            $this->assertSame([$slot, 'P02A', 'P03A'], array_keys($changes));
            if ($count === 1) {
                $this->postJson($this->url.'/lotes/previa', ['kind' => 'image', 'mode' => 'selected', 'slots' => ['P01B']])->assertUnprocessable();
            }
        }
        $this->enable();
        $this->allowBatches();
        $preview = $this->previewBatch(['mode' => 'selected', 'slots' => ['P01D', 'P03C']]);
        $this->assertSame(['P01D', 'P03C'], array_keys($preview['lines']));
        $this->confirmBatch($preview)->assertRedirect();
        $this->assertSame('queued', $this->campaign->refresh()->cards['P01D']['state']);
        $this->assertSame('review', $this->campaign->cards['P01B']['state']);
    }

    public function test_variants_are_per_grid_and_validated_before_saving(): void
    {
        $this->assisted(3, ['variants' => 1]);
        $plan = $this->campaign->marketingCampaign;
        $base = route('creative.store', $this->brand);
        $input = ['campana' => $plan->uuid, 'starts' => $plan->strategy['starts'], 'ends' => $plan->strategy['ends'], 'count' => 6];
        foreach ([0, 5, '2.5'] as $bad) {
            $this->postJson($base, $input + ['variants' => $bad])->assertUnprocessable();
        }
        $this->postJson($base, $input + ['variants' => 4, 'compare' => 'providers'])->assertUnprocessable();
        $this->postJson($base, $input + ['variants' => 4, 'grid_name' => 'Segunda prueba'])->assertRedirect();
        $this->assertSame(2, $plan->grids()->count());
        $this->assertCount(3, $this->campaign->refresh()->cards);
        $this->assertCount(24, $plan->grids()->latest('id')->first()->cards);
        $this->get($base.'?campana='.$plan->uuid)->assertOk()->assertSee('Crear parrilla')
            ->assertSee('6 publicaciones × 4 variantes')->assertSee('3 publicaciones × 1 variante');
    }

    public function test_campaign_can_feature_unpriced_services_without_authorizing_claims(): void
    {
        $this->brand->update(['name' => 'Marca de prueba']);
        $this->assisted(3, ['subjects' => "Bordado\nAjustes de prendas"]);
        $cards = $this->campaign->cards;
        $this->assertStringContainsString('Bordado', $cards['P01A']['scene']);
        $this->assertStringContainsString('Ajustes de prendas', $cards['P02A']['texto']);
        $this->assertNull($cards['P01A']['product']);
        $this->assertFalse($cards['P01A']['show_price']);
        $this->get($this->url)->assertOk()->assertSee('Bordado');
        $this->assertDatabaseCount('brand_catalogs', 0);
        $this->assisted(1, ['subjects' => 'Descuento 50%']);
        $this->assertNotEmpty($this->get($this->url)->viewData('reviews')['P01A']['errors']);
    }

    public function test_inventory_selection_is_confirmed_and_scoped_to_the_business(): void
    {
        $this->localPolicy();
        $other = $this->brand->project->replicate();
        $other->client_id = 2;
        $other->save();
        $insert = fn ($project, $name) => DB::table('business_products')->insertGetId([
            'project_id' => $project, 'user_id' => auth()->id(), 'client_id' => $name,
            'content' => json_encode(['name' => $name]), 'price_cents' => 11000,
        ]);
        $one = $insert($this->brand->project_id, 'Local');
        $two = $insert($this->brand->project_id, 'Segundo');
        $foreign = $insert($other->id, 'Ajeno');
        $base = route('creative.store', $this->brand);
        $input = ['name' => 'Prueba', 'objective' => 'Ventas', 'starts' => today()->toDateString(),
            'ends' => today()->addDay()->toDateString(), 'count' => 6];
        $this->post($base, $input)->assertOk()->assertSee('Usar inventario')->assertSee('Segundo')->assertDontSee('Ajeno');
        $input += ['accept' => 1, 'inventory_currency' => 'MXN'];
        $this->postJson($base, $input + ['inventory' => [$one]])->assertUnprocessable();
        $input['confirm_inventory'] = 1;
        $this->postJson($base, $input + ['inventory' => [$one, $foreign]])->assertNotFound();
        $this->postJson($base, $input + ['inventory' => [$one], 'variants' => 0])->assertUnprocessable();
        $this->assertDatabaseCount('brand_catalogs', 0);
        $this->postJson($base, $input + ['inventory' => [$one, $two]])->assertRedirect();
        $this->assertDatabaseCount('brand_catalogs', 2);
        $grid = CreativeCampaign::latest('id')->first();
        $this->assertEqualsCanonicalizing(['business/'.$one, 'business/'.$two], $grid->brief['products']);
        $this->assertSame('business/'.$one, $grid->cards['P01A']['product']);
        $this->assertSame('business/'.$two, $grid->cards['P05A']['product']);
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
        $this->get($this->url)->assertOk()->assertSee('class="parent-campaign" href="'.$base.'?campana='.$plan->uuid.'">Nueva versión</a>', false);
        $this->get($base.'?vista=todas')->assertOk()->assertSee('Campaña · Nueva versión');
        $this->postJson($base, ['campana' => $plan->uuid, 'count' => 6, 'starts' => $old['starts'], 'ends' => $old['ends']])->assertRedirect();
        $this->assertSame('Nuevo objetivo', $plan->grids()->latest('id')->first()->brief['objective']);
        $this->get($base.'?campana='.$plan->uuid)->assertOk()->assertSee('Parrilla 1 ·')->assertSee('Parrilla 2 ·');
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
        $this->assisted(3, ['direction'=>'F']);
        $this->assertEquals($promo['promotion'], $this->campaign->cards['P01A']['promotion']);
        $this->assertArrayNotHasKey('promotion', $this->campaign->cards['P02A']);
        $this->assisted(3);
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
