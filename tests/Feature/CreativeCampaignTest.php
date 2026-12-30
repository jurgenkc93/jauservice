<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BusinessProject;
use App\Models\CreativeCampaign;
use App\Models\User;
use App\Services\Creative\Dispatch;
use App\Services\Creative\Studio;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreativeCampaignTest extends TestCase
{
    use RefreshDatabase;
    use Concerns\CreativeBatches;
    use Concerns\EditorialStudio;
    use Concerns\GenerationStudio;
    use Concerns\CompositionStudio;

    private Brand $brand;

    private CreativeCampaign $campaign;

    private string $url;

    private array $headers = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Storage::fake('brands');
        Storage::fake('catalog');
        config(['filesystems.brand_disk' => 'brands', 'creative.enabled' => false, 'creative.max_calls' => 1,
            'creative.providers.gemini.ready' => true, 'creative.providers.openai.ready' => true,
            'creative.providers.text.ready' => true, 'creative.providers.gemini.cents' => null, 'creative.providers.openai.cents' => null]);
        $owner = User::factory()->create();
        $project = BusinessProject::create(['user_id' => $owner->id, 'client_id' => 1, 'content' => ['name' => 'Prueba']]);
        $this->brand = $project->brands()->create(['name' => 'JauService', 'profile' => [], 'guidelines' => [], 'status' => 'active'])->refresh();
        $this->actingAs($owner);
        $base = '/marketing/'.$this->brand->id.'/parrilla';
        $this->get($base)->assertOk()->assertSee('Preparar estrategia')->assertDontSee('Que te encuentren')->assertSee('Aún no hay campañas.');
        $pilot = Studio::pilot();
        $pieces = array_map(fn ($p) => array_diff_key($p, ['id' => 1]), $pilot['piezas']);
        $this->postJson($base, ['name' => $pilot['campana'], 'objective' => $pilot['objetivo'], 'channel' => 'Ambos', 'cta' => 'Escríbenos',
            'offer' => 'Primera página web', 'audience' => 'Negocios locales', 'count' => 3, 'pieces' => $pieces, 'compare' => 'providers', 'provider' => 'gemini'])->assertRedirect();
        $this->campaign = CreativeCampaign::firstOrFail();
        $this->url = $base.'/'.$this->campaign->uuid;
    }

    public function test_campaign_and_grid_links_in_sidebar_and_studio(): void
    {
        $history = route('creative.index', $this->brand);
        $plan = $history.'?campana='.$this->campaign->marketingCampaign->uuid;
        $this->get('/marketing')->assertOk()->assertDontSee('id="studio-menu"', false);
        $brandHome = route('marketing.show', $this->brand);
        $sheet = route('marketing.sheet', $this->brand);
        $control = route('marketing.control', [$this->brand, 'preferences']);
        foreach ([$brandHome, $sheet, $control, $history, $plan, $this->url, $sheet.'?campana='.$this->campaign->marketingCampaign->uuid] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            [$global, $area] = explode('</aside>', $html, 2);
            $this->assertStringNotContainsString('menu-campanas', $global);
            $this->assertStringContainsString('aria-label="Gestión de marca"', $area);
            $this->assertStringContainsString('id="brand-sidebar"', $area);
            [$sidebar, $content] = explode('</aside>', $area, 2);
            $this->assertStringContainsString('aria-label="Secciones de la marca"', $sidebar);
            $this->assertStringContainsString('id="menu-campanas"', $sidebar);
            $this->assertStringContainsString('href="'.$plan.'"', $sidebar);
            if ($url === $this->url || str_contains($url, '?campana=')) {
                $this->assertStringContainsString('id="menu-parrillas"', $sidebar);
                $this->assertStringContainsString('href="'.url($this->url).'"', $sidebar);
            } else {
                $this->assertStringNotContainsString('id="menu-parrillas"', $sidebar);
                $this->assertStringNotContainsString($this->campaign->uuid, $sidebar);
            }
            $this->assertStringContainsString('Ver todas las parrillas', $sidebar);
            if ($url === $plan) {
                $this->assertStringContainsString('id="campaign-grids"', $content);
                $this->assertStringContainsString('href="'.url($this->url).'"', $content);
            } elseif ($url === $this->url) {
                $this->assertStringContainsString('href="'.$plan.'"', $content);
            } else {
                $this->assertStringNotContainsString('href="'.$history, $content);
            }
        }
        $this->brand->update(['status' => 'archived']);
        $this->get(route('marketing.show', $this->brand))->assertOk()->assertDontSee($history)->assertDontSee($this->url);
        $this->get('/marketing')->assertOk()->assertDontSee('id="studio-menu"', false);
    }

    public function test_sidebar_filters_grids_by_campaign_and_brand(): void
    {
        $other = $this->brand->project->brands()->create(['name' => 'Otra', 'profile' => [], 'guidelines' => [], 'status' => 'active']);
        $this->get(route('marketing.show', $other))->assertOk()->assertDontSee($this->campaign->uuid);
        $this->get(route('marketing.show', [$other,'vista'=>'todas']))->assertOk()->assertDontSee($this->campaign->uuid);
        $this->get(route('marketing.show', [$other,'campana'=>$this->campaign->marketingCampaign->uuid]))->assertOk()
            ->assertDontSee('id="menu-parrillas"',false)->assertDontSee($this->campaign->uuid);

        $second = $this->campaign->marketingCampaign->replicate(['uuid']);
        $second->save();
        $grid = $this->campaign->replicate(['uuid']);
        $second->grids()->save($grid);
        $this->get(route('marketing.show', [$this->brand,'vista'=>'todas']))->assertOk()->assertSee($grid->uuid)->assertSee($this->campaign->uuid);
        $this->get(route('creative.index', [$this->brand, 'campana' => $second->uuid]))->assertOk()
            ->assertSee($grid->uuid)->assertDontSee($this->campaign->uuid);
        $this->get($this->url)->assertOk()->assertSee($second->uuid)->assertDontSee($grid->uuid);
    }

    public function test_sidebar_pages_campaigns_and_grids_independently(): void
    {
        $plan = $this->campaign->marketingCampaign;
        for ($i = 0; $i < 12; $i++) {
            $plan->replicate(['uuid'])->save();
            $plan->grids()->save($this->campaign->replicate(['uuid']));
        }
        $base = route('creative.index', $this->brand);
        $this->get($base.'?vista=todas')->assertOk()->assertDontSee($this->campaign->uuid)->assertDontSee($plan->uuid)
            ->assertSee('lista=2#menu-campanas')->assertSee('page=2#menu-parrillas');
        $this->get($base.'?lista=2')->assertOk()->assertSee($plan->uuid)->assertDontSee($this->campaign->uuid);
        $this->get($base.'?vista=todas&lista=2&page=2')->assertOk()->assertSee($plan->uuid)->assertSee($this->campaign->uuid);
        $this->get($base.'?campana='.$plan->uuid.'&page=2')->assertOk()->assertSee($this->campaign->uuid)
            ->assertSee('campana='.$plan->uuid.'&page=1#menu-parrillas');
    }

    public function test_existing_grid_keeps_its_link_and_proposals_after_migration(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('La prueba de reversión usa SQLite en memoria.');
        }
        $migration = require database_path('migrations/2027_01_08_000000_group_creative_grids.php');
        $migration->down();
        $legacy = $this->campaign->brief;
        unset($legacy['grid_name']);
        DB::table('creative_campaigns')->where('id', $this->campaign->id)
            ->update(['brief' => json_encode($legacy, JSON_THROW_ON_ERROR)]);
        $migration->up();

        $grid = $this->campaign->fresh();
        $this->assertSame($legacy['name'], $grid->marketingCampaign->strategy['name']);
        $this->assertSame($this->campaign->cards, $grid->cards);
        $this->get($this->url)->assertOk()->assertSee('Parrilla inicial')->assertSee('Añadir otra parrilla');
    }

    public function test_campaign_reuses_strategy_and_keeps_grids_independent(): void
    {
        $plan = $this->campaign->marketingCampaign;
        $base = route('creative.index', $this->brand);
        $history = $base.'?campana='.$plan->uuid;
        $this->get($history)->assertOk()->assertSee('Añadir otra parrilla')->assertDontSee('id="brief"', false);
        $this->get($history.'&nueva=1')->assertOk()->assertSee('Añadir parrilla')->assertDontSee('name="objective"', false);
        $input = ['campana' => $plan->uuid, 'grid_name' => 'Semana dos', 'objective' => 'Ignorar',
            'starts' => '2027-01-08', 'ends' => '2027-01-14', 'dates' => ['2027-01-09'],
            'channel' => 'Facebook', 'count' => 1, 'pieces' => [$this->campaign->brief['pieces'][0]],
            'compare' => 'concepts', 'provider' => 'openai'];
        $this->postJson($base, ['dates' => ['2027-01-15']] + $input)->assertJsonValidationErrors('dates.0');
        $this->postJson($base, $input)->assertRedirect();
        $this->assertSame(2, $plan->grids()->count());
        $second = $plan->grids()->latest('id')->first();
        $this->assertSame($this->campaign->brief['objective'], $second->brief['objective']);
        $this->assertCount(2, $second->cards);
        $this->assertCount(6, $this->campaign->refresh()->cards);
        $this->get($history)->assertOk()->assertSee('2 parrillas')->assertSee('Semana dos');
        $this->get($base.'/'.$second->uuid)->assertOk()->assertSee('Fecha prevista · 2027-01-09');
        $other = $this->brand->project->brands()->create(['name' => 'Otra', 'profile' => [], 'guidelines' => [], 'status' => 'active']);
        $otherBase = route('creative.index', $other);
        $this->postJson($otherBase, $input)->assertNotFound();
        $this->get($otherBase.'?campana='.$plan->uuid)->assertNotFound();
    }

    private function change(string $action, string $slot = 'P01A', array $extra = [])
    {
        $item = $this->campaign->refresh();

        return $this->postJson($this->url, $extra + ['action' => $action, 'slot' => $slot, 'version' => $item->cards[$slot]['version'] ?? 1,
            'revision' => $item->revision, 'brand_revision' => $this->brand->refresh()->revision]);
    }

    private function enable(): void
    {
        config(['creative.enabled' => true]);
        $this->headers = ['Authorization' => 'Bearer '.$this->change('grant', '', ['confirm' => true])->assertOk()->json('token')];
        $this->putJson('/marketing/'.$this->brand->id.'/politicas', ['revision' => $this->brand->revision,
            'settings' => ['external' => true, 'commercial' => true, 'human' => true, 'visual' => true, 'images' => true, 'text' => true]])->assertOk();
        $this->brand->refresh();
    }

    private function order(string $slot = 'P01A', array $input = [], string $kind = 'image')
    {
        $cards = $this->campaign->refresh()->cards;
        $part = $slot === 'all' ? $cards : [$slot => $cards[$slot]];

        return $this->change('queue', $slot, $input + ['kind' => $kind, 'digest' => Dispatch::quote($part, $kind, $this->campaign->brief)['digest'], 'consent' => true,
            'calls' => count($part), 'unknown' => true, 'full' => true]);
    }

    private function claim(string $slot = 'P01A'): array
    {
        $id = DB::table('creative_jobs')->where('slot', $slot)->where('state', 'waiting')->value('uuid');
        $response = $this->postJson('/api/creative/claim', ['job' => $id], $this->headers)->assertOk();

        return array_intersect_key($response->json(), array_flip(['lease', 'job', 'brand']));
    }

    private function deliver(array $data)
    {
        return $this->postJson('/api/creative/result', $data, $this->headers);
    }

    private function png(): string
    {
        $chunk = fn ($type, $bytes) => pack('N', strlen($bytes)).$type.$bytes.pack('N', crc32($type.$bytes));

        return base64_encode("\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', 512, 640, 8, 2, 0, 0, 0)).
            $chunk('IDAT', gzcompress(str_repeat("\0", (512 * 3 + 1) * 640))).$chunk('IEND', ''));
    }

    public function test_grid_catalog_version_and_other_brand(): void
    {
        $cards = $this->campaign->cards;
        $this->assertCount(6, $cards);
        $this->assertSame($cards['P01A']['prompt'], $cards['P01B']['prompt']);
        $page = $this->get($this->url)->assertOk()->assertSee('Proveedores reales apagados');
        $this->assertNotEmpty($page->viewData('reviews')['P02A']['errors']);
        $this->seed(ServiceCatalogSeeder::class);
        $review = $this->get($this->url)->assertOk()->viewData('reviews');
        // Un catálogo público global no autoriza a la marca a anunciar ese paquete.
        $this->assertNotEmpty($review['P02A']['errors']);
        $this->assertNotEmpty($review['P03A']['errors']);
        $this->change('select')->assertRedirect();
        $this->change('approve', 'P01A', ['fingerprint' => $review['P01A']['fingerprint'], 'reviewed' => true])->assertRedirect();
        $this->change('select', 'P02B')->assertRedirect();
        $this->change('changes', 'P02B', ['note' => 'Más contraste'])->assertRedirect();
        $this->change('regenerate', 'P02B')->assertRedirect();
        $this->assertSame('approved', $this->campaign->refresh()->cards['P01A']['state']);
        $this->assertSame(1, $this->campaign->cards['P02A']['version']);
        $this->change('approve', 'P02B', ['version' => 1])->assertConflict();
        $other = $this->brand->project->brands()->create(['name' => 'Otra', 'profile' => [], 'guidelines' => [], 'status' => 'active']);
        $this->get('/marketing/'.$other->id.'/parrilla/'.$this->campaign->uuid)->assertNotFound();
        $this->actingAs(User::factory()->create())->get($this->url)->assertForbidden();
    }

    public function test_explicit_permissions_provider_quota_and_revocation(): void
    {
        $this->order()->assertUnprocessable();
        $this->enable();
        $this->get($this->url)->assertOk()->assertSee('Generar con IA');
        config(['creative.providers.gemini.ready' => false]);
        $this->order()->assertUnprocessable();
        config(['creative.providers.gemini.ready' => true]);
        $this->order('P01A', ['unknown' => false])->assertUnprocessable();
        $this->order('all')->assertUnprocessable();
        $this->order()->assertRedirect();
        $this->order()->assertUnprocessable();
        $claim = $this->claim();
        $this->postJson('/api/creative/claim', ['job' => $claim['job']], $this->headers)->assertConflict();
        $this->deliver(['brand' => 'otra', 'status' => 'error'] + $claim)->assertForbidden();
        $this->change('revoke')->assertRedirect();
        $this->deliver($claim + ['status' => 'error'])->assertUnauthorized();
        $this->assertSame('error', $this->campaign->refresh()->cards['P01A']['state']);
    }

    public function test_private_result_idempotency_and_partial_batch(): void
    {
        $this->enable();
        $this->order()->assertRedirect();
        $claim = $this->claim();
        $this->deliver($claim + ['status' => 'ok', 'image' => base64_encode('invalid')])->assertUnprocessable();
        $result = $claim + ['status' => 'ok', 'image' => $this->png()];
        $this->deliver($result)->assertOk();
        $this->deliver($result)->assertOk();
        $this->get($this->url.'/P01A/fondo?v=2')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertCount(1, Storage::disk('brands')->allFiles());
        $this->order('all')->assertUnprocessable();
        config(['creative.max_calls' => 6]);
        $this->order('all', ['full' => false])->assertUnprocessable();
        $this->order('all')->assertUnprocessable();
        $this->allowBatches($claim['job']);
        $this->confirmBatch($this->previewBatch())->assertRedirect();
        $this->assertSame(5, DB::table('creative_jobs')->whereNotNull('scope_hash')->count());
        $lease = $this->nextJob(['openai'])->assertOk()->json();
        $this->sendJob($lease)->assertOk();
        $this->deliver(['status' => 'uncertain'] + $lease)->assertOk();
        $this->assertSame('error', $this->campaign->refresh()->cards['P01B']['state']);
        $this->assertSame('queued', $this->campaign->cards['P02A']['state']);
        $this->assertSame(4, DB::table('creative_jobs')->where('state', 'waiting')->count());
    }

    public function test_expiry_and_text_contract(): void
    {
        $this->enable();
        $this->order()->assertRedirect();
        $claim = $this->claim();
        $this->travel(11)->minutes();
        $this->deliver($claim + ['status' => 'error'])->assertConflict();
        $this->assertSame('expired', DB::table('creative_jobs')->value('state'));
        $this->order('P02A', [], 'text')->assertRedirect();
        $text = $this->claim('P02A');
        $this->deliver($text + ['status' => 'ok', 'copy' => ['unexpected' => true]])->assertUnprocessable();
        $copy = array_intersect_key($this->campaign->cards['P02A'], Studio::LIMITS);
        $copy['titular'] = 'Tu taller a un clic';
        $copy['estrategia'] = ['audiencia' => 'Talleres', 'objetivo' => 'Conversar', 'propuesta' => 'Primera página', 'indicador' => 'Consultas recibidas'];
        $this->deliver($text + ['status' => 'ok', 'copy' => $copy])->assertOk();
        $this->assertSame($copy['titular'], $this->campaign->refresh()->cards['P02A']['titular']);
    }

    public function test_budget_permissions_and_disabled_service_at_claim(): void
    {
        $this->enable();
        config(['creative.providers.gemini.cents' => 15, 'creative.max_usd_cents' => 12]);
        $this->order('P01A', ['budget' => 20])->assertUnprocessable();
        config(['creative.max_usd_cents' => 15]);
        $this->order('P01A', ['budget' => 10])->assertUnprocessable();
        $this->order('P01A', ['budget' => 15])->assertRedirect();
        $job = DB::table('creative_jobs')->first();
        $this->assertSame(15, $job->reserved_usd_cents);
        $this->postJson('/api/creative/claim', ['job' => $job->uuid], ['Authorization' => 'Bearer '.str_repeat('0', 64)])->assertUnauthorized();
        config(['creative.providers.gemini.cents' => 17]);
        $this->postJson('/api/creative/claim', ['job' => $job->uuid], $this->headers)->assertConflict();
        $this->putJson('/marketing/'.$this->brand->id.'/politicas', ['revision' => $this->brand->revision,
            'settings' => ['external' => true, 'commercial' => true, 'human' => true, 'visual' => true, 'images' => false, 'text' => true]])->assertOk();
        $this->postJson('/api/creative/claim', ['job' => $job->uuid], $this->headers)->assertForbidden();
        $this->travel(8)->days();
        $this->postJson('/api/creative/claim', ['job' => $job->uuid], $this->headers)->assertUnauthorized();
    }

    public function test_invalid_copy_and_duplicate_are_not_approvable(): void
    {
        $cards = $this->campaign->cards;
        $this->change('select', 'P03A')->assertRedirect();
        $this->change('approve', 'P03A', ['reviewed' => true])->assertUnprocessable();
        $copy = array_intersect_key($cards['P01A'],Studio::LIMITS);
        $this->change('edit','P03A',$copy)->assertRedirect();
        $this->get($this->url)->assertOk()->assertSee('El pie repite otra pieza.');
        $this->change('approve','P03A',['reviewed' => true])->assertUnprocessable();
    }
}
