@php
    $dateQuery = request()->only('q','round','status','kind','role','level','agent_id','agent','source','bet_source','action','player_q','agent_q');
    $todayDate = now('Asia/Manila')->format('Y-m-d');
    $yesterdayDate = now('Asia/Manila')->subDay()->format('Y-m-d');
    $defaultDay = !request()->query->has('from') && !request()->query->has('to') && \App\Services\ReportingService::defaultsToToday(request()) ? $todayDate : '';
    $fromDate = substr((string) ($filters['from'] ?? request('from', $defaultDay)), 0, 10);
    $toDate = substr((string) ($filters['to'] ?? request('to', $defaultDay)), 0, 10);
@endphp
<div class="report-filter-actions" style="flex-wrap:wrap;display:flex;gap:8px">
    <a class="{{ !$fromDate && !$toDate ? 'button-primary' : 'button-outline' }}" href="{{ url()->current().'?'.http_build_query(array_merge($dateQuery,['from'=>'','to'=>''])) }}">Total / All Time</a>
    <a class="{{ $fromDate === $todayDate && $toDate === $todayDate ? 'button-primary' : 'button-outline' }}" href="{{ url()->current().'?'.http_build_query(array_merge($dateQuery,['from'=>$todayDate,'to'=>$todayDate])) }}">Today</a>
    <a class="{{ $fromDate === $yesterdayDate && $toDate === $yesterdayDate ? 'button-primary' : 'button-outline' }}" href="{{ url()->current().'?'.http_build_query(array_merge($dateQuery,['from'=>$yesterdayDate,'to'=>$yesterdayDate])) }}">Yesterday</a>
</div>
<label>From date <input type="date" name="from" value="{{ $fromDate }}"></label>
<label>To date <input type="date" name="to" value="{{ $toDate }}"></label>
