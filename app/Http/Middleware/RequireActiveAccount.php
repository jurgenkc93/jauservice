<?php
namespace App\Http\Middleware;
use App\Support\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class RequireActiveAccount {
    public function handle(Request $request,Closure $next) {
        $user=$request->user();
        if($user && ($user->trashed() || $user->is_blocked || (int)$request->session()->get('auth_version',1)!==(int)($user->auth_version??1))){
            Audit::write('auth.session.revoked',['actor_id'=>$user->id]);
            Auth::logout();$request->session()->invalidate();$request->session()->regenerateToken();
            if($request->expectsJson())return response()->json(['message'=>'Tu sesión terminó. Inicia sesión nuevamente.'],401)->header('Cache-Control','private, no-store');
            return redirect()->route('public.home')->header('Cache-Control','private, no-store');
        }
        $response=$next($request);
        if($request->user() || $request->is('api/*'))$response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
}
