<?php

namespace Tests\Feature\Concerns;

use App\Models\CreativeCampaign;
use App\Services\Creative\CreativeHistory;
use App\Services\Creative\Generation;
use App\Services\Creative\GridPlanner;
use App\Services\Creative\Studio;
use App\Services\Creative\GenerationStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

trait GenerationStudio
{
    private function newStudioGrid(array $extra = []): CreativeCampaign
    {
        $base = route('creative.store', $this->brand);
        $this->postJson($base, $extra + ['name' => 'Campaña de estudio', 'objective' => 'Dar a conocer',
            'starts' => today()->toDateString(), 'ends' => today()->addDays(20)->toDateString(),
            'count' => 12, 'accept' => 1, 'instructions' => 'Sin precio'])->assertRedirect();
        $this->campaign = CreativeCampaign::latest('id')->firstOrFail();
        $this->url = $base.'/'.$this->campaign->uuid;

        return $this->campaign;
    }

    private function settingsRequest(array $fields)
    {
        return $this->postJson(route('creative.settings', $this->brand), $fields + [
            'revision' => Generation::settings($this->brand)['revision'], 'confirm' => 1, 'operation' => 'settings',
            'image' => 'openai', 'text' => 'gemini', 'variants' => 1, 'plan' => $this->campaign->marketingCampaign->uuid]);
    }

    public function test_studio_grid_matrix_defaults_and_brand_preferences(): void
    {
        $this->localPolicy();
        $original = $this->newStudioGrid();
        $this->assertCount(12, $original->cards);
        $this->assertSame(['openai'], array_unique(array_column($original->cards, 'target')));
        $this->assertSame('openai', $original->marketingCampaign->strategy['provider']);
        $memory = new CreativeHistory($this->brand, GridPlanner::context($this->brand));
        $piece = $original->brief['pieces'][0];
        $memory->record($piece);
        $piece['visual'] .= ' fondo rojo arriba';
        $memory->record($piece);
        $this->assertSame(1, $memory->stats['exact']);
        $this->assertSame(2, $memory->stats['similar']);
        $second = $this->newStudioGrid(['campana' => $original->marketingCampaign->uuid]);
        $this->assertEmpty(array_intersect(array_column($original->cards, 'prompt'), array_column($second->cards, 'prompt')));
        $this->assertEmpty(array_intersect(array_column($original->cards, 'moment'), array_column($second->cards, 'moment')));
        $this->assertGreaterThan(0, $second->brief['diversity']['grids']);
        $this->assertSame(0, $second->brief['diversity']['exact']);
        $third = $this->newStudioGrid(['campana' => $original->marketingCampaign->uuid, 'explore' => 1]);
        $this->assertNotSame($second->brief['direction'], $third->brief['direction']);
        $this->assertSame($original->cards, $original->fresh()->cards);
        $this->settingsRequest(['variants' => 3, 'image' => 'gemini', 'text' => 'local'])->assertRedirect();
        $this->settingsRequest(['revision' => 0])->assertConflict();
        $this->settingsRequest(['text' => 'openai'])->assertUnprocessable();
        $other = $this->brand->project->brands()->create(['name' => 'Otra marca', 'profile' => [], 'guidelines' => [], 'status' => 'active']);
        $this->assertSame('openai', Generation::settings($other)['image']);
        $grid = $this->newStudioGrid(['count' => 3]);
        $this->assertCount(9, $grid->cards);
        $this->assertSame('gemini', $grid->cards['P01A']['target']);
        $this->assertSame('local', $grid->cards['P01A']['text_target']);
        $this->get($this->url)->assertOk()->assertSee('Solo bocetos');
        $this->postJson($this->url.'/lotes/previa', ['mode' => 'selected', 'kind' => 'text', 'slots' => ['P01A']])->assertUnprocessable();
        $card = $grid->cards['P01A'];
        $edit = array_intersect_key($card, Studio::LIMITS) + ['cta'=>$grid->brief['cta'],'goal'=>$card['goal'],
            'scene'=>$card['scene'],'product'=>null,'target'=>'openai','text_target'=>'gemini'];
        $this->change('edit','P01A',$edit)->assertRedirect();
        $cards = $grid->fresh()->cards;
        $this->assertSame('openai', $cards['P01A']['target']);
        $this->assertSame('gemini', $cards['P01A']['text_target']);
        $this->assertSame('gemini', $cards['P01B']['target']);
        $this->assertSame('local', $cards['P01B']['text_target']);
        foreach ([3, 6, 9, 12] as $size) {
            foreach (range(1, 4) as $variants) {
                $grid = $this->newStudioGrid(['count' => $size, 'variants' => $variants, 'provider' => 'openai', 'direction' => $variants % 2 ? 'E' : 'F']);
                $this->assertCount($size * $variants, $grid->cards);
                $this->assertSame('openai', $grid->cards['P01A']['target']);
                $this->assertSame('Boceto', GenerationStatus::snapshot($grid)['labels']['P01A']['image']);
            }
        }
        Http::assertNothingSent();
    }

    public function test_brand_worker_follows_authorized_provider_and_renews_without_exposing_a_secret(): void
    {
        $this->enable();
        $dedicated = $this->headers;
        $this->allowBatches();
        $first = $this->newStudioGrid(['count' => 3]);
        $key = $this->settingsRequest(['operation' => 'connect'])->assertOk()->json('token');
        $this->assertNotEmpty($key);
        $this->assertNotSame($key, DB::table('creative_brand_settings')->value('token_hash'));
        $this->headers = ['Authorization' => 'Bearer '.$key];
        $this->postJson('/api/creative/claim', [], $this->headers)->assertForbidden();
        $this->settingsRequest(['operation' => 'renew'])->assertRedirect();
        $this->oneBatch();
        $this->get($this->url)->assertOk()->assertDontSee($key)->assertSee('data-image="Pendiente"', false);
        $this->postJson('/api/creative/next', ['providers' => ['openai']], $dedicated)->assertJsonPath('status', 'empty');
        $this->nextJob(['gemini'])->assertJsonPath('status', 'empty');
        $lease = $this->nextJob()->assertJsonPath('status', 'reserved')->json();
        $url = $this->url;
        $this->newStudioGrid(['count' => 6, 'provider' => 'gemini']);
        $this->oneBatch();
        $this->settingsRequest(['operation' => 'disconnect'])->assertUnprocessable();
        $this->sendJob($lease)->assertJsonPath('provider', 'openai');
        $this->get($url)->assertOk()->assertSee('data-image="Generando"', false);
        $this->nextJob()->assertJsonPath('status', 'busy');
        $this->deliver(['image' => $this->png(), 'status' => 'ok'] + $lease)->assertOk();
        $this->get($url)->assertOk()->assertSee('data-image="Generada"', false)->assertSee('Por revisar');
        $this->assertNull($first->fresh()->cards['P01A']['approval']);
        $next = $this->nextJob()->assertJsonPath('status', 'reserved')->json();
        $this->sendJob($next)->assertJsonPath('provider', 'gemini');
        $this->deliver(['status' => 'uncertain'] + $next)->assertOk();
        $this->travel(31)->days();
        $this->nextJob()->assertUnauthorized();
        $this->settingsRequest(['operation' => 'renew'])->assertUnprocessable();
        $this->assertStringContainsString('vencido', implode(' ', $this->previewBatch()['issues']));
        Http::assertNothingSent();
    }

    public function test_caps_for_each_scope_are_rechecked_before_send(): void
    {
        $this->enable();
        $this->allowBatches();
        foreach (['brand', 'gemini', 'campaign', 'batch', 'request'] as $scope) {
            $this->settingsRequest(['caps' => [$scope => '0.09']])->assertRedirect();
            $p = $this->previewBatch(['mode' => 'selected', 'slots' => ['P01A']]);
            $this->assertStringContainsString(Generation::CAPS[$scope], implode(' ', $p['issues']));
            $this->confirmBatch($p)->assertUnprocessable();
            $this->settingsRequest(['caps' => [$scope => null]])->assertRedirect();
        }
        $this->oneBatch();
        $lease = $this->nextJob()->assertOk()->json();
        $this->settingsRequest(['caps' => ['request' => '0.00']])->assertRedirect();
        $this->sendJob($lease)->assertConflict();
        $this->get($this->url.'/lotes')->assertOk()->assertSee('Liberado');
    }

    public function test_regenerate_only_selected_images_with_version_history(): void
    {
        $this->enable();
        $this->allowBatches();
        $slots = ['P01A', 'P02A'];
        $p = $this->previewBatch(['mode' => 'selected', 'slots' => $slots]);
        $this->confirmBatch($p)->assertRedirect();
        foreach ($slots as $slot) {
            $lease = $this->nextJob()->assertOk()->json();
            $this->sendJob($lease)->assertOk();
            $this->deliver(['image' => $this->png(), 'status' => 'ok'] + $lease)->assertOk();
        }
        $before = $this->campaign->fresh()->cards;
        $p = $this->previewBatch(['mode' => 'regenerate', 'slots' => $slots]);
        $this->confirmBatch($p)->assertUnprocessable();
        $this->confirmBatch($p, ['replace' => 1])->assertRedirect();
        $after = $this->campaign->fresh()->cards;
        foreach ($slots as $slot) {
            $this->assertDatabaseHas('creative_post_versions', ['grid_id' => $this->campaign->id, 'slot' => $slot, 'version' => 2]);
            $this->assertSame('queued',$after[$slot]['state']);
        }
        $this->assertSame($before['P03A'],$after['P03A']);
    }
}
