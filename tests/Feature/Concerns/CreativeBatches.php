<?php

namespace Tests\Feature\Concerns;

use App\Models\CreativeCampaign;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait CreativeBatches
{
    private function allowBatches(?string $first = null, int $limit = 200): void
    {
        // Pruebas exclusivamente en bases desechables. Una imagen simulada no cambia la configuración.
        if ($first) {
            $batch = DB::table('creative_jobs')->where('uuid',$first)->value('batch');
            $this->postJson($this->url.'/lotes', ['operation'=>'reconcile','uuid'=>$batch,'job'=>$first,
                'usd'=>'0.10','reference'=>'Comprobante simulado','verified'=>1])->assertRedirect();
        }
        $fixture = $this->campaign->replicate(['uuid', 'token_hash', 'service', 'expires_at']);
        $fixture->save();
        $rules = [];
        foreach (['gemini','openai'] as $provider) {
            $id = (string) Str::uuid();
            DB::table('creative_jobs')->insert([
                'uuid'=>$id, 'campaign_id'=>$fixture->id, 'service'=>(string) Str::uuid(), 'batch'=>(string) Str::uuid(),
                'kind'=>'image', 'provider'=>$provider, 'slot'=>$provider === 'gemini' ? 'P01A' : 'P01B',
                'version'=>1, 'model'=>'fixture', 'brand_revision'=>1, 'state'=>'done', 'expires_at'=>now(),
            ]);
            $rules[$provider] = ['pilot_job'=>$first && $provider === 'gemini' ? $first : $id, 'monthly_cents'=>$limit];
        }
        config(['creative.max_calls'=>6, 'creative.max_usd_cents'=>120, 'creative.batches'=>true,
            'creative.providers.gemini.cents'=>10,'creative.providers.openai.cents'=>15,
            'creative.providers.text.cents'=>3,'creative.limits'=>[$this->brand->uuid=>$rules]]);
    }

    private function previewBatch(array $data = []): array
    {
        return $this->postJson($this->url.'/lotes/previa', $data + ['mode'=>'missing','kind'=>'image'])
            ->assertOk()->viewData('preview');
    }

    private function confirmBatch(array $p, array $overrides = [])
    {
        $form = array_intersect_key($p, array_flip(['mode','kind','uuid','until','signature','retry']));
        return $this->postJson($this->url.'/lotes', $overrides + array_filter($form) + [
            'operation'=>'confirm','slots'=>array_keys($p['lines']), 'consent'=>1, 'budget'=>$p['total'],
        ]);
    }

    private function nextJob(array $providers = ['gemini','openai'])
    {
        return $this->postJson('/api/creative/next', compact('providers'), $this->headers);
    }

    private function sendJob(array $lease)
    {
        return $this->postJson('/api/creative/send', array_intersect_key($lease, array_flip(['brand','lease','job'])), $this->headers);
    }

    private function oneBatch(string $slot = 'P01A', string $kind = 'image'): array
    {
        $p = $this->previewBatch(['mode'=>'selected','slots'=>[$slot],'kind'=>$kind]);
        $this->assertSame([], $p['issues']);
        $this->confirmBatch($p)->assertRedirect();
        return $p;
    }

    public function test_batch_six_new_then_five_and_explicit_replacement(): void
    {
        $this->enable();
        $this->assertNotEmpty($this->previewBatch()['issues']);
        $this->allowBatches();
        $p = $this->previewBatch();
        $this->assertSame(75, $p['total']);
        $this->confirmBatch($p)->assertRedirect();
        $this->confirmBatch($p)->assertRedirect();
        $this->assertSame(6, DB::table('creative_jobs')->where('batch',$p['uuid'])->count());
        $lease = $this->nextJob()->assertOk()->json();
        $this->nextJob()->assertJsonPath('status','busy');
        $this->postJson('/api/creative/claim',['job'=>$lease['job']],$this->headers)->assertConflict();
        $this->sendJob($lease)->assertOk()->assertJsonPath('kind','image');
        $this->sendJob($lease)->assertConflict();
        $this->deliver(['status'=>'ok','image'=>'corrupt']+$lease)->assertUnprocessable();
        $result = ['status'=>'ok','image'=>$this->png()]+$lease;
        $this->deliver($result)->assertOk();
        $this->deliver($result)->assertOk();
        $this->get($this->url.'/P01A/fondo?v=2')->assertOk();
        $this->get($this->url.'/lotes')->assertSee('1/6 tareas terminadas')->assertSee('1 imagen obtenida');
        $this->postJson($this->url.'/lotes',['uuid'=>$p['uuid'],'operation'=>'cancel'])->assertRedirect();
        $this->get($this->url.'/lotes')->assertSee('5 canceladas')->assertSee('Lote finalizado');
        $this->get($this->url)->assertOk()->assertSee('Lote finalizado');
        $this->nextJob()->assertJsonPath('status','empty');
        $this->assertCount(5,$this->previewBatch()['lines']);
        $this->postJson($this->url.'/lotes/previa',['mode'=>'selected','slots'=>['P01A'],'kind'=>'image'])->assertUnprocessable();
        $again = $this->previewBatch(['mode'=>'replace','slots'=>['P01A']]);
        $this->confirmBatch($again)->assertUnprocessable();
        $this->confirmBatch($again,['replace'=>1])->assertRedirect();
        $this->deliver($result)->assertConflict();
        $this->assertSame(3,$this->campaign->refresh()->cards['P01A']['version']);
        $this->assertSame(1,DB::table('creative_batches')->whereNotNull('notice')->count());
    }

    public function test_batch_expiry_lost_delivery_and_reconciliation(): void
    {
        $this->enable();
        $this->allowBatches();
        $batch = $this->oneBatch();
        $old = $this->nextJob()->json();
        $this->travel(4)->minutes();
        $lease = $this->nextJob()->json();
        $this->assertNotSame($old['lease'],$lease['lease']);
        $this->sendJob($old)->assertForbidden();
        $this->sendJob($lease)->assertOk();
        $this->travel(11)->minutes();
        $this->nextJob()->assertJsonPath('status','empty');
        $this->get($this->url.'/lotes')->assertSee('Resultado incierto')->assertSee('Reservado 0.10 USD');
        $this->deliver(['status'=>'ok','image'=>$this->png()]+$lease)->assertJsonPath('status','uncertain');
        $this->assertNull($this->campaign->refresh()->cards['P01A']['image']);
        $this->order()->assertUnprocessable();
        $this->assertCount(5,$this->previewBatch()['lines']);
        $this->postJson($this->url.'/lotes',['operation'=>'reconcile','uuid'=>$batch['uuid'],'job'=>$lease['job'],
            'actual'=>0,'reference'=>'sin-cobro','verified'=>1])->assertRedirect();
        $retry = $this->previewBatch(['mode'=>'retry','retry'=>$batch['uuid']]);
        $this->assertSame(2,$retry['lines']['P01A']['attempt']);
        $this->confirmBatch($retry)->assertRedirect();
        $this->change('revoke')->assertRedirect();
        $this->nextJob()->assertUnauthorized();
        $this->assertSame(2,DB::table('creative_batches')->whereNotNull('notice')->count());
    }

    public function test_batch_expired_preview_monthly_limit_and_new_month(): void
    {
        $this->travelTo(now()->setDate(2027,1,15)->setTime(17,0));
        $this->enable();
        $this->allowBatches(limit:10);
        $sel = ['mode'=>'selected','slots'=>['P01A']];
        $p = $this->previewBatch($sel);
        $this->travel(16)->minutes();
        $this->confirmBatch($p)->assertConflict();
        $p = $this->previewBatch($sel);
        config(['creative.providers.gemini.model'=>'another-model']);
        $this->confirmBatch($p)->assertConflict();
        $this->oneBatch();
        $blocked = $this->previewBatch(['mode'=>'selected','slots'=>['P02A']]);
        $this->assertNotEmpty($blocked['issues']);
        $this->confirmBatch($blocked)->assertUnprocessable();
        $this->travelTo(now()->setDate(2027,2,1)->setTime(7,0));
        $this->get($this->url.'/lotes')->assertSee('Error')->assertSee('Liberado');
        $this->change('grant','',['confirm'=>true])->assertOk();
        $this->assertSame('2027-02',$this->oneBatch('P02A')['month']);
    }

    public function test_batch_isolated_queues_revocation_and_changed_permissions(): void
    {
        $this->enable();
        $this->allowBatches(limit:10);
        $second = CreativeCampaign::where('id','!=',$this->campaign->id)->firstOrFail();
        $this->assertSame($second->marketing_campaign_id,$this->campaign->marketing_campaign_id);
        $this->oneBatch();
        $lease = $this->nextJob()->json();
        $base = '/marketing/'.$this->brand->id.'/parrilla/'.$second->uuid;
        $token = $this->postJson($base,['action'=>'grant','revision'=>$second->revision,
            'brand_revision'=>$this->brand->revision,'confirm'=>1])->assertOk()->json('token');
        $other = ['Authorization'=>'Bearer '.$token];
        $this->postJson('/api/creative/next',[],$other)->assertJsonPath('status','empty');
        $this->postJson('/api/creative/send',$lease,$other)->assertNotFound();
        $this->postJson('/api/creative/next',[],['Authorization'=>'Bearer read_token'])->assertUnauthorized();
        $this->postJson($base.'/lotes/previa',['mode'=>'selected','slots'=>['P01A'],'kind'=>'image'])
            ->assertOk()->assertSee('Sin presupuesto mensual');
        $otherBrand = $this->brand->project->brands()->create(['name'=>'Otra','status'=>'active','profile'=>[],'guidelines'=>[]]);
        $this->get('/marketing/'.$otherBrand->id.'/parrilla/'.$this->campaign->uuid.'/lotes')->assertNotFound();
        $this->brand->increment('revision');
        $this->sendJob($lease)->assertConflict();
        $this->nextJob()->assertJsonPath('status','empty');
        $this->assertSame('error',DB::table('creative_jobs')->where('uuid',$lease['job'])->value('state'));
    }

    public function test_batch_text_is_separate_and_revoking_after_send_keeps_reservation(): void
    {
        $this->enable();
        $this->allowBatches();
        $this->oneBatch('P01B','text');
        $lease = $this->nextJob(['gemini'])->json();
        $this->sendJob($lease)->assertJsonPath('kind','text')->assertJsonPath('provider','gemini');
        $this->change('revoke')->assertRedirect();
        $this->deliver(['status'=>'error']+$lease)->assertUnauthorized();
        $this->assertDatabaseHas('creative_jobs',['uuid'=>$lease['job'],'state'=>'uncertain','reserved_usd_cents'=>3,'released_at'=>null]);
    }

    public function test_six_deliveries_one_notice_and_no_automatic_approval(): void
    {
        $this->enable();
        $this->allowBatches();
        $p = $this->previewBatch();
        $this->confirmBatch($p)->assertRedirect();
        for ($i=0; $i<6; $i++) {
            $lease = $this->nextJob()->assertOk()->json();
            $this->sendJob($lease)->assertOk();
            $response = ['status'=>'ok','image'=>$this->png()]+$lease;
            $this->deliver($response)->assertOk();
        }
        $this->deliver($response)->assertOk();
        $this->nextJob()->assertJsonPath('status','empty');
        $this->get($this->url.'/lotes')->assertSee('6 imágenes obtenidas');
        $this->get($this->url)->assertOk()->assertSee('Avisos de lotes')->assertSee('#batch-'.$p['uuid']);
        $this->assertSame(1,DB::table('creative_batches')->whereNotNull('notice')->count());
        foreach ($this->campaign->refresh()->cards as $card) {
            $this->assertSame('review',$card['state']);
            $this->assertNull($card['approval']);
        }
    }

    public function test_approved_excluded_cost_unknown_blocked_and_pre_send_claims_bounded(): void
    {
        $this->enable();
        $this->allowBatches();
        $this->change('select')->assertRedirect();
        $review = $this->get($this->url)->assertOk()->viewData('reviews')['P01A'];
        $this->change('approve','P01A',['reviewed'=>1,'fingerprint'=>$review['fingerprint']])->assertRedirect();
        $this->assertArrayNotHasKey('P01A',$this->previewBatch()['lines']);
        config(['creative.providers.gemini.cents'=>null]);
        $blocked = $this->previewBatch(['mode'=>'selected','slots'=>['P02A']]);
        $this->confirmBatch($blocked,['budget'=>100])->assertUnprocessable();
        config(['creative.providers.gemini.cents'=>10]);
        $batch = $this->oneBatch('P02A');
        for ($i=0; $i<3; $i++) {
            $this->nextJob()->assertJsonPath('status','reserved');
            $this->travel(4)->minutes();
        }
        $this->nextJob()->assertJsonPath('status','empty');
        $this->assertDatabaseHas('creative_jobs',['batch'=>$batch['uuid'],'claims'=>3,'state'=>'error','sent_at'=>null]);
        $this->assertSame('approved',$this->campaign->refresh()->cards['P01A']['state']);
    }

    public function test_manual_error_cannot_be_replaced_until_cost_is_verified(): void
    {
        $this->enable();
        $this->order()->assertRedirect();
        $claim = $this->claim();
        $this->deliver(['status'=>'error']+$claim)->assertOk();
        $this->get($this->url)->assertOk()->assertSee('Resultado incierto');
        $this->order()->assertUnprocessable();
        $job = DB::table('creative_jobs')->first();
        $this->postJson($this->url.'/lotes',['operation'=>'reconcile','uuid'=>$job->batch,'job'=>$job->uuid,
            'actual'=>12,'reference'=>'factura-ficticia','verified'=>1])->assertRedirect();
        $this->order()->assertRedirect();
    }
}
