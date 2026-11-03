<script>
  let { label = '', children, open = $bindable(false) } = $props();

  function toggle() {
    open = !open;
  }
</script>

<div class="dropdown">
  <button type="button" onclick={toggle}>{label}</button>
  {#if open}
    <div class="dropdown__menu">
      {@render children?.()}
    </div>
  {/if}
</div>

<style>
  .dropdown { position: relative; display: inline-block; }
  .dropdown__menu {
    position: absolute; top: 100%; right: 0; background: var(--color-surface, #fff);
    border: 1px solid var(--color-border, #e2e8f0); border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,.1);
    min-width: 180px; z-index: 100; padding: 6px;
  }
</style>
