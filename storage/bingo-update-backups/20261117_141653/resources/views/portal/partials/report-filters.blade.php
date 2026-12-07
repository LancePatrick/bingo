<form class="report-filters" method="get" action="{{ url()->current() }}">
  <label>From <input type="datetime-local" name="from" value="{{ $filters['from'] ?? request('from', '') }}"></label>
  <label>To <input type="datetime-local" name="to" value="{{ $filters['to'] ?? request('to', '') }}"></label>
  @if($search ?? false)
    <label>Search account <input name="q" value="{{ $filters['q'] ?? request('q','') }}" placeholder="Name or email"></label>
  @endif
  @if($roundFilter ?? false)
    <label>Round # <input name="round" type="number" min="1" value="{{ request('round') }}" placeholder="All rounds"></label>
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
  @if(!empty($exportType ?? null))<a class="button-outline export-csv" href="{{ route('reports.export', array_merge(['type' => $exportType], request()->only('from', 'to', 'q', 'round', 'status', 'kind'))) }}">↓ Export CSV</a>@endif</div>
</form>
