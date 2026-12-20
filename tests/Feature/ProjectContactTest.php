<?php

namespace Tests\Feature;

use App\Mail\ProjectInquiry;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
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
                'transport' => 'smtp', 'host' => 'smtp.example.test', 'port' => 587,
            ],
        ]);
    }

    public function test_guest_can_send_a_project_to_only_the_corporate_inbox(): void
    {
        Mail::fake();
        $this->post('/contacto', self::INQUIRY + ['to' => 'someone@example.test', 'bcc' => 'extra@example.test'])
            ->assertRedirect(route('public.home').'#formulario-proyecto')->assertSessionHas('projectSent', true);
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
        $this->get('/')->assertOk()->assertSee('¡Mensaje enviado!')->assertDontSee(self::INQUIRY['email']);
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
        $this->assertNull($mail->getHtmlBody());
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
        Mail::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contacto', self::INQUIRY)->assertSessionHas('projectSent', true);
        }
        $this->post('/contacto', self::INQUIRY)->assertSessionHasErrorsIn('project', ['delivery']);
        Mail::assertSentCount(5);
    }
}
