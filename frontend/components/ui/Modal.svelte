<script>
  import { t } from '../../lib/i18n.js';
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
      <button class="modal__close" onclick={onClose} aria-label={t('js.ui.close')}>&times;</button>
    </div>
    <div class="modal__body">
      {@render children?.()}
    </div>
  </div>
</div>

<style>
  .modal-backdrop {
    position: fixed; inset: 0; background: rgba(23, 23, 26, .32);
    display: flex; align-items: center; justify-content: center; z-index: 1000; padding: 16px;
  }
  .modal {
    background: var(--surface, #fff); border-radius: var(--radius-2xl, 16px); width: 100%;
    max-width: 560px; max-height: 85vh; overflow-y: auto; box-shadow: var(--shadow-panel, 0 10px 40px rgba(0,0,0,.2));
  }
  .modal__header {
    display: flex; justify-content: space-between; align-items: center;
    padding: 16px 20px; border-bottom: 1px solid var(--border-subtle, #eee);
  }
  .modal__header h2 { margin: 0; font-size: 16px; font-weight: 600; }
  .modal__close {
    background: none; border: none; font-size: 20px; cursor: pointer; line-height: 1;
    width: 32px; height: 32px; border-radius: var(--radius-md, 8px); color: var(--text-secondary, #555);
  }
  .modal__close:hover { background: var(--surface-chip, #f2f2ef); }
  .modal__body { padding: 20px; }
</style>
