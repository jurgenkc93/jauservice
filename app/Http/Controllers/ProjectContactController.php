<?php

namespace App\Http\Controllers;

use App\Mail\ProjectInquiry;
use App\Support\Audit;
use App\Support\MailDiagnostics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class ProjectContactController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless(config('catalog.project_form_enabled'), 404);

        $input = $request->only(['name', 'email', 'message']);
        $validator = validator($input, [
            'name' => ['required', 'string', 'max:100', 'not_regex:/[[:cntrl:]\p{Zl}\p{Zp}]/u'],
            'email' => ['required', 'string', 'max:254', 'email:rfc', 'not_regex:/[[:cntrl:]\p{Zl}\p{Zp}]/u'],
            'message' => ['required', 'string', 'max:3000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/'],
        ], [
            'name.*' => 'Escribe tu nombre en una sola línea de hasta 100 caracteres.',
            'email.*' => 'Escribe un correo electrónico válido.',
            'message.*' => 'Describe tu proyecto en un máximo de 3,000 caracteres.',
        ]);

        $back = redirect(route('public.home').'#formulario-proyecto');
        $draft = array_map(fn (string $value) => mb_substr($value, 0, 3000), array_filter($input, 'is_string'));
        if ($validator->fails()) {
            Audit::write('project.contact.rejected', ['error_code' => 'validation_failed']);
            if ($request->expectsJson()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            return $back->withInput($draft)->withErrors($validator, 'project');
        }

        $key = 'project-contact:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            Audit::write('project.contact.rejected', ['error_code' => 'rate_limited'], 'warning');
            $message = 'Has enviado varias consultas. Espera un minuto antes de volver a intentarlo.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 429)
                : $back->withInput($draft)->withErrors(['delivery' => $message], 'project');
        }
        RateLimiter::hit($key, 60);

        $reason = MailDiagnostics::configurationError();
        if ($reason === null) {
            try {
                $sent = Mail::to('contacto@jauservice.com')->send(
                    new ProjectInquiry($input['name'], $input['email'], $input['message'])
                );
                if (! $sent) {
                    $reason = 'mail_cancelled';
                }
            } catch (Throwable $exception) {
                $reason = MailDiagnostics::failure($exception);
            }
        }

        if ($reason === null) {
            Audit::write('project.contact.sent', ['email_sent' => true]);

            return $request->expectsJson()
                ? response()->json(['sent' => true])
                : $back->with('projectSent', true);
        }

        Audit::write('project.contact.delivery_failed', [
            'email_sent' => false,
            'error_code' => $reason,
            'exception_type' => isset($exception) ? $exception::class : null,
        ], 'warning');
        $reference = substr((string) $request->attributes->get('request_id'), 0, 8);
        $message = "No pudimos enviar tu mensaje. Inténtalo de nuevo o escríbenos por WhatsApp. Referencia: $reference";

        return $request->expectsJson()
            ? response()->json(['message' => $message], 503)
            : $back->withInput($draft)->withErrors(['delivery' => $message], 'project');
    }
}
