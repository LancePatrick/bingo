<div class="portal-columns">
    <section class="panel-white">
        <div class="panel-title">
            <div>
                <span class="portal-eyebrow">PERMANENT CODE</span>
                <h2>{{ $isAdmin ? 'Company agent registration' : 'My unique referral code' }}</h2>
            </div>
            <span class="tiny-tag">One code · Reusable</span>
        </div>
        <p class="panel-description">
            @if($isAdmin)
                The company owner can register unlimited Level 1 agents through this permanent link.
                Each new agent gets their own unique referral code.
            @else
                Your referral code does not expire and is never regenerated. Every registration through it
                is assigned directly to your account. This code is the same for player and downline-agent registration.
            @endif
        </p>
        <div class="form-vertical">
            <label>Referral code
                <div class="copy-line">
                    <input id="permanent-referral-code" type="text" value="{{ $referralCode }}" readonly aria-label="Permanent referral code">
                    <button type="button" class="button-outline" data-copy-target="permanent-referral-code">Copy code</button>
                </div>
            </label>
            @if($isAdmin)
                <label>Unlimited Level 1 agent registration link
                    <div class="copy-line">
                        <input id="admin-agent-link" type="text" value="{{ $agentReferralLink }}" readonly aria-label="Level 1 registration link">
                        <button type="button" class="button-primary" data-copy-target="admin-agent-link">Copy link</button>
                    </div>
                </label>
            @else
                <label>Player registration link
                    <div class="copy-line">
                        <input id="player-referral-link" type="text" value="{{ $playerReferralLink }}" readonly aria-label="Player referral registration link">
                        <button type="button" class="button-primary" data-copy-target="player-referral-link">Copy player link</button>
                    </div>
                </label>
                @if($agentReferralLink)
                    <label>Level {{ $agentReferralLevel }} downline-agent registration link
                        <div class="copy-line">
                            <input id="downline-agent-link" type="text" value="{{ $agentReferralLink }}" readonly aria-label="Downline agent registration link">
                            <button type="button" class="button-outline" data-copy-target="downline-agent-link">Copy downline link</button>
                        </div>
                    </label>
                    <p class="small-help">The player and downline links share the same referral code. They create different account types. Agent hierarchy stops at Level 3.</p>
                @else
                    <p class="small-help">Level 3 agents can register players but cannot create further agent levels.</p>
                @endif
            @endif
        </div>
    </section>
    <section class="panel-white">
        <div class="panel-title"><div><span class="portal-eyebrow">REFERRAL OWNERSHIP</span><h2>How accounts are assigned</h2></div></div>
        <dl class="detail-list">
            <div><dt>Your role</dt><dd>{{ strtoupper($actor->role) }}{{ $isAdmin ? ' / COMPANY' : ' · LEVEL '.$actor->agent_level }}</dd></div>
            <div><dt>Direct registrations</dt><dd>{{ number_format($registrationCount) }}</dd></div>
            <div><dt>New code on each registration?</dt><dd>No — same permanent code</dd></div>
            <div><dt>Agent levels</dt><dd>1 / 2 / 3 maximum</dd></div>
        </dl>
        <p class="panel-description">Keep the code private to your intended recruits. The registered sponsor is determined on the server and cannot be changed from the registration form.</p>
        <div class="quick-links">
            <a href="{{ route('portal.section', 'agents') }}">View agent hierarchy</a>
            <a href="{{ route('portal.section', 'players') }}">View registered players</a>
            <a href="{{ route('portal.section', 'commissions') }}">Manage commission rates</a>
        </div>
    </section>
</div>
