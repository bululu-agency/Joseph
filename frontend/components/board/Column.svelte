<script>
  import Card from './Card.svelte';
  import { draggable, dropzone } from '../../lib/dnd.js';

  let {
    column, tasks, members, labels, isCrm, currency, canEdit,
    onOpenTask, onMoveTask, onEditColumn, onAddTask,
  } = $props();

  let lastPointer = { x: 0, y: 0 };
  let bodyEl;

  const wipLabel = $derived(column.wip_limit ? `${column.task_count}/${column.wip_limit}` : `${column.task_count}`);
  const blocked = $derived(column.wip_mode === 'hard' && column.wip_limit !== null && column.task_count >= column.wip_limit);

  function handleOver(x, y) {
    lastPointer = { x, y };
  }

  function handleDrop(taskId) {
    if (!bodyEl) return;
    const cardEls = [...bodyEl.querySelectorAll('[data-task-id]')];
    let beforeId = null;
    let afterId = null;

    for (const el of cardEls) {
      const rect = el.getBoundingClientRect();
      const midpoint = rect.top + rect.height / 2;
      const id = Number(el.dataset.taskId);
      if (id === taskId) continue;
      if (lastPointer.y < midpoint) {
        beforeId = id;
        break;
      }
      afterId = id;
    }

    onMoveTask(taskId, column.id, beforeId, afterId);
  }

  function handleColumnDrop() {
    // Column-level reorder is handled by the parent Board (it owns the
    // full column order); this dropzone only concerns card drops.
  }
</script>

<div
  class="board-column"
  style="--col-color:{column.color}"
  use:dropzone={{ type: 'card', onOver: handleOver, onDrop: handleDrop }}
>
  <div class="board-column__header" use:draggable={{ type: 'column', id: column.id }}>
    <span class="board-column__dot" style="background:{column.color}"></span>
    <span class="board-column__name">{column.name}</span>
    <span class="board-column__count board-column__count--{column.wip_state}">{wipLabel}</span>
    {#if canEdit}
      <button type="button" class="board-column__edit" data-no-drag onclick={() => onEditColumn(column)}>⚙</button>
    {/if}
  </div>

  <div class="board-column__body" bind:this={bodyEl} class:column--blocked={blocked}>
    {#each tasks as task (task.id)}
      <div data-task-id={task.id}>
        <Card {task} {members} {labels} {isCrm} {currency} {canEdit} onOpen={onOpenTask} />
      </div>
    {/each}
    {#if tasks.length === 0}
      <p class="muted small board-column__empty">No tasks</p>
    {/if}
  </div>

  {#if canEdit}
    <button type="button" class="board-column__add" onclick={() => onAddTask(column.id)}>+ Add task</button>
  {/if}
</div>

<style>
  .board-column {
    min-width: 280px; width: 280px; flex-shrink: 0; background: var(--color-bg, #f8fafc);
    border: 1px solid var(--color-border, #e2e8f0); border-top: 3px solid var(--col-color);
    border-radius: 8px; display: flex; flex-direction: column; max-height: calc(100vh - 220px);
  }
  .board-column__header {
    display: flex; align-items: center; gap: 6px; padding: 10px 12px; cursor: grab;
    border-bottom: 1px solid var(--color-border, #e2e8f0); font-weight: 600; font-size: 13px;
  }
  .board-column__dot { width: 8px; height: 8px; border-radius: 50%; }
  .board-column__name { flex: 1; }
  .board-column__count { font-size: 11px; padding: 2px 6px; border-radius: 10px; background: #e2e8f0; }
  .board-column__count--warning { background: #fde68a; }
  .board-column__count--exceeded { background: #fecaca; }
  .board-column__edit { background: none; border: none; cursor: pointer; opacity: .6; }
  .board-column__body { flex: 1; overflow-y: auto; padding: 10px; min-height: 60px; }
  .board-column__empty { text-align: center; padding: 12px 0; }
  .board-column__add { margin: 8px; padding: 6px; background: none; border: 1px dashed var(--color-border, #e2e8f0); border-radius: 6px; cursor: pointer; }
  :global(.column--blocked) { background: rgba(239, 68, 68, 0.08); outline: 2px dashed #ef4444; }
  :global(.column--dragging) { opacity: .4; }
  :global(.column-placeholder) { display: inline-block; width: 280px; }
</style>
