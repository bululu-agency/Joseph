<script>
  import { money } from '../../lib/format.js';
  let { metrics } = $props();
</script>

<div class="card-surface metrics-strip">
  <div class="metric"><span class="eyebrow">Open value</span><span class="metric__value">{money(metrics.open_value, metrics.currency)}</span></div>
  <div class="metric"><span class="eyebrow">Weighted</span><span class="metric__value">{money(metrics.weighted_value, metrics.currency)}</span></div>
  <div class="metric"><span class="eyebrow">Won (30d)</span><span class="metric__value">{money(metrics.won_value_30d, metrics.currency)}</span></div>
  <div class="metric"><span class="eyebrow">Win rate (30d)</span><span class="metric__value">{metrics.win_rate_30d !== null ? Math.round(metrics.win_rate_30d * 100) + '%' : '—'}</span></div>
  <div class="metric"><span class="eyebrow">Overdue follow-ups</span><span class="metric__value" class:metric__value--alert={metrics.overdue_next_actions > 0}>{metrics.overdue_next_actions}</span></div>
</div>

<style>
  .metrics-strip { display: flex; gap: 28px; padding: 16px 20px; flex-wrap: wrap; }
  .metric { display: flex; flex-direction: column; gap: 4px; }
  .metric__value { font-size: 20px; font-weight: 600; letter-spacing: -0.01em; }
  .metric__value--alert { color: var(--danger); }
</style>
