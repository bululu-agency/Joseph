<script>
  import { api } from '../../../lib/api.js';
  import { pushToast } from '../../../lib/stores.svelte.js';

  let { taskId, interactions = [], canEdit, onLogged } = $props();

  const icons = { call: '📞', email: '✉️', meeting: '🗓️', note: '📝', other: '•' };

  let type = $state('note');
  let subject = $state('');
  let body = $state('');
  let outcome = $state('neutral');
  let nextAction = $state('');
  let nextActionAt = $state('');

  async function logInteraction() {
    try {
      const data = await api.post(`/api/tasks/${taskId}/interactions`, {
        type, subject, body, outcome,
        next_action: nextAction || null,
        next_action_at: nextActionAt || null,
        occurred_at: new Date().toISOString().slice(0, 19).replace('T', ' '),
      });
      onLogged(data.interaction);
      subject = '';
      body = '';
      nextAction = '';
      nextActionAt = '';
    } catch (e) {
      pushToast(e.error ?? 'Could not log interaction', 'error');
    }
  }
</script>

<div class="interaction-timeline">
  {#if canEdit}
    <div class="interaction-form">
      <select bind:value={type}>
        <option value="call">Call</option>
        <option value="email">Email</option>
        <option value="meeting">Meeting</option>
        <option value="note">Note</option>
        <option value="other">Other</option>
      </select>
      <select bind:value={outcome}>
        <option value="positive">Positive</option>
        <option value="neutral">Neutral</option>
        <option value="negative">Negative</option>
      </select>
      <input type="text" placeholder="Subject" bind:value={subject} />
      <textarea placeholder="Notes" bind:value={body}></textarea>
      <input type="text" placeholder="Next action" bind:value={nextAction} />
      <input type="datetime-local" bind:value={nextActionAt} />
      <button type="button" class="primary" onclick={logInteraction}>Log interaction</button>
    </div>
  {/if}

  <div class="interaction-list">
    {#each interactions as i (i.id)}
      <div class="interaction-item">
        <span>{icons[i.type] ?? '•'}</span>
        <div>
          <div><strong>{i.subject || i.type}</strong> <span class="muted">· {i.occurred_at}</span></div>
          {#if i.body}<div class="muted">{i.body}</div>{/if}
          {#if i.next_action}<div class="next-action">Next: {i.next_action} ({i.next_action_at})</div>{/if}
        </div>
      </div>
    {/each}
  </div>
</div>

<style>
  .interaction-form { display: grid; gap: 8px; margin-bottom: 16px; }
  .interaction-item { display: flex; gap: 8px; padding: 8px 0; border-bottom: 1px solid var(--color-border, #e2e8f0); }
  .next-action { color: #b45309; font-size: 12px; }
  .muted { color: var(--color-muted, #64748b); font-size: 12px; }
</style>
