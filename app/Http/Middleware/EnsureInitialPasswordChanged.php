<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class EnsureInitialPasswordChanged {
    public function handle(Request $request,Closure $next):mixed {
        if($request->user()?->must_change_password && !$request->is('change-password') && !$request->is('logout') && !$request->is('/')){
            return $request->expectsJson()?response()->json(['message'=>'Change your initial password first'],403):redirect('/');
        }
        return $next($request);
    }
}
