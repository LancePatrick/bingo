<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Read-only activity feed for generic load notifications across logged-in roles. */
final class LoadActivityNoticeController
{
    public function index(Request $request)
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'agent', 'player'], true), 403);

        $input = $request->validate([
            'since' => ['sometimes', 'integer', 'min:0', 'max:2147483647'],
        ]);

        $query = DB::table('audit_events')->where(function ($query) {
            $query->whereIn('action', [
                'company_manual_credit',
                'agent_player_loaded',
                'agent_downline_loaded',
            ])->orWhere(function ($query) {
                $query->whereIn('action', [
                    'cash_request_submitted',
                    'cash_request_approved',
                ])->where('details', 'like', '%"kind":"load"%');
            });
        });

        // First visit establishes a baseline; it never announces old account activity.
        if (!array_key_exists('since', $input)) {
            return response()->json([
                'cursor' => (int) ((clone $query)->max('id') ?? 0),
                'events' => [],
            ])->header('Cache-Control', 'private, no-store');
        }

        $since = (int) $input['since'];
        $rows = (clone $query)->where('id', '>', $since)
            ->orderByDesc('id')->limit(20)
            ->get();

        $labels = [
            'cash_request_submitted' => 'New manual load request',
            'cash_request_approved' => 'Manual load approved',
            'company_manual_credit' => 'Company wallet load completed',
            'agent_player_loaded' => 'Agent-to-player load completed',
            'agent_downline_loaded' => 'Agent-to-agent load completed',
        ];

        $events = $rows->reverse()->values()->map(static function ($row) use ($labels) {
            return [
                'id' => (int) $row->id,
                'message' => $labels[(string) $row->action] ?? 'New load activity',
                'when' => (string) $row->created_at,
            ];
        })->all();

        // No account, amount, reference, note or payment details go to other users.
        return response()->json([
            'cursor' => max($since, (int) ($rows->max('id') ?? $since)),
            'events' => $events,
        ])->header('Cache-Control', 'private, no-store');
    }
}
