<script>
  import { money } from '../../lib/format.js';
  let { metrics } = $props();
</script>

<div class="metrics-strip">
  <div class="metric"><span class="metric__label">Open value</span><span class="metric__value">{money(metrics.open_value, metrics.currency)}</span></div>
  <div class="metric"><span class="metric__label">Weighted</span><span class="metric__value">{money(metrics.weighted_value, metrics.currency)}</span></div>
  <div class="metric"><span class="metric__label">Won (30d)</span><span class="metric__value">{money(metrics.won_value_30d, metrics.currency)}</span></div>
  <div class="metric"><span class="metric__label">Win rate (30d)</span><span class="metric__value">{metrics.win_rate_30d !== null ? Math.round(metrics.win_rate_30d * 100) + '%' : '—'}</span></div>
  <div class="metric"><span class="metric__label">Overdue follow-ups</span><span class="metric__value">{metrics.overdue_next_actions}</span></div>
</div>

<style>
  .metrics-strip { display: flex; gap: 20px; padding: 12px 0; margin-bottom: 12px; flex-wrap: wrap; }
  .metric { display: flex; flex-direction: column; }
  .metric__label { font-size: 11px; color: var(--color-muted, #64748b); text-transform: uppercase; }
  .metric__value { font-size: 18px; font-weight: 700; }
</style>
