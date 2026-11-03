<script>
  import Column from '../components/board/Column.svelte';
  import ColumnModal from '../components/board/ColumnModal.svelte';
  import TaskPanel from '../components/board/TaskPanel.svelte';
  import MetricsStrip from '../components/board/MetricsStrip.svelte';
  import Icon from '../components/ui/Icon.svelte';
  import Toast from '../components/ui/Toast.svelte';
  import { api } from '../lib/api.js';
  import { buildUrl } from '../lib/url.js';
  import { pushToast } from '../lib/stores.svelte.js';
  import { dropzone } from '../lib/dnd.js';
  import { viewport } from '../lib/viewport.svelte.js';

  let { projectId, board: initialBoard } = $props();

  let board = $state(initialBoard);
  let editingColumn = $state(null);
  let showNewColumn = $state(false);
  let openTaskId = $state(null);
  let search = $state('');
  let assigneeFilter = $state('');
  let priorityFilter = $state('');
  let activeColumnId = $state(initialBoard.columns[0]?.id ?? null);

  // Deep-link support: /projects/{id}?task={id}
  const params = new URLSearchParams(window.location.search);
  const initialTask = params.get('task');
  if (initialTask) openTaskId = Number(initialTask);

  const isCrm = $derived(board.project.type === 'crm');
  const canEdit = $derived(board.permissions.edit ?? false);
  const canManage = $derived(board.permissions.manage ?? false);
  const totalTasks = $derived(board.tasks.length);
  const totalLabel = $derived(totalTasks === 1 ? '1 task' : `${totalTasks} tasks`);

  function matchesFilters(t) {
    if (search.trim() && !t.title.toLowerCase().includes(search.trim().toLowerCase())) return false;
    if (assigneeFilter === 'unassigned' && t.assignee_id) return false;
    if (assigneeFilter && assigneeFilter !== 'unassigned' && t.assignee_id !== Number(assigneeFilter)) return false;
    if (priorityFilter && t.priority !== priorityFilter) return false;
    return true;
  }

  function tasksForColumn(columnId) {
    return board.tasks.filter((t) => t.column_id === columnId && matchesFilters(t)).sort((a, b) => a.position - b.position);
  }

  const activeColumn = $derived(board.columns.find((c) => c.id === activeColumnId) ?? board.columns[0]);

  async function handleMoveTask(taskId, columnId, beforeId, afterId) {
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
    if (from === -1) return;
    ids.splice(from, 1);
    ids.push(draggedColumnId);
    board.columns = ids.map((id) => board.columns.find((c) => c.id === id));
    handleReorderColumns(ids);
  }

  async function handleCreateTask(columnId, title) {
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
        const created = { ...data.column, task_count: 0, wip_state: 'ok' };
        board.columns.push(created);
        if (activeColumnId === null) activeColumnId = created.id;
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
      if (activeColumnId === column.id) activeColumnId = board.columns[0]?.id ?? null;
      editingColumn = null;
    } catch (e) {
      pushToast(e.error ?? 'Could not delete column (move its tasks out first)', 'error');
    }
  }

  function handleUpdatedTask(task) {
    const idx = board.tasks.findIndex((t) => t.id === task.id);
    if (idx !== -1) board.tasks[idx] = task;
  }

  function handleDeletedTask(taskId) {
    board.tasks = board.tasks.filter((t) => t.id !== taskId);
    openTaskId = null;
  }
</script>

<svelte:head><title>{board.project.name} · Joseph</title></svelte:head>

<!-- Mobile header -->
<header class="mobile-header board-mobile-header">
  <a href={buildUrl('/projects')} class="iconbtn" style="width:44px;height:44px" aria-label="Back to projects"><Icon name="arrow-left" size={22} strokeWidth={2} /></a>
  <span class="tile" style="width:32px;height:32px">{board.project.name[0]?.toUpperCase()}</span>
  <span style="flex:1;min-width:0;display:flex;flex-direction:column;padding-left:6px">
    <h1 style="margin:0;font-size:18px;font-weight:600;letter-spacing:-0.01em;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{board.project.name}</h1>
    <span style="font-size:12px;color:var(--text-muted)">{isCrm ? 'CRM pipeline' : 'Task board'} · {totalLabel}</span>
  </span>
  {#if canManage}
    <a href={buildUrl(`/projects/${projectId}/edit`)} class="iconbtn" style="width:44px;height:44px" aria-label="Project settings"><Icon name="settings" size={20} strokeWidth={1.8} /></a>
  {/if}
</header>

<main class="board">
  <!-- Desktop header -->
  <header class="board__header">
    <nav aria-label="Breadcrumb" class="breadcrumb">
      <a href={buildUrl('/projects')}>Projects</a>
      <Icon name="chevron-right" size={14} strokeWidth={1.8} />
      <span aria-current="page" style="color:var(--text)">{board.project.name}</span>
    </nav>
    <div class="board__title-row">
      <div style="display:flex;align-items:center;gap:12px">
        <span class="tile" style="width:38px;height:38px;font-size:16px">{board.project.name[0]?.toUpperCase()}</span>
        <h1 style="margin:0;font-size:28px;line-height:1.1;font-weight:600;letter-spacing:-0.025em">{board.project.name}</h1>
        <span class="chip" style="background:var(--surface-segmented)">{isCrm ? 'CRM pipeline' : 'Task board'}</span>
      </div>
      <div style="display:flex;align-items:center;gap:8px">
        {#each board.members.slice(0, 4) as m}
          <span class="avatar avatar--lg" title={m.name} style="box-shadow:0 0 0 2px var(--bg)">{m.initials}</span>
        {/each}
        {#if canManage}
          <a href={buildUrl(`/projects/${projectId}/members`)} class="btn btn--default btn--sm" style="height:40px"><Icon name="users" size={16} strokeWidth={1.8} />Members</a>
          <a href={buildUrl(`/projects/${projectId}/edit`)} class="iconbtn" style="width:40px;height:40px;border:1px solid var(--border-input);border-radius:var(--radius-lg)" aria-label="Project settings"><Icon name="settings" size={17} strokeWidth={1.8} /></a>
        {/if}
      </div>
    </div>

    {#if isCrm && board.metrics}<MetricsStrip metrics={board.metrics} />{/if}

    <div class="board__toolbar">
      <div class="search-box" style="flex:0 1 260px">
        <Icon name="search" size={16} class="search-box__icon" />
        <label for="task-search" class="sr-only">Search tasks</label>
        <input id="task-search" type="search" placeholder="Search tasks" bind:value={search} class="input" style="height:40px;padding-left:36px" />
      </div>
      <select bind:value={assigneeFilter} class="input" style="height:40px;width:auto;padding-right:30px">
        <option value="">Assignee</option>
        <option value="unassigned">Unassigned</option>
        {#each board.members as m}<option value={m.id}>{m.name}</option>{/each}
      </select>
      <select bind:value={priorityFilter} class="input" style="height:40px;width:auto;padding-right:30px">
        <option value="">Priority</option>
        <option value="low">Low</option>
        <option value="normal">Normal</option>
        <option value="high">High</option>
        <option value="urgent">Urgent</option>
      </select>
      <span style="margin-left:auto;font-family:var(--font-mono);font-size:12px;color:var(--text-muted)">{totalLabel}</span>
      {#if canEdit}
        <button type="button" class="btn btn--default" style="border-style:dashed" onclick={() => (showNewColumn = true)}>
          <Icon name="plus" size={16} strokeWidth={2} /> Add column
        </button>
      {/if}
    </div>
  </header>

  {#if viewport.current}
    <!-- Mobile: column switcher + single active column -->
    <div role="group" aria-label="Columns" class="column-switcher">
      {#each board.columns as col}
        <button type="button" class="column-switcher__btn" class:column-switcher__btn--active={col.id === activeColumnId} onclick={() => (activeColumnId = col.id)} aria-pressed={col.id === activeColumnId}>
          <span style="display:flex;align-items:center;gap:6px">
            <span class="board-column__dot" style="background:{col.color}"></span>
            <span style="font-family:var(--font-mono);font-size:15px;font-weight:500">{col.task_count}</span>
          </span>
          <span class="column-switcher__label">{col.name}</span>
        </button>
      {/each}
    </div>
    {#if activeColumn}
      <div class="mobile-single-column">
        <Column
          column={activeColumn}
          tasks={tasksForColumn(activeColumn.id)}
          members={board.members}
          labels={board.labels}
          {isCrm}
          currency={board.project.currency}
          {canEdit}
          onOpenTask={(id) => (openTaskId = id)}
          onMoveTask={handleMoveTask}
          onEditColumn={(c) => (editingColumn = c)}
          onCreateTask={handleCreateTask}
        />
      </div>
    {/if}
  {:else}
    <!-- Desktop: all columns -->
    <div class="board__columns" use:dropzone={{ type: 'column', onDrop: handleColumnAreaDrop }}>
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
          onCreateTask={handleCreateTask}
        />
      {/each}
    </div>
  {/if}
</main>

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
  <TaskPanel
    taskId={openTaskId}
    {projectId}
    projectName={board.project.name}
    {isCrm}
    currency={board.project.currency}
    members={board.members}
    labels={board.labels}
    columns={board.columns}
    {canEdit}
    onClose={() => (openTaskId = null)}
    onUpdated={handleUpdatedTask}
    onDeleted={handleDeletedTask}
  />
{/if}

<Toast />

<style>
  .board-mobile-header { display: none; }
  @media (max-width: 860px) { .board-mobile-header { display: flex; } }

  .board { display: flex; flex-direction: column; gap: 22px; }
  @media (max-width: 860px) { .board { padding: 0 16px 24px; gap: 14px; } }

  .board__header { display: flex; flex-direction: column; gap: 14px; }
  @media (max-width: 860px) { .board__header { display: none; } }
  .breadcrumb { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-muted); }
  .breadcrumb a { color: var(--text-secondary); }
  .board__title-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }

  .board__toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
  .search-box { position: relative; }
  :global(.search-box__icon) { position: absolute; left: 12px; top: 12px; color: var(--text-muted); pointer-events: none; }

  .board__columns { display: flex; gap: 12px; overflow-x: auto; padding-bottom: 12px; align-items: flex-start; }

  .column-switcher {
    margin: 4px 0 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(76px, 1fr)); gap: 4px;
    padding: 4px; border-radius: var(--radius-xl); background: var(--surface-segmented);
  }
  .column-switcher__btn {
    height: 56px; min-width: 0; padding: 0 6px; border: 0; border-radius: var(--radius-lg); cursor: pointer;
    display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px;
    background: transparent; color: var(--text-secondary);
  }
  .column-switcher__btn--active { background: var(--surface); box-shadow: var(--shadow-sm); color: var(--text); }
  .column-switcher__label { max-width: 100%; font-size: 12px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .board-column__dot { width: 7px; height: 7px; border-radius: 50%; flex: none; }

  .mobile-single-column :global(.board-column) { width: 100%; min-width: 0; max-height: none; min-height: 0; }
  .mobile-single-column :global(.board-column__header) { display: none; }
  .mobile-single-column :global(.board-column__body) { flex: none; }
</style>
