<script>
  let { value = '#3B82F6', onChange = () => {} } = $props();
  const palette = [
    '#3B82F6', '#6366F1', '#A855F7', '#EC4899', '#EF4444',
    '#F97316', '#EAB308', '#22C55E', '#14B8A6', '#64748B',
  ];
</script>

<div class="color-picker">
  {#each palette as c}
    <button
      type="button"
      class="color-swatch"
      class:color-swatch--active={value === c}
      style="background:{c}"
      aria-label={c}
      aria-pressed={value === c}
      onclick={() => onChange(c)}
    ></button>
  {/each}
</div>

<style>
  .color-picker { display: flex; gap: 8px; flex-wrap: wrap; }
  .color-swatch { width: 26px; height: 26px; border-radius: 50%; border: 0; cursor: pointer; padding: 0; box-shadow: inset 0 0 0 1px rgba(0,0,0,.08); }
  .color-swatch--active { box-shadow: 0 0 0 2px var(--surface, #fff), 0 0 0 4px var(--text, #17171A); }
</style>
