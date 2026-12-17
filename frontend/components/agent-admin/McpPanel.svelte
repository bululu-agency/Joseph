<script>
  import { api } from '../../lib/api.js';
  import { t } from '../../lib/i18n.js';
  import { pushToast } from '../../lib/stores.svelte.js';

  let { servers = $bindable(), projectId = null } = $props();

  const blank = () => ({ id: null, slug: '', name: '', url: '', auth_header_name: 'Authorization', auth_secret: '', has_auth_secret: false, require_approval: 'writes', allow_private_network: false, timeout_sec: 30, is_enabled: 1, enabled_tools: null, tools: [] });
  let editing = $state(null);
  let error = $state('');
  let saving = $state(false);
  let busy = $state(null);

  const approvalLabels = {
    never: t('js.agent_admin.mcp_never'),
    writes: t('js.agent_admin.mcp_writes'),
    always: t('js.agent_admin.mcp_always'),
  };

  function edit(s) {
    editing = { ...blank(), ...s, auth_secret: '', allow_private_network: !!s.allow_private_network };
    error = '';
  }

  function replace(server) {
    servers = servers.some((s) => s.id === server.id) ? servers.map((s) => (s.id === server.id ? server : s)) : [...servers, server];
  }

  async function save() {
    saving = true;
    error = '';
    try {
      const body = { ...editing, project_id: projectId };
      const r = await (body.id ? api.patch(`/api/admin/agent/mcp-servers/${body.id}`, body) : api.post('/api/admin/agent/mcp-servers', body));
      replace(r.server);
      editing = null;
      pushToast(r.refresh.ok ? t('js.agent_admin.mcp_refreshed', { count: r.refresh.tools }) : t('js.agent_admin.mcp_unreachable', { error: r.refresh.error }), r.refresh.ok ? 'success' : 'error');
    } catch (e) {
      error = e.error ?? t('js.api.request_failed');
    } finally {
      saving = false;
    }
  }

  async function refresh(s) {
    busy = s.id;
    try {
      const r = await api.post(`/api/admin/agent/mcp-servers/${s.id}/refresh`);
      replace(r.server);
      pushToast(r.refresh.ok ? t('js.agent_admin.mcp_refreshed', { count: r.refresh.tools }) : t('js.agent_admin.mcp_unreachable', { error: r.refresh.error }), r.refresh.ok ? 'success' : 'error');
    } finally {
      busy = null;
    }
  }

  async function remove(s) {
    if (!confirm(t('js.agent_admin.confirm_delete', { name: s.name }))) return;
    await api.del(`/api/admin/agent/mcp-servers/${s.id}`);
    servers = servers.filter((x) => x.id !== s.id);
  }

  function toolEnabled(name) {
    return editing.enabled_tools === null || editing.enabled_tools.includes(name);
  }

  function toggleTool(name) {
    const all = editing.tools.map((x) => x.name);
    const current = new Set(editing.enabled_tools ?? all);
    current.has(name) ? current.delete(name) : current.add(name);
    editing.enabled_tools = current.size === all.length ? null : [...current];
  }
</script>

<p class="muted">{t('js.agent_admin.mcp_help')}</p>

{#each servers as s (s.id)}
  <div class="item">
    <div>
      <strong>{s.name}</strong> <code>{s.slug}</code>
      <span class="tag">{t('js.agent_admin.mcp_tools_count', { count: s.tools.length })}</span>
      <div class="meta">{s.url}</div>
      {#if s.last_error}<div class="meta bad">{s.last_error}</div>{/if}
    </div>
    <div class="actions">
      <button type="button" class="btn btn--sm" onclick={() => refresh(s)} disabled={busy === s.id}>{busy === s.id ? t('js.agent_admin.loading') : t('js.agent_admin.mcp_refresh')}</button>
      <button type="button" class="btn btn--sm" onclick={() => edit(s)}>{t('js.agent_admin.edit')}</button>
      <button type="button" class="btn btn--ghost btn--sm" onclick={() => remove(s)}>{t('js.agent_admin.delete')}</button>
    </div>
  </div>
{:else}
  <p class="muted">{t('js.agent_admin.no_mcp')}</p>
{/each}

{#if editing}
  <form class="editor" onsubmit={(e) => { e.preventDefault(); save(); }}>
    <div class="field"><label class="field-label" for="mc-name">{t('js.agent_admin.name')}</label><input id="mc-name" class="input" required bind:value={editing.name} /></div>
    <div class="field"><label class="field-label" for="mc-slug">{t('js.agent_admin.slug')}</label><input id="mc-slug" class="input" required pattern="[a-z0-9]+" maxlength="30" bind:value={editing.slug} disabled={!!editing.id} /><p class="hint">{t('js.agent_admin.mcp_slug_help')}</p></div>
    <div class="field"><label class="field-label" for="mc-url">{t('js.agent_admin.mcp_url')}</label><input id="mc-url" class="input" type="url" required bind:value={editing.url} placeholder="https://example.com/mcp" /></div>
    <div class="field"><label class="field-label" for="mc-hdr">{t('js.agent_admin.mcp_header')}</label><input id="mc-hdr" class="input" bind:value={editing.auth_header_name} /></div>
    <div class="field"><label class="field-label" for="mc-sec">{t('js.agent_admin.mcp_secret')}</label><input id="mc-sec" class="input" type="password" autocomplete="new-password" bind:value={editing.auth_secret} placeholder={editing.has_auth_secret ? t('js.agent_admin.secret_keep') : ''} /><p class="hint">{t('js.agent_admin.mcp_secret_help')}</p></div>
    <div class="field">
      <label class="field-label" for="mc-appr">{t('js.agent_admin.mcp_approval')}</label>
      <select id="mc-appr" class="input" bind:value={editing.require_approval}>
        {#each Object.entries(approvalLabels) as [v, label]}<option value={v}>{label}</option>{/each}
      </select>
    </div>
    <label class="check"><input type="checkbox" bind:checked={editing.allow_private_network} /> {t('js.agent_admin.allow_private')}</label>
    {#if editing.tools.length}
      <details class="field">
        <summary class="field-label">{t('js.agent_admin.mcp_exposed_tools')}</summary>
        <div class="tools">
          {#each editing.tools as tool}
            <label title={tool.description}><input type="checkbox" checked={toolEnabled(tool.name)} onchange={() => toggleTool(tool.name)} /> <code>{tool.name}</code></label>
          {/each}
        </div>
      </details>
    {/if}
    {#if error}<p class="err">{error}</p>{/if}
    <div class="actions">
      <button type="submit" class="btn btn--primary" disabled={saving}>{t('js.agent_admin.save')}</button>
      <button type="button" class="btn" onclick={() => (editing = null)}>{t('js.agent_admin.cancel')}</button>
    </div>
  </form>
{:else}
  <button type="button" class="btn btn--primary" onclick={() => edit(blank())}>{t('js.agent_admin.add_mcp')}</button>
{/if}

<style>
  .item { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 12px 0; border-bottom: 1px solid var(--border); }
  .tag { font-size: 11px; background: var(--surface-chip); border-radius: 999px; padding: 2px 8px; margin-left: 6px; }
  .meta { font-size: 12px; color: var(--text-muted); margin-top: 2px; word-break: break-all; }
  .bad { color: var(--danger); }
  .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
  .editor { margin-top: 16px; padding: 16px; border: 1px solid var(--border); border-radius: var(--radius-lg); }
  .check { display: flex; gap: 8px; align-items: center; font-size: 14px; margin: 8px 0; }
  .tools { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 4px 12px; margin-top: 8px; font-size: 13px; }
  .tools label { display: flex; gap: 6px; align-items: center; }
  .hint { font-size: 12px; color: var(--text-muted); margin: 4px 0 0; }
  .err { color: var(--danger); font-size: 13px; }
  .muted { color: var(--text-muted); font-size: 13px; }
</style>
