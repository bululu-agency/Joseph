<script>
  import Modal from './Modal.svelte';
  import { t } from '../../lib/i18n.js';
  let { title = t('js.ui.confirm_title'), message = '', onConfirm = () => {}, onCancel = () => {} } = $props();
</script>

<Modal {title} onClose={onCancel}>
  <p>{message}</p>
  <div class="confirm-actions">
    <button type="button" onclick={onCancel}>{t('js.ui.confirm_cancel')}</button>
    <button type="button" class="danger" onclick={onConfirm}>{t('js.ui.confirm_ok')}</button>
  </div>
</Modal>

<style>
  .confirm-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; }
</style>
