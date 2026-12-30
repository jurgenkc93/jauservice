<?php

namespace Tests\Feature;

use App\Mail\ProjectInquiry;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Monolog\Handler\TestHandler;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Tests\TestCase;

class ProjectContactTest extends TestCase
{
    use RefreshDatabase;

    private const INQUIRY = [
        'name' => 'María Cruz',
        'email' => 'maria@example.test',
        'message' => "Necesito un catálogo de productos.\nLo usarán mis clientes.",
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('catalog');
        $this->seed(ServiceCatalogSeeder::class);
        config([
            'mail.default' => 'smtp',
            'mail.from' => ['address' => 'office@example.test', 'name' => 'Equipo'],
            'mail.mailers.smtp' => [
                'transport' => 'smtp', 'host' => 'smtp.hostinger.com', 'port' => 465,
                'scheme' => 'smtps', 'username' => 'test-user', 'password' => 'test-only',
            ],
        ]);
    }

    public function test_contact_accepts_submissions_without_a_form_switch(): void
    {
        $outbox = new ArrayTransport;
        Mail::mailer('smtp')->setSymfonyTransport($outbox);

        $this->get('/')->assertOk()->assertSee('id="formulario-proyecto"', false);
        $this->postJson('/contacto', self::INQUIRY)->assertOk()->assertExactJson(['sent' => true]);
        $this->assertCount(1, $outbox->messages());
    }

    public function test_guest_can_send_a_project_to_only_the_corporate_inbox(): void
    {
        Mail::fake();
        $this->post('/contacto', self::INQUIRY + ['to' => 'someone@example.test', 'bcc' => 'extra@example.test'])
            ->assertRedirect(route('public.home').'#formulario-proyecto')->assertSessionMissing('projectSent');
        Mail::assertSentCount(1);
        Mail::assertNothingQueued();
        Mail::assertSent(ProjectInquiry::class, function (ProjectInquiry $mail) {
            $mail->assertHasReplyTo(self::INQUIRY['email'], self::INQUIRY['name']);
            foreach (self::INQUIRY as $value) {
                $mail->assertSeeInText($value);
            }

            return $mail->hasTo('contacto@jauservice.com') && count($mail->to) === 1
                && ! $mail->cc && ! $mail->bcc;
        });
    }

    public function test_actual_message_headers_use_the_configured_sender_and_visitor_reply_address(): void
    {
        $outbox = new ArrayTransport;
        Mail::mailer('smtp')->setSymfonyTransport($outbox);
        $this->post('/contacto', self::INQUIRY + ['from' => 'other@example.test'])
            ->assertSessionHas('projectSent', true);

        $mail = $outbox->messages()->sole()->getOriginalMessage();
        $this->assertSame('office@example.test', $mail->getFrom()[0]->getAddress());
        $this->assertSame('Equipo', $mail->getFrom()[0]->getName());
        $this->assertSame('contacto@jauservice.com', $mail->getTo()[0]->getAddress());
        $this->assertSame(self::INQUIRY['email'], $mail->getReplyTo()[0]->getAddress());
        $this->assertSame(self::INQUIRY['name'], $mail->getReplyTo()[0]->getName());
        $this->assertSame('[JauService] Nueva solicitud de proyecto - María Cruz', $mail->getSubject());
        $this->assertStringContainsString('mailto:maria@example.test', $mail->getHtmlBody());
        $this->assertStringContainsString('Ciudad de México', $mail->getTextBody());
        $this->get('/')->assertOk()->assertSee('¡Mensaje enviado!')->assertDontSee(self::INQUIRY['email']);
    }

    public function test_cancelled_message_never_confirms_delivery(): void
    {
        Mail::mailer('smtp')->setSymfonyTransport(new ArrayTransport);
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSending::class, fn () => false);
        $this->postJson('/contacto', self::INQUIRY)->assertStatus(503)->assertJsonMissing(['sent' => true]);
    }

    public function test_html_escapes_visitor_content(): void
    {
        Mail::fake();
        $this->post('/contacto', ['message' => '<script>alert(1)</script>'] + self::INQUIRY);
        Mail::assertSent(ProjectInquiry::class, function (ProjectInquiry $mail) {
            $mail->assertSeeInHtml('&lt;script&gt;', false);
            $mail->assertDontSeeInHtml('<script>', false);

            return true;
        });
    }

    public function test_invalid_input_is_rejected_and_escaped_when_redisplayed(): void
    {
        Mail::fake();
        $this->post('/contacto', [])->assertSessionHasErrorsIn('project', ['name', 'email', 'message']);
        $this->post('/contacto', [
            'name' => "María\r\nBcc: test@example.test",
            'email' => 'invalid',
            'message' => str_repeat('A', 3001),
        ])->assertSessionHasErrorsIn('project', ['name', 'email', 'message']);
        $this->post('/contacto', ['email' => ['invalid'], 'message' => '</textarea><script>alert(1)</script>'])
            ->assertSessionHasErrorsIn('project', ['email']);
        $this->get('/')->assertOk()->assertSee('Escribe un correo electrónico válido.')
            ->assertDontSee('<script>alert(1)</script>', false);
        Mail::assertNothingSent();
    }

    public function test_smtp_error_keeps_the_draft_and_hides_the_server_response(): void
    {
        $transport = $this->mock(TransportInterface::class);
        $transport->shouldReceive('send')->once()->andThrow(new TransportException('authentication test-marker'));
        Mail::mailer('smtp')->setSymfonyTransport($transport);
        $this->post('/contacto', self::INQUIRY)->assertRedirect(route('public.home').'#formulario-proyecto')
            ->assertSessionMissing('projectSent')->assertSessionHasErrorsIn('project', ['delivery']);
        $this->get('/')->assertOk()->assertSee('No pudimos enviar tu mensaje.')
            ->assertSee(self::INQUIRY['email'])->assertSee(self::INQUIRY['message'])->assertDontSee('test-marker');
    }

    public function test_inline_failure_can_be_matched_to_a_safe_audit_code(): void
    {
        config(['audit.enabled' => true]);
        $audit = new TestHandler;
        Log::channel('audit')->pushHandler($audit);
        $transport = $this->mock(TransportInterface::class);
        $transport->shouldReceive('send')->once()->andThrow(new TransportException('Failed to authenticate private-test-marker', 535));
        Mail::mailer('smtp')->setSymfonyTransport($transport);
        $response = $this->postJson('/contacto', self::INQUIRY)
            ->assertStatus(503)->assertDontSee('private-test-marker')->assertDontSee('smtp_authentication');
        $id = $response->headers->get('X-Request-ID');
        $this->assertStringContainsString(substr($id, 0, 8), $response->json('message'));
        $record = collect($audit->getRecords())->firstWhere('message', 'project.contact.delivery_failed');
        $this->assertSame($id, $record->context['request_id']);
        $this->assertSame('smtp_authentication', $record->context['error_code']);
        $logs = json_encode($audit->getRecords(), JSON_THROW_ON_ERROR);
        foreach (['private-test-marker', self::INQUIRY['email'], 'Necesito un'] as $private) {
            $this->assertStringNotContainsString($private, $logs);
        }
    }

    public function test_inline_success_validation_and_disabled_mailer_are_audited(): void
    {
        config(['audit.enabled' => true]);
        $audit = new TestHandler;
        Log::channel('audit')->pushHandler($audit);
        $outbox = new ArrayTransport;
        Mail::mailer('smtp')->setSymfonyTransport($outbox);
        $this->postJson('/contacto', [])->assertUnprocessable()->assertJsonValidationErrors(['email', 'name', 'message']);
        $this->postJson('/contacto', self::INQUIRY)->assertOk()->assertExactJson(['sent' => true]);
        config(['mail.default' => 'log']);
        $this->postJson('/contacto', self::INQUIRY)->assertStatus(503)->assertDontSee('mailer_log');
        $this->assertCount(1, $outbox->messages());
        $this->assertTrue($audit->hasInfo('project.contact.sent'));
        $this->assertTrue($audit->hasInfo('project.contact.rejected'));
        $this->assertStringContainsString('mailer_log', json_encode($audit->getRecords(), JSON_THROW_ON_ERROR));
    }

    public function test_log_mode_does_not_store_the_message_or_report_delivery(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();
        $this->post('/contacto', self::INQUIRY)->assertSessionMissing('projectSent')
            ->assertSessionHasErrorsIn('project', ['delivery']);
        Mail::assertNothingSent();
    }

    public function test_repeated_sends_from_the_same_ip_are_limited(): void
    {
        $outbox = new ArrayTransport;
        Mail::mailer('smtp')->setSymfonyTransport($outbox);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contacto', self::INQUIRY)->assertSessionHas('projectSent', true);
        }
        $this->post('/contacto', self::INQUIRY)->assertSessionHasErrorsIn('project', ['delivery']);
        $this->assertCount(5, $outbox->messages());
    }
}
