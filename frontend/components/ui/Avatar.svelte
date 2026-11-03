<script>
  import { initials } from '../../lib/format.js';
  let { name = '', size = 24 } = $props();
</script>

<span class="avatar" style="width:{size}px;height:{size}px;font-size:{Math.round(size * 0.45)}px">
  {initials(name)}
</span>

<style>
  .avatar {
    display: inline-flex; align-items: center; justify-content: center; border-radius: 50%;
    background: #3b82f6; color: #fff; font-weight: 600; flex-shrink: 0;
  }
</style>
