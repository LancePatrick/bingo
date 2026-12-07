<section class="bingo-pool-kpi" aria-label="Bingo shared pool balance">
  <strong>Shared Bingo Prize Pool</strong>
  @if($bingoV15PoolBalance['connected'] ?? false)
    <span>₱{{ number_format($bingoV15PoolBalance['available_cents']/100, 2) }}</span>
  @else
    <span>Balance not connected</span>
  @endif
</section>
