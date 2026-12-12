<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PrivateCloudTest
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('bingo.cloud_test_requested')) {
            return $next($request);
        }

        abort_unless(
            config('bingo.cloud_test_mode') === true,
            503,
            'Private test configuration is invalid.'
        );

        abort_unless(
            in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && in_array($request->getHost(), ['localhost', '127.0.0.1'], true),
            403
        );

        abort_if(
            $request->is('payment-gateway', 'admin/cash-request')
            || ($request->is('wallet/request') && !$request->isMethod('GET')),
            403,
            'External payment and cash request processing are not available in this test environment.'
        );

        $response = $next($request);

        if (
            str_contains(
                strtolower((string) $response->headers->get('Content-Type')),
                'text/html'
            )
            && $response->getContent() !== false
            && $response->isSuccessful()
        ) {
            $html = $response->getContent();

            if (!str_contains($html, 'id="game-app"')) {
                $banner = '<div role="status" style="color:inherit;text-align:center;font:400 11px/1.4 system-ui,sans-serif;padding:3px">Test credits only &middot; No real deposits or withdrawals</div>';

                $html = preg_replace_callback(
                    '/<\/body\s*>/i',
                    static fn($m) => $banner . $m[0],
                    $html,
                    1
                );
            }

            if (is_string($html)) {
                $response->setContent($html);
                $response->headers->remove('Content-Length');
                $response->headers->set('Cache-Control', 'private, no-store');
            }
        }

        return $response;
    }
}