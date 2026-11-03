<script>
  import { toasts } from '../../lib/stores.svelte.js';
</script>

<div class="toast-stack">
  {#each toasts.items as t (t.id)}
    <div class="toast toast--{t.kind}">{t.message}</div>
  {/each}
</div>

<style>
  .toast-stack {
    position: fixed; bottom: 16px; right: 16px; left: 16px; display: flex; flex-direction: column;
    align-items: flex-end; gap: 8px; z-index: 2000;
  }
  @media (max-width: 860px) {
    .toast-stack { bottom: calc(env(safe-area-inset-bottom, 0px) + 86px); left: 16px; align-items: stretch; }
    .toast { max-width: none; }
  }
  .toast {
    padding: 10px 16px; border-radius: 8px; background: #1e293b; color: #fff;
    font-size: 13px; box-shadow: 0 4px 12px rgba(0,0,0,.2); max-width: 320px;
  }
  .toast--error { background: #991b1b; }
  .toast--success { background: #065f46; }
</style>
