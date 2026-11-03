<script>
  import { api } from '../lib/api.js';
  import { pushToast } from '../lib/stores.svelte.js';

  let { tokens: initial = [], canCreate = false } = $props();

  let tokens = $state(initial);
  let name = $state('');
  let scopes = $state(['read', 'write']);
  let newToken = $state(null);

  function toggleScope(s) {
    scopes = scopes.includes(s) ? scopes.filter((x) => x !== s) : [...scopes, s];
  }

  async function createToken() {
    if (!name) return;
    try {
      const data = await api.post('/api/mcp-tokens', { name, scopes });
      newToken = data.token;
      tokens = [...tokens, { id: data.id, name, scopes: scopes.join(','), request_count: 0, last_used_at: null, revoked_at: null }];
      name = '';
    } catch (e) {
      pushToast(e.error ?? 'Could not create token', 'error');
    }
  }

  async function revoke(id) {
    if (!window.confirm('Revoke this token? Any agent using it will stop working immediately.')) return;
    try {
      await api.post(`/api/mcp-tokens/${id}/revoke`);
      tokens = tokens.map((t) => (t.id === id ? { ...t, revoked_at: 'now' } : t));
    } catch (e) {
      pushToast(e.error ?? 'Could not revoke token', 'error');
    }
  }
</script>

{#if newToken}
  <div class="card new-token-banner">
    <p><strong>Copy this token now — it will not be shown again:</strong></p>
    <code>{newToken}</code>
    <button type="button" onclick={() => (newToken = null)}>Done</button>
  </div>
{/if}

{#if canCreate}
  <div class="card">
    <h2>New agent token</h2>
    <div class="field"><label for="tok-name">Name</label><input id="tok-name" type="text" bind:value={name} placeholder="Claude Code laptop" /></div>
    <div class="field">
      <label>Scopes</label>
      {#each ['read', 'write', 'crm'] as s}
        <label class="scope-check"><input type="checkbox" checked={scopes.includes(s)} onchange={() => toggleScope(s)} /> {s}</label>
      {/each}
    </div>
    <button type="button" class="primary" onclick={createToken}>Create token</button>
  </div>
{/if}

<table>
  <thead><tr><th>Name</th><th>Scopes</th><th>Requests</th><th>Last used</th><th></th></tr></thead>
  <tbody>
    {#each tokens as t}
      <tr class:revoked={t.revoked_at}>
        <td>{t.name}</td>
        <td>{t.scopes}</td>
        <td>{t.request_count}</td>
        <td>{t.last_used_at ?? 'never'}</td>
        <td>{#if !t.revoked_at}<button type="button" onclick={() => revoke(t.id)}>Revoke</button>{:else}revoked{/if}</td>
      </tr>
    {/each}
  </tbody>
</table>

<style>
  .field { margin-bottom: 10px; }
  .scope-check { margin-right: 10px; font-weight: normal; display: inline; }
  .new-token-banner { background: #d1fae5; margin-bottom: 16px; }
  .revoked { opacity: .5; }
</style>
