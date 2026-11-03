<script>
  import Modal from '../ui/Modal.svelte';
  import ColorPicker from '../ui/ColorPicker.svelte';

  let { column = null, isCrm = false, onSave, onDelete, onClose } = $props();

  let name = $state(column?.name ?? '');
  let color = $state(column?.color ?? '#3B82F6');
  let wipLimit = $state(column?.wip_limit ?? '');
  let wipMode = $state(column?.wip_mode ?? 'soft');
  let isDone = $state(!!column?.is_done);
  let crmStage = $state(column?.crm_stage ?? 'open');

  function submit() {
    onSave({
      name,
      color,
      wip_limit: wipLimit === '' ? null : Number(wipLimit),
      wip_mode: wipMode,
      is_done: isDone,
      crm_stage: crmStage,
    });
  }
</script>

<Modal title={column ? 'Edit column' : 'New column'} {onClose}>
  <div class="field">
    <label for="col-name">Name</label>
    <input id="col-name" type="text" bind:value={name} />
  </div>
  <div class="field">
    <label for="col-color">Color</label>
    <ColorPicker value={color} onChange={(c) => (color = c)} />
  </div>
  <div class="field">
    <label for="col-wip">WIP limit (blank = none)</label>
    <input id="col-wip" type="number" min="1" bind:value={wipLimit} />
  </div>
  <div class="field">
    <label for="col-wip-mode">WIP mode</label>
    <select id="col-wip-mode" bind:value={wipMode}>
      <option value="soft">Soft (warn only)</option>
      <option value="hard">Hard (block moves)</option>
    </select>
  </div>
  <div class="field">
    <label><input type="checkbox" bind:checked={isDone} style="width:auto;display:inline" /> Marks tasks as done</label>
  </div>
  {#if isCrm}
    <div class="field">
      <label for="col-crm-stage">CRM stage</label>
      <select id="col-crm-stage" bind:value={crmStage}>
        <option value="open">Open</option>
        <option value="won">Won</option>
        <option value="lost">Lost</option>
      </select>
    </div>
  {/if}
  <div class="modal-actions">
    {#if column}
      <button type="button" class="danger" onclick={() => onDelete(column)}>Delete</button>
    {/if}
    <button type="button" class="primary" onclick={submit}>Save</button>
  </div>
</Modal>

<style>
  .field { margin-bottom: 14px; }
  .modal-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; }
</style>
