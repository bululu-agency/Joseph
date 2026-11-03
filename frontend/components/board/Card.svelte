<script>
  import Avatar from '../ui/Avatar.svelte';
  import { money, shortDate } from '../../lib/format.js';
  import { draggable } from '../../lib/dnd.js';

  let { task, members, labels, isCrm, currency, canEdit, onOpen } = $props();

  const assignee = $derived(members.find((m) => m.id === task.assignee_id));
  const taskLabels = $derived(labels.filter((l) => task.label_ids?.includes(l.id)));

  const priorityClass = $derived(`priority--${task.priority}`);
</script>

<div
  class="card task-card {priorityClass}"
  class:task-card--overdue={task.is_overdue}
  use:draggable={{ type: 'card', id: task.id }}
  onclick={() => onOpen(task.id)}
  role="button"
  tabindex="0"
  onkeydown={(e) => e.key === 'Enter' && onOpen(task.id)}
>
  {#if taskLabels.length}
    <div class="task-card__labels">
      {#each taskLabels as l}
        <span class="label-chip" style="background:{l.color}">{l.name}</span>
      {/each}
    </div>
  {/if}

  <div class="task-card__title">{task.title}</div>

  {#if isCrm}
    <div class="task-card__deal">
      <strong>{money(task.deal_value, currency)}</strong>
      {#if task.probability !== null}<span class="muted"> · {task.probability}%</span>{/if}
    </div>
    {#if task.crm_contact}<div class="muted small">{task.crm_contact.name}</div>{/if}
  {/if}

  <div class="task-card__footer">
    <span class="muted small">
      {#if task.due_date}📅 {shortDate(task.due_date)}{/if}
      {#if task.comment_count}&nbsp;💬 {task.comment_count}{/if}
    </span>
    {#if assignee}<Avatar name={assignee.name} size={22} />{/if}
  </div>
</div>

<style>
  .task-card {
    padding: 10px 12px; margin-bottom: 8px; cursor: grab; border-left: 3px solid transparent;
  }
  .priority--high { border-left-color: #f59e0b; }
  .priority--urgent { border-left-color: #ef4444; }
  .task-card--overdue { outline: 1px solid #ef4444; }
  .task-card__title { font-size: 14px; font-weight: 500; margin-bottom: 6px; }
  .task-card__labels { display: flex; gap: 4px; margin-bottom: 6px; flex-wrap: wrap; }
  .label-chip { font-size: 10px; padding: 2px 6px; border-radius: 4px; color: #fff; }
  .task-card__deal { font-size: 13px; margin-bottom: 4px; }
  .task-card__footer { display: flex; justify-content: space-between; align-items: center; margin-top: 6px; }
  .muted { color: var(--color-muted, #64748b); }
  .small { font-size: 11px; }
  :global(.card--dragging) { opacity: 0.3; }
  :global(.drag-ghost) { box-shadow: 0 8px 20px rgba(0,0,0,.25); border-radius: 8px; }
  :global(.card-placeholder) { background: rgba(59,130,246,.1); border: 2px dashed #3b82f6; border-radius: 8px; margin-bottom: 8px; }
</style>
