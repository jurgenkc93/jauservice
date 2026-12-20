<?php

namespace App\Http\Controllers;

use App\Mail\ProjectInquiry;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class ProjectContactController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $input = $request->only(['name', 'email', 'message']);
        $validator = validator($input, [
            'name' => ['required', 'string', 'max:100', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'string', 'max:254', 'email:rfc', 'not_regex:/[\r\n]/'],
            'message' => ['required', 'string', 'max:3000'],
        ], [
            'name.*' => 'Escribe tu nombre en una sola línea de hasta 100 caracteres.',
            'email.*' => 'Escribe un correo electrónico válido.',
            'message.*' => 'Describe tu proyecto en un máximo de 3,000 caracteres.',
        ]);

        $back = redirect(route('public.home').'#formulario-proyecto');
        $draft = array_map(fn (string $value) => mb_substr($value, 0, 3000), array_filter($input, 'is_string'));
        if ($validator->fails()) {
            return $back->withInput($draft)->withErrors($validator, 'project');
        }

        $key = 'project-contact:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $back->withInput($draft)->withErrors([
                'delivery' => 'Has enviado varias consultas. Espera un minuto antes de volver a intentarlo.',
            ], 'project');
        }
        RateLimiter::hit($key, 60);

        if (! in_array(config('mail.default'), ['log', 'array'], true)) {
            try {
                Mail::to('contacto@jauservice.com')->send(
                    new ProjectInquiry($input['name'], $input['email'], $input['message'])
                );

                return $back->with('projectSent', true);
            } catch (Throwable $exception) {
                Audit::write('project.contact.delivery_failed', ['exception_type' => $exception::class], 'warning');
            }
        }

        return $back->withInput($draft)->withErrors([
            'delivery' => 'No pudimos enviar tu mensaje. Inténtalo de nuevo o escríbenos por WhatsApp.',
        ], 'project');
    }
}
