<div class="stats-strip">
    <div>
        <span>Approved deposits</span>
        <strong>₱{{ number_format($approvedDeposits / 100,4) }}</strong>
    </div>
    <div>
        <span>Approved withdrawals</span>
        <strong>₱{{ number_format($approvedWithdrawals / 100,4) }}</strong>
    </div>
    <div>
        <span>Pending deposits (selected period)</span>
        <strong>₱{{ number_format($pendingDeposits / 100,4) }}</strong>
    </div>
    <div>
        <span>Pending withdrawals (selected period)</span>
        <strong>₱{{ number_format($pendingWithdrawals / 100,4) }}</strong>
    </div>
    <div>
        <span>Pending request amounts</span>
        <strong>₱{{ number_format($pendingTotal / 100,4) }}</strong>
    </div>
    <div>
        <span>Processing</span>
        <strong>Manual only</strong>
    </div>
</div>

<section class="panel-white">
    <div class="panel-title">
        <div>
            <span class="portal-eyebrow">MANUAL DEPOSIT &amp; WITHDRAWAL</span>
            <h2>Cash request reporting</h2>
        </div>
        @if($isAdmin)
            <a class="button-outline" href="{{ route('portal.section', 'manual-loads') }}">Approval queue</a>
        @else
            <a class="button-outline" href="{{ url('/wallet') }}">Request deposit / withdrawal</a>
        @endif
    </div>

    @include('portal.partials.report-filters', [
        'search' => $isAdmin,
        'roleFilter' => $isAdmin,
        'kindChoices' => ['load' => 'Deposit', 'withdrawal' => 'Withdrawal'],
        'statusChoices' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'],
        'exportType' => 'cash',
    ])

    <div class="table-scroll">
        <table class="portal-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Account</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Status</th>
                    <th>Requested</th>
                    <th>Processed</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $row)
                    <tr>
                        <td><small>{{ $row->request_uuid }}</small></td>
                        <td>
                            <b>{{ $row->account_name }}</b>
                            <small>{{ $row->account_email }}</small>
                        </td>
                        <td>{{ $row->kind === 'load' ? 'Deposit' : 'Withdrawal' }}</td>
                        <td>₱{{ number_format($row->amount_cents / 100,4) }}</td>
                        <td>
                            {{ strtoupper($row->channel) }}
                            <small>{{ $row->external_reference ?: '—' }}</small>
                        </td>
                        <td>
                            <span class="state-tag {{ $row->status }}">{{ strtoupper($row->status) }}</span>
                            <small>{{ $row->admin_note ?: '—' }}</small>
                        </td>
                        <td>{{ $row->created_at }}</td>
                        <td>{{ $row->processed_at ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-table">No cash requests match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $items->links() }}
</section>
