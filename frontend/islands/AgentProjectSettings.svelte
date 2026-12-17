<script>
  import { api } from '../lib/api.js';
  import { t } from '../lib/i18n.js';
  import { pushToast } from '../lib/stores.svelte.js';
  import ConfigForm from '../components/agent-admin/ConfigForm.svelte';
  import SkillsPanel from '../components/agent-admin/SkillsPanel.svelte';
  import McpPanel from '../components/agent-admin/McpPanel.svelte';

  let { projectId } = $props();

  let state = $state(null);
  let config = $state(null);
  let saving = $state(false);
  let error = $state('');

  const blank = () => ({ is_enabled: null, connection_id: null, model: '', effort: null, max_output_tokens: null, max_steps: null, approval_policy: null, system_prompt: '', tool_denylist: [], daily_user_token_limit: null, monthly_project_token_limit: null });

  $effect(() => {
    api.get(`/api/projects/${projectId}/agent-config`).then((d) => {
      state = d;
      config = { ...blank(), ...(d.config ?? {}) };
      if (config.is_enabled !== null) config.is_enabled = Number(config.is_enabled);
    }).catch((e) => (error = e.error ?? t('js.api.request_failed')));
  });

  const statusText = $derived.by(() => {
    if (!state) return '';
    const a = state.availability;
    if (a.enabled) return t('js.agent_admin.status_on');
    if (a.reason === 'disabled_global') return t('js.agent_admin.status_off_global');
    if (a.reason === 'disabled_project') return t('js.agent_admin.status_off_project');
    return t('js.agent_admin.status_not_configured');
  });

  async function save() {
    saving = true;
    error = '';
    try {
      await api.patch(`/api/projects/${projectId}/agent-config`, config);
      state = await api.get(`/api/projects/${projectId}/agent-config`);
      pushToast(t('js.agent_admin.saved'), 'success');
    } catch (e) {
      error = e.error ?? t('js.api.request_failed');
    } finally {
      saving = false;
    }
  }

  async function reset() {
    if (!confirm(t('js.agent_admin.reset_confirm'))) return;
    await api.del(`/api/projects/${projectId}/agent-config`);
    config = blank();
    state = await api.get(`/api/projects/${projectId}/agent-config`);
  }
</script>

{#if error && !state}
  <p class="err">{error}</p>
{:else if !state}
  <p class="muted">{t('js.agent_admin.loading')}</p>
{:else}
  <p class="status" class:on={state.availability.enabled}>{statusText}</p>
  <div class="form-card form-card--wide">
    <div class="form-card__body">
      <p class="muted">{t('js.agent_admin.project_help')}</p>
      <ConfigForm bind:config connections={state.connections} tools={state.tools} isAdmin={state.isAdmin} inherit={true} effective={state.effective} />
      {#if error}<p class="err">{error}</p>{/if}
    </div>
    <div class="form-card__footer">
      <button type="button" class="btn btn--primary" onclick={save} disabled={saving}>{t('js.agent_admin.save')}</button>
      <button type="button" class="btn btn--ghost" onclick={reset}>{t('js.agent_admin.reset_overrides')}</button>
    </div>
  </div>

  {#if state.isAdmin}
    <div class="form-card form-card--wide" style="margin-top:20px"><div class="form-card__body"><h3>{t('js.agent_admin.tab_skills')}</h3><SkillsPanel bind:skills={state.skills} {projectId} /></div></div>
    <div class="form-card form-card--wide" style="margin-top:20px"><div class="form-card__body"><h3>{t('js.agent_admin.tab_mcp')}</h3><McpPanel bind:servers={state.mcpServers} {projectId} /></div></div>
  {/if}
{/if}

<style>
  .status { padding: 10px 14px; border-radius: var(--radius-md); background: var(--surface-chip); font-size: 13px; }
  .status.on { background: var(--accent-soft-bg); }
  h3 { font-size: 15px; margin: 0 0 8px; }
  .muted { color: var(--text-muted); font-size: 13px; }
  .err { color: var(--danger); font-size: 13px; }
</style>
