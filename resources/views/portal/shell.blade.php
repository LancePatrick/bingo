@extends('layout')
@section('title', ucfirst(str_replace('-', ' ', $section)).' • Bingo Interactive')
@section('body-class', 'portal-page')
@section('content')
@php
    $primaryMenu = [
        ['overview', 'Overview', '◈'],
        ['agents', $isAdmin ? 'Agents' : 'My Agents', '♧'],
        ['players', 'Players', '♙'],
        ['invitations', 'Registration Links', '↗'],
        ['commissions', 'Commission Rates', '◉'],
    ];
    if ($isAdmin) {
        // One player directory; direct and agent-referred players share the same table.
        $primaryMenu[] = ['rounds', 'Game Rounds', '◷'];
    }
    if (!$isAdmin) {
        $primaryMenu = array_values(array_filter($primaryMenu, fn($item) => $item[0] !== 'players'));
        $primaryMenu[] = ['load-management', 'Load Management', '₱'];
        $primaryMenu[] = ['wallet', 'My Wallet', '▣'];
    }
    if ($isAdmin) $primaryMenu = array_merge($primaryMenu, [
        ['accounts', 'Create Accounts', '⊕'],
        ['manual-loads', 'Deposit / Withdraw', '₱'],
        ['settings', 'Game Settings', '⚙'],
    ]);
    $reportMenu = [
        ['bet-reports', 'Bet Reports', '▥'],
        ['commission-reports', $isAdmin ? 'Agent Commissions' : 'My Commission Reports', '◉'],
        ['wallet-reports', 'Wallet Transactions', '▤'],
        ['cash-reports', 'Deposit / Withdraw Report', '₱'],
        ['agent-reports', 'Agent Reports', '♧'],
        ['transfer-reports', 'Agent Load Reports', '⇄'],
    ];
    if ($isAdmin) {
        array_unshift($reportMenu, ['company-earnings', 'Company Earnings', '▣']);
        array_unshift($reportMenu, ['reports', 'Financial Summary', '▦']);
    }
    $auditMenu = $isAdmin ? [['audit', 'Activity Log', '☷'],['chat-moderation','Chat Moderation','♧']] : [];
    $titles = [
        'overview' => $isAdmin ? 'Operations overview' : 'Agent dashboard',
        'accounts' => 'Account management',
        'agents' => $isAdmin ? 'Agent management' : 'My downline agents',
        'players' => $isAdmin ? 'Player management' : 'My referred players',
        'direct-players' => 'Direct players',
        'agent-players' => 'Agent players & uplines',
        'invitations' => 'My permanent referral code',
        'commissions' => 'Commission rate management',
        'wallet' => 'My wallet',
        'rounds' => 'Bingo rounds & draws',
        'manual-loads' => 'Manual deposits & withdrawals',
        'settings' => 'Game configuration',
        'reports' => 'Financial summary',
        'bet-reports' => 'Bingo bet reports',
        'company-earnings' => 'Company earnings',
        'commission-reports' => $isAdmin ? 'Agent commission reports' : 'My commission reports',
        'wallet-reports' => 'Wallet ledger report',
        'cash-reports' => 'Deposit & withdrawal report',
        'agent-reports' => 'Agent performance report',
        'agent-loads' => 'Load Management',
        'load-management' => 'Load Management',
        'transfer-reports' => 'Agent load transfer report',
        'audit' => 'Activity & audit log',
        'chat-moderation' => 'Player chat moderation',
    ];
    $subtitles = [
        'overview' => 'Accounts, company performance and settlements in one place.',
        'accounts' => 'Create company admin, L1 agent, and direct player accounts.',
        'agents' => 'Accounts, sponsors, three-level hierarchy and agent status.',
        'players' => 'Search player accounts, balances and referral ownership.',
        'direct-players' => 'Registered without an agent · accounts, balances and status.',
        'agent-players' => 'Players under agents, with their full L1–L3 sponsor chain.',
        'invitations' => 'Your permanent referral code and registration links—no repeated generation.',
        'commissions' => 'Set the share of the parent commission pool for each eligible agent.',
        'rounds' => 'Server-authorized draw history and disclosed game modes.',
        'manual-loads' => 'Approve or reject manually verified wallet deposits and withdrawals.',
        'settings' => 'Future-round timers, winning patterns and payout settings.',
        'reports' => 'Check round stake, payout and commission totals.',
        'bet-reports' => 'Card and side-bet history with date/time filters and CSV.',
        'company-earnings' => 'Company game earnings, reserves and payouts by settled round.',
        'commission-reports' => 'Separate agent commissions by Level 1–3 with actual rates.',
        'wallet-reports' => 'Wallet credits, debits, references and account filters.',
        'cash-reports' => 'Manual cash-in and cash-out requests, status and dates.',
        'agent-reports' => 'Downlines, referrals, betting turnover, loads and commissions.',
        'agent-loads' => 'Transfer funds to your direct players and agents.',
        'load-management' => 'Load direct players and next-level agents, view your network and transfer ledger.',
        'transfer-reports' => 'Agent-to-agent and agent-to-player funding history with CSV export.',
        'audit' => 'Review account and financial changes with timestamps.',
        'chat-moderation' => 'Moderate real-player conversations and temporarily pause posting.',
    ];
@endphp
<div class="portal-shell portal-v3">
    <aside class="portal-sidebar" id="portal-sidebar">
        <a class="portal-logo" href="/dashboard"><span>✦</span><b>BINGO <small>INTERACTIVE</small></b></a>
        <div class="portal-label">WORKSPACE</div>
        <nav aria-label="Workspace navigation">
            @foreach($primaryMenu as [$key, $name, $symbol])
                <a href="{{ $key === 'wallet' ? url('/wallet') : route('portal.section', $key) }}" class="{{ $section === $key ? 'active' : '' }}" @if($section === $key) aria-current="page" @endif>
                    <span class="portal-menu-icon" aria-hidden="true">{{ $symbol }}</span><span>{{ $name }}</span>
                </a>
            @endforeach
            @if(!$isAdmin)
                <a href="{{ route('agent.commission.wallet') }}"><span class="portal-menu-icon" aria-hidden="true">â‚±</span><span>Commission Wallet</span></a>
            @endif
        </nav>
        <div class="portal-label portal-nav-label">REPORTS</div>
        <nav aria-label="Report navigation">
            @foreach($reportMenu as [$key, $name, $symbol])
                <a href="{{ route('portal.section', $key) }}" class="{{ $section === $key ? 'active' : '' }}" @if($section === $key) aria-current="page" @endif>
                    <span class="portal-menu-icon" aria-hidden="true">{{ $symbol }}</span><span>{{ $name }}</span>
                </a>
            @endforeach
        </nav>
        @if($isAdmin)
            <div class="portal-label portal-nav-label">SECURITY</div>
            <nav aria-label="Security navigation">
                @foreach($auditMenu as [$key, $name, $symbol])
                    <a href="{{ route('portal.section', $key) }}" class="{{ $section === $key ? 'active' : '' }}" @if($section === $key) aria-current="page" @endif>
                        <span class="portal-menu-icon" aria-hidden="true">{{ $symbol }}</span><span>{{ $name }}</span>
                    </a>
                @endforeach
            </nav>
        @endif
        <div class="side-account">
            <div class="avatar">{{ strtoupper(mb_substr($actor->name, 0, 1)) }}</div>
            <div><strong>{{ $actor->name }}</strong><span>{{ strtoupper($actor->role) }}{{ $actor->role === 'agent' ? ' · LEVEL '.$actor->agent_level : '' }}</span></div>
        </div>
    </aside>
    <button type="button" class="portal-backdrop" id="portal-backdrop" aria-label="Close navigation" hidden></button>
    <main class="portal-main">
        <header class="portal-topbar">
            <div class="topbar-heading"><button class="mobile-menu-toggle" id="portal-menu-toggle" type="button" aria-label="Toggle navigation" aria-controls="portal-sidebar" aria-expanded="false">☰</button><span>Workspace / <b>{{ $titles[$section] }}</b></span></div>
            <div class="topbar-actions"><span class="local-pill">OPERATIONS</span>@if($isAdmin)<a href="{{ route('portal.section','reports') }}" class="top-wallet">Company / Financials</a>@else<a href="/wallet" class="top-wallet">₱{{ number_format($ownWallet / 100, 2) }}</a>@endif
@if($isAdmin)
    <a class="button-ghost" href="{{ route('account.profile') }}">My Account</a>
@endif
<form action="/logout" method="post">@csrf<button class="button-ghost">Sign Out</button></form></div>
        </header>
        <div class="portal-content">
            <div class="portal-greeting portal-heading-v3">
                <div><div class="portal-eyebrow">{{ now()->format('l, F j, Y') }}</div><h1>{{ $titles[$section] }}</h1><p>{{ $subtitles[$section] }}</p></div>
                @if($isAdmin)<div class="heading-actions"><a href="{{ route('game.stage') }}" class="button-outline">View Game ↗</a></div>@endif
            </div>
            @if(session('success'))<div class="notice success" role="status">{{ session('success') }}</div>@endif
            @if(session('invite_link'))<div class="notice success" role="status"><strong>New registration link</strong><div class="copy-line"><input id="created-invite-link" readonly value="{{ session('invite_link') }}" aria-label="Generated invitation URL"><button type="button" class="button-outline" data-copy-target="created-invite-link">Copy link</button></div></div>@endif
            @if($errors->any())<div class="notice error" role="alert"><strong>Please review:</strong> {{ $errors->first() }}</div>@endif
            @include('portal.pages.'.($isAdmin && $section === 'players' ? 'player-directory' : $section))
            <div class="portal-footer">Bingo Interactive · Single-repository operations · All financial actions logged</div>
        </div>
    </main>
</div>
<script src="{{ asset('assets/portal.js') }}" defer></script>
@endsection
