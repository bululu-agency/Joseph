<script>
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
  <div class="field">
    <label for="deal-value">Deal value ({currency})</label>
    <input id="deal-value" type="number" step="0.01" bind:value={dealValue} onblur={() => save('deal_value', dealValue)} />
  </div>
  <div class="field">
    <label for="opp-cost">Opportunity cost</label>
    <input id="opp-cost" type="number" step="0.01" bind:value={opportunityCost} onblur={() => save('opportunity_cost', opportunityCost)} />
  </div>
  <div class="field">
    <label for="probability">Win probability: {probability}%</label>
    <input id="probability" type="range" min="0" max="100" bind:value={probability} onchange={() => save('probability', Number(probability))} disabled={!canEdit} />
  </div>
  <div class="field">
    <label for="expected-close">Expected close</label>
    <input id="expected-close" type="date" bind:value={expectedClose} onblur={() => save('expected_close', expectedClose)} />
  </div>
</div>

<style>
  .field { margin-bottom: 12px; }
</style>
