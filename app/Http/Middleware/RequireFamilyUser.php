<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class RequireFamilyUser {
    public function handle(Request $request,Closure $next) {
        abort_unless($request->user()?->isFamilyUser(),403,'Tu cuenta no tiene acceso activo.');
        return $next($request);
    }
}
