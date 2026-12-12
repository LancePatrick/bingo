<form class="report-filters" method="get" action="{{ url()->current() }}">
  <label>From <input type="datetime-local" name="from" value="{{ $filters['from'] ?? request('from', '') }}"></label>
  <label>To <input type="datetime-local" name="to" value="{{ $filters['to'] ?? request('to', '') }}"></label>
  @if($search ?? false)
    <label>Search account <input name="q" value="{{ $filters['q'] ?? request('q','') }}" placeholder="Name or email"></label>
  @endif
  @if($agentFilter ?? false)
    <label>Referring agent ID <input name="agent_id" type="number" min="1" value="{{ request('agent_id') }}" placeholder="All agents"></label>
  @endif
  @if($levelFilter ?? false)
    <label>Agent level <select name="level"><option value="">All levels</option>@foreach([1,2,3] as $number)<option value="{{ $number }}" @selected(request('level') == $number)>Level {{ $number }}</option>@endforeach</select></label>
  @endif
  @if($sourceFilter ?? false)
    <label>Commission source <select name="source"><option value="">All sources</option><option value="direct" @selected(request('source')==='direct')>Direct players</option><option value="downline" @selected(request('source')==='downline')>Downline agents</option><option value="legacy" @selected(request('source')==='legacy')>Legacy / unknown</option></select></label>
  @endif
  @if($roundFilter ?? false)
    <label>Round # <input name="round" type="number" min="1" value="{{ request('round') }}" placeholder="All rounds"></label>
  @endif
  @if($roleFilter ?? false)
    <label>Role <select name="role"><option value="">All accounts</option><option value="agent" @selected(request('role')==='agent')>Agent</option><option value="player" @selected(request('role')==='player')>Player</option></select></label>
  @endif
  @if(!empty($statusChoices ?? []))
    <label>Status <select name="status"><option value="">All statuses</option>
      @foreach($statusChoices as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach
    </select></label>
  @endif
  @if(!empty($kindChoices ?? []))
    <label>Type <select name="kind"><option value="">All types</option>
      @foreach($kindChoices as $key => $label)<option value="{{ $key }}" @selected(request('kind') === $key)>{{ $label }}</option>@endforeach
    </select></label>
  @endif
  <div class="report-filter-actions"><button class="button-primary" type="submit">Apply filters</button><a class="button-outline" href="{{ url()->current() }}">Reset</a>
  @if(!empty($exportType ?? null))<a class="button-outline export-csv" href="{{ route('reports.export', array_merge(['type' => $exportType], request()->only('from', 'to', 'q', 'round', 'status', 'kind', 'role', 'level', 'agent_id', 'source'))) }}">↓ Export CSV</a>@endif</div>
</form>
