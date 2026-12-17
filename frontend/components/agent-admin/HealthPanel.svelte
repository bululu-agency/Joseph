<script>
  import { api } from '../../lib/api.js';
  import { t } from '../../lib/i18n.js';
  import { pushToast } from '../../lib/stores.svelte.js';

  let { cron = $bindable() } = $props();
  let health = $state(null);

  async function load() {
    health = await api.get('/api/admin/agent/health');
  }
  $effect(() => {
    load();
  });

  async function regenerate() {
    if (!confirm(t('js.agent_admin.cron_regenerate_confirm'))) return;
    const r = await api.post('/api/admin/agent/cron-key');
    cron = r.cron;
    pushToast(t('js.agent_admin.saved'), 'success');
  }

  const copy = (text) => navigator.clipboard?.writeText(text).then(() => pushToast(t('js.agent_admin.copied'), 'success'));
</script>

{#if health}
  <ul class="checks">
    <li class:ok={!health.cronStale} class:warn={health.cronStale}>
      {health.cronStale ? t('js.agent_admin.cron_stale') : t('js.agent_admin.cron_ok', { when: new Date(health.cronLastSeen).toLocaleString() })}
    </li>
    <li class:ok={health.canFinishRequest} class:warn={!health.canFinishRequest}>
      {health.canFinishRequest ? t('js.agent_admin.inline_ok') : t('js.agent_admin.inline_missing')}
    </li>
    <li class:ok={health.hasOpenssl} class:warn={!health.hasOpenssl}>{health.hasOpenssl ? t('js.agent_admin.openssl_ok') : t('js.agent_admin.openssl_missing')}</li>
  </ul>

  <h3>{t('js.agent_admin.queue')}</h3>
  {#if health.active.length}
    <p>{#each health.active as a}<span class="tag">{a.status}: {a.n}</span>{/each}</p>
  {:else}
    <p class="muted">{t('js.agent_admin.queue_empty')}</p>
  {/if}

  {#if health.failures24h.length}
    <h3>{t('js.agent_admin.failures_24h')}</h3>
    <p>{#each health.failures24h as f}<span class="tag tag--bad">{f.error_code ?? 'unknown'}: {f.n}</span>{/each}</p>
  {/if}
{/if}

<h3>{t('js.agent_admin.cron_title')}</h3>
<p class="muted">{t('js.agent_admin.cron_help')}</p>
<div class="field">
  <span class="field-label">{t('js.agent_admin.cron_cli')}</span>
  <code class="block">* * * * * {cron.cli}</code>
  <button type="button" class="btn btn--sm" onclick={() => copy(`* * * * * ${cron.cli}`)}>{t('js.agent_admin.copy')}</button>
</div>
<div class="field">
  <span class="field-label">{t('js.agent_admin.cron_url')}</span>
  <code class="block">{cron.url}</code>
  <button type="button" class="btn btn--sm" onclick={() => copy(cron.url)}>{t('js.agent_admin.copy')}</button>
  <button type="button" class="btn btn--ghost btn--sm" onclick={regenerate}>{t('js.agent_admin.cron_regenerate')}</button>
</div>

<style>
  .checks { list-style: none; padding: 0; margin: 0 0 16px; display: grid; gap: 6px; }
  .checks li { padding: 8px 12px; border-radius: var(--radius-md); font-size: 13px; }
  .ok { background: var(--accent-soft-bg); }
  .warn { background: var(--danger-bg); }
  .tag { display: inline-block; font-size: 12px; background: var(--surface-chip); border-radius: 999px; padding: 3px 10px; margin: 0 6px 6px 0; }
  .tag--bad { background: var(--danger-bg); }
  .block { display: block; background: var(--surface-sunken); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 8px 10px; margin: 4px 0 8px; font-size: 12px; word-break: break-all; }
  h3 { font-size: 14px; margin: 20px 0 8px; }
  .muted { color: var(--text-muted); font-size: 13px; }
</style>
