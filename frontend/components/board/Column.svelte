<script>
  import Card from './Card.svelte';
  import Icon from '../ui/Icon.svelte';
  import { draggable, dropzone } from '../../lib/dnd.js';
  import { t } from '../../lib/i18n.js';

  let {
    column, tasks, members, labels, properties, isCrm, currency, canEdit,
    onOpenTask, onMoveTask, onEditColumn, onCreateTask,
  } = $props();

  let lastPointer = { x: 0, y: 0 };
  let bodyEl;
  let adding = $state(false);
  let draft = $state('');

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

  function openAdd() {
    adding = true;
    draft = '';
  }
  function cancelAdd() {
    adding = false;
    draft = '';
  }
  async function submitAdd(e) {
    e?.preventDefault?.();
    const title = draft.trim();
    if (!title) return;
    await onCreateTask(column.id, title);
    draft = '';
    adding = false;
  }
  function onKeydown(e) {
    if (e.key === 'Escape') cancelAdd();
  }
</script>

<section
  aria-label={column.name}
  class="board-column"
  use:dropzone={{ type: 'card', onOver: handleOver, onDrop: handleDrop }}
>
  <div class="board-column__header" use:draggable={{ type: 'column', id: column.id }}>
    <span class="board-column__dot" style="background:{column.color}"></span>
    <h2 class="board-column__name">{column.name}</h2>
    <span class="board-column__count board-column__count--{column.wip_state}">{wipLabel}</span>
    {#if canEdit}
      <button type="button" class="iconbtn" data-no-drag aria-label={t('js.column.add_task_to', { name: column.name })} onclick={openAdd}>
        <Icon name="plus" size={16} strokeWidth={2} />
      </button>
      <button type="button" class="iconbtn" data-no-drag aria-label={t('js.column.settings', { name: column.name })} onclick={() => onEditColumn(column)}>
        <Icon name="more-horizontal" size={16} strokeWidth={2} />
      </button>
    {/if}
  </div>

  <div class="board-column__body" bind:this={bodyEl} class:column--blocked={blocked}>
    {#each tasks as task (task.id)}
      <div data-task-id={task.id}>
        <Card {task} {members} {labels} {properties} {isCrm} {currency} {canEdit} onOpen={onOpenTask} />
      </div>
    {/each}
    {#if tasks.length === 0 && !adding}
      <div class="board-column__empty">{t('js.column.empty')}</div>
    {/if}
  </div>

  {#if canEdit}
    {#if adding}
      <form class="add-task-form" onsubmit={submitAdd}>
        <label for={`new-task-${column.id}`} class="sr-only">{t('js.column.task_title')}</label>
        <input
          id={`new-task-${column.id}`}
          type="text"
          placeholder={t('js.column.task_title')}
          bind:value={draft}
          onkeydown={onKeydown}
          class="add-task-form__input"
          autofocus
        />
        <span class="add-task-form__actions">
          <button type="button" class="btn btn--ghost btn--sm" onclick={cancelAdd}>{t('js.common.cancel')}</button>
          <button type="submit" class="btn btn--primary btn--sm">{t('js.column.add_task')}</button>
        </span>
      </form>
    {:else}
      <button type="button" class="board-column__add" onclick={openAdd}>
        <Icon name="plus" size={16} strokeWidth={2} /> {t('js.column.add_task')}
      </button>
    {/if}
  {/if}
</section>

<style>
  .board-column {
    min-width: 280px; width: 280px; flex-shrink: 0; box-sizing: border-box; padding: 8px;
    background: var(--surface-muted); border-radius: var(--radius-xl); display: flex; flex-direction: column;
    gap: 8px; max-height: calc(100vh - 220px); min-height: 320px;
  }
  .board-column__header { display: flex; align-items: center; gap: 8px; height: 36px; padding: 0 4px 0 8px; cursor: grab; }
  .board-column__dot { width: 8px; height: 8px; border-radius: 50%; flex: none; }
  .board-column__name { flex: 1; margin: 0; font-size: 14px; font-weight: 600; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .board-column__count {
    min-width: 20px; height: 20px; box-sizing: border-box; padding: 0 6px; border-radius: 99px;
    background: var(--surface); color: var(--text-strong); font-family: var(--font-mono); font-size: 11px;
    display: inline-flex; align-items: center; justify-content: center;
  }
  .board-column__count--warning { background: #FDE9C8; color: #92400E; }
  .board-column__count--exceeded { background: #FBD5D5; color: #9B1C1C; }

  .board-column__body { display: flex; flex-direction: column; gap: 8px; overflow-y: auto; flex: 1; min-height: 60px; }
  .board-column__empty {
    height: 88px; display: flex; align-items: center; justify-content: center;
    border: 1.5px dashed var(--border-strong); border-radius: var(--radius-lg); color: var(--text-muted); font-size: 13px;
  }
  .board-column__add {
    display: flex; align-items: center; gap: 8px; height: 40px; padding: 0 10px; border: 0;
    border-radius: var(--radius-md); background: transparent; color: var(--text-secondary); font-weight: 500;
    cursor: pointer; text-align: left;
  }
  .board-column__add:hover { background: #EEEEEB; }

  .add-task-form {
    display: flex; flex-direction: column; gap: 8px; padding: 10px; background: var(--surface);
    border: 1.5px solid var(--accent); border-radius: var(--radius-lg);
  }
  .add-task-form__input {
    height: 36px; box-sizing: border-box; padding: 0 4px; border: 0; outline: none;
    background: transparent; color: var(--text); font-size: 14px;
  }
  .add-task-form__actions { display: flex; justify-content: flex-end; gap: 6px; }

  :global(.column--blocked) { background: rgba(217, 48, 54, .08); outline: 2px dashed var(--danger); }
  :global(.column--dragging) { opacity: .4; }
  :global(.column-placeholder) { display: inline-block; width: 280px; }
</style>
