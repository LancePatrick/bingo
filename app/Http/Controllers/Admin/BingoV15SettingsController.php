<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Services\BingoV15\GameSettingsRepository;
use App\Services\BingoV15\PoolDashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use InvalidArgumentException;

final class BingoV15SettingsController
{
    private function authorizeAdmin(Request $request): void
    {
        $user = $request->user();
        abort_if($user === null || strtolower((string) ($user->role ?? '')) !== 'admin', 403);
    }

    public function index(Request $request, GameSettingsRepository $repository, PoolDashboardService $pool): View
    {
        $this->authorizeAdmin($request);
        $record = $repository->current();
        $history = Schema::hasTable('bingo_v15_settings_history')
            ? DB::table('bingo_v15_settings_history')->orderByDesc('version')->limit(15)->get()
            : collect();
        return view('admin.bingo-v15-settings', [
            'record' => $record,
            'rules' => $record['settings'],
            'balance' => $pool->balance(),
            'history' => $history,
            'ready' => Schema::hasTable('bingo_v15_settings') && Schema::hasTable('bingo_v15_settings_history'),
        ]);
    }

    public function update(Request $request, GameSettingsRepository $repository): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $request->validate([
            'prizes' => ['required', 'array'],
            'prizes.*' => ['required', 'string', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'pattern_max_winners' => ['required', 'array'],
            'pattern_max_winners.*' => ['required', 'integer', 'between:1,20'],
            'star_max_percent' => ['required', 'integer', 'between:0,100'],
            'allocation' => ['required', 'array'],
            'allocation.*' => ['required', 'string', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'commission' => ['required', 'array'],
            'commission.*' => ['required', 'string', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'probability' => ['required', 'array'],
            'probability.*' => ['required', 'string', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'betting_seconds' => ['required', 'integer', 'between:30,300'],
            'draw_interval_seconds' => ['required', 'integer', 'between:1,60'],
            'checkered_last_eligible_ball' => ['required', 'integer', 'between:1,75'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $current = $repository->current()['settings'];
        foreach (['corners', 'line', 'x', 'checkered', 'plus', 'blackout'] as $pattern) {
            $input = $request->input('prizes.' . $pattern);
            if ($input === null) {
                throw new InvalidArgumentException('Missing prize: ' . $pattern);
            }
            $current['prizes_cents'][$pattern] = self::cents((string) $input);
            $current['pattern_max_winners'][$pattern] = (int) $request->input('pattern_max_winners.' . $pattern);
        }
        foreach (['rtp_budget_bp', 'company_bp', 'agent_pool_bp', 'base_pool_bp'] as $name) {
            $current['allocation'][$name] = self::basisPoints((string) $request->input('allocation.' . $name));
        }
        $current['allocation']['star_max_percent_of_rtp_budget'] = (int) $request->input('star_max_percent');
        foreach (['level1_default_bp', 'level1_max_bp', 'minimum_parent_margin_bp'] as $name) {
            $current['commission'][$name] = self::basisPoints((string) $request->input('commission.' . $name));
        }
        foreach (['initial_bp', 'increase_bp_per_funded_prize_multiple', 'maximum_bp'] as $name) {
            $current['probability'][$name] = self::basisPoints((string) $request->input('probability.' . $name));
        }
        $current['betting_seconds'] = (int) $request->input('betting_seconds');
        $current['draw_interval_seconds'] = (int) $request->input('draw_interval_seconds');
        $current['checkered_last_eligible_ball'] = (int) $request->input('checkered_last_eligible_ball');
        // PoolAllocationRetainedV1522: do not let editing prizes overwrite existing agent rate commitments.
        // Admin-direct 70/20/10 is derived at settlement; global financial fields
        // must remain compatible with funded L1 (agent-side 70/10/10/10 default).
        $highestL1=DB::table('commission_rates as r')->join('users as u','u.id','=','r.agent_id')
            ->where('u.agent_level',1)->where('u.role','agent')->where('r.enabled',true)
            ->selectRaw('MAX(COALESCE(r.rate_units,r.rate_bp * 100)) as highest_units')
            ->value('highest_units');
        $allocationRetained=false;
        if((int)$highestL1>(int)$current['allocation']['agent_pool_bp']*100) {
            // Save prize/bonus/draw changes, but preserve all FOUR previous allocation
            // percentages so no existing L1 commission can be invalidated.
            $priorAllocation=$repository->current()['settings']['allocation'];
            foreach(['rtp_budget_bp','company_bp','agent_pool_bp','base_pool_bp'] as $key) {
                $current['allocation'][$key]=$priorAllocation[$key];
            }
            $allocationRetained=true;
        }
        try {
            $snapshot = $repository->update($current, (int) $request->user()->id, (string) $request->input('reason', ''));
        } catch (\DomainException | InvalidArgumentException | \RuntimeException $e) {
            return back()->withInput()->withErrors(['settings' => $e->getMessage()]);
        }
        $response=back()->with('status', 'Settings version ' . $snapshot['version'] . ' saved for future rounds.');
        if ($allocationRetained) {
            $response->with('pool_allocation_warning', 'Game settings saved. Your financial allocation edit was not applied because an existing L1 rate needs the current agent budget. Admin-direct players automatically use the 70% RTP / 20% company / 10% pool split; do not set the shared agent allocation to 0% for that.');
        }
        return $response;
    }

    private static function cents(string $amount): int
    {
        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException('Invalid peso amount.');
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');
        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    private static function basisPoints(string $rate): int
    {
        if (!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/', $rate)) {
            throw new InvalidArgumentException('Invalid rate.');
        }
        [$whole, $fraction] = array_pad(explode('.', $rate, 2), 2, '0');
        $bp = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
        if ($bp > 10000) {
            throw new InvalidArgumentException('Percentage cannot exceed 100%.');
        }
        return $bp;
    }
}
