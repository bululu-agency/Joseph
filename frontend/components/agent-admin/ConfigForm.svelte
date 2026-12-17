<script>
  import { api } from '../../lib/api.js';
  import { t } from '../../lib/i18n.js';

  let { config = $bindable(), connections, tools, isAdmin, inherit = false, effective = null, onModels } = $props();

  let models = $state([]);
  let loadingModels = $state(false);
  let modelsError = $state('');

  const blank = inherit ? t('js.agent_admin.inherit') : '';
  const effortOptions = [
    ['default', t('js.agent_admin.effort_default')],
    ['low', t('js.agent_admin.effort_low')],
    ['medium', t('js.agent_admin.effort_medium')],
    ['high', t('js.agent_admin.effort_high')],
    ['xhigh', t('js.agent_admin.effort_xhigh')],
    ['max', t('js.agent_admin.effort_max')],
  ];
  const approvalOptions = [
    ['never', t('js.agent_admin.approval_never')],
    ['destructive', t('js.agent_admin.approval_destructive')],
    ['all_writes', t('js.agent_admin.approval_all_writes')],
  ];
  const denied = $derived(new Set(config.tool_denylist ?? []));

  function toggleTool(name) {
    const next = new Set(denied);
    next.has(name) ? next.delete(name) : next.add(name);
    config.tool_denylist = [...next];
  }

  async function loadModels() {
    const id = config.connection_id || effective?.connection_id;
    if (!id) return;
    loadingModels = true;
    modelsError = '';
    try {
      const r = await api.get(`/api/admin/agent/connections/${id}/models`);
      models = r.models;
      modelsError = r.error ?? '';
    } catch (e) {
      modelsError = e.error ?? t('js.api.request_failed');
    } finally {
      loadingModels = false;
    }
  }
</script>

<div class="grid">
  <div class="field">
    <label class="field-label" for="cf-enabled">{t('js.agent_admin.enabled')}</label>
    <select id="cf-enabled" class="input" bind:value={config.is_enabled}>
      {#if inherit}<option value={null}>{blank}</option>{/if}
      <option value={1}>{t('js.agent_admin.yes')}</option>
      <option value={0}>{t('js.agent_admin.no')}</option>
    </select>
  </div>

  {#if isAdmin}
    <div class="field">
      <label class="field-label" for="cf-conn">{t('js.agent_admin.connection')}</label>
      <select id="cf-conn" class="input" bind:value={config.connection_id}>
        <option value={null}>{blank || t('js.agent_admin.none')}</option>
        {#each connections as c (c.id)}<option value={c.id}>{c.name}</option>{/each}
      </select>
    </div>
  {/if}

  <div class="field">
    <label class="field-label" for="cf-model">{t('js.agent_admin.model')}</label>
    <div class="row">
      <input id="cf-model" class="input" list="cf-models" bind:value={config.model} placeholder={inherit && effective ? effective.model : ''} />
      {#if isAdmin}
        <button type="button" class="btn btn--sm" onclick={loadModels} disabled={loadingModels}>{loadingModels ? t('js.agent_admin.loading') : t('js.agent_admin.load_models')}</button>
      {/if}
    </div>
    <datalist id="cf-models">{#each models as m}<option value={m}></option>{/each}</datalist>
    {#if modelsError}<p class="hint hint--err">{modelsError}</p>{/if}
  </div>

  <div class="field">
    <label class="field-label" for="cf-effort">{t('js.agent_admin.effort')}</label>
    <select id="cf-effort" class="input" bind:value={config.effort}>
      <option value={null}>{blank || t('js.agent_admin.effort_default')}</option>
      {#each effortOptions as [v, label]}<option value={v}>{label}</option>{/each}
    </select>
    <p class="hint">{t('js.agent_admin.effort_help')}</p>
  </div>

  <div class="field">
    <label class="field-label" for="cf-approval">{t('js.agent_admin.approval')}</label>
    <select id="cf-approval" class="input" bind:value={config.approval_policy}>
      <option value={null}>{blank || t('js.agent_admin.approval_destructive')}</option>
      {#each approvalOptions as [v, label]}<option value={v}>{label}</option>{/each}
    </select>
  </div>

  <div class="field">
    <label class="field-label" for="cf-steps">{t('js.agent_admin.max_steps')}</label>
    <input id="cf-steps" class="input" type="number" min="1" max="100" bind:value={config.max_steps} placeholder={inherit && effective ? String(effective.max_steps) : ''} />
  </div>

  {#if isAdmin}
    <div class="field">
      <label class="field-label" for="cf-out">{t('js.agent_admin.max_output')}</label>
      <input id="cf-out" class="input" type="number" min="256" bind:value={config.max_output_tokens} />
    </div>
    <div class="field">
      <label class="field-label" for="cf-daily">{t('js.agent_admin.daily_limit')}</label>
      <input id="cf-daily" class="input" type="number" min="0" bind:value={config.daily_user_token_limit} placeholder="0" />
      <p class="hint">{t('js.agent_admin.limit_help')}</p>
    </div>
    <div class="field">
      <label class="field-label" for="cf-monthly">{t('js.agent_admin.monthly_limit')}</label>
      <input id="cf-monthly" class="input" type="number" min="0" bind:value={config.monthly_project_token_limit} placeholder="0" />
    </div>
  {/if}
</div>

<div class="field">
  <label class="field-label" for="cf-prompt">{t('js.agent_admin.system_prompt')}</label>
  <textarea id="cf-prompt" class="input" rows="5" maxlength="8000" bind:value={config.system_prompt}></textarea>
  <p class="hint">{inherit ? t('js.agent_admin.prompt_help_project') : t('js.agent_admin.prompt_help')}</p>
</div>

<details class="field">
  <summary class="field-label">{t('js.agent_admin.denylist', { count: denied.size })}</summary>
  <p class="hint">{t('js.agent_admin.denylist_help')}</p>
  <div class="tools">
    {#each tools as name}
      <label><input type="checkbox" checked={denied.has(name)} onchange={() => toggleTool(name)} /> <code>{name}</code></label>
    {/each}
  </div>
</details>

<style>
  .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 0 16px; }
  .row { display: flex; gap: 8px; }
  .row .input { flex: 1; min-width: 0; }
  .hint { font-size: 12px; color: var(--text-muted); margin: 4px 0 0; }
  .hint--err { color: var(--danger); }
  .tools { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 4px 12px; margin-top: 8px; font-size: 13px; }
  .tools label { display: flex; gap: 6px; align-items: center; }
  summary { cursor: pointer; }
</style>
