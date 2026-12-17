<script>
  import { api } from '../../lib/api.js';
  import { t } from '../../lib/i18n.js';
  import { pushToast } from '../../lib/stores.svelte.js';

  let { connections = $bindable() } = $props();

  const PROVIDERS = [
    ['anthropic', t('js.agent_admin.prov_anthropic')],
    ['openrouter', t('js.agent_admin.prov_openrouter')],
    ['openai_compatible', t('js.agent_admin.prov_openai')],
  ];
  const blank = () => ({ id: null, name: '', provider: 'anthropic', base_url: '', api_key: '', has_api_key: false, api_key_hint: null, allow_private_network: false, supports_reasoning_effort: false, timeout_sec: 120 });

  let editing = $state(null);
  let saving = $state(false);
  let testing = $state(null);
  let error = $state('');

  function edit(c) {
    editing = { ...blank(), ...c, api_key: '', allow_private_network: !!c.allow_private_network, supports_reasoning_effort: !!c.supports_reasoning_effort };
    error = '';
  }

  async function save() {
    saving = true;
    error = '';
    try {
      const body = { ...editing };
      const url = body.id ? `/api/admin/agent/connections/${body.id}` : '/api/admin/agent/connections';
      const { connection } = await (body.id ? api.patch(url, body) : api.post(url, body));
      connections = body.id ? connections.map((c) => (c.id === connection.id ? connection : c)) : [...connections, connection];
      editing = null;
      pushToast(t('js.agent_admin.saved'), 'success');
    } catch (e) {
      error = e.error ?? t('js.api.request_failed');
    } finally {
      saving = false;
    }
  }

  async function test(c) {
    testing = c.id;
    try {
      const r = await api.post(`/api/admin/agent/connections/${c.id}/test`);
      connections = connections.map((x) => (x.id === c.id ? r.connection : x));
      pushToast(r.result.ok ? t('js.agent_admin.test_ok', { count: r.result.models ?? 0 }) : (r.result.error ?? t('js.agent_admin.test_failed')), r.result.ok ? 'success' : 'error');
    } catch (e) {
      pushToast(e.error ?? t('js.api.request_failed'), 'error');
    } finally {
      testing = null;
    }
  }

  async function remove(c) {
    if (!confirm(t('js.agent_admin.confirm_delete', { name: c.name }))) return;
    await api.del(`/api/admin/agent/connections/${c.id}`);
    connections = connections.filter((x) => x.id !== c.id);
  }
</script>

<p class="muted">{t('js.agent_admin.connections_help')}</p>

{#each connections as c (c.id)}
  <div class="item">
    <div>
      <strong>{c.name}</strong>
      <span class="tag">{PROVIDERS.find((p) => p[0] === c.provider)?.[1]}</span>
      <div class="meta">{c.base_url} · {c.has_api_key ? t('js.agent_admin.key_set', { hint: c.api_key_hint ?? '' }) : t('js.agent_admin.no_key')}</div>
      {#if c.last_test_at}
        <div class="meta" class:ok={c.last_test_ok} class:bad={!c.last_test_ok}>{c.last_test_ok ? t('js.agent_admin.last_test_ok') : (c.last_test_error ?? t('js.agent_admin.test_failed'))}</div>
      {/if}
    </div>
    <div class="actions">
      <button type="button" class="btn btn--sm" onclick={() => test(c)} disabled={testing === c.id}>{testing === c.id ? t('js.agent_admin.testing') : t('js.agent_admin.test')}</button>
      <button type="button" class="btn btn--sm" onclick={() => edit(c)}>{t('js.agent_admin.edit')}</button>
      <button type="button" class="btn btn--ghost btn--sm" onclick={() => remove(c)}>{t('js.agent_admin.delete')}</button>
    </div>
  </div>
{:else}
  <p class="muted">{t('js.agent_admin.no_connections')}</p>
{/each}

{#if editing}
  <form class="editor" onsubmit={(e) => { e.preventDefault(); save(); }}>
    <div class="field">
      <label class="field-label" for="cn-name">{t('js.agent_admin.name')}</label>
      <input id="cn-name" class="input" required bind:value={editing.name} />
    </div>
    <div class="field">
      <label class="field-label" for="cn-prov">{t('js.agent_admin.provider')}</label>
      <select id="cn-prov" class="input" bind:value={editing.provider}>
        {#each PROVIDERS as [v, label]}<option value={v}>{label}</option>{/each}
      </select>
    </div>
    <div class="field">
      <label class="field-label" for="cn-url">{t('js.agent_admin.base_url')}</label>
      <input id="cn-url" class="input" bind:value={editing.base_url} placeholder={editing.provider === 'anthropic' ? 'https://api.anthropic.com' : editing.provider === 'openrouter' ? 'https://openrouter.ai/api/v1' : 'http://localhost:11434/v1'} />
    </div>
    <div class="field">
      <label class="field-label" for="cn-key">{t('js.agent_admin.api_key')}</label>
      <input id="cn-key" class="input" type="password" autocomplete="new-password" bind:value={editing.api_key} placeholder={editing.has_api_key ? t('js.agent_admin.key_keep', { hint: editing.api_key_hint ?? '' }) : ''} />
      <p class="hint">{t('js.agent_admin.key_help')}</p>
    </div>
    <div class="field">
      <label class="field-label" for="cn-timeout">{t('js.agent_admin.timeout')}</label>
      <input id="cn-timeout" class="input" type="number" min="10" max="600" bind:value={editing.timeout_sec} />
    </div>
    {#if editing.provider === 'openai_compatible'}
      <label class="check"><input type="checkbox" bind:checked={editing.supports_reasoning_effort} /> {t('js.agent_admin.supports_effort')}</label>
    {/if}
    <label class="check"><input type="checkbox" bind:checked={editing.allow_private_network} /> {t('js.agent_admin.allow_private')}</label>
    <p class="hint">{t('js.agent_admin.allow_private_help')}</p>
    {#if error}<p class="err">{error}</p>{/if}
    <div class="actions">
      <button type="submit" class="btn btn--primary" disabled={saving}>{t('js.agent_admin.save')}</button>
      <button type="button" class="btn" onclick={() => (editing = null)}>{t('js.agent_admin.cancel')}</button>
    </div>
  </form>
{:else}
  <button type="button" class="btn btn--primary" onclick={() => edit(blank())}>{t('js.agent_admin.add_connection')}</button>
{/if}

<style>
  .item { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 12px 0; border-bottom: 1px solid var(--border); }
  .tag { font-size: 11px; background: var(--surface-chip); border-radius: 999px; padding: 2px 8px; margin-left: 6px; }
  .meta { font-size: 12px; color: var(--text-muted); margin-top: 2px; word-break: break-all; }
  .ok { color: var(--status-green); }
  .bad { color: var(--danger); }
  .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
  .editor { margin-top: 16px; padding: 16px; border: 1px solid var(--border); border-radius: var(--radius-lg); }
  .check { display: flex; gap: 8px; align-items: center; font-size: 14px; margin: 8px 0; }
  .hint { font-size: 12px; color: var(--text-muted); margin: 4px 0 0; }
  .err { color: var(--danger); font-size: 13px; }
  .muted { color: var(--text-muted); font-size: 13px; }
</style>
