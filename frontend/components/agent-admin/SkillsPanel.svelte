<script>
  import { api } from '../../lib/api.js';
  import { t } from '../../lib/i18n.js';

  let { skills = $bindable(), projectId = null } = $props();

  const blank = () => ({ id: null, slug: '', name: '', description: '', instructions: '', activation: 'on_demand', is_enabled: 1, http_secret: '', has_http_secret: false, httpToolsJson: '' });
  let editing = $state(null);
  let error = $state('');
  let saving = $state(false);

  function edit(s) {
    editing = { ...blank(), ...s, http_secret: '', httpToolsJson: s.http_tools?.length ? JSON.stringify(s.http_tools, null, 2) : '' };
    error = '';
  }

  async function save() {
    saving = true;
    error = '';
    try {
      let http_tools = [];
      if (editing.httpToolsJson.trim()) {
        try {
          http_tools = JSON.parse(editing.httpToolsJson);
        } catch {
          error = t('js.agent_admin.invalid_json');
          return;
        }
      }
      const body = { ...editing, http_tools, project_id: projectId };
      delete body.httpToolsJson;
      const { skill } = await (body.id ? api.patch(`/api/admin/agent/skills/${body.id}`, body) : api.post('/api/admin/agent/skills', body));
      skills = body.id ? skills.map((s) => (s.id === skill.id ? skill : s)) : [...skills, skill];
      editing = null;
    } catch (e) {
      error = e.error ?? t('js.api.request_failed');
    } finally {
      saving = false;
    }
  }

  async function toggle(s) {
    const { skill } = await api.patch(`/api/admin/agent/skills/${s.id}`, { ...s, http_tools: s.http_tools, is_enabled: s.is_enabled ? 0 : 1 });
    skills = skills.map((x) => (x.id === s.id ? skill : x));
  }

  async function remove(s) {
    if (!confirm(t('js.agent_admin.confirm_delete', { name: s.name }))) return;
    await api.del(`/api/admin/agent/skills/${s.id}`);
    skills = skills.filter((x) => x.id !== s.id);
  }
</script>

<p class="muted">{t('js.agent_admin.skills_help')}</p>

{#each skills as s (s.id)}
  <div class="item">
    <div>
      <strong>{s.name}</strong> <code>{s.slug}</code>
      <span class="tag">{s.activation === 'always' ? t('js.agent_admin.act_always') : t('js.agent_admin.act_on_demand')}</span>
      {#if s.http_tools?.length}<span class="tag">{t('js.agent_admin.http_tools_count', { count: s.http_tools.length })}</span>{/if}
      <div class="meta">{s.description}</div>
    </div>
    <div class="actions">
      <label class="check"><input type="checkbox" checked={!!s.is_enabled} onchange={() => toggle(s)} /> {t('js.agent_admin.enabled')}</label>
      <button type="button" class="btn btn--sm" onclick={() => edit(s)}>{t('js.agent_admin.edit')}</button>
      <button type="button" class="btn btn--ghost btn--sm" onclick={() => remove(s)}>{t('js.agent_admin.delete')}</button>
    </div>
  </div>
{:else}
  <p class="muted">{t('js.agent_admin.no_skills')}</p>
{/each}

{#if editing}
  <form class="editor" onsubmit={(e) => { e.preventDefault(); save(); }}>
    <div class="field"><label class="field-label" for="sk-name">{t('js.agent_admin.name')}</label><input id="sk-name" class="input" required bind:value={editing.name} /></div>
    <div class="field"><label class="field-label" for="sk-slug">{t('js.agent_admin.slug')}</label><input id="sk-slug" class="input" required pattern="[a-z0-9_\-]+" bind:value={editing.slug} disabled={!!editing.id} /></div>
    <div class="field"><label class="field-label" for="sk-desc">{t('js.agent_admin.skill_description')}</label><input id="sk-desc" class="input" required maxlength="500" bind:value={editing.description} /><p class="hint">{t('js.agent_admin.skill_description_help')}</p></div>
    <div class="field">
      <label class="field-label" for="sk-act">{t('js.agent_admin.activation')}</label>
      <select id="sk-act" class="input" bind:value={editing.activation}>
        <option value="on_demand">{t('js.agent_admin.act_on_demand')}</option>
        <option value="always">{t('js.agent_admin.act_always')}</option>
      </select>
    </div>
    <div class="field"><label class="field-label" for="sk-ins">{t('js.agent_admin.instructions')}</label><textarea id="sk-ins" class="input" rows="8" required bind:value={editing.instructions}></textarea></div>
    <details class="field">
      <summary class="field-label">{t('js.agent_admin.http_tools')}</summary>
      <p class="hint">{t('js.agent_admin.http_tools_help')}</p>
      <textarea class="input mono" rows="8" bind:value={editing.httpToolsJson} placeholder={'[{"name":"lookup","description":"…","method":"GET","url":"https://…/{id}","parameters":{"id":{"type":"string"}}}]'}></textarea>
      <label class="field-label" for="sk-secret">{t('js.agent_admin.http_secret')}</label>
      <input id="sk-secret" class="input" type="password" autocomplete="new-password" bind:value={editing.http_secret} placeholder={editing.has_http_secret ? t('js.agent_admin.secret_keep') : ''} />
    </details>
    {#if error}<p class="err">{error}</p>{/if}
    <div class="actions">
      <button type="submit" class="btn btn--primary" disabled={saving}>{t('js.agent_admin.save')}</button>
      <button type="button" class="btn" onclick={() => (editing = null)}>{t('js.agent_admin.cancel')}</button>
    </div>
  </form>
{:else}
  <button type="button" class="btn btn--primary" onclick={() => edit(blank())}>{t('js.agent_admin.add_skill')}</button>
{/if}

<style>
  .item { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 12px 0; border-bottom: 1px solid var(--border); }
  .tag { font-size: 11px; background: var(--surface-chip); border-radius: 999px; padding: 2px 8px; margin-left: 6px; }
  .meta { font-size: 12px; color: var(--text-muted); margin-top: 2px; }
  .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
  .editor { margin-top: 16px; padding: 16px; border: 1px solid var(--border); border-radius: var(--radius-lg); }
  .check { display: flex; gap: 6px; align-items: center; font-size: 13px; }
  .hint { font-size: 12px; color: var(--text-muted); margin: 4px 0 8px; }
  .err { color: var(--danger); font-size: 13px; }
  .muted { color: var(--text-muted); font-size: 13px; }
  .mono { font-family: var(--font-mono, monospace); font-size: 12px; }
</style>
