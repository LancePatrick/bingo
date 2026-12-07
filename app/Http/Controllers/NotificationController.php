<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class NotificationController
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['player', 'agent'], true), 403);

        $walletEvents = DB::table('wallet_entries as e')
            ->join('wallets as w', 'w.id', '=', 'e.wallet_id')
            ->where('w.user_id', $user->id)
            ->select('e.kind', 'e.delta_cents', 'e.reference', 'e.created_at')
            ->orderByDesc('e.id')->limit(35)->get()
            ->map(fn($e) => ['when' => (string) $e->created_at, 'kind' => (string) $e->kind,
                'detail' => (string) $e->reference, 'amount' => (int) $e->delta_cents]);

        $cashEvents = DB::table('cash_requests')->where('user_id', $user->id)
            ->select('kind', 'status', 'amount_cents', 'created_at', 'processed_at')
            ->orderByDesc('id')->limit(25)->get()
            ->map(fn($e) => ['when' => (string) ($e->processed_at ?: $e->created_at),
                'kind' => $e->kind . ' ' . $e->status, 'detail' => 'Manual cash request',
                'amount' => (int) $e->amount_cents]);

        $events = $walletEvents->concat($cashEvents)->sortByDesc('when')->take(50)->values();
        return view('notifications', compact('events'));
    }
}
