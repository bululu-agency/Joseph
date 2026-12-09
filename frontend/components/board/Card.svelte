<script>
  import Icon from '../ui/Icon.svelte';
  import { money, shortDate } from '../../lib/format.js';
  import { draggable } from '../../lib/dnd.js';
  import { formatPropertyValue } from '../../lib/properties.js';
  import { t } from '../../lib/i18n.js';

  let { task, members, labels, properties = [], isCrm, currency, canEdit, onOpen } = $props();

  const assignee = $derived(members.find((m) => m.id === task.assignee_id));
  const taskLabels = $derived(labels.filter((l) => task.label_ids?.includes(l.id)));
  const propertyChips = $derived(
    properties
      .map((p) => ({ property: p, text: formatPropertyValue(p, task.properties?.[p.id], members) }))
      .filter((c) => c.text !== '')
  );

  function priorityLabel(p) {
    switch (p) {
      case 'low': return t('js.priority.low');
      case 'normal': return t('js.priority.normal');
      case 'high': return t('js.priority.high');
      case 'urgent': return t('js.priority.urgent');
      default: return p.charAt(0).toUpperCase() + p.slice(1);
    }
  }

  function assigneeInitials(name) {
    return name.split(/\s+/).map((w) => w[0]).join('').slice(0, 2).toUpperCase();
  }
</script>

<div
  class="task-card"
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

  <span class="task-card__title">{task.title}</span>

  {#if isCrm}
    <div class="task-card__deal">
      <strong>{money(task.deal_value, currency)}</strong>
      {#if task.probability !== null}<span class="task-card__muted"> · {task.probability}%</span>{/if}
    </div>
    {#if task.crm_contact}<div class="task-card__muted">{task.crm_contact.name}</div>{/if}
  {/if}

  {#if propertyChips.length}
    <div class="task-card__props">
      {#each propertyChips as c}
        <span class="chip task-card__prop-chip">{c.property.name}: {c.text}</span>
      {/each}
    </div>
  {/if}

  <span class="task-card__footer">
    <span class="chip">
      <Icon name="flag" size={12} strokeWidth={2} />
      {priorityLabel(task.priority)}
    </span>
    {#if task.due_date}
      <span class="task-card__due" class:task-card__due--overdue={task.is_overdue}>
        <Icon name="calendar" size={12} strokeWidth={2} />{shortDate(task.due_date)}
      </span>
    {/if}
    {#if assignee}
      <span class="avatar avatar--sm" title={assignee.name}>{assigneeInitials(assignee.name)}</span>
    {:else}
      <span class="avatar avatar--dashed avatar--sm" title={t('js.board.unassigned')}><Icon name="user-circle" size={12} strokeWidth={2} /></span>
    {/if}
  </span>
</div>

<style>
  .task-card {
    display: flex; flex-direction: column; gap: 14px; padding: 14px;
    background: var(--surface); border: 1px solid var(--border-input); border-radius: var(--radius-lg);
    text-decoration: none; color: var(--text); box-shadow: var(--shadow-xs); cursor: grab;
    transition: border-color .12s, box-shadow .12s;
  }
  .task-card:hover { border-color: var(--border-hover); box-shadow: var(--shadow-lg); }
  .task-card--overdue { box-shadow: 0 0 0 1px var(--danger); }
  .task-card__title { font-size: 14px; font-weight: 500; line-height: 1.4; }
  .task-card__labels { display: flex; gap: 4px; flex-wrap: wrap; }
  .label-chip { font-size: 10px; padding: 2px 6px; border-radius: 4px; color: #fff; }
  .task-card__deal { font-size: 13px; }
  .task-card__muted { color: var(--text-muted); font-size: 12px; }
  .task-card__props { display: flex; flex-wrap: wrap; gap: 4px; }
  .task-card__prop-chip { font-size: 11px; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .task-card__footer { display: flex; align-items: center; gap: 8px; }
  .task-card__footer .chip { margin-right: auto; }
  .task-card__due { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; color: var(--text-muted); }
  .task-card__due--overdue { color: var(--danger); font-weight: 500; }

  :global(.card--dragging) { visibility: hidden; }
  :global(.drag-ghost) { box-shadow: var(--shadow-md); border-radius: var(--radius-lg); }
  :global(.card-placeholder) {
    background: rgba(61, 78, 214, .06); border: 1.5px dashed var(--accent); border-radius: var(--radius-lg);
  }
</style>
