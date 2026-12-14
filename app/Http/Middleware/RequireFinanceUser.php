<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class RequireFinanceUser {
    public function handle(Request $request,Closure $next) {
        abort_unless($request->user()?->canManageFinance(),403,'Esta sección requiere acceso de confianza o administración.');
        return $next($request);
    }
}
