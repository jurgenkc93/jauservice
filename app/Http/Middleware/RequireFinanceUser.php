<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class RequireFinanceUser {
    public function handle(Request $request,Closure $next) {
        $owner=\App\Support\WorkspaceAccess::owner($request);
        $shared=$owner!==$request->user()->id;
        abort_unless($shared?$request->isMethod('GET'):$request->user()?->canManageFinance(),403,'El espacio compartido permite consultar las finanzas. Solo su propietario puede modificarlas.');
        return $next($request);
    }
}
