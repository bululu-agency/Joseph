<script>
  let { title = '', onClose = () => {}, children } = $props();

  function handleKeydown(e) {
    if (e.key === 'Escape') onClose();
  }

  function handleBackdrop(e) {
    if (e.target === e.currentTarget) onClose();
  }
</script>

<svelte:window onkeydown={handleKeydown} />

<div class="modal-backdrop" onclick={handleBackdrop} role="presentation">
  <div class="modal" role="dialog" aria-modal="true" aria-label={title}>
    <div class="modal__header">
      <h2>{title}</h2>
      <button class="modal__close" onclick={onClose} aria-label="Close">&times;</button>
    </div>
    <div class="modal__body">
      {@render children?.()}
    </div>
  </div>
</div>

<style>
  .modal-backdrop {
    position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5);
    display: flex; align-items: center; justify-content: center; z-index: 1000; padding: 16px;
  }
  .modal {
    background: var(--color-surface, #fff); border-radius: 10px; width: 100%;
    max-width: 640px; max-height: 85vh; overflow-y: auto; box-shadow: 0 10px 40px rgba(0,0,0,.2);
  }
  .modal__header {
    display: flex; justify-content: space-between; align-items: center;
    padding: 16px 20px; border-bottom: 1px solid var(--color-border, #e2e8f0);
  }
  .modal__header h2 { margin: 0; font-size: 16px; }
  .modal__close { background: none; border: none; font-size: 22px; cursor: pointer; line-height: 1; }
  .modal__body { padding: 20px; }
</style>
