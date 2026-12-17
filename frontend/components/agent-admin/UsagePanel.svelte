<script>
  import { api } from '../../lib/api.js';
  import { t } from '../../lib/i18n.js';

  let days = $state(30);
  let data = $state(null);
  let loading = $state(false);

  async function load() {
    loading = true;
    try {
      data = await api.get(`/api/admin/agent/usage?days=${days}`);
    } finally {
      loading = false;
    }
  }
  $effect(() => {
    days;
    load();
  });

  const fmt = (n) => new Intl.NumberFormat().format(Number(n ?? 0));
  const max = $derived(Math.max(1, ...(data?.byDay ?? []).map((d) => Number(d.tokens))));
</script>

<div class="bar">
  <select class="input" bind:value={days} aria-label={t('js.agent_admin.period')}>
    <option value={7}>{t('js.agent_admin.last_7')}</option>
    <option value={30}>{t('js.agent_admin.last_30')}</option>
    <option value={90}>{t('js.agent_admin.last_90')}</option>
  </select>
  {#if loading}<span class="muted">{t('js.agent_admin.loading')}</span>{/if}
</div>

{#if data}
  <div class="kpis">
    <div><b>{fmt(data.totals.tokens)}</b><span>{t('js.agent_admin.tokens')}</span></div>
    <div><b>{fmt(data.totals.requests)}</b><span>{t('js.agent_admin.requests')}</span></div>
    <div><b>{fmt(data.totals.errors)}</b><span>{t('js.agent_admin.errors')}</span></div>
  </div>

  {#if data.byDay.length}
    <div class="chart" role="img" aria-label={t('js.agent_admin.tokens_per_day')}>
      {#each data.byDay as d}
        <div class="col" title="{d.label}: {fmt(d.tokens)}"><i style:height="{Math.max(2, (Number(d.tokens) / max) * 100)}%"></i></div>
      {/each}
    </div>
  {:else}
    <p class="muted">{t('js.agent_admin.no_usage')}</p>
  {/if}

  <div class="tables">
    {#each [['byUser', t('js.agent_admin.by_user')], ['byProject', t('js.agent_admin.by_project')], ['byModel', t('js.agent_admin.by_model')]] as [key, title]}
      <div class="table-card">
        <table class="simple">
          <thead><tr><th>{title}</th><th class="num">{t('js.agent_admin.requests')}</th><th class="num">{t('js.agent_admin.tokens')}</th></tr></thead>
          <tbody>
            {#each data[key] as r}<tr><td>{r.label ?? '—'}</td><td class="num">{fmt(r.requests)}</td><td class="num">{fmt(r.tokens)}</td></tr>{/each}
          </tbody>
        </table>
      </div>
    {/each}
  </div>
{/if}

<style>
  .bar { display: flex; gap: 12px; align-items: center; margin-bottom: 16px; }
  .bar .input { width: auto; }
  .kpis { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 16px; }
  .kpis div { border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 12px; display: grid; }
  .kpis b { font-size: 22px; }
  .kpis span { font-size: 12px; color: var(--text-muted); }
  .chart { display: flex; align-items: flex-end; gap: 3px; height: 110px; margin-bottom: 20px; border-bottom: 1px solid var(--border); }
  .col { flex: 1; height: 100%; display: flex; align-items: flex-end; }
  .col i { display: block; width: 100%; background: var(--accent); border-radius: 3px 3px 0 0; }
  .tables { display: grid; gap: 16px; }
  .num { text-align: right; }
  .muted { color: var(--text-muted); font-size: 13px; }
</style>
