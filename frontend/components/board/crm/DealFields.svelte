<script>
  import { t } from '../../../lib/i18n.js';

  let { task, currency, canEdit, onSave } = $props();

  let dealValue = $state(task.deal_value ?? '');
  let opportunityCost = $state(task.opportunity_cost ?? '');
  let probability = $state(task.probability ?? 50);
  let expectedClose = $state(task.expected_close ?? '');

  function save(field, value) {
    onSave({ [field]: value === '' ? null : value });
  }
</script>

<div class="deal-fields">
  <p class="eyebrow">{t('js.crm.deal')}</p>
  <div class="deal-fields__row">
    <div class="field">
      <label for="deal-value" class="field-label">{t('js.crm.deal_value', { currency })}</label>
      <input id="deal-value" type="number" step="0.01" class="input" disabled={!canEdit} bind:value={dealValue} onblur={() => save('deal_value', dealValue)} />
    </div>
    <div class="field">
      <label for="opp-cost" class="field-label">{t('js.crm.opportunity_cost')}</label>
      <input id="opp-cost" type="number" step="0.01" class="input" disabled={!canEdit} bind:value={opportunityCost} onblur={() => save('opportunity_cost', opportunityCost)} />
    </div>
  </div>
  <div class="field">
    <label for="probability" class="field-label">{t('js.crm.win_probability', { probability })}</label>
    <input id="probability" type="range" min="0" max="100" class="deal-fields__range" bind:value={probability} onchange={() => save('probability', Number(probability))} disabled={!canEdit} />
  </div>
  <div class="field">
    <label for="expected-close" class="field-label">{t('js.crm.expected_close')}</label>
    <input id="expected-close" type="date" class="input" disabled={!canEdit} bind:value={expectedClose} onblur={() => save('expected_close', expectedClose)} />
  </div>
</div>

<style>
  .deal-fields { display: flex; flex-direction: column; gap: 14px; }
  .deal-fields__row { display: flex; gap: 12px; }
  .deal-fields__row .field { flex: 1; }
  .field { display: flex; flex-direction: column; gap: 6px; }
  .deal-fields__range { width: 100%; accent-color: var(--accent); }
</style>
