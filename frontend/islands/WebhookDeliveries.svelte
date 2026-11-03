<script>
  import { api } from '../lib/api.js';
  import { pushToast } from '../lib/stores.svelte.js';

  let { webhook, deliveries: initial = [] } = $props();
  let deliveries = $state(initial);

  async function redeliver(id) {
    try {
      await api.post(`/admin/deliveries/${id}/redeliver`);
      pushToast('Redelivered', 'success');
      window.location.reload();
    } catch (e) {
      pushToast(e.error ?? 'Could not redeliver', 'error');
    }
  }
</script>

<p class="muted">{webhook.url}</p>
<table>
  <thead><tr><th>Time</th><th>Event</th><th>Status</th><th>HTTP</th><th>Attempts</th><th></th></tr></thead>
  <tbody>
    {#each deliveries as d}
      <tr>
        <td>{d.created_at}</td>
        <td>{d.event}</td>
        <td>{d.status}</td>
        <td>{d.response_code ?? '—'}</td>
        <td>{d.attempts}</td>
        <td><button type="button" onclick={() => redeliver(d.id)}>Redeliver</button></td>
      </tr>
    {/each}
  </tbody>
</table>
