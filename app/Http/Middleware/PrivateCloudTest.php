<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Legacy class name retained so existing routes do not need to change.
 * It now validates the permanent public production profile only when requested.
 */
final class PrivateCloudTest
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('bingo.public_game_requested')) {
            abort_unless(
                config('bingo.public_game_mode') === true,
                503,
                'Public Bingo configuration is invalid.'
            );
        }

        return $next($request);
    }
}
