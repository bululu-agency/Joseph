<script>
  import Icon from '../components/ui/Icon.svelte';
  import { buildUrl } from '../lib/url.js';
  import { t } from '../lib/i18n.js';

  let { action, csrf, old = {} } = $props();

  let name = $state(old.name ?? '');
  let type = $state(old.type ?? 'task');
  let description = $state(old.description ?? '');
  let color = $state(old.color ?? '#3B82F6');
  let currency = $state(old.currency ?? 'USD');

  const typeDefs = [
    { id: 'task', label: t('js.projects.type_task'), icon: 'kanban', desc: t('js.newproject.type_task_desc') },
    { id: 'crm', label: t('js.projects.type_crm'), icon: 'deal', desc: t('js.newproject.type_crm_desc') },
  ];

  const swatches = [
    ['#3B82F6', t('js.newproject.color_blue')], ['#6366F1', t('js.newproject.color_indigo')], ['#A855F7', t('js.newproject.color_purple')], ['#EC4899', t('js.newproject.color_pink')],
    ['#EF4444', t('js.newproject.color_red')], ['#F97316', t('js.newproject.color_orange')], ['#EAB308', t('js.newproject.color_yellow')], ['#22C55E', t('js.newproject.color_green')],
    ['#14B8A6', t('js.newproject.color_teal')], ['#64748B', t('js.newproject.color_slate')],
  ];

  const isCrm = $derived(type === 'crm');
  const trimmed = $derived(name.trim());
  const displayName = $derived(trimmed || t('js.newproject.untitled'));
  const initial = $derived((trimmed[0] || 'U').toUpperCase());
  const typeLabel = $derived(isCrm ? t('js.projects.type_crm') : t('js.projects.type_task'));
  const hint = $derived(isCrm
    ? t('js.newproject.hint_crm')
    : t('js.newproject.hint_task'));
  const previewCols = $derived(
    (isCrm
      ? [t('js.newproject.stage_lead'), t('js.newproject.stage_contacted'), t('js.newproject.stage_proposal'), t('js.newproject.stage_won')]
      : [t('js.newproject.col_backlog'), t('js.newproject.col_todo'), t('js.newproject.col_in_progress'), t('js.newproject.col_done')])
      .map((n, i) => ({ name: n, bar: i === 1 ? color : 'var(--border-subtle)' }))
  );
</script>

<main class="newproject">
  <header class="newproject__header">
    <nav aria-label={t('js.newproject.breadcrumb')} class="breadcrumb">
      <a href={buildUrl('/projects')}>{t('js.projects.title')}</a>
      <Icon name="chevron-right" size={14} strokeWidth={1.8} />
      <span aria-current="page" style="color:var(--text)">{t('js.projects.new')}</span>
    </nav>
    <h1 class="newproject__title">{t('js.projects.new')}</h1>
  </header>

  <div class="newproject__layout">
    <form id="newproject-form" method="post" {action} class="card-surface newproject__form">
      <input type="hidden" name="_token" value={csrf} />
      <input type="hidden" name="type" value={type} />
      <input type="hidden" name="color" value={color} />

      <div class="newproject__body">
        <div class="field">
          <label for="p-name" class="field-label">{t('js.newproject.name')}</label>
          <input id="p-name" name="name" type="text" placeholder={t('js.newproject.name_placeholder')} bind:value={name} class="input" required />
        </div>

        <fieldset class="fieldset">
          <legend class="field-label">{t('js.newproject.type')}</legend>
          <div class="type-grid">
            {#each typeDefs as td}
              <button type="button" class="type-card" class:type-card--active={type === td.id} onclick={() => (type = td.id)} aria-pressed={type === td.id}>
                <span class="type-card__icon"><Icon name={td.icon} size={20} strokeWidth={1.8} /></span>
                <span class="type-card__text">
                  <span style="font-weight:600;font-size:15px">{td.label}</span>
                  <span style="font-size:13px;line-height:1.45;color:var(--text-secondary)">{td.desc}</span>
                </span>
                <span class="type-card__radio"></span>
              </button>
            {/each}
          </div>
        </fieldset>

        <div class="field">
          <div style="display:flex;justify-content:space-between;align-items:baseline">
            <label for="p-desc" class="field-label">{t('js.newproject.description')}</label>
            <span style="font-size:13px;color:var(--text-muted)">{t('js.newproject.optional')}</span>
          </div>
          <textarea id="p-desc" name="description" rows="4" placeholder={t('js.newproject.description_placeholder')} class="input" bind:value={description}></textarea>
        </div>

        <fieldset class="fieldset">
          <legend class="field-label">{t('js.newproject.color')}</legend>
          <div class="swatch-row">
            {#each swatches as [hex, label]}
              <button type="button" aria-label={label} aria-pressed={hex === color} class="swatch" class:swatch--active={hex === color} style="background:{hex}" onclick={() => (color = hex)}></button>
            {/each}
            <span class="swatch-hex">{color}</span>
          </div>
        </fieldset>

        {#if isCrm}
          <div class="field">
            <label for="p-cur" class="field-label">{t('js.newproject.currency')}</label>
            <div style="position:relative;max-width:280px">
              <select id="p-cur" name="currency" class="input" style="appearance:none;padding-right:40px" bind:value={currency}>
                <option value="USD">{t('js.newproject.currency_usd')}</option>
                <option value="EUR">{t('js.newproject.currency_eur')}</option>
                <option value="GBP">{t('js.newproject.currency_gbp')}</option>
                <option value="MXN">{t('js.newproject.currency_mxn')}</option>
              </select>
              <Icon name="chevron-down" size={16} class="select-chevron" />
            </div>
            <span style="font-size:13px;color:var(--text-muted)">{t('js.newproject.currency_hint')}</span>
          </div>
        {/if}
      </div>

      <div class="newproject__footer">
        <a href={buildUrl('/projects')} class="btn btn--ghost">{t('js.newproject.cancel')}</a>
        <button type="submit" class="btn btn--primary">{t('js.newproject.create')}</button>
      </div>
    </form>

    <aside aria-label={t('js.newproject.preview')} class="newproject__preview">
      <p class="eyebrow">{t('js.newproject.preview')}</p>
      <div class="card-surface preview-card">
        <div style="display:flex;align-items:center;gap:12px">
          <span class="tile" style="width:36px;height:36px;font-size:15px;background:{color};color:#fff;text-shadow:0 1px 1px rgba(0,0,0,.25)">{initial}</span>
          <span style="display:flex;flex-direction:column;gap:2px;min-width:0">
            <span style="font-size:16px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{displayName}</span>
            <span style="font-size:13px;color:var(--text-muted)">{typeLabel}</span>
          </span>
        </div>
        <div style="display:flex;gap:6px">
          {#each previewCols as pc}
            <span style="flex:1;display:flex;flex-direction:column;gap:6px">
              <span style="height:4px;border-radius:99px;background:{pc.bar}"></span>
              <span style="font-size:11px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{pc.name}</span>
            </span>
          {/each}
        </div>
      </div>
      <p style="margin:0;font-size:13px;line-height:1.5;color:var(--text-secondary)">{hint}</p>
    </aside>
  </div>

  <!-- Mobile sticky footer: preview + submit (Cancel lives in the mobile header) -->
  <div class="newproject__mobilebar">
    <span class="tile" style="width:36px;height:36px;background:{color};color:#fff;text-shadow:0 1px 1px rgba(0,0,0,.25)">{initial}</span>
    <span style="flex:1;min-width:0;display:flex;flex-direction:column;gap:1px">
      <span style="font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{displayName}</span>
      <span style="font-size:12px;color:var(--text-muted)">{typeLabel}</span>
    </span>
    <button type="submit" form="newproject-form" class="btn btn--primary">{t('js.newproject.create_short')}</button>
  </div>
</main>

<style>
  .newproject { display: flex; flex-direction: column; gap: 28px; position: relative; }
  @media (min-width: 861px) { .newproject { max-width: 1040px; margin: 0 auto; } }
  @media (max-width: 860px) { .newproject { padding: 0 0 100px; background: var(--surface); min-height: 100%; } }

  .newproject__header { display: flex; flex-direction: column; gap: 14px; }
  @media (max-width: 860px) { .newproject__header { display: none; } }
  .breadcrumb { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-muted); }
  .breadcrumb a { color: var(--text-secondary); }
  .newproject__title { margin: 0; font-size: 34px; line-height: 1.1; font-weight: 600; letter-spacing: -0.03em; }

  .newproject__layout { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 24px; }
  .newproject__form { flex: 999 1 480px; min-width: 0; display: flex; flex-direction: column; }
  .newproject__body { display: flex; flex-direction: column; gap: 26px; padding: 28px; }
  @media (max-width: 860px) { .newproject__body { padding: 24px 20px; gap: 26px; } .newproject__form { border: 0; border-radius: 0; } }

  .newproject__footer {
    display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; padding: 16px 28px;
    border-top: 1px solid var(--border-subtle); background: var(--surface-sunken);
    border-radius: 0 0 var(--radius-2xl) var(--radius-2xl);
  }
  @media (max-width: 860px) { .newproject__footer { display: none; } }

  .field { display: flex; flex-direction: column; gap: 8px; }
  .fieldset { margin: 0; padding: 0; border: 0; display: flex; flex-direction: column; gap: 10px; }

  .type-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr)); gap: 12px; }
  @media (max-width: 860px) { .type-grid { grid-template-columns: 1fr; } }
  .type-card {
    display: flex; align-items: flex-start; gap: 14px; padding: 16px; text-align: left;
    border-radius: var(--radius-lg); cursor: pointer; background: var(--surface-sunken);
    border: 1.5px solid var(--border-input); color: var(--text);
  }
  .type-card--active { background: var(--surface); border-color: var(--text); }
  .type-card__icon {
    width: 38px; height: 38px; flex: none; border-radius: var(--radius-lg); background: var(--surface-chip);
    display: flex; align-items: center; justify-content: center;
  }
  .type-card__text { flex: 1; display: flex; flex-direction: column; gap: 4px; }
  .type-card__radio {
    width: 18px; height: 18px; flex: none; box-sizing: border-box; border-radius: 50%;
    border: 1.5px solid #B9BBC0;
  }
  .type-card--active .type-card__radio { border: 5px solid var(--text); }

  .swatch-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
  .swatch { width: 32px; height: 32px; padding: 0; border: 0; border-radius: 50%; cursor: pointer; box-shadow: inset 0 0 0 1px rgba(0,0,0,.08); }
  .swatch--active { box-shadow: 0 0 0 2px var(--surface), 0 0 0 4px var(--text); }
  .swatch-hex { margin-left: 6px; font-family: var(--font-mono); font-size: 13px; color: var(--text-secondary); }
  :global(.select-chevron) { position: absolute; right: 14px; top: 14px; pointer-events: none; color: var(--text-secondary); }

  .newproject__preview { flex: 1 1 300px; display: flex; flex-direction: column; gap: 12px; }
  @media (max-width: 860px) { .newproject__preview { display: none; } }
  .preview-card { padding: 20px; display: flex; flex-direction: column; gap: 20px; }

  .newproject__mobilebar { display: none; }
  @media (max-width: 860px) {
    .newproject__mobilebar {
      display: flex; align-items: center; gap: 12px; position: fixed; left: 0; right: 0; bottom: 0;
      padding: 12px 20px calc(env(safe-area-inset-bottom, 0px) + 12px); border-top: 1px solid var(--border-subtle);
      background: var(--surface); z-index: 30;
    }
  }
</style>
