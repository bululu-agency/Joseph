<script>
  import Column from '../components/board/Column.svelte';
  import ColumnModal from '../components/board/ColumnModal.svelte';
  import CardModal from '../components/board/CardModal.svelte';
  import MetricsStrip from '../components/board/MetricsStrip.svelte';
  import Toast from '../components/ui/Toast.svelte';
  import { api } from '../lib/api.js';
  import { pushToast } from '../lib/stores.svelte.js';
  import { dropzone } from '../lib/dnd.js';

  let { projectId } = $props();

  let board = $state(null);
  let error = $state(null);
  let editingColumn = $state(null);
  let showNewColumn = $state(false);
  let openTaskId = $state(null);
  let stripEl;

  async function load() {
    try {
      board = await api.get(`/api/projects/${projectId}/board`);
      const params = new URLSearchParams(window.location.search);
      const t = params.get('task');
      if (t) openTaskId = Number(t);
    } catch (e) {
      error = e.error ?? 'Could not load board';
    }
  }
  load();

  const isCrm = $derived(board?.project.type === 'crm');
  const canEdit = $derived(board?.permissions.edit ?? false);

  function tasksForColumn(columnId) {
    return board.tasks.filter((t) => t.column_id === columnId).sort((a, b) => a.position - b.position);
  }

  async function handleMoveTask(taskId, columnId, beforeId, afterId) {
    // optimistic update
    const task = board.tasks.find((t) => t.id === taskId);
    const prevColumnId = task.column_id;
    task.column_id = columnId;

    try {
      const data = await api.post(`/api/tasks/${taskId}/move`, {
        column_id: columnId,
        before_task_id: beforeId,
        after_task_id: afterId,
      });
      Object.assign(task, data.task);
      for (const col of data.columns) {
        const boardCol = board.columns.find((c) => c.id === col.id);
        if (boardCol) Object.assign(boardCol, col);
      }
    } catch (e) {
      task.column_id = prevColumnId;
      pushToast(e.error ?? 'Could not move task', 'error');
    }
  }

  async function handleReorderColumns(orderedIds) {
    try {
      const data = await api.post(`/api/projects/${projectId}/columns/reorder`, { ordered_ids: orderedIds });
      board.columns = data.columns.map((c) => ({ ...board.columns.find((bc) => bc.id === c.id), ...c }));
    } catch (e) {
      pushToast(e.error ?? 'Could not reorder columns', 'error');
    }
  }

  function handleColumnAreaDrop(draggedColumnId) {
    const ids = board.columns.map((c) => c.id);
    const from = ids.indexOf(draggedColumnId);
    // Simplification: dropping anywhere in the strip moves the column to
    // the end. A precise insertion-index drop (like cards) is future work.
    if (from === -1) return;
    ids.splice(from, 1);
    ids.push(draggedColumnId);
    board.columns = ids.map((id) => board.columns.find((c) => c.id === id));
    handleReorderColumns(ids);
  }

  async function handleAddTask(columnId) {
    const title = window.prompt('Task title');
    if (!title) return;
    try {
      const data = await api.post(`/api/projects/${projectId}/tasks`, { column_id: columnId, title });
      board.tasks.push(data.task);
      const col = board.columns.find((c) => c.id === columnId);
      Object.assign(col, data.column);
    } catch (e) {
      pushToast(e.error ?? 'Could not create task', 'error');
    }
  }

  async function saveColumn(fields) {
    try {
      if (editingColumn) {
        const data = await api.patch(`/api/columns/${editingColumn.id}`, fields);
        Object.assign(editingColumn, data.column);
      } else {
        const data = await api.post(`/api/projects/${projectId}/columns`, fields);
        board.columns.push({ ...data.column, task_count: 0, wip_state: 'ok' });
      }
      editingColumn = null;
      showNewColumn = false;
    } catch (e) {
      pushToast(e.error ?? 'Could not save column', 'error');
    }
  }

  async function deleteColumn(column) {
    if (!window.confirm(`Delete column "${column.name}"? Tasks must be moved first if it's not empty.`)) return;
    try {
      await api.del(`/api/columns/${column.id}`);
      board.columns = board.columns.filter((c) => c.id !== column.id);
      editingColumn = null;
    } catch (e) {
      pushToast(e.error ?? 'Could not delete column (move its tasks out first)', 'error');
    }
  }

  function handleUpdatedTask(task) {
    const idx = board.tasks.findIndex((t) => t.id === task.id);
    if (idx !== -1) board.tasks[idx] = task;
  }
</script>

<div class="board">
  {#if error}
    <p class="muted">{error}</p>
  {:else if !board}
    <p class="muted">Loading board…</p>
  {:else}
    {#if isCrm && board.metrics}
      <MetricsStrip metrics={board.metrics} />
    {/if}

    <div class="board__toolbar">
      {#if canEdit}<button type="button" onclick={() => (showNewColumn = true)}>+ Column</button>{/if}
    </div>

    <div class="board__columns" use:dropzone={{ type: 'column', onDrop: handleColumnAreaDrop }} bind:this={stripEl}>
      {#each board.columns as column (column.id)}
        <Column
          {column}
          tasks={tasksForColumn(column.id)}
          members={board.members}
          labels={board.labels}
          {isCrm}
          currency={board.project.currency}
          {canEdit}
          onOpenTask={(id) => (openTaskId = id)}
          onMoveTask={handleMoveTask}
          onEditColumn={(c) => (editingColumn = c)}
          onAddTask={handleAddTask}
        />
      {/each}
    </div>
  {/if}
</div>

{#if editingColumn || showNewColumn}
  <ColumnModal
    column={editingColumn}
    isCrm={isCrm}
    onSave={saveColumn}
    onDelete={deleteColumn}
    onClose={() => { editingColumn = null; showNewColumn = false; }}
  />
{/if}

{#if openTaskId}
  <CardModal
    taskId={openTaskId}
    {projectId}
    {isCrm}
    currency={board?.project.currency}
    members={board?.members ?? []}
    labels={board?.labels ?? []}
    columns={board?.columns ?? []}
    {canEdit}
    onClose={() => (openTaskId = null)}
    onUpdated={handleUpdatedTask}
  />
{/if}

<Toast />

<style>
  .board__toolbar { margin-bottom: 10px; }
  .board__columns { display: flex; gap: 12px; overflow-x: auto; padding-bottom: 12px; }
  @media (max-width: 768px) {
    .board__columns { flex-direction: column; }
  }
</style>
