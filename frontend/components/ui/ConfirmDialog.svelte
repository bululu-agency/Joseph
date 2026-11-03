<script>
  import Modal from './Modal.svelte';
  let { title = 'Are you sure?', message = '', onConfirm = () => {}, onCancel = () => {} } = $props();
</script>

<Modal {title} onClose={onCancel}>
  <p>{message}</p>
  <div class="confirm-actions">
    <button type="button" onclick={onCancel}>Cancel</button>
    <button type="button" class="danger" onclick={onConfirm}>Confirm</button>
  </div>
</Modal>

<style>
  .confirm-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; }
</style>
