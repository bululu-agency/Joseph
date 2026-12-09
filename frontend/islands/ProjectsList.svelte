<script>
  import Icon from '../components/ui/Icon.svelte';
  import { buildUrl } from '../lib/url.js';
  import { t } from '../lib/i18n.js';

  let { rows: initialRows = [], canCreate = false } = $props();

  let filter = $state('all');
  let q = $state('');
  let openMenu = $state(null);

  const filters = [
    { id: 'all', label: t('js.projects.filter_all') },
    { id: 'kanban', label: t('js.projects.filter_tasks') },
    { id: 'crm', label: t('js.projects.filter_crm') },
  ];

  const rows = $derived(
    initialRows.filter((p) =>
      (filter === 'all' || p.type === filter) &&
      p.name.toLowerCase().includes(q.trim().toLowerCase())
    )
  );
  const isEmpty = $derived(rows.length === 0);
  const emptyTitle = $derived(filter === 'crm' && !q ? t('js.projects.empty_crm') : t('js.projects.empty_match'));

  function typeLabel(type) {
    return type === 'crm' ? t('js.projects.type_crm') : t('js.projects.type_task');
  }

  function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
  }
</script>

<main class="projects-page">
  <header class="projects-page__header">
    <div>
      <h1 class="projects-page__title">{t('js.projects.title')}</h1>
      <p class="projects-page__sub">{t('js.projects.subtitle')}</p>
    </div>
    {#if canCreate}
      <a href={buildUrl('/projects/create')} class="btn btn--primary">
        <Icon name="plus" size={16} strokeWidth={2} /> {t('js.projects.new')}
      </a>
    {/if}
  </header>

  <div class="projects-page__toolbar">
    <div role="group" aria-label={t('js.projects.filter_by_type')} class="segmented">
      {#each filters as f}
        <button type="button" class="segmented__btn" class:segmented__btn--active={filter === f.id} onclick={() => (filter = f.id)}>{f.label}</button>
      {/each}
    </div>
    <div class="search-box">
      <Icon name="search" size={16} class="search-box__icon" />
      <label for="proj-search" class="sr-only">{t('js.projects.search')}</label>
      <input id="proj-search" type="search" placeholder={t('js.projects.search')} bind:value={q} class="input" style="height:42px;padding-left:36px" />
    </div>
  </div>

  {#if isEmpty}
    <div class="empty-state">
      <span class="empty-state__title">{emptyTitle}</span>
      <span class="empty-state__hint">{t('js.projects.empty_hint')}</span>
      {#if canCreate}<a href={buildUrl('/projects/create')} class="btn btn--default" style="margin-top:6px">{t('js.projects.new')}</a>{/if}
    </div>
  {:else}
    <!-- Desktop table -->
    <div class="card-surface desktop-table">
      <div class="desktop-table__head">
        <span>{t('js.projects.col_project')}</span><span>{t('js.projects.col_type')}</span><span>{t('js.projects.col_tasks')}</span><span>{t('js.projects.col_members')}</span><span style="text-align:right">{t('js.projects.col_actions')}</span>
      </div>
      {#each rows as p (p.id)}
        <div class="desktop-table__row">
          <a href={buildUrl(`/projects/${p.id}`)} class="desktop-table__name">
            <span class="tile" style="width:36px;height:36px">{p.initial}</span>
            <span style="display:flex;flex-direction:column;gap:2px;min-width:0">
              <span style="font-weight:600;font-size:15px">{p.name}</span>
              <span style="font-size:13px;color:var(--text-muted)">{p.description || t('js.projects.no_description')}</span>
            </span>
          </a>
          <span class="chip"><Icon name="kanban" size={14} strokeWidth={1.8} />{typeLabel(p.type)}</span>
          <span style="font-family:var(--font-mono);color:var(--text-strong)">{p.taskCount}</span>
          <span style="font-family:var(--font-mono);color:var(--text-strong)">{p.memberCount}</span>
          <div style="display:flex;justify-content:flex-end;gap:4px;position:relative">
            {#if p.canManage}
              <a href={buildUrl(`/projects/${p.id}/members`)} class="btn btn--ghost btn--sm">{t('js.projects.members')}</a>
              <a href={buildUrl(`/projects/${p.id}/webhooks`)} class="btn btn--ghost btn--sm">{t('js.projects.webhooks')}</a>
              <a href={buildUrl(`/projects/${p.id}/edit`)} class="btn btn--ghost btn--sm">{t('js.projects.edit')}</a>
              <button type="button" class="iconbtn" data-menu-toggle aria-label={t('js.projects.more_actions', { name: p.name })} onclick={() => (openMenu = openMenu === p.id ? null : p.id)}>
                <Icon name="more-horizontal" size={18} strokeWidth={2} />
              </button>
              {#if openMenu === p.id}
                <div class="action-menu">
                  <form method="post" action={buildUrl(`/projects/${p.id}/archive`)}>
                    <input type="hidden" name="_token" value={csrfToken()} />
                    {#if p.isArchived}<input type="hidden" name="unarchive" value="1" />{/if}
                    <button type="submit" class="action-menu__item">{p.isArchived ? t('js.projects.unarchive') : t('js.projects.archive')}</button>
                  </form>
                  <form method="post" action={buildUrl(`/projects/${p.id}/delete`)} onsubmit={(e) => { if (!confirm(t('js.projects.confirm_delete', { name: p.name }))) e.preventDefault(); }}>
                    <input type="hidden" name="_token" value={csrfToken()} />
                    <button type="submit" class="action-menu__item action-menu__item--danger">{t('js.projects.delete')}</button>
                  </form>
                </div>
              {/if}
            {:else}
              <a href={buildUrl(`/projects/${p.id}`)} class="btn btn--ghost btn--sm">{t('js.projects.open')}</a>
            {/if}
          </div>
        </div>
      {/each}
    </div>

    <!-- Mobile cards -->
    <div class="mobile-cards">
      {#each rows as p (p.id)}
        <div class="mobile-card">
          <a href={buildUrl(`/projects/${p.id}`)} class="mobile-card__top">
            <span class="tile" style="width:42px;height:42px;font-size:16px">{p.initial}</span>
            <span style="flex:1;min-width:0;display:flex;flex-direction:column;gap:3px">
              <span style="font-weight:600;font-size:16px">{p.name}</span>
              <span style="font-size:13px;color:var(--text-muted)">{typeLabel(p.type)} · {t('js.projects.task_count', { count: p.taskCount })}</span>
            </span>
            <Icon name="chevron-right" size={18} />
          </a>
          {#if p.canManage}
            <div class="mobile-card__actions">
              <a href={buildUrl(`/projects/${p.id}/members`)}><Icon name="users" size={16} strokeWidth={1.8} />{t('js.projects.members')}</a>
              <a href={buildUrl(`/projects/${p.id}/webhooks`)}><Icon name="bell" size={16} strokeWidth={1.8} />{t('js.projects.webhooks')}</a>
              <a href={buildUrl(`/projects/${p.id}/edit`)}><Icon name="pencil" size={16} strokeWidth={1.8} />{t('js.projects.edit')}</a>
            </div>
          {/if}
        </div>
      {/each}
    </div>
  {/if}
</main>

<svelte:window onclick={(e) => { if (!e.target.closest('.action-menu, [data-menu-toggle]')) openMenu = null; }} />

<style>
  .projects-page { display: flex; flex-direction: column; gap: 28px; }
  @media (min-width: 861px) { .projects-page { max-width: 1120px; margin: 0 auto; } }
  @media (max-width: 860px) { .projects-page { padding: 8px 20px 28px; gap: 14px; } }

  .projects-page__header { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px; }
  .projects-page__title { margin: 0 0 6px; font-size: 34px; line-height: 1.1; font-weight: 600; letter-spacing: -0.03em; }
  .projects-page__sub { margin: 0; color: var(--text-secondary); }
  @media (max-width: 860px) { .projects-page__header { display: none; } }

  .projects-page__toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
  @media (max-width: 860px) { .projects-page__toolbar { flex-direction: column-reverse; align-items: stretch; } }

  .segmented { display: flex; gap: 2px; padding: 3px; border-radius: var(--radius-lg); background: var(--surface-segmented); }
  @media (max-width: 860px) { .segmented { display: grid; grid-template-columns: repeat(3, 1fr); } }
  .segmented__btn {
    height: 34px; padding: 0 14px; border: 0; border-radius: var(--radius-md); cursor: pointer;
    font-weight: 500; background: transparent; color: var(--text-secondary);
  }
  .segmented__btn--active { background: var(--surface); color: var(--text); box-shadow: var(--shadow-xs); }
  @media (max-width: 860px) { .segmented__btn { height: 38px; } }

  .search-box { position: relative; flex: 0 1 300px; }
  @media (max-width: 860px) { .search-box { flex: 1 1 auto; } }
  :global(.search-box__icon) { position: absolute; left: 12px; top: 13px; color: var(--text-muted); pointer-events: none; }

  .empty-state {
    display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 56px 20px;
    text-align: center; color: var(--text-muted);
  }
  .empty-state__title { font-weight: 600; font-size: 15px; color: var(--text); }

  .desktop-table { display: none; }
  .mobile-cards { display: flex; flex-direction: column; gap: 10px; }

  @media (min-width: 861px) {
    .mobile-cards { display: none; }
    .desktop-table { display: block; overflow-x: auto; }
    .desktop-table__head, .desktop-table__row {
      display: grid; grid-template-columns: minmax(240px, 2fr) 150px 90px 110px 200px;
      align-items: center; gap: 16px; padding: 14px 20px; min-width: 760px;
    }
    .desktop-table__head {
      padding: 12px 20px; border-bottom: 1px solid var(--border-subtle); font-family: var(--font-mono);
      font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: var(--text-muted);
    }
    .desktop-table__row:hover { background: #FAFAF8; }
    .desktop-table__row + .desktop-table__row { border-top: 1px solid var(--border-subtle); }
    .desktop-table__name { display: flex; align-items: center; gap: 12px; text-decoration: none; color: var(--text); min-width: 0; }
  }

  .action-menu {
    position: absolute; top: 40px; right: 0; background: var(--surface); border: 1px solid var(--border);
    border-radius: var(--radius-lg); box-shadow: var(--shadow-md); min-width: 160px; padding: 6px; z-index: 20;
  }
  .action-menu form { margin: 0; }
  .action-menu__item {
    width: 100%; text-align: left; height: 36px; padding: 0 10px; border: 0; border-radius: var(--radius-md);
    background: transparent; cursor: pointer; font-size: 14px; color: var(--text);
  }
  .action-menu__item:hover { background: var(--surface-chip); }
  .action-menu__item--danger { color: var(--danger); }

  .mobile-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-2xl); overflow: hidden; }
  .mobile-card__top { display: flex; align-items: center; gap: 12px; padding: 16px; text-decoration: none; color: var(--text); }
  .mobile-card__actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); border-top: 1px solid var(--border-subtle); }
  .mobile-card__actions a {
    height: 46px; display: flex; align-items: center; justify-content: center; gap: 8px;
    text-decoration: none; color: var(--text-strong); font-size: 14px; font-weight: 500;
  }
  .mobile-card__actions a:first-child { border-right: 1px solid var(--border-subtle); }
</style>
