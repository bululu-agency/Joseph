<script>
  // Renders and edits a single custom property's value. Dispatches on
  // property.type; always calls onChange with the raw value the API
  // expects for that type (option id, option id array, etc), never a
  // DOM event.
  import { t } from '../../../lib/i18n.js';

  let { property, value, canEdit, members = [], onChange } = $props();

  function toggleOption(id) {
    const current = Array.isArray(value) ? value : [];
    const next = current.includes(id) ? current.filter((v) => v !== id) : [...current, id];
    onChange(next);
  }
</script>

{#if property.type === 'text'}
  <input
    type="text"
    class="input"
    value={value ?? ''}
    disabled={!canEdit}
    onblur={(e) => onChange(e.target.value === '' ? null : e.target.value)}
  />
{:else if property.type === 'number'}
  <input
    type="number"
    class="input"
    value={value ?? ''}
    disabled={!canEdit}
    onblur={(e) => onChange(e.target.value === '' ? null : Number(e.target.value))}
  />
{:else if property.type === 'boolean'}
  <input
    type="checkbox"
    checked={!!value}
    disabled={!canEdit}
    onchange={(e) => onChange(e.target.checked)}
  />
{:else if property.type === 'date'}
  <input
    type="date"
    class="input"
    style="height:32px"
    value={value ?? ''}
    disabled={!canEdit}
    onchange={(e) => onChange(e.target.value || null)}
  />
{:else if property.type === 'select' || property.type === 'status'}
  <select
    class="input"
    style="height:32px;width:auto"
    disabled={!canEdit}
    value={value ?? ''}
    onchange={(e) => onChange(e.target.value === '' ? null : Number(e.target.value))}
  >
    <option value="">—</option>
    {#each property.options as o}<option value={o.id}>{o.label}</option>{/each}
  </select>
{:else if property.type === 'assignee'}
  <select
    class="input"
    style="height:32px;width:auto"
    disabled={!canEdit}
    value={value ?? ''}
    onchange={(e) => onChange(e.target.value === '' ? null : Number(e.target.value))}
  >
    <option value="">{t('js.board.unassigned')}</option>
    {#each members as m}<option value={m.id}>{m.name}</option>{/each}
  </select>
{:else if property.type === 'multi_select'}
  <div class="pv-chips">
    {#each property.options as o}
      <button
        type="button"
        class="pv-chip"
        class:pv-chip--active={(value || []).includes(o.id)}
        style="--chip-color:{o.color}"
        disabled={!canEdit}
        onclick={() => toggleOption(o.id)}
      >{o.label}</button>
    {/each}
    {#if property.options.length === 0}
      <span class="pv-empty">{t('js.props.no_options')}</span>
    {/if}
  </div>
{/if}

<style>
  .pv-chips { display: flex; flex-wrap: wrap; gap: 6px; }
  .pv-chip {
    height: 26px; padding: 0 10px; border-radius: 99px; border: 1.5px solid var(--border-input);
    background: transparent; color: var(--text-secondary); font-size: 12px; font-weight: 500; cursor: pointer;
  }
  .pv-chip--active { background: var(--chip-color); border-color: var(--chip-color); color: #fff; }
  .pv-chip:disabled { cursor: default; }
  .pv-empty { color: var(--text-muted); font-size: 12px; }
</style>
