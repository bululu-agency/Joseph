<script>
  import Modal from '../ui/Modal.svelte';
  import ColorPicker from '../ui/ColorPicker.svelte';
  import { t } from '../../lib/i18n.js';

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

<Modal title={column ? t('js.column.edit_title') : t('js.column.new_title')} {onClose}>
  <div class="field">
    <label for="col-name" class="field-label">{t('js.column.name')}</label>
    <input id="col-name" type="text" class="input" bind:value={name} />
  </div>
  <div class="field">
    <span class="field-label">{t('js.column.color')}</span>
    <ColorPicker value={color} onChange={(c) => (color = c)} />
  </div>
  <div class="field-row">
    <div class="field">
      <label for="col-wip" class="field-label">{t('js.column.wip_limit')}</label>
      <input id="col-wip" type="number" min="1" placeholder={t('js.column.none')} class="input" bind:value={wipLimit} />
    </div>
    <div class="field">
      <label for="col-wip-mode" class="field-label">{t('js.column.wip_mode')}</label>
      <select id="col-wip-mode" class="input" bind:value={wipMode}>
        <option value="soft">{t('js.column.wip_soft')}</option>
        <option value="hard">{t('js.column.wip_hard')}</option>
      </select>
    </div>
  </div>
  <label class="checkbox-row">
    <input type="checkbox" bind:checked={isDone} /> {t('js.column.marks_done')}
  </label>
  {#if isCrm}
    <div class="field">
      <label for="col-crm-stage" class="field-label">{t('js.column.crm_stage')}</label>
      <select id="col-crm-stage" class="input" bind:value={crmStage}>
        <option value="open">{t('js.column.stage_open')}</option>
        <option value="won">{t('js.column.stage_won')}</option>
        <option value="lost">{t('js.column.stage_lost')}</option>
      </select>
    </div>
  {/if}
  <div class="modal-actions">
    {#if column}
      <button type="button" class="btn btn--default" style="color:var(--danger);border-color:var(--danger-bg)" onclick={() => onDelete(column)}>{t('js.common.delete')}</button>
    {/if}
    <span style="flex:1"></span>
    <button type="button" class="btn btn--ghost" onclick={onClose}>{t('js.common.cancel')}</button>
    <button type="button" class="btn btn--primary" onclick={submit}>{t('js.common.save')}</button>
  </div>
</Modal>

<style>
  .field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 16px; }
  .field-row { display: flex; gap: 12px; }
  .field-row .field { flex: 1; }
  .checkbox-row { display: flex; align-items: center; gap: 8px; margin-bottom: 16px; font-size: 14px; }
  .checkbox-row input { width: auto; }
  .modal-actions { display: flex; align-items: center; gap: 8px; margin-top: 8px; }
</style>
