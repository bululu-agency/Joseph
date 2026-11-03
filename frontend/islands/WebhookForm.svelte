<script>
  import { api } from '../lib/api.js';
  import { pushToast } from '../lib/stores.svelte.js';

  let { webhooks: initial = [], createUrl } = $props();

  let webhooks = $state(initial);
  let name = $state('');
  let url = $state('');
  let events = $state([]);

  const availableEvents = [
    'task.created', 'task.updated', 'task.moved', 'task.assigned', 'task.deleted',
    'comment.added', 'column.wip_reached', 'column.wip_exceeded', 'deal.won', 'deal.lost',
    'crm.interaction_logged',
  ];

  function toggleEvent(ev) {
    events = events.includes(ev) ? events.filter((e) => e !== ev) : [...events, ev];
  }

  async function createWebhook() {
    const form = new FormData();
    form.set('name', name);
    form.set('url', url);
    events.forEach((e) => form.append('events[]', e));
    form.set('is_active', '1');
    form.set('_token', document.querySelector('meta[name="csrf-token"]')?.content ?? '');

    const res = await fetch(window.location.pathname, { method: 'POST', body: form, credentials: 'same-origin' });
    if (res.redirected || res.ok) {
      window.location.reload();
    } else {
      pushToast('Could not save webhook', 'error');
    }
  }

  async function testWebhook(id) {
    try {
      const data = await api.post(`/admin/settings/webhooks/${id}/test`);
      pushToast(data.ok ? `Test delivered (HTTP ${data.status})` : `Test failed: ${data.error}`, data.ok ? 'success' : 'error');
    } catch (e) {
      pushToast(e.error ?? 'Test failed', 'error');
    }
  }
</script>

<div class="webhook-form card">
  <h2>New webhook</h2>
  <div class="field"><label for="wh-name">Name</label><input id="wh-name" type="text" bind:value={name} /></div>
  <div class="field"><label for="wh-url">URL</label><input id="wh-url" type="text" bind:value={url} placeholder="https://example.com/hook" /></div>
  <div class="field">
    <label>Events</label>
    <div class="event-grid">
      {#each availableEvents as ev}
        <label class="event-check"><input type="checkbox" checked={events.includes(ev)} onchange={() => toggleEvent(ev)} /> {ev}</label>
      {/each}
    </div>
  </div>
  <button type="button" class="primary" onclick={createWebhook}>Create webhook</button>
</div>

<div class="webhook-list">
  {#each webhooks as wh}
    <div class="card webhook-row">
      <div><strong>{wh.name}</strong> <span class="muted">{wh.url}</span></div>
      <div class="muted small">{wh.events.join(', ')}</div>
      <button type="button" onclick={() => testWebhook(wh.id)}>Send test</button>
      <a href="/admin/settings/webhooks/{wh.id}/deliveries">Deliveries</a>
    </div>
  {/each}
</div>

<style>
  .field { margin-bottom: 12px; }
  .event-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 4px; }
  .event-check { font-size: 12px; font-weight: normal; }
  .webhook-row { margin-bottom: 10px; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; }
  .muted { color: var(--color-muted, #64748b); }
  .small { font-size: 12px; }
</style>
