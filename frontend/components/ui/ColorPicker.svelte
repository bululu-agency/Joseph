<script>
  let { value = '#3B82F6', onChange = () => {} } = $props();
  const palette = ['#9CA3AF', '#3B82F6', '#F59E0B', '#10B981', '#8B5CF6', '#EF4444', '#EC4899', '#6B7280'];
</script>

<div class="color-picker">
  {#each palette as c}
    <button
      type="button"
      class="color-swatch"
      class:color-swatch--active={value === c}
      style="background:{c}"
      aria-label={c}
      onclick={() => onChange(c)}
    ></button>
  {/each}
</div>

<style>
  .color-picker { display: flex; gap: 6px; flex-wrap: wrap; }
  .color-swatch {
    width: 22px; height: 22px; border-radius: 50%; border: 2px solid transparent; cursor: pointer; padding: 0;
  }
  .color-swatch--active { border-color: #1e293b; }
</style>
