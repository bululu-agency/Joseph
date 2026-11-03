<script>
  import Modal from '../ui/Modal.svelte';
  import DealFields from './crm/DealFields.svelte';
  import ContactPicker from './crm/ContactPicker.svelte';
  import InteractionTimeline from './crm/InteractionTimeline.svelte';
  import { api } from '../../lib/api.js';
  import { pushToast } from '../../lib/stores.svelte.js';

  let { taskId, projectId, isCrm, currency, members, labels, columns, canEdit, onClose, onUpdated } = $props();

  let detail = $state(null);
  let tab = $state('details');
  let saving = $state(false);
  let savedFlash = $state(false);

  async function load() {
    const data = await api.get(`/api/tasks/${taskId}`);
    detail = data;
  }
  load();

  async function saveField(fields) {
    if (!canEdit) return;
    saving = true;
    try {
      const data = await api.patch(`/api/tasks/${taskId}`, fields);
      detail.task = data.task;
      onUpdated(data.task);
      savedFlash = true;
      setTimeout(() => (savedFlash = false), 1200);
    } catch (e) {
      pushToast(e.error ?? 'Could not save', 'error');
    } finally {
      saving = false;
    }
  }

  async function addComment(body) {
    const data = await api.post(`/api/tasks/${taskId}/comments`, { body });
    detail.comments = [...detail.comments, data.comment];
  }

  let newComment = $state('');
  async function submitComment() {
    if (!newComment.trim()) return;
    await addComment(newComment);
    newComment = '';
    load();
  }

  function onContactSelect(contact) {
    detail.task.crm_contact = contact;
    saveField({ crm_contact_id: contact?.id ?? null });
  }

  function onInteractionLogged(interaction) {
    detail.interactions = [interaction, ...detail.interactions];
  }
</script>

{#if detail}
  <Modal title={detail.task.title} {onClose}>
    <nav class="tabs">
      <button type="button" class:tab--active={tab === 'details'} onclick={() => (tab = 'details')}>Details</button>
      <button type="button" class:tab--active={tab === 'activity'} onclick={() => (tab = 'activity')}>Activity</button>
      {#if isCrm}
        <button type="button" class:tab--active={tab === 'deal'} onclick={() => (tab = 'deal')}>Deal</button>
        <button type="button" class:tab--active={tab === 'interactions'} onclick={() => (tab = 'interactions')}>Interactions</button>
      {/if}
      {#if savedFlash}<span class="saved-flash">Saved</span>{/if}
    </nav>

    {#if tab === 'details'}
      <div class="field">
        <label for="title">Title</label>
        <input id="title" type="text" bind:value={detail.task.title} disabled={!canEdit} onblur={() => saveField({ title: detail.task.title })} />
      </div>
      <div class="field">
        <label for="desc">Description</label>
        <textarea id="desc" bind:value={detail.task.description} disabled={!canEdit} onblur={() => saveField({ description: detail.task.description })}></textarea>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="assignee">Assignee</label>
          <select id="assignee" bind:value={detail.task.assignee_id} disabled={!canEdit} onchange={() => saveField({ assignee_id: detail.task.assignee_id })}>
            <option value={null}>Unassigned</option>
            {#each members as m}<option value={m.id}>{m.name}</option>{/each}
          </select>
        </div>
        <div class="field">
          <label for="priority">Priority</label>
          <select id="priority" bind:value={detail.task.priority} disabled={!canEdit} onchange={() => saveField({ priority: detail.task.priority })}>
            <option value="low">Low</option>
            <option value="normal">Normal</option>
            <option value="high">High</option>
            <option value="urgent">Urgent</option>
          </select>
        </div>
        <div class="field">
          <label for="due">Due date</label>
          <input id="due" type="date" bind:value={detail.task.due_date} disabled={!canEdit} onchange={() => saveField({ due_date: detail.task.due_date })} />
        </div>
      </div>

      <h3>Comments</h3>
      {#each detail.comments as c}
        <div class="comment"><strong>{c.user_name}</strong>: {c.body} <span class="muted">· {c.created_at}</span></div>
      {/each}
      {#if canEdit}
        <div class="comment-form">
          <textarea placeholder="Add a comment…" bind:value={newComment}></textarea>
          <button type="button" onclick={submitComment}>Comment</button>
        </div>
      {/if}
    {:else if tab === 'activity'}
      {#each detail.activity as a}
        <div class="activity-row">
          <strong>{a.actor_name ?? 'Unknown'}</strong> {a.type}
          {#if a.source === 'mcp'}<span class="agent-badge" title="via agent">🤖</span>{/if}
          <span class="muted">· {a.created_at}</span>
        </div>
      {/each}
    {:else if tab === 'deal'}
      <DealFields task={detail.task} {currency} {canEdit} onSave={saveField} />
      <ContactPicker {projectId} contact={detail.task.crm_contact} onSelect={onContactSelect} />
    {:else if tab === 'interactions'}
      <InteractionTimeline taskId={detail.task.id} interactions={detail.interactions} {canEdit} onLogged={onInteractionLogged} />
    {/if}
  </Modal>
{/if}

<style>
  .tabs { display: flex; gap: 12px; border-bottom: 1px solid var(--color-border, #e2e8f0); margin-bottom: 16px; align-items: center; }
  .tabs button { background: none; border: none; padding: 8px 0; cursor: pointer; border-bottom: 2px solid transparent; }
  .tab--active { border-bottom-color: #3b82f6; font-weight: 600; }
  .saved-flash { margin-left: auto; color: #059669; font-size: 12px; }
  .field { margin-bottom: 14px; }
  .field-row { display: flex; gap: 12px; }
  .field-row .field { flex: 1; }
  .comment { padding: 6px 0; border-bottom: 1px solid var(--color-border, #e2e8f0); font-size: 13px; }
  .comment-form { display: flex; gap: 8px; margin-top: 10px; align-items: flex-start; }
  .activity-row { padding: 6px 0; font-size: 13px; }
  .muted { color: var(--color-muted, #64748b); }
  .agent-badge { font-size: 12px; }
</style>
