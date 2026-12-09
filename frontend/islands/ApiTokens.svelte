<script>
  import { t } from '../lib/i18n.js';
  import { api } from '../lib/api.js';
  import { pushToast } from '../lib/stores.svelte.js';

  let {
    tokens: initial = [],
    canCreate = false,
    isAdmin = false,
    meId = 0,
    users = [],
    projects = [],
    scopes: scopeDefs = {},
    maxDays = 365,
    endpoints = {},
  } = $props();

  let tokens = $state(initial);
  let showForm = $state(false);
  let creating = $state(false);
  let fresh = $state(null); // { token, name }

  let name = $state('');
  let userId = $state(meId);
  let scopes = $state(['read', 'write']);
  let restrict = $state(false);
  let projectIds = $state([]);
  let days = $state(maxDays > 0 ? Math.min(90, maxDays) : 90);

  const taskProjects = $derived(projects.filter((p) => p.type !== 'crm'));
  const crmProjects = $derived(projects.filter((p) => p.type === 'crm'));
  const dayOptions = $derived(
    [[30, t('js.tokens.days_30')], [90, t('js.tokens.days_90')], [365, t('js.tokens.days_365')], [0, t('js.tokens.days_never')]].filter(([d]) => (maxDays > 0 ? d > 0 && d <= maxDays : true))
  );

  function toggle(list, value) {
    return list.includes(value) ? list.filter((x) => x !== value) : [...list, value];
  }

  async function create() {
    creating = true;
    try {
      const data = await api.post('/api/mcp-tokens', {
        name,
        user_id: isAdmin ? Number(userId) : undefined,
        scopes,
        project_ids: restrict ? projectIds : null,
        expires_in_days: days,
      });
      tokens = data.tokens;
      fresh = { token: data.token, name };
      showForm = false;
      name = '';
      restrict = false;
      projectIds = [];
    } catch (e) {
      pushToast(e.error ?? t('js.tokens.err_create'), 'error');
    } finally {
      creating = false;
    }
  }

  async function revoke(tok) {
    if (!window.confirm(t('js.tokens.confirm_revoke', { name: tok.name }))) return;
    try {
      await api.post(`/api/mcp-tokens/${tok.id}/revoke`);
      tokens = tokens.map((x) => (x.id === tok.id ? { ...x, revoked_at: new Date().toISOString() } : x));
    } catch (e) {
      pushToast(e.error ?? t('js.tokens.err_revoke'), 'error');
    }
  }

  async function copy(text) {
    try {
      await navigator.clipboard.writeText(text);
      pushToast(t('js.tokens.copied'), 'success');
    } catch {
      pushToast(t('js.tokens.copy_failed'), 'error');
    }
  }

  const curl = $derived(fresh ? `curl -H "Authorization: Bearer ${fresh.token}" ${endpoints.api}/projects` : '');
  const mcpJson = $derived(
    fresh
      ? JSON.stringify({ mcpServers: { joseph: { type: 'http', url: endpoints.mcp, headers: { Authorization: `Bearer ${fresh.token}` } } } }, null, 2)
      : ''
  );
  const claudeCmd = $derived(fresh ? `claude mcp add --transport http joseph ${endpoints.mcp} --header "Authorization: Bearer ${fresh.token}"` : '');

  function scopeDesc(key, fallback) {
    switch (key) {
      case 'read': return t('js.tokens.scope_read');
      case 'write': return t('js.tokens.scope_write');
      case 'crm': return t('js.tokens.scope_crm');
      case 'admin': return t('js.tokens.scope_admin');
      default: return fallback;
    }
  }

  function statusLabel(s) {
    return s === 'revoked' ? t('js.tokens.status_revoked') : s === 'expired' ? t('js.tokens.status_expired') : s;
  }

  function status(tok) {
    if (tok.revoked_at) return 'revoked';
    if (tok.expires_at && tok.expires_at < new Date().toISOString().slice(0, 19).replace('T', ' ')) return 'expired';
    return 'active';
  }
</script>

<div class="tk">
  <p class="tk__intro">
    {t('js.tokens.intro_1')}<a href={endpoints.docs}>{t('js.tokens.intro_docs')}</a>{t('js.tokens.intro_2')}<code>{endpoints.mcp}</code>{t('js.tokens.intro_3')}
  </p>

  {#if fresh}
    <div class="card-surface tk__fresh">
      <strong>{t('js.tokens.created', { name: fresh.name })}</strong>
      <div class="tk__code"><code>{fresh.token}</code><button type="button" class="btn btn--default btn--sm" onclick={() => copy(fresh.token)}>{t('js.tokens.copy')}</button></div>
      <details>
        <summary>{t('js.tokens.use_it')}</summary>
        <p class="tk__label">{t('js.tokens.rest')}</p>
        <pre>{curl}</pre>
        <p class="tk__label">{t('js.tokens.claude_code')}</p>
        <pre>{claudeCmd}</pre>
        <p class="tk__label">{t('js.tokens.any_mcp')}</p>
        <pre>{mcpJson}</pre>
      </details>
      <button type="button" class="btn btn--primary btn--sm tk__done" onclick={() => (fresh = null)}>{t('js.tokens.saved_it')}</button>
    </div>
  {/if}

  {#if canCreate && !showForm}
    <div><button type="button" class="btn btn--primary" onclick={() => (showForm = true)}>{t('js.tokens.new')}</button></div>
  {/if}

  {#if showForm}
    <form class="card-surface tk__form" onsubmit={(e) => { e.preventDefault(); create(); }}>
      <h2 class="tk__h">{t('js.tokens.new')}</h2>
      <div class="field"><label class="field-label" for="tk-name">{t('js.tokens.name')}</label><input id="tk-name" class="input" bind:value={name} placeholder={t('js.tokens.name_placeholder')} required maxlength="100" /></div>

      {#if isAdmin && users.length > 1}
        <div class="field">
          <label class="field-label" for="tk-user">{t('js.tokens.acts_as')}</label>
          <select id="tk-user" class="input" bind:value={userId} onchange={() => { projectIds = []; }}>
            {#each users as u}<option value={u.id}>{u.name}{u.id === meId ? ' ' + t('js.tokens.me') : ''}</option>{/each}
          </select>
        </div>
      {/if}

      <div class="field">
        <span class="field-label">{t('js.tokens.what_can_it_do')}</span>
        {#each Object.entries(scopeDefs) as [key, desc]}
          <label class="tk__check"><input type="checkbox" checked={scopes.includes(key)} onchange={() => (scopes = toggle(scopes, key))} /> <span><code>{key}</code> <small>{scopeDesc(key, desc)}</small></span></label>
        {/each}
      </div>

      <div class="field">
        <span class="field-label">{t('js.tokens.which_projects')}</span>
        <label class="tk__check"><input type="radio" name="tk-scope" checked={!restrict} onchange={() => (restrict = false)} /> <span>{t('js.tokens.all_projects')} <small>{t('js.tokens.all_projects_note')}</small></span></label>
        <label class="tk__check"><input type="radio" name="tk-scope" checked={restrict} onchange={() => (restrict = true)} /> <span>{t('js.tokens.only_selected')}</span></label>

        {#if restrict}
          <div class="tk__projects">
            {#each [[t('js.tokens.task_boards'), taskProjects], [t('js.tokens.crm_pipelines'), crmProjects]] as [label, list]}
              {#if list.length}
                <div>
                  <p class="tk__label">{label}</p>
                  {#each list as p (p.id)}
                    <label class="tk__check"><input type="checkbox" checked={projectIds.includes(p.id)} onchange={() => (projectIds = toggle(projectIds, p.id))} /> {p.name}</label>
                  {/each}
                </div>
              {/if}
            {/each}
            {#if projects.length === 0}<p class="tk__label">{t('js.tokens.no_projects')}</p>{/if}
          </div>
        {/if}
      </div>

      <div class="field">
        <label class="field-label" for="tk-days">{t('js.tokens.expires')}</label>
        <select id="tk-days" class="input" bind:value={days}>
          {#each dayOptions as [d, label]}<option value={d}>{label}</option>{/each}
        </select>
      </div>

      <div class="tk__actions">
        <button type="button" class="btn btn--default" onclick={() => (showForm = false)}>{t('js.tokens.cancel')}</button>
        <button type="submit" class="btn btn--primary" disabled={creating || !name.trim() || scopes.length === 0 || (restrict && projectIds.length === 0)}>
          {creating ? t('js.tokens.creating') : t('js.tokens.create')}
        </button>
      </div>
    </form>
  {/if}

  <div class="table-card">
    <table class="simple">
      <thead><tr><th>{t('js.tokens.col_name')}</th>{#if isAdmin}<th>{t('js.tokens.col_acts_as')}</th>{/if}<th>{t('js.tokens.col_scopes')}</th><th>{t('js.tokens.col_projects')}</th><th>{t('js.tokens.col_last_used')}</th><th>{t('js.tokens.col_expires')}</th><th></th></tr></thead>
      <tbody>
        {#each tokens as tok (tok.id)}
          <tr class:tk__dead={status(tok) !== 'active'}>
            <td><strong>{tok.name}</strong><br /><code class="tk__prefix">{tok.prefix}…</code></td>
            {#if isAdmin}<td>{tok.user_name}</td>{/if}
            <td>{#each tok.scopes as s}<span class="chip">{s}</span> {/each}</td>
            <td>
              {#if tok.projects === null}{t('js.tokens.all')}
              {:else}{#each tok.projects as p}<span class="chip">{p.name}</span> {/each}{/if}
            </td>
            <td>{tok.last_used_at ?? t('js.tokens.never')}<br /><small>{t('js.tokens.requests', { count: tok.request_count })}{tok.last_client ? ` · ${tok.last_client}` : ''}</small></td>
            <td>{tok.expires_at ?? t('js.tokens.never')}</td>
            <td>{#if status(tok) === 'active'}<button type="button" class="btn btn--ghost btn--sm" onclick={() => revoke(tok)}>{t('js.tokens.revoke')}</button>{:else}<span class="chip">{statusLabel(status(tok))}</span>{/if}</td>
          </tr>
        {:else}
          <tr><td colspan="7" class="tk__none">{t('js.tokens.none')}</td></tr>
        {/each}
      </tbody>
    </table>
  </div>
</div>

<style>
  .tk { display: flex; flex-direction: column; gap: 16px; max-width: 1000px; }
  .tk__intro { margin: 0; color: var(--text-muted); font-size: 13px; max-width: 680px; }
  .tk__fresh, .tk__form { padding: 20px; display: flex; flex-direction: column; gap: 14px; max-width: 720px; }
  .tk__fresh { background: #E3F5EC; border-color: #A7DDBF; }
  .tk__h { margin: 0; font-size: 16px; font-weight: 600; }
  .tk__code { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
  .tk__code code { word-break: break-all; background: #fff; padding: 8px 10px; border-radius: 8px; flex: 1; min-width: 240px; }
  pre { background: #fff; padding: 10px; border-radius: 8px; overflow-x: auto; font-size: 12px; margin: 4px 0 10px; }
  .tk__label { margin: 8px 0 2px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--text-muted); }
  .tk__check { display: flex; gap: 8px; align-items: flex-start; font-size: 14px; font-weight: normal; margin: 4px 0; }
  .tk__check small { color: var(--text-muted); }
  .tk__projects { margin-top: 6px; padding: 10px 12px; border: 1px solid var(--border-subtle); border-radius: var(--radius-lg); display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 8px 16px; }
  .tk__actions { display: flex; justify-content: flex-end; gap: 10px; }
  .tk__done { align-self: flex-start; }
  .tk__prefix { font-size: 11px; color: var(--text-muted); }
  .tk__dead { opacity: .55; }
  .tk__none { text-align: center; color: var(--text-muted); }
  small { color: var(--text-muted); }
</style>
