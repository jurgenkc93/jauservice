<?php

namespace Tests\Feature;

use App\Mail\FamilyInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Monolog\Handler\TestHandler;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Tests\TestCase;

class FamilyCollaborationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array']);
    }

    public function test_invitation_goes_only_to_the_invitee_with_the_generated_link(): void
    {
        // Rendering the mailable resolves the default transport even with Mail::fake().
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => ['transport' => 'array'],
        ]);
        Mail::fake();
        $this->register('owner@example.com');
        $tree = DB::table('family_trees')->first();
        $endpoint = '/api/trees/'.$tree->id.'/invitations';
        $this->postJson($endpoint, ['email' => 'invalid'])->assertUnprocessable();
        Mail::assertNothingSent();

        $url = $this->postJson($endpoint, ['email' => 'Invited@example.com'])
            ->assertCreated()->assertJsonPath('emailSent', true)->json('url');

        Mail::assertSentCount(1);
        Mail::assertNothingQueued();
        Mail::assertSent(FamilyInvitation::class, function (FamilyInvitation $mail) use ($url, $tree) {
            $mail->assertHasSubject('Invitación al árbol familiar');
            $mail->assertSeeInText($tree->name);
            $mail->assertSeeInText('invited@example.com');
            $mail->assertSeeInText($url);
            $mail->assertSeeInText('7 días');

            return $mail->hasTo('invited@example.com') && count($mail->to) === 1
                && ! $mail->cc && ! $mail->bcc;
        });
    }

    public function test_local_log_mode_keeps_the_link_out_of_email_logs(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();
        $this->register('owner@example.com');
        $tree = DB::table('family_trees')->first();
        $this->postJson('/api/trees/'.$tree->id.'/invitations', ['email' => 'invited@example.com'])
            ->assertCreated()->assertJsonPath('emailSent', false)->assertJsonStructure(['url']);
        Mail::assertNothingSent();
    }

    public function test_smtp_failure_preserves_the_link_without_exposing_transport_details(): void
    {
        config([
            'audit.enabled' => true,
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => [
                'transport' => 'smtp', 'host' => 'smtp.example.test', 'port' => 587,
            ],
            'mail.from' => ['address' => 'office@example.test', 'name' => 'Equipo'],
        ]);
        $transport = $this->mock(TransportInterface::class);
        $transport->shouldReceive('send')->once()->andThrow(new TransportException('535 private-test-secret'));
        Mail::mailer('smtp')->setSymfonyTransport($transport);
        $audit = new TestHandler;
        Log::channel('audit')->pushHandler($audit);
        $this->register('owner@example.com');
        $tree = DB::table('family_trees')->first();
        $response = $this->postJson('/api/trees/'.$tree->id.'/invitations', ['email' => 'invited@example.com'])
            ->assertCreated()->assertJsonPath('emailSent', false)->assertDontSee('private-test-secret');
        $token = basename($response->json('url'));
        $this->assertDatabaseHas('family_invitations', ['token_hash' => hash('sha256', $token)]);
        $this->assertTrue($audit->hasWarning('family.invitation.delivery_failed'));
        $logs = json_encode($audit->getRecords(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('private-test-secret', $logs);
        $this->assertStringNotContainsString($token, $logs);
    }

    private function register(string $email,string $name='Usuario'): User
    {
        $this->postJson('/api/register',['name'=>$name,'email'=>$email,'password'=>'MiClaveSegura2026','password_confirmation'=>'MiClaveSegura2026'])->assertCreated();
        return User::where('email',strtolower($email))->firstOrFail();
    }
    public function test_invited_user_can_collaborate_on_the_same_tree_but_other_users_cannot(): void
    {
        $owner=$this->register('owner@example.com','Propietario');$tree=DB::table('family_trees')->first();
        $people=json_decode($tree->people,true);$people[]=['id'=>2,'name'=>'Familiar invitado','birth'=>'1980','death'=>'','deceased'=>false,'mother'=>0,'father'=>0,'spouses'=>[]];
        $this->putJson('/api/trees/'.$tree->id,['people'=>$people,'revision'=>1])->assertOk()->assertJsonPath('revision',2);
        $invitation=$this->postJson('/api/trees/'.$tree->id.'/invitations',['email'=>'relative@example.com','personId'=>2])->assertCreated()->assertJsonPath('emailSent',false)->json();
        $token=basename($invitation['url']);$this->assertStringNotContainsString($token,DB::table('family_invitations')->first()->token_hash);
        $this->postJson('/api/logout')->assertOk();
        $relative=$this->register('relative@example.com','Familiar');
        $this->getJson('/api/trees/'.$tree->id)->assertForbidden();
        $this->postJson('/api/invitations/'.$token.'/accept')->assertOk();
        $shared=$this->getJson('/api/trees/'.$tree->id)->assertOk()->json();
        $this->assertSame($relative->id,$shared['people'][1]['userId']);
        $shared['people'][]=['id'=>3,'name'=>'Hija del colaborador','birth'=>'2000','death'=>'','mother'=>2,'father'=>0,'spouses'=>[]];
        $this->putJson('/api/trees/'.$tree->id,['people'=>$shared['people'],'revision'=>$shared['revision']])->assertOk();
        $this->actingAs($owner)->getJson('/api/trees/'.$tree->id)->assertOk()->assertJsonPath('people.2.name','Hija del colaborador');
        $stranger=User::factory()->create();$this->actingAs($stranger)->getJson('/api/trees/'.$tree->id)->assertForbidden();
        $this->actingAs($stranger)->putJson('/api/trees/'.$tree->id,['people'=>$shared['people'],'revision'=>4])->assertForbidden();
    }
    public function test_expiration_email_binding_and_reuse_are_enforced(): void
    {
        $owner=$this->register('owner@example.com');$tree=DB::table('family_trees')->first();
        $link=$this->postJson('/api/trees/'.$tree->id.'/invitations',['email'=>'invited@example.com'])->assertCreated()->json('url');
        $token=basename($link);$other=User::factory()->create();$this->actingAs($other)->postJson('/api/invitations/'.$token.'/accept')->assertForbidden();
        $invited=User::factory()->create(['email'=>'invited@example.com']);
        $this->actingAs($invited)->postJson('/api/invitations/'.$token.'/accept')->assertOk();
        $this->postJson('/api/invitations/'.$token.'/accept')->assertStatus(410);
        $this->actingAs($owner);$expired=basename($this->postJson('/api/trees/'.$tree->id.'/invitations',['email'=>'invited@example.com'])->json('url'));
        $this->travel(8)->days();$this->actingAs($invited)->postJson('/api/invitations/'.$expired.'/accept')->assertStatus(410);
    }
    public function test_concurrent_edits_and_user_binding_spoofing_are_rejected(): void
    {
        $owner=$this->register('owner@example.com');$tree=DB::table('family_trees')->first();$people=json_decode($tree->people,true);
        $people[0]['userId']=999;$people[0]['photo']='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl6N10AAAAASUVORK5CYII=';
        $this->putJson('/api/trees/'.$tree->id,['people'=>$people,'revision'=>1])->assertOk();
        $this->getJson('/api/trees/'.$tree->id)->assertJsonPath('people.0.userId',$owner->id)->assertJsonPath('people.0.photo',$people[0]['photo']);
        $this->putJson('/api/trees/'.$tree->id,['people'=>$people,'revision'=>1])->assertStatus(409);
        $people[0]['photo']='https://external.invalid/photo.jpg';
        $this->putJson('/api/trees/'.$tree->id,['people'=>$people,'revision'=>2])->assertUnprocessable();
        unset($people[0]['photo']);$people[0]['father']=$people[0]['id'];
        $this->putJson('/api/trees/'.$tree->id,['people'=>$people,'revision'=>2])->assertUnprocessable();
    }
    public function test_login_logout_and_duplicate_email_normalization(): void
    {
        $this->register('OWNER@example.com');$this->postJson('/api/logout')->assertOk();
        $this->postJson('/api/login',['email'=>'owner@example.com','password'=>'incorrecta'])->assertUnprocessable();
        $this->postJson('/api/login',['email'=>'OWNER@example.com','password'=>'MiClaveSegura2026'])->assertOk();
        $this->postJson('/api/register',['name'=>'Duplicado','email'=>'OWNER@example.com','password'=>'MiClaveSegura2026','password_confirmation'=>'MiClaveSegura2026'])->assertUnprocessable();
    }
}
