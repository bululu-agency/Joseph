<script>
  import Icon from '../ui/Icon.svelte';
  import DealFields from './crm/DealFields.svelte';
  import ContactPicker from './crm/ContactPicker.svelte';
  import InteractionTimeline from './crm/InteractionTimeline.svelte';
  import PropertyValue from './properties/PropertyValue.svelte';
  import { api } from '../../lib/api.js';
  import { pushToast } from '../../lib/stores.svelte.js';
  import { buildUrl } from '../../lib/url.js';
  import { viewport } from '../../lib/viewport.svelte.js';
  import { t } from '../../lib/i18n.js';

  let {
    taskId, projectId, projectName, isCrm, currency, members, labels, columns, properties = [],
    canEdit, onClose, onUpdated, onPropertyChanged, onDeleted,
  } = $props();

  let detail = $state(null);
  let tab = $state('comments');
  let savedFlash = $state(false);
  let menuOpen = $state(false);
  let newComment = $state('');

  async function load() {
    const data = await api.get(`/api/tasks/${taskId}`);
    detail = data;
  }
  load();

  const currentColumn = $derived(detail ? columns.find((c) => c.id === detail.task.column_id) : null);

  async function saveField(fields) {
    if (!canEdit) return;
    try {
      const data = await api.patch(`/api/tasks/${taskId}`, fields);
      detail.task = data.task;
      onUpdated(data.task);
      savedFlash = true;
      setTimeout(() => (savedFlash = false), 1200);
    } catch (e) {
      pushToast(e.error ?? t('js.task.err_save'), 'error');
    }
  }

  async function savePropertyValue(property, value) {
    if (!canEdit) return;
    try {
      const data = await api.patch(`/api/tasks/${taskId}/properties/${property.id}`, { value });
      detail.values = { ...detail.values, [property.id]: data.value };
      onPropertyChanged(taskId, property.id, data.value);
    } catch (e) {
      pushToast(e.error ?? t('js.task.err_save_property'), 'error');
    }
  }

  async function submitComment() {
    if (!newComment.trim()) return;
    try {
      const data = await api.post(`/api/tasks/${taskId}/comments`, { body: newComment });
      detail.comments = [...detail.comments, data.comment];
      newComment = '';
      load();
    } catch (e) {
      pushToast(e.error ?? t('js.task.err_comment'), 'error');
    }
  }

  async function deleteTask() {
    if (!window.confirm(t('js.task.confirm_delete'))) return;
    try {
      await api.del(`/api/tasks/${taskId}`);
      pushToast(t('js.task.deleted'), 'success');
      onDeleted(taskId);
    } catch (e) {
      pushToast(e.error ?? t('js.task.err_delete'), 'error');
    }
  }

  function onContactSelect(contact) {
    detail.task.crm_contact = contact;
    saveField({ crm_contact_id: contact?.id ?? null });
  }
  function onInteractionLogged(interaction) {
    detail.interactions = [interaction, ...detail.interactions];
  }

  function currentUserInitials() {
    const name = document.querySelector('meta[name="current-user-name"]')?.content ?? '';
    return name.split(/\s+/).map((w) => w[0]).join('').slice(0, 2).toUpperCase() || '?';
  }

  function activityLine(a) {
    const actor = a.actor_name ?? t('js.task.someone');
    switch (a.type) {
      case 'created': return t('js.task.activity_created', { actor });
      case 'moved': return t('js.task.activity_moved', { actor });
      case 'commented': return t('js.task.activity_commented', { actor });
      case 'updated': return t('js.task.activity_updated', { actor });
      case 'interaction': return t('js.task.activity_interaction', { actor });
      default: return t('js.task.activity_other', { actor, type: a.type });
    }
  }
</script>

<svelte:window
  onkeydown={(e) => e.key === 'Escape' && !menuOpen && onClose()}
  onclick={(e) => { if (menuOpen && !e.target.closest('.action-menu, [data-task-menu-toggle]')) menuOpen = false; }}
/>

<div class="panel-backdrop" onclick={onClose} role="presentation"></div>

{#if detail}
  <div role="dialog" aria-modal="true" aria-labelledby="task-title-label" class="panel">
    <div class="panel__header">
      <div class="panel__crumb">
        <span class="tile" style="width:18px;height:18px;font-size:10px;font-weight:700">{projectName[0]?.toUpperCase()}</span>
        <span>{projectName}</span>
        <Icon name="chevron-right" size={14} strokeWidth={1.8} />
        {#if currentColumn}
          <span class="chip" style="background:var(--status-blue-bg);color:var(--status-blue-text)">
            <span class="chip-dot" style="background:{currentColumn.color}"></span>{currentColumn.name}
          </span>
        {/if}
      </div>
      <div style="display:flex;align-items:center;gap:2px;position:relative">
        {#if canEdit}
          <button type="button" class="iconbtn" style="width:38px;height:38px" data-task-menu-toggle aria-label={t('js.task.more_actions')} onclick={() => (menuOpen = !menuOpen)}>
            <Icon name="more-horizontal" size={18} strokeWidth={2} />
          </button>
          {#if menuOpen}
            <div class="action-menu">
              <button type="button" class="action-menu__item action-menu__item--danger" onclick={deleteTask}><Icon name="trash" size={15} strokeWidth={1.8} />{t('js.task.delete_task')}</button>
            </div>
          {/if}
        {/if}
        <button type="button" class="iconbtn" style="width:38px;height:38px" aria-label={t('js.common.close')} onclick={onClose}><Icon name="x" size={18} strokeWidth={2} /></button>
      </div>
    </div>

    <div class="panel__body">
      <div>
        <label id="task-title-label" for="task-title" class="sr-only">{t('js.column.task_title')}</label>
        <input
          id="task-title"
          type="text"
          bind:value={detail.task.title}
          disabled={!canEdit}
          onblur={() => saveField({ title: detail.task.title })}
          class="panel__title-input"
        />
      </div>

      <div class="field-grid">
        <label for="f-status" class="field-grid__label"><Icon name="clock" size={16} strokeWidth={1.8} />{t('js.task.status')}</label>
        <div class="field-grid__value">
          <select id="f-status" class="field-select" disabled={!canEdit} value={detail.task.column_id} onchange={(e) => saveField({ column_id: Number(e.target.value) })}>
            {#each columns as c}<option value={c.id}>{c.name}</option>{/each}
          </select>
        </div>

        <label for="f-assignee" class="field-grid__label"><Icon name="user-circle" size={16} strokeWidth={1.8} />{t('js.board.assignee')}</label>
        <div class="field-grid__value">
          <select id="f-assignee" class="field-select" disabled={!canEdit} value={detail.task.assignee_id ?? ''} onchange={(e) => saveField({ assignee_id: e.target.value ? Number(e.target.value) : null })}>
            <option value="">{t('js.board.unassigned')}</option>
            {#each members as m}<option value={m.id}>{m.name}</option>{/each}
          </select>
        </div>

        <label for="f-priority" class="field-grid__label"><Icon name="flag" size={16} strokeWidth={1.8} />{t('js.board.priority')}</label>
        <div class="field-grid__value">
          <select id="f-priority" class="field-select" disabled={!canEdit} value={detail.task.priority} onchange={(e) => saveField({ priority: e.target.value })}>
            <option value="low">{t('js.priority.low')}</option>
            <option value="normal">{t('js.priority.normal')}</option>
            <option value="high">{t('js.priority.high')}</option>
            <option value="urgent">{t('js.priority.urgent')}</option>
          </select>
        </div>

        <label for="f-due" class="field-grid__label"><Icon name="calendar" size={16} strokeWidth={1.8} />{t('js.task.due_date')}</label>
        <input id="f-due" type="date" class="field-date" disabled={!canEdit} value={detail.task.due_date ?? ''} onchange={(e) => saveField({ due_date: e.target.value || null })} />

        <span class="field-grid__label"><Icon name="grid" size={16} strokeWidth={1.8} />{t('js.task.project')}</span>
        <a href={buildUrl(`/projects/${projectId}`)} class="field-grid__project">
          <span class="dot" style="width:8px;height:8px;border-radius:3px;background:{currentColumn?.color ?? '#3B82F6'}"></span>
          {t('js.task.open_board')}
        </a>
      </div>

      <div class="field">
        <label for="f-desc" class="field-label">{t('js.task.description')}</label>
        <textarea id="f-desc" rows="4" placeholder={t('js.task.description_placeholder')} class="input" disabled={!canEdit} bind:value={detail.task.description} onblur={() => saveField({ description: detail.task.description })}></textarea>
      </div>

      {#if isCrm}
        <DealFields task={detail.task} {currency} {canEdit} onSave={saveField} />
        <ContactPicker {projectId} contact={detail.task.crm_contact} onSelect={onContactSelect} />
      {/if}

      {#if properties.length}
        <div class="field-grid">
          {#each properties as property}
            <span class="field-grid__label">{property.name}</span>
            <div class="field-grid__value">
              <PropertyValue
                {property}
                value={detail.values?.[property.id] ?? (property.type === 'multi_select' ? [] : null)}
                {canEdit}
                {members}
                onChange={(v) => savePropertyValue(property, v)}
              />
            </div>
          {/each}
        </div>
      {/if}

      <div class="tabs-block">
        <div role="tablist" aria-label={t('js.task.history')} class="tabs" class:tabs--segmented={viewport.current}>
          <button type="button" role="tab" aria-selected={tab === 'comments'} class="tab" class:tab--active={tab === 'comments'} onclick={() => (tab = 'comments')}>
            {t('js.task.comments')} <span class="tab__count">{detail.comments.length}</span>
          </button>
          <button type="button" role="tab" aria-selected={tab === 'activity'} class="tab" class:tab--active={tab === 'activity'} onclick={() => (tab = 'activity')}>
            {t('js.task.activity')} <span class="tab__count">{detail.activity.length}</span>
          </button>
          {#if isCrm}
            <button type="button" role="tab" aria-selected={tab === 'interactions'} class="tab" class:tab--active={tab === 'interactions'} onclick={() => (tab = 'interactions')}>
              {t('js.task.interactions')} <span class="tab__count">{detail.interactions.length}</span>
            </button>
          {/if}
        </div>

        {#if tab === 'comments'}
          <div class="comment-list">
            {#if detail.comments.length === 0}
              <p class="comment-empty">{t('js.task.no_comments')}</p>
            {/if}
            {#each detail.comments as c}
              <div class="comment">
                <span class="avatar avatar--md">{(c.user_name ?? '?').split(/\s+/).map((w) => w[0]).join('').slice(0,2).toUpperCase()}</span>
                <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:4px">
                  <span style="display:flex;align-items:baseline;gap:8px">
                    <strong>{c.user_name ?? t('js.task.unknown_user')}</strong>
                    <span style="font-size:12px;color:var(--text-muted)">{c.created_at}</span>
                  </span>
                  <span style="line-height:1.5;white-space:pre-wrap;color:#2A2B30">{c.body}</span>
                </div>
              </div>
            {/each}
          </div>
        {:else if tab === 'activity'}
          <div class="activity-list">
            {#each detail.activity as a}
              <div class="activity-row">
                <span class="activity-row__icon"><Icon name={a.type === 'created' ? 'plus' : a.type === 'commented' ? 'arrow-up' : 'clock'} size={14} strokeWidth={2} /></span>
                <span>{activityLine(a)}<span style="color:var(--text-muted)"> · {a.created_at}</span></span>
              </div>
            {/each}
          </div>
        {:else if tab === 'interactions'}
          <InteractionTimeline taskId={detail.task.id} interactions={detail.interactions} {canEdit} onLogged={onInteractionLogged} />
        {/if}
      </div>
    </div>

    {#if canEdit}
      <form class="panel__composer" onsubmit={(e) => { e.preventDefault(); submitComment(); }}>
        <span class="avatar avatar--lg" style="margin-bottom:4px">{currentUserInitials()}</span>
        <label for="f-comment" class="sr-only">{t('js.task.comment')}</label>
        <textarea id="f-comment" rows="1" placeholder={t('js.task.write_comment')} bind:value={newComment} class="composer-input"></textarea>
        <button type="submit" class="btn" style="height:42px;background:{newComment.trim() ? 'var(--text)' : 'var(--text-faint)'};color:#fff" disabled={!newComment.trim()}>
          {#if viewport.current}<Icon name="arrow-up" size={18} strokeWidth={2} />{:else}{t('js.task.post_comment')}{/if}
        </button>
      </form>
    {/if}
  </div>
{/if}


<style>
  .panel-backdrop { position: fixed; inset: 0; background: rgba(23,23,26,.32); z-index: 1000; }
  .panel {
    position: fixed; top: 0; right: 0; bottom: 0; width: min(620px, 100%); box-sizing: border-box;
    background: var(--surface); border-left: 1px solid var(--border); box-shadow: var(--shadow-panel);
    display: flex; flex-direction: column; z-index: 1001;
  }
  @media (max-width: 860px) {
    .panel { width: 100%; left: 0; }
  }

  .panel__header {
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 20px 14px 28px; border-bottom: 1px solid var(--border-subtle); flex: none;
    padding-top: max(env(safe-area-inset-top), 14px);
  }
  .panel__crumb { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-secondary); min-width: 0; }

  .panel__body { flex: 1; min-height: 0; overflow-y: auto; padding: 24px 28px 28px; display: flex; flex-direction: column; gap: 26px; }
  @media (max-width: 860px) { .panel__body { padding: 16px 16px 24px; } }

  .panel__title-input {
    width: 100%; box-sizing: border-box; margin: 0 -8px; padding: 6px 8px; border: 0; border-radius: var(--radius-md);
    background: transparent; color: var(--text); font-size: 26px; font-weight: 600; letter-spacing: -0.02em;
  }
  .panel__title-input:hover:not(:disabled), .panel__title-input:focus { background: var(--bg); }

  .field-grid { display: grid; grid-template-columns: 120px minmax(0, 1fr); align-items: center; gap: 6px 16px; }
  @media (max-width: 860px) {
    .field-grid {
      grid-template-columns: auto 1fr; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-2xl);
      overflow: hidden; gap: 0; align-items: stretch;
    }
    .field-grid > * { padding: 0 16px; min-height: 52px; display: flex; align-items: center; border-bottom: 1px solid var(--border-subtle); }
    .field-grid > *:nth-last-child(-n+2) { border-bottom: 0; }
    .field-grid__value { justify-content: flex-end; justify-self: stretch; }
    .field-grid select, .field-grid input[type="date"] { text-align: right; width: 100%; }
  }
  .field-grid__label { display: flex; align-items: center; gap: 8px; color: var(--text-secondary); }
  .field-grid__value { justify-self: start; }
  .field-select, .field-date {
    height: 38px; padding: 0 30px 0 10px; border: 0; border-radius: var(--radius-md); background: transparent;
    color: var(--text); font-weight: 500; appearance: none; cursor: pointer;
  }
  .field-select:hover:not(:disabled), .field-date:hover:not(:disabled) { background: var(--bg); }
  .field-date { font-family: var(--font-mono); font-size: 13px; color: var(--text-secondary); font-weight: 400; }
  .field-grid__project { justify-self: start; display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 10px; color: var(--text); text-decoration: none; font-weight: 500; }

  .field { display: flex; flex-direction: column; gap: 8px; }

  .tabs-block { display: flex; flex-direction: column; gap: 16px; }
  .tabs { display: flex; gap: 20px; border-bottom: 1px solid var(--border-subtle); }
  .tab {
    height: 40px; padding: 0; border: 0; margin-bottom: -1px; background: transparent; cursor: pointer;
    font-weight: 500; color: var(--text-muted); border-bottom: 2px solid transparent;
    display: inline-flex; align-items: center; gap: 6px;
  }
  .tab--active { color: var(--text); border-bottom-color: var(--accent); }
  .tab__count { font-family: var(--font-mono); font-size: 11px; color: var(--text-muted); }
  .tabs--segmented {
    border-bottom: 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(0,1fr));
    gap: 2px; padding: 3px; border-radius: var(--radius-lg); background: var(--surface-segmented);
  }
  .tabs--segmented .tab { height: 40px; border-radius: var(--radius-md); border-bottom: 0; justify-content: center; }
  .tabs--segmented .tab--active { background: var(--surface); box-shadow: var(--shadow-xs); }

  .comment-empty { margin: 0; padding: 20px 0; color: var(--text-muted); text-align: center; }
  .comment-list { display: flex; flex-direction: column; gap: 16px; }
  .comment { display: flex; gap: 12px; }

  .activity-list { display: flex; flex-direction: column; gap: 14px; }
  .activity-row { display: flex; align-items: center; gap: 12px; color: var(--text-secondary); }
  .activity-row__icon {
    width: 30px; height: 30px; flex: none; border-radius: 50%; background: var(--surface-chip); color: var(--text-secondary);
    display: flex; align-items: center; justify-content: center;
  }

  .panel__composer {
    display: flex; align-items: flex-end; gap: 12px; padding: 16px 28px; border-top: 1px solid var(--border-subtle);
    background: var(--surface-sunken); flex: none;
    padding-bottom: max(env(safe-area-inset-bottom), 16px);
  }
  @media (max-width: 860px) { .panel__composer { padding: 10px 12px; padding-bottom: max(env(safe-area-inset-bottom), 10px); } }
  .composer-input {
    flex: 1; min-width: 0; box-sizing: border-box; min-height: 42px; padding: 10px 14px; border: 1px solid var(--border-input);
    border-radius: var(--radius-lg); background: var(--surface); color: var(--text); resize: none; line-height: 1.45; font-size: 15px;
  }

  .action-menu {
    position: absolute; top: 42px; right: 0; background: var(--surface); border: 1px solid var(--border);
    border-radius: var(--radius-lg); box-shadow: var(--shadow-md); min-width: 160px; padding: 6px; z-index: 20;
  }
  .action-menu__item {
    width: 100%; display: flex; align-items: center; gap: 8px; text-align: left; height: 36px; padding: 0 10px;
    border: 0; border-radius: var(--radius-md); background: transparent; cursor: pointer; font-size: 14px; color: var(--text);
  }
  .action-menu__item:hover { background: var(--surface-chip); }
  .action-menu__item--danger { color: var(--danger); }
</style>
