<script>
  import Icon from '../../ui/Icon.svelte';
  import { STATUS_CATEGORIES } from '../../../lib/properties.js';
  import { t } from '../../../lib/i18n.js';

  let { property, onCreateOption, onUpdateOption, onDeleteOption, onReorderOptions } = $props();

  const PALETTE = ['#3B82F6', '#6366F1', '#A855F7', '#EC4899', '#EF4444', '#F97316', '#EAB308', '#22C55E', '#14B8A6', '#64748B'];

  let draft = $state('');

  function nextColor(current) {
    const idx = PALETTE.indexOf(current);
    return PALETTE[(idx + 1) % PALETTE.length];
  }

  function move(index, delta) {
    const ids = property.options.map((o) => o.id);
    const target = index + delta;
    if (target < 0 || target >= ids.length) return;
    [ids[index], ids[target]] = [ids[target], ids[index]];
    onReorderOptions(property.id, ids);
  }

  function submitNew(e) {
    e.preventDefault();
    const label = draft.trim();
    if (!label) return;
    onCreateOption(property.id, { label });
    draft = '';
  }
</script>

<div class="opt-editor">
  {#each property.options as option, i}
    <div class="opt-row">
      <button
        type="button"
        class="opt-dot"
        style="background:{option.color}"
        aria-label={t('js.props.change_color')}
        onclick={() => onUpdateOption(property.id, option.id, { color: nextColor(option.color) })}
      ></button>
      <input
        type="text"
        class="input opt-label"
        value={option.label}
        onblur={(e) => { if (e.target.value.trim() && e.target.value !== option.label) onUpdateOption(property.id, option.id, { label: e.target.value.trim() }); }}
      />
      {#if property.type === 'status'}
        <select
          class="input opt-category"
          value={option.category ?? 'todo'}
          onchange={(e) => onUpdateOption(property.id, option.id, { category: e.target.value })}
        >
          {#each STATUS_CATEGORIES as c}<option value={c.value}>{c.label}</option>{/each}
        </select>
      {/if}
      <button type="button" class="iconbtn" aria-label={t('js.props.move_up')} disabled={i === 0} onclick={() => move(i, -1)}>
        <Icon name="chevron-down" size={14} strokeWidth={2} class="opt-up" />
      </button>
      <button type="button" class="iconbtn" aria-label={t('js.props.move_down')} disabled={i === property.options.length - 1} onclick={() => move(i, 1)}>
        <Icon name="chevron-down" size={14} strokeWidth={2} />
      </button>
      <button type="button" class="iconbtn" aria-label={t('js.props.delete_option', { label: option.label })} onclick={() => onDeleteOption(property.id, option.id)}>
        <Icon name="trash" size={14} strokeWidth={1.8} />
      </button>
    </div>
  {/each}

  <form class="opt-add" onsubmit={submitNew}>
    <input type="text" class="input" placeholder={t('js.props.new_option')} bind:value={draft} />
    <button type="submit" class="iconbtn" aria-label={t('js.props.add_option')}><Icon name="plus" size={16} strokeWidth={2} /></button>
  </form>
</div>

<style>
  .opt-editor { display: flex; flex-direction: column; gap: 6px; padding: 8px 0 2px 28px; }
  .opt-row { display: flex; align-items: center; gap: 6px; }
  .opt-dot { width: 18px; height: 18px; border-radius: 50%; border: 0; flex: none; cursor: pointer; }
  .opt-label { flex: 1; height: 32px; min-width: 0; }
  .opt-category { height: 32px; width: auto; }
  :global(.opt-up) { transform: rotate(180deg); }
  .opt-add { display: flex; align-items: center; gap: 6px; }
  .opt-add .input { height: 32px; flex: 1; }
</style>
