<script>
  import Modal from '../../ui/Modal.svelte';
  import Icon from '../../ui/Icon.svelte';
  import PropertyOptionsEditor from './PropertyOptionsEditor.svelte';
  import { PROPERTY_TYPES, hasOptions, typeLabel } from '../../../lib/properties.js';
  import { t } from '../../../lib/i18n.js';

  let {
    properties, onCreateProperty, onUpdateProperty, onDeleteProperty, onReorderProperties,
    onCreateOption, onUpdateOption, onDeleteOption, onReorderOptions, onClose,
  } = $props();

  let expandedId = $state(null);
  let newName = $state('');
  let newType = $state('select');

  function move(index, delta) {
    const ids = properties.map((p) => p.id);
    const target = index + delta;
    if (target < 0 || target >= ids.length) return;
    [ids[index], ids[target]] = [ids[target], ids[index]];
    onReorderProperties(ids);
  }

  function submitNew(e) {
    e.preventDefault();
    const name = newName.trim();
    if (!name) return;
    onCreateProperty({ name, type: newType });
    newName = '';
  }

  function deleteProperty(property) {
    if (!window.confirm(t('js.props.confirm_delete', { name: property.name }))) return;
    onDeleteProperty(property.id);
  }
</script>

<Modal title={t('js.board.properties')} {onClose}>
  <p class="hint">{t('js.props.hint')}</p>

  <div class="props-list">
    {#each properties as property, i}
      <div class="prop-row">
        <button
          type="button"
          class="prop-row__expand"
          aria-label={hasOptions(property.type) ? t('js.props.toggle_options', { name: property.name }) : undefined}
          disabled={!hasOptions(property.type)}
          onclick={() => (expandedId = expandedId === property.id ? null : property.id)}
        >
          {#if hasOptions(property.type)}
            <Icon name="chevron-right" size={14} strokeWidth={2} class={expandedId === property.id ? 'prop-row__chevron--open' : ''} />
          {/if}
        </button>
        <input
          type="text"
          class="input prop-row__name"
          value={property.name}
          onblur={(e) => { if (e.target.value.trim() && e.target.value !== property.name) onUpdateProperty(property.id, { name: e.target.value.trim() }); }}
        />
        <span class="chip prop-row__type">{typeLabel(property.type)}</span>
        <button type="button" class="iconbtn" aria-label={t('js.props.move_up')} disabled={i === 0} onclick={() => move(i, -1)}>
          <Icon name="chevron-down" size={14} strokeWidth={2} class="opt-up" />
        </button>
        <button type="button" class="iconbtn" aria-label={t('js.props.move_down')} disabled={i === properties.length - 1} onclick={() => move(i, 1)}>
          <Icon name="chevron-down" size={14} strokeWidth={2} />
        </button>
        <button type="button" class="iconbtn" aria-label={t('js.props.delete_property', { name: property.name })} onclick={() => deleteProperty(property)}>
          <Icon name="trash" size={14} strokeWidth={1.8} />
        </button>
      </div>
      {#if expandedId === property.id && hasOptions(property.type)}
        <PropertyOptionsEditor {property} {onCreateOption} {onUpdateOption} {onDeleteOption} {onReorderOptions} />
      {/if}
    {/each}
    {#if properties.length === 0}
      <p class="props-empty">{t('js.props.none_yet')}</p>
    {/if}
  </div>

  <form class="new-prop" onsubmit={submitNew}>
    <input type="text" class="input" placeholder={t('js.props.new_name')} bind:value={newName} style="flex:1" />
    <select class="input" bind:value={newType} style="width:auto">
      {#each PROPERTY_TYPES as pt}<option value={pt.value}>{pt.label}</option>{/each}
    </select>
    <button type="submit" class="btn btn--primary"><Icon name="plus" size={16} strokeWidth={2} />{t('js.common.add')}</button>
  </form>
</Modal>

<style>
  .hint { margin: 0 0 14px; font-size: 13px; color: var(--text-muted); }
  .props-list { display: flex; flex-direction: column; gap: 2px; margin-bottom: 16px; }
  .prop-row { display: flex; align-items: center; gap: 6px; padding: 4px 0; }
  .prop-row__expand { width: 20px; height: 32px; flex: none; border: 0; background: none; cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--text-muted); }
  .prop-row__expand:disabled { visibility: hidden; }
  :global(.prop-row__chevron--open) { transform: rotate(90deg); }
  .prop-row__name { flex: 1; height: 32px; min-width: 0; }
  .prop-row__type { flex: none; font-size: 11px; }
  :global(.opt-up) { transform: rotate(180deg); }
  .props-empty { margin: 8px 0; color: var(--text-muted); font-size: 13px; }
  .new-prop { display: flex; gap: 8px; border-top: 1px solid var(--border-subtle); padding-top: 14px; }
</style>
