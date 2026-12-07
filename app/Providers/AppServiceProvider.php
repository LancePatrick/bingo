<?php
namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        RateLimiter::for('bingo-state', function (Request $request) {
            return Limit::perMinute(240)->by('state:user:'.(string) $request->user()->id);
        });
        RateLimiter::for('bingo-chat-send', function (Request $request) {
            return Limit::perMinute(15)->by('chat:account:'.(string) $request->user()?->id);
        });
        RateLimiter::for('bingo-login', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));
            return Limit::perMinute(12)->by('login:'.sha1($email.'|'.$request->ip()));
        });
    }
}
