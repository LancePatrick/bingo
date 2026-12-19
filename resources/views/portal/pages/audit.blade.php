<section class="panel-white">
 <div class="panel-title"><div><span class="portal-eyebrow">ADMINISTRATIVE TRAIL</span><h2>System activity log</h2></div><span class="tiny-tag">Read only</span></div>
 <p class="panel-description">Records changes to users, referral links, game configuration, manual draws, and cash decisions. Audit events cannot be edited from this page.</p>
 <form class="filter-bar" method="get">@include('portal.partials.date-range')<label class="filter-label">Action filter<input name="action" maxlength="80" value="{{ request('action') }}" placeholder="e.g. invitation_created"></label><button class="button-outline">Search events</button><a class="subtle-link" href="{{ route('portal.section','audit') }}">Clear</a></form>
 <div class="table-scroll"><table class="portal-table audit-table"><thead><tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Details</th><th>IP</th></tr></thead><tbody>
 @forelse($events as $event)
 <tr><td><strong>{{ $event->created_at }}</strong><small>Event #{{ $event->id }}</small></td><td>{{ $event->actor_name ?? 'System' }}</td><td><span class="role-tag">{{ str_replace('_',' ',strtoupper($event->action)) }}</span></td><td><details class="audit-details"><summary>View event data</summary><pre>{{ json_encode(json_decode($event->details,true),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) }}</pre></details></td><td>{{ $event->ip_address ?? '—' }}</td></tr>
 @empty
<tr><td colspan="5" class="empty-table">No audit events match this filter.</td></tr>@endforelse
 </tbody></table></div>{{ $events->links() }}
</section>
