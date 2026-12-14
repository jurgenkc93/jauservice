<?php

namespace Tests\Feature;

use App\Support\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Monolog\Handler\TestHandler;
use Tests\TestCase;

class FlowLoggingTest extends TestCase
{
    use RefreshDatabase;
    private TestHandler $logs;

    protected function setUp(): void
    {
        parent::setUp();
        $this->logs=new TestHandler();
        Log::channel('audit')->pushHandler($this->logs);
    }

    private function event(string $name): array
    {
        return array_values(array_filter($this->logs->getRecords(),fn ($r)=>$r->message === $name));
    }

    public function test_authentication_errors_access_denials_and_logout_are_correlated_without_secrets(): void
    {
        $password='PrivatePassword-2026';
        $response=$this->postJson('/api/register',['name'=>'Private full name','email'=>'private-address@example.com',
            'password'=>$password,'password_confirmation'=>$password])->assertCreated();
        $requestId=$response->headers->get('X-Request-ID');$this->assertTrue(Str::isUuid($requestId));
        $created=$this->event('flow.FamilyCollaborationController.register');
        $this->assertSame($requestId,$created[0]->context['request_id']);
        $this->assertSame(201,$created[0]->context['status']);
        $actor=$created[0]->context['actor_id'];$this->assertNotNull($actor);
        $this->postJson('/api/logout')->assertOk();
        $this->assertSame($actor,$this->event('auth.session.ended')[0]->context['actor_id']);
        $this->assertSame($actor,$this->event('flow.FamilyCollaborationController.logout')[0]->context['actor_id']);
        $this->postJson('/api/login',['email'=>'private-address@example.com','password'=>'Wrong-private-password'])->assertUnprocessable();
        $this->assertCount(1,$this->event('auth.credentials.rejected'));
        $this->assertSame('rejected',$this->event('flow.FamilyCollaborationController.login')[0]->context['outcome']);
        $this->assertSame('validation_failed',$this->event('flow.FamilyCollaborationController.login')[0]->context['error_code']);
        $this->getJson('/api/business-workspace')->assertUnauthorized();
        $this->get('/missing?token=PrivateInvitationToken')->assertNotFound();
        Route::get('/testing/failure',fn ()=>throw new \RuntimeException('Private exception payload'));
        $this->getJson('/testing/failure')->assertStatus(500);
        $records=$this->logs->getRecords();
        $this->assertNotEmpty(array_filter($records,fn ($r)=>($r->context['status'] ?? null)===500 && $r->level->name==='Error'));
        $encoded=json_encode($records);
        foreach ([$password,'private-address@example.com','Private full name','Wrong-private-password','PrivateInvitationToken','Private exception payload'] as $secret) $this->assertStringNotContainsString($secret,$encoded);
    }

    public function test_telemetry_is_explicitly_untrusted_and_filters_private_payloads_and_urls(): void
    {
        $this->postJson('/api/telemetry',['password'=>'private-password','events'=>[
            ['event'=>'ui.asset_failed','page'=>'family','page_id'=>(string)Str::uuid(),
                'resource'=>'http://localhost/js/workspace.js?token=private-token','message'=>'private document content','stack'=>'private stack'],
            ['event'=>'ui.request_failed','page'=>'login','status'=>422,'correlation_id'=>(string)Str::uuid()],
            ['event'=>'ui.action','page'=>'business','action'=>'ticket'],
        ]])->assertNoContent();
        $records=$this->event('client.ui.asset_failed');$this->assertCount(1,$records);
        $this->assertSame('/js/workspace.js',$records[0]->context['resource']);
        $this->assertSame('browser',$records[0]->context['source']);
        $this->assertSame('reported_error',$records[0]->context['outcome']);
        $encoded=json_encode($this->logs->getRecords());
        foreach (['private-password','private-token','private document content','private stack'] as $secret) $this->assertStringNotContainsString($secret,$encoded);
        $this->postJson('/api/telemetry',['events'=>[['event'=>'business.workspace.saved','page'=>'business']]])->assertUnprocessable();
        $this->assertCount(0,$this->event('business.workspace.saved'));
    }

    public function test_domain_events_are_written_after_commits_and_failed_mutations_have_no_success_event(): void
    {
        $this->postJson('/api/register',['name'=>'Owner','email'=>'owner@example.com','password'=>'MiClaveSegura2026','password_confirmation'=>'MiClaveSegura2026'])->assertCreated();
        $admin=\App\Models\User::where('email','owner@example.com')->firstOrFail();$admin->forceFill(['is_admin'=>true])->save();$this->actingAs($admin);
        $state=['businesses'=>[['id'=>1,'name'=>'Private business','description'=>'Private description','type'=>'Negocio','icon'=>'▦']],
            'products'=>[],'sales'=>[],'movements'=>[],'closings'=>[]];
        $body=['revision'=>0,'operationId'=>(string)Str::uuid(),'state'=>$state];
        $this->putJson('/api/business-workspace',$body)->assertOk();
        $this->assertSame(1,$this->event('business.businesses.changed')[0]->context['created']);
        $this->putJson('/api/business-workspace',$body)->assertOk();
        $this->assertCount(1,$this->event('business.businesses.changed'));
        $body['operationId']=(string)Str::uuid();$this->putJson('/api/business-workspace',$body)->assertStatus(409);
        $this->assertCount(2,$this->event('business.workspace.saved'));
        $this->assertStringNotContainsString('Private business',json_encode($this->logs->getRecords()));
        $this->assertStringNotContainsString('Private description',json_encode($this->logs->getRecords()));
        // Laravel disables Symfony -> Laravel console events in unit tests by default.
        app(\Illuminate\Contracts\Console\Kernel::class)->rerouteSymfonyCommandEvents();
        Artisan::call('migrate:status');
        $this->assertNotEmpty($this->event('console.finished'));
        $this->assertSame(0,$this->event('console.finished')[0]->context['exit_code']);
    }

    public function test_csrf_and_rate_limit_failures_are_logged(): void
    {
        Route::get('/testing/limited',fn ()=>response()->noContent())->middleware('throttle:1,1');
        $this->get('/testing/limited')->assertNoContent();$this->get('/testing/limited')->assertStatus(429);
        $this->assertNotEmpty(array_filter($this->logs->getRecords(),fn ($r)=>($r->context['status'] ?? null)===429));
        $this->app['env']='local';
        try { $this->postJson('/api/login',['email'=>'csrf@example.com','password'=>'private'])->assertStatus(419); }
        finally { $this->app['env']='testing'; }
        $this->assertNotEmpty(array_filter($this->logs->getRecords(),fn ($r)=>($r->context['status'] ?? null)===419));
        config(['audit.enabled'=>false]);Audit::write('disabled.event');
        $this->assertCount(0,$this->event('disabled.event'));
    }

    public function test_a_broken_audit_transport_does_not_break_the_application(): void
    {
        $file=tempnam(sys_get_temp_dir(),'audit-test-');$previous=ini_get('error_log');
        ini_set('error_log',$file);
        try {
            Log::partialMock()->shouldReceive('channel')->with('audit')->andThrow(new \RuntimeException('Private transport detail'));
            $this->get('/login')->assertOk();
            $fallback=file_get_contents($file);
            $this->assertStringContainsString('audit.transport_failed',$fallback);
            $this->assertStringNotContainsString('Private transport detail',$fallback);
        } finally { ini_set('error_log',$previous);unlink($file); }
    }
}
