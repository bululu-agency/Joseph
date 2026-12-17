<script>
  import { api } from '../lib/api.js';
  import { t } from '../lib/i18n.js';
  import { pushToast } from '../lib/stores.svelte.js';
  import ConfigForm from '../components/agent-admin/ConfigForm.svelte';
  import ConnectionsPanel from '../components/agent-admin/ConnectionsPanel.svelte';
  import SkillsPanel from '../components/agent-admin/SkillsPanel.svelte';
  import McpPanel from '../components/agent-admin/McpPanel.svelte';
  import UsagePanel from '../components/agent-admin/UsagePanel.svelte';
  import HealthPanel from '../components/agent-admin/HealthPanel.svelte';

  let state = $state(null);
  let tab = $state('general');
  let saving = $state(false);
  let error = $state('');

  const tabs = [
    ['general', t('js.agent_admin.tab_general')],
    ['connections', t('js.agent_admin.tab_connections')],
    ['skills', t('js.agent_admin.tab_skills')],
    ['mcp', t('js.agent_admin.tab_mcp')],
    ['usage', t('js.agent_admin.tab_usage')],
    ['health', t('js.agent_admin.tab_health')],
  ];

  $effect(() => {
    api.get('/api/admin/agent/bootstrap').then((d) => {
      d.config.is_enabled = Number(d.config.is_enabled ?? 0);
      state = d;
    }).catch((e) => (error = e.error ?? t('js.api.request_failed')));
  });

  async function save() {
    saving = true;
    error = '';
    try {
      const { settings, config } = state;
      await api.patch('/api/admin/agent/settings', { ...settings, config: { ...config, tool_denylist: config.tool_denylist ?? [] } });
      pushToast(t('js.agent_admin.saved'), 'success');
    } catch (e) {
      error = e.error ?? t('js.api.request_failed');
      if (e.fields) error += ' ' + Object.keys(e.fields).join(', ');
    } finally {
      saving = false;
    }
  }
</script>

{#if error && !state}
  <p class="err">{error}</p>
{:else if !state}
  <p class="muted">{t('js.agent_admin.loading')}</p>
{:else}
  <div class="tabs" role="tablist">
    {#each tabs as [key, label]}
      <button type="button" role="tab" aria-selected={tab === key} class:active={tab === key} onclick={() => (tab = key)}>{label}</button>
    {/each}
  </div>

  <div class="form-card form-card--wide">
    <div class="form-card__body">
      {#if tab === 'general'}
        <label class="check"><input type="checkbox" bind:checked={state.settings.enabled} /> <strong>{t('js.agent_admin.master_switch')}</strong></label>
        <p class="muted">{t('js.agent_admin.master_help')}</p>

        <h3>{t('js.agent_admin.defaults_title')}</h3>
        <ConfigForm bind:config={state.config} connections={state.connections} tools={state.tools} isAdmin={true} />

        <h3>{t('js.agent_admin.runtime_title')}</h3>
        <div class="grid">
          <div class="field">
            <label class="field-label" for="rt-inline">{t('js.agent_admin.inline_worker')}</label>
            <select id="rt-inline" class="input" bind:value={state.settings.inline_worker}>
              <option value="auto">{t('js.agent_admin.inline_auto')}</option>
              <option value="on">{t('js.agent_admin.inline_on')}</option>
              <option value="off">{t('js.agent_admin.inline_off')}</option>
            </select>
          </div>
          <div class="field"><label class="field-label" for="rt-tick">{t('js.agent_admin.tick_budget')}</label><input id="rt-tick" class="input" type="number" min="5" max="55" bind:value={state.settings.tick_budget_sec} /></div>
          <div class="field"><label class="field-label" for="rt-retries">{t('js.agent_admin.max_retries')}</label><input id="rt-retries" class="input" type="number" min="0" max="8" bind:value={state.settings.max_retries} /></div>
          <div class="field"><label class="field-label" for="rt-active">{t('js.agent_admin.max_active')}</label><input id="rt-active" class="input" type="number" min="1" max="20" bind:value={state.settings.max_active_runs_per_user} /></div>
          <div class="field"><label class="field-label" for="rt-global">{t('js.agent_admin.global_limit')}</label><input id="rt-global" class="input" type="number" min="0" bind:value={state.settings.global_monthly_token_limit} /></div>
          <div class="field"><label class="field-label" for="rt-ctx">{t('js.agent_admin.context_limit')}</label><input id="rt-ctx" class="input" type="number" min="8000" bind:value={state.settings.context_token_limit} /></div>
          <div class="field"><label class="field-label" for="rt-res">{t('js.agent_admin.tool_result_max')}</label><input id="rt-res" class="input" type="number" min="1000" bind:value={state.settings.tool_result_max_chars} /></div>
          <div class="field"><label class="field-label" for="rt-ttl">{t('js.agent_admin.mcp_cache_ttl')}</label><input id="rt-ttl" class="input" type="number" min="60" bind:value={state.settings.mcp_cache_ttl} /></div>
          <div class="field"><label class="field-label" for="rt-ret">{t('js.agent_admin.retention')}</label><input id="rt-ret" class="input" type="number" min="0" bind:value={state.settings.retention_days} /></div>
        </div>
        {#if error}<p class="err">{error}</p>{/if}
      {:else if tab === 'connections'}
        <ConnectionsPanel bind:connections={state.connections} />
      {:else if tab === 'skills'}
        <SkillsPanel bind:skills={state.skills} />
      {:else if tab === 'mcp'}
        <McpPanel bind:servers={state.mcpServers} />
      {:else if tab === 'usage'}
        <UsagePanel />
      {:else}
        <HealthPanel bind:cron={state.cron} />
      {/if}
    </div>
    {#if tab === 'general'}
      <div class="form-card__footer"><button type="button" class="btn btn--primary" onclick={save} disabled={saving}>{t('js.agent_admin.save')}</button></div>
    {/if}
  </div>
{/if}

<style>
  .tabs { display: flex; gap: 4px; overflow-x: auto; margin-bottom: 16px; border-bottom: 1px solid var(--border); }
  .tabs button { border: 0; background: transparent; padding: 10px 14px; font: inherit; font-size: 14px; color: var(--text-muted); cursor: pointer; border-bottom: 2px solid transparent; white-space: nowrap; min-height: 44px; }
  .tabs button.active { color: var(--text); border-bottom-color: var(--accent); font-weight: 600; }
  .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0 16px; }
  .check { display: flex; gap: 8px; align-items: center; font-size: 14px; }
  h3 { font-size: 15px; margin: 24px 0 8px; }
  .muted { color: var(--text-muted); font-size: 13px; }
  .err { color: var(--danger); font-size: 13px; }
</style>
