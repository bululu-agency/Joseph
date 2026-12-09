<script>
  import Icon from '../components/ui/Icon.svelte';
  import { buildUrl } from '../lib/url.js';
  import { money, shortDate } from '../lib/format.js';
  import { t, formatDate } from '../lib/i18n.js';

  let { userName, summaries = [], openTasks = [] } = $props();

  const today = new Date();
  const dateLabel = formatDate(today, { weekday: 'long', month: 'long', day: 'numeric' });
  const firstName = (userName || '').split(' ')[0] || userName;
  const hour = today.getHours();
  const greeting = hour < 12 ? t('js.home.greeting_morning', { name: firstName }) : hour < 18 ? t('js.home.greeting_afternoon', { name: firstName }) : t('js.home.greeting_evening', { name: firstName });

  // One random Joseph Pilates quote per visit, in the user's language.
  const quotes = [
    t('js.home.quote_1'), t('js.home.quote_2'), t('js.home.quote_3'), t('js.home.quote_4'), t('js.home.quote_5'),
    t('js.home.quote_6'), t('js.home.quote_7'), t('js.home.quote_8'), t('js.home.quote_9'), t('js.home.quote_10'),
  ];
  const quote = quotes[Math.floor(Math.random() * quotes.length)];

  function priorityLabel(p) {
    switch (p) {
      case 'low': return t('js.home.priority_low');
      case 'normal': return t('js.home.priority_normal');
      case 'high': return t('js.home.priority_high');
      case 'urgent': return t('js.home.priority_urgent');
      default: return p.charAt(0).toUpperCase() + p.slice(1);
    }
  }
</script>

<main class="home">
  <header class="home__header">
    <div class="home__intro">
      <p class="eyebrow">{dateLabel}</p>
      <h1 class="home__title">{greeting}</h1>
      <figure class="home__quote">
        <blockquote>{quote}</blockquote>
        <figcaption>— {t('js.home.quote_author')}</figcaption>
      </figure>
    </div>
    <a href={buildUrl('/projects/create')} class="btn btn--primary">
      <Icon name="plus" size={16} strokeWidth={2} /> {t('js.projects.new')}
    </a>
  </header>

  <section aria-labelledby="h-projects" class="home__section">
    <div class="home__section-head">
      <h2 id="h-projects">{t('js.home.your_projects')}</h2>
      <a href={buildUrl('/projects')}>{t('js.home.view_all')}</a>
    </div>
    <div class="project-grid">
      {#each summaries as p (p.id)}
        <a href={buildUrl(`/projects/${p.id}`)} class="project-card lift">
          <div class="project-card__top">
            <div style="display:flex;align-items:center;gap:12px;min-width:0">
              <span class="tile" style="width:36px;height:36px;font-size:15px">{p.initial}</span>
              <div style="display:flex;flex-direction:column;gap:2px;min-width:0">
                <span style="font-size:16px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{p.name}</span>
                <span style="font-size:13px;color:var(--text-muted)">{p.type === 'crm' ? t('js.projects.type_crm') : t('js.projects.type_task')}</span>
              </div>
            </div>
            <span class="avatar avatar--md" title={p.ownerName}>{p.ownerInitials}</span>
          </div>
          <div class="project-card__stats">
            <div class="project-card__row">
              <span style="color:var(--text-secondary)">{t('js.home.open_tasks_count', { count: p.totalTasks })}</span>
              <span style="font-family:var(--font-mono);color:var(--text-muted)">{t('js.home.done_percent', { percent: p.donePercent })}</span>
            </div>
            <div class="progress-track">
              <span class="progress-fill" style="width:{p.donePercent}%;background:{p.color}"></span>
            </div>
            <div class="legend-row">
              {#each p.breakdown as b}
                <span class="legend-item"><span class="legend-dot" style="background:{b.color}"></span>{b.name} {b.count}</span>
              {/each}
            </div>
          </div>
        </a>
      {/each}
      <a href={buildUrl('/projects/create')} class="project-card project-card--new lift">
        <span class="project-card__new-icon"><Icon name="plus" size={18} strokeWidth={1.8} /></span>
        <div style="display:flex;flex-direction:column;gap:2px">
          <span style="font-weight:600;font-size:15px">{t('js.projects.new')}</span>
          <span style="font-size:13px;color:var(--text-muted)">{t('js.home.new_project_hint')}</span>
        </div>
      </a>
    </div>
  </section>

  <section aria-labelledby="h-tasks" class="home__section">
    <div class="home__section-head">
      <h2 id="h-tasks">{t('js.home.open_tasks')}</h2>
      <span style="font-size:13px;color:var(--text-muted)">{t('js.home.across_projects')}</span>
    </div>
    {#if openTasks.length === 0}
      <div class="empty-note">{t('js.home.nothing_open')}</div>
    {:else}
      <div class="card-surface task-list">
        {#each openTasks as task (task.id)}
          <a href={buildUrl(`/projects/${task.projectId}?task=${task.id}`)} class="task-row">
            <span class="task-row__dot" style="border-color:{task.projectColor}"></span>
            <span class="task-row__title">{task.title}</span>
            <span class="chip"><span class="chip-dot" style="background:{task.projectColor}"></span>{task.projectName}</span>
            <span class="task-row__meta">{task.columnName}</span>
            <span class="task-row__priority"><Icon name="flag" size={14} strokeWidth={1.8} />{priorityLabel(task.priority)}</span>
            {#if task.assigneeName}
              <span class="avatar avatar--sm" title={task.assigneeName}>{task.assigneeName.split(' ').map((w) => w[0]).join('').slice(0,2).toUpperCase()}</span>
            {:else}
              <span class="avatar avatar--dashed avatar--sm" title={t('js.home.unassigned')}><Icon name="user-circle" size={12} strokeWidth={2} /></span>
            {/if}
          </a>
        {/each}
      </div>
    {/if}
  </section>
</main>

<style>
  .home { display: flex; flex-direction: column; gap: 32px; }
  @media (min-width: 861px) { .home { gap: 40px; max-width: 1120px; margin: 0 auto; } }
  @media (max-width: 860px) { .home { padding: 12px 20px 28px; } }

  .home__header { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px; }
  @media (max-width: 860px) { .home__header > a.btn { display: none; } }
  .home__intro { display: flex; flex-direction: column; gap: 2px; max-width: 640px; }
  .home__quote { margin: 12px 0 0; padding-left: 14px; border-left: 3px solid var(--brand); }
  .home__quote blockquote { margin: 0; font-size: 14px; line-height: 1.5; font-style: italic; color: var(--text-secondary); }
  .home__quote figcaption { margin-top: 4px; font-size: 12px; color: var(--text-muted); }
  .home__title { margin: 0; font-size: 28px; line-height: 1.15; font-weight: 600; letter-spacing: -0.03em; }
  @media (min-width: 861px) { .home__title { font-size: 34px; line-height: 1.1; } }

  .home__section { display: flex; flex-direction: column; gap: 14px; }
  .home__section-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; }
  .home__section-head h2 { margin: 0; font-size: 16px; font-weight: 600; letter-spacing: -0.01em; }

  .project-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(320px, 100%), 1fr)); gap: 16px; }

  .project-card {
    display: flex; flex-direction: column; gap: 18px; padding: 18px 20px;
    background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-xl);
    text-decoration: none; color: var(--text);
  }
  .lift { transition: border-color .12s, box-shadow .12s; }
  .lift:hover { border-color: var(--border-hover); box-shadow: var(--shadow-md); }
  .project-card__top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
  .project-card__stats { display: flex; flex-direction: column; gap: 10px; }
  .project-card__row { display: flex; justify-content: space-between; font-size: 13px; }
  .progress-track { height: 6px; border-radius: 99px; background: var(--border-subtle); overflow: hidden; }
  .progress-fill { display: block; height: 100%; }
  .legend-row { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12px; color: var(--text-muted); }
  .legend-item { display: flex; align-items: center; gap: 6px; }
  .legend-dot { width: 7px; height: 7px; border-radius: 50%; flex: none; }
  @media (max-width: 860px) { .legend-row { display: none; } }

  .project-card--new {
    align-items: flex-start; justify-content: center; gap: 12px; min-height: 160px;
    border: 1.5px dashed var(--border-strong);
  }
  .project-card__new-icon {
    width: 36px; height: 36px; border-radius: var(--radius-lg); background: var(--surface);
    border: 1px solid var(--border-input); display: flex; align-items: center; justify-content: center;
  }

  .task-list { display: flex; flex-direction: column; }
  .task-row {
    display: flex; flex-wrap: wrap; align-items: center; gap: 12px 20px; padding: 14px 18px;
    text-decoration: none; color: var(--text); border-bottom: 1px solid var(--border-subtle);
  }
  .task-row:last-child { border-bottom: 0; }
  .task-row:hover { background: #FAFAF8; }
  .task-row__dot { width: 16px; height: 16px; flex: none; border-radius: 50%; border: 1.8px solid; box-sizing: border-box; }
  .task-row__title { flex: 1 1 180px; font-weight: 500; }
  .task-row__meta { font-size: 13px; color: var(--text-secondary); width: 90px; }
  .task-row__priority { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: var(--text-secondary); width: 80px; }
  @media (max-width: 860px) {
    .task-row__meta, .task-row__priority { display: none; }
  }

  .empty-note {
    padding: 28px; text-align: center; color: var(--text-muted);
    border: 1.5px dashed var(--border-strong); border-radius: var(--radius-xl);
  }
</style>
