<?php

namespace App\Http\Middleware;

use App\Support\Audit;
use Closure;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuditRequest
{
    public function handle(Request $request,Closure $next): Response
    {
        $started = hrtime(true);
        $request->attributes->set('request_id',(string)Str::uuid());
        $exception = null;
        try { $response = $next($request); }
        catch (\Throwable $e) {
            $exception = $e::class;
            $handler = app(ExceptionHandler::class);
            $handler->report($e);
            $response = $handler->render($request,$e);
        }
        $response->headers->set('X-Request-ID',$request->attributes->get('request_id'));
        $route = $request->route();
        $action = $route?->getActionName() ?? 'unmatched';
        $event = $action === 'Closure' ? 'page.view' : (str_contains($action,'@') ? 'flow.'.class_basename(str_replace('@','.', $action)) : 'http.request');
        $status = $response->getStatusCode();
        $context = ['route'=>$route?->uri() ?? 'unmatched','method'=>$request->method(),'status'=>$status,
            'duration_ms'=>round((hrtime(true)-$started)/1000000,2),
            'outcome'=>$status >= 500 ? 'failed' : ($status >= 400 ? 'rejected' : ($status >= 300 ? 'redirected':'completed'))];
        if ($exception) $context['exception_type'] = $exception;
        elseif (isset($response->exception) && $response->exception instanceof \Throwable) $context['exception_type']=$response->exception::class;
        if ($status >= 400) $context['error_code'] = [401=>'unauthenticated',403=>'forbidden',404=>'not_found',409=>'conflict',
            410=>'expired',413=>'payload_too_large',419=>'csrf_rejected',422=>'validation_failed',429=>'rate_limited'][$status] ?? ($status >= 500 ? 'server_error':'request_rejected');
        if ($route?->uri() !== 'api/telemetry' || $status >= 400) {
            if ($response instanceof \Illuminate\Http\JsonResponse && $status < 400) {
                $body = $response->getData(true);
                if (is_array($body)) {
                    foreach (['revision','emailSent'] as $key) if (isset($body[$key]) && is_scalar($body[$key])) $context[$key === 'emailSent' ? 'email_sent' : $key] = $body[$key];
                    if (isset($body['pending']) && is_array($body['pending'])) $context['pending_count'] = count($body['pending']);
                    foreach (['imported','skipped'] as $key) if (isset($body[$key]) && is_numeric($body[$key])) $context[$key === 'imported' ? 'count' : 'skipped'] = (int)$body[$key];
                }
            }
            // Tokens, sale UUIDs and arbitrary URL/query parameters are never copied to the log.
            foreach (['tree','person','asset','business'] as $key) {
                $value = $route?->parameter($key);
                if (is_numeric($value)) $context[$key.'_id'] = (int)$value;
            }
            if (is_numeric($route?->parameter('id'))) $context['tree_id'] = (int)$route->parameter('id');
            if (is_numeric($route?->parameter('user'))) $context['target_user_id'] = (int)$route->parameter('user');
            Audit::write($event,$context,$status >= 500 ? 'error' : ($status >= 400 || ($context['pending_count'] ?? 0) ? 'warning' : 'info'));
        }
        return $response;
    }
}
