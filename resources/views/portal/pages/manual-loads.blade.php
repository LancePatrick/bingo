<div class="stats-strip">
  <div><span>Pending cash requests</span><strong>{{ $pendingCount }}</strong></div>
  <div><span>Admin funding source</span><strong>Company treasury</strong></div>
  <div><span>Admin wallet</span><strong>Not applicable</strong></div>
</div>
<p class="panel-description">Company-authorized loads do not debit an administrator balance. Credits create recipient wallet liabilities, ledger entries and audit events. These loads are not revenue. Agents and players use separate recipient selectors below.</p>
<div class="portal-columns">
  @foreach(['agent' => 'Agent', 'player' => 'Player'] as $role => $label)
    <section class="panel-white">
      <div class="panel-title"><div><span class="portal-eyebrow">COMPANY TREASURY &#8594; {{ strtoupper($label) }}</span><h2>Load {{ strtolower($label) }} wallet</h2></div><span class="tiny-tag">Admin authorized</span></div>
      <label class="filter-label">Search {{ strtolower($label) }} by name or email
        <input class="load-target-search" type="search" placeholder="Start typing to find a {{ strtolower($label) }}" data-role="{{ $role }}" data-select="company-{{ $role }}-select" autocomplete="off">
      </label>
      <form method="post" action="/admin/company-credit" class="form-vertical" data-confirm="Confirm company-issued wallet credit? This creates a financial liability and cannot be silently undone.">
        @csrf
        <input type="hidden" name="recipient_role" value="{{ $role }}">
        <label>{{ $label }} account
          <select id="company-{{ $role }}-select" name="recipient_id" required>
            <option value="">Select {{ strtolower($label) }}</option>
            @foreach($creditTargets[$role] as $target)
              <option value="{{ $target->id }}" @selected(old('recipient_id') == $target->id)>{{ $target->name }} ({{ $target->email }}) &#8212; &#8369;{{ number_format(($target->balance_cents ?? 0)/100,4) }}</option>
            @endforeach
          </select>
        </label>
        <div class="form-two">
          <label>Amount (&#8369;)<input type="number" name="amount" min="1" max="1000000" step="0.01" required placeholder="1.00"></label>
          <label>Unique funding reference<input type="text" name="reference" minlength="6" maxlength="100" pattern="[A-Za-z0-9][A-Za-z0-9_.-]{5,99}" value="{{ 'LOAD-'.strtoupper((string) \Illuminate\Support\Str::random(14)) }}" required></label>
        </div>
        <label>Reason / verification note<input type="text" name="note" maxlength="255" placeholder="Manual funding reason"></label>
        <button type="submit" class="button-primary">Credit {{ $label }} Wallet</button>
      </form>
      @if($creditTargets[$role]->isEmpty())
        <p class="small-help">No active {{ strtolower($label) }} accounts match this search. Try another email or create a registration link first.</p>
      @else
        <p class="small-help">Showing up to 50 matching accounts. Search by exact email when the network is large.</p>
      @endif
    </section>
  @endforeach
</div>
<section class="panel-white">
  <div class="panel-title"><div><span class="portal-eyebrow">COMPANY FUNDING LEDGER</span><h2>Recent admin wallet credits</h2></div><a href="{{ route('portal.section','wallet-reports') }}?kind=company_manual_credit" class="button-outline">Full ledger</a></div>
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Recipient</th><th>Type</th><th>Amount</th><th>Reference</th><th>Created</th></tr></thead><tbody>
  @forelse($recentCompanyCredits as $row)
    <tr><td><b>{{ $row->account_name }}</b><small>{{ $row->account_email }}</small></td><td>{{ ucfirst($row->account_role) }}</td><td class="plus-money">&#8369;{{ number_format($row->delta_cents/100,4) }}</td><td><small>{{ $row->reference }}</small></td><td>{{ $row->created_at }}</td></tr>
  @empty
    <tr><td colspan="5" class="empty-table">No company-issued wallet credits yet.</td></tr>
  @endforelse
  </tbody></table></div>
</section>
<section class="panel-white">
  <div class="panel-title"><div><span class="portal-eyebrow">MANUAL DEPOSITS & WITHDRAWALS</span><h2>Cash request approval queue</h2></div><a href="{{ route('portal.section','cash-reports') }}" class="button-outline">Cash report</a></div>
  <p class="panel-description">Review external payment evidence before approving deposits. Withdrawals reserve player/agent funds immediately. Direct players and Level 1 agents are handled by Admin/company. Players and Level 2/3 agents with a direct upline are handled by that upline. Rejecting a withdrawal refunds the reservation automatically.</p>
  <form method="get" class="report-filters" action="{{ route('portal.section','manual-loads') }}">
    <label>From <input type="datetime-local" name="from" value="{{ request('from') }}"></label>
    <label>To <input type="datetime-local" name="to" value="{{ request('to') }}"></label>
    <label>Account <input type="search" name="q" maxlength="120" value="{{ request('q') }}" placeholder="Name or email"></label>
    <label>Account type<select name="role"><option value="">All</option><option value="agent" @selected(request('role')==='agent')>Agent</option><option value="player" @selected(request('role')==='player')>Player</option></select></label>
    <label>Request type<select name="kind"><option value="">All</option><option value="load" @selected(request('kind')==='load')>Deposit</option><option value="withdrawal" @selected(request('kind')==='withdrawal')>Withdrawal</option></select></label>
    <label>Status<select name="status"><option value="">All</option>@foreach(['pending','approved','rejected'] as $state)<option value="{{ $state }}" @selected(request('status') === $state)>{{ ucfirst($state) }}</option>@endforeach</select></label>
    <div class="report-filter-actions"><button class="button-primary">Apply filters</button><a class="button-outline" href="{{ route('portal.section','manual-loads') }}">Clear</a></div>
  </form>
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Account</th><th>Role</th><th>Type</th><th>Amount</th><th>Channel / Reference</th><th>Status</th><th>Review</th></tr></thead><tbody>
    @forelse($requests as $row)
      <tr>
        <td><strong>{{ $row->name }}</strong><small>{{ $row->email }}</small></td>
        <td>{{ strtoupper($row->account_role) }}</td>
        <td>{{ strtoupper($row->kind) }}<small>{{ $row->created_at }}</small></td>
        <td><strong>&#8369;{{ number_format($row->amount_cents/100,4) }}</strong></td>
        <td>{{ strtoupper($row->channel) }}<small>{{ $row->external_reference ?? '&#8212;' }}</small><small>{{ \Illuminate\Support\Str::limit($row->request_note,100) }}</small>@if($row->receipt_path)<a href="/admin/cash-receipts/{{ $row->id }}">Download receipt</a>@endif</td>
        <td><span class="state-tag {{ $row->status }}">{{ strtoupper($row->status) }}</span>@if($row->kind==='withdrawal' && $row->parent_agent_id)<small>Handler: {{ $row->parent_agent_name ?: 'Agent #'.$row->parent_agent_id }}</small>@else<small>Handler: Admin</small>@endif</td>
        <td>
          @php($delegatedWithdrawal = $row->kind==='withdrawal' && $row->parent_agent_id)
          @if($row->status === 'pending' && !$delegatedWithdrawal)
            <form method="post" action="/admin/cash-request" class="cash-review-form" data-confirm="Confirm this request decision after verifying the transaction externally.">
              @csrf
              <input type="hidden" name="request_id" value="{{ $row->id }}">
              <input name="admin_note" minlength="6" maxlength="1000" placeholder="GCash/payment reference or rejection reason" required>
              <div class="review-buttons"><button name="decision" value="approved" class="approve-button">Approve</button><button name="decision" value="rejected" class="reject-button">Reject</button></div>
            </form>
          @elseif($row->status === 'pending')
            <small>Pending with {{ $row->parent_agent_name ?: 'direct agent' }}.</small>
          @else
            <small>{{ $row->processor_name ? 'Processed by '.$row->processor_name : 'Processed' }}</small><small>{{ $row->admin_note ?: 'Already processed' }}</small>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="empty-table">No requests matched the filters.</td></tr>
    @endforelse
  </tbody></table></div>{{ $requests->links() }}
</section>
