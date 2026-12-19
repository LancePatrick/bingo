<div class="account-dashboard-summary">
  <div class="account-summary-item"><small>COMPANY ADMINS</small><strong>{{ number_format($accountStats['admins']) }}</strong></div>
  <div class="account-summary-item"><small>DIRECT L1 AGENTS</small><strong>{{ number_format($accountStats['agents']) }}</strong></div>
  <div class="account-summary-item"><small>DIRECT PLAYERS</small><strong>{{ number_format($accountStats['players']) }}</strong></div>
</div>
<div class="account-management-layout">
  <section class="panel-white account-create-panel">
    <div class="panel-title"><div><span class="portal-eyebrow">COMPANY ACCOUNT MANAGEMENT</span><h2>Create an account</h2></div><span class="tiny-tag">Admin only</span></div>
    <p class="panel-description">Create another administrator, Level 1 agent, or company-direct player. Agents create downlines using their permanent registration links. New accounts must change their password on first login.</p>
    <form method="post" action="{{ route('admin.accounts.create') }}" class="form-vertical account-create-form">
      @csrf
      <label>Account role
        <select name="role" id="admin-account-role" required>
          <option value="agent" @selected(old('role','agent')==='agent')>Level 1 agent — company direct</option>
          <option value="player" @selected(old('role')==='player')>Direct player — no agent</option>
          <option value="admin" @selected(old('role')==='admin')>Additional administrator</option>
        </select>
      </label>
      <label>Full name<input name="name" required maxlength="100" value="{{ old('name') }}" autocomplete="off" placeholder="Account name"></label>
      <label>Email address<input type="email" name="email" required maxlength="255" value="{{ old('email') }}" autocomplete="off" placeholder="account@example.com"></label>
      <div class="form-row-double">
        <label>Temporary password<input type="password" name="password" required minlength="12" autocomplete="new-password" placeholder="12+ characters"></label>
        <label>Confirm password<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label>
      </div>
      <label id="current-password-group" class="is-hidden">Current admin password (required for creating an admin)
        <input type="password" name="current_password" id="confirm-admin-password" autocomplete="current-password">
      </label>
      <p class="small-help">Every creation is audit-logged. No initial wallet load is issued. Company admin accounts have no consumable wallet balance.</p>
      <button type="submit" class="button-primary" data-confirm="Create the selected account?">Create account</button>
    </form>
  </section>
  <section class="panel-white">
    <div class="panel-title"><div><span class="portal-eyebrow">REGISTRATION LINKS</span><h2>Invite and manage</h2></div></div>
    <p class="panel-description">The company's permanent Level 1 registration link supports unlimited agents. Agents use one reusable code for player invitations and the next permitted agent level.</p>
    <div class="account-quick-links">
      <a href="{{ route('portal.section','invitations') }}"><strong>Agent registration link</strong><span>Copy the permanent Level 1 link</span></a>
      <a href="{{ route('portal.section','agents') }}"><strong>Manage Level 1 agents</strong><span>Account list and hierarchy</span></a>
      <a href="{{ route('portal.section','direct-players') }}"><strong>Manage direct players</strong><span>Without referring agents</span></a>
      <a href="{{ route('portal.section','commissions') }}"><strong>Commission settings</strong><span>Fixed four-decimal rates</span></a>
    </div>
  </section>
</div>
<section class="panel-white">
  <div class="panel-title"><div><span class="portal-eyebrow">ACCOUNT AUDIT</span><h2>Recent accounts</h2></div></div>@include('portal.partials.report-filters')
  <div class="table-scroll"><table class="portal-table"><thead><tr><th>Name</th><th>Role</th><th>Sponsor</th><th>Created</th></tr></thead><tbody>
  @forelse($recentAccounts as $account)
  <tr><td><strong>{{ $account->name }}</strong><small>{{ $account->email }}</small></td><td>{{ strtoupper($account->role) }}{{ $account->agent_level ? ' L'.$account->agent_level : '' }}</td><td>{{ $account->parent_name ?? 'Company / direct' }}</td><td>{{ $account->created_at }}</td></tr>
  @empty <tr><td colspan="4">No accounts available.</td></tr> @endforelse
  </tbody></table></div>
</section>
