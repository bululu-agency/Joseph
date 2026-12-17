<script>
  import { t } from '../../lib/i18n.js';
  import { viewport } from '../../lib/viewport.svelte.js';

  let { busy = false, disabled = false, onSend, onStop } = $props();
  let text = $state('');
  let el = $state(null);

  export function focus() {
    el?.focus();
  }

  function resize() {
    if (!el) return;
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 140) + 'px';
  }

  function submit() {
    const value = text.trim();
    if (!value || busy || disabled) return;
    onSend(value);
    text = '';
    queueMicrotask(resize);
  }

  function onKey(e) {
    if (e.key === 'Enter' && !e.shiftKey && !viewport.current && !e.isComposing) {
      e.preventDefault();
      submit();
    }
  }
</script>

<div class="composer">
  <textarea
    bind:this={el}
    bind:value={text}
    oninput={resize}
    onkeydown={onKey}
    rows="1"
    maxlength="8000"
    placeholder={t('js.agent.placeholder')}
    aria-label={t('js.agent.placeholder')}
    {disabled}
  ></textarea>
  {#if text.length > 7000}<span class="count">{text.length}/8000</span>{/if}
  {#if busy}
    <button type="button" class="send send--stop" onclick={onStop} aria-label={t('js.agent.stop')}>■</button>
  {:else}
    <button type="button" class="send" onclick={submit} disabled={!text.trim() || disabled} aria-label={t('js.agent.send')}>↑</button>
  {/if}
</div>

<style>
  .composer { position: relative; display: flex; align-items: flex-end; gap: 8px; padding: 10px 12px; border-top: 1px solid var(--border); background: var(--surface); }
  textarea { flex: 1; resize: none; border: 1px solid var(--border-input); border-radius: var(--radius-lg); padding: 10px 12px; font: inherit; font-size: 16px; line-height: 1.35; background: var(--surface-input); color: var(--text); max-height: 140px; }
  textarea:focus { outline: 2px solid var(--accent-soft-bg); border-color: var(--accent); }
  .send { flex: none; width: 44px; height: 44px; border-radius: 50%; border: 0; background: var(--accent); color: var(--text-on-accent); font-size: 18px; cursor: pointer; }
  .send:disabled { opacity: .45; cursor: default; }
  .send--stop { background: var(--danger); }
  .count { position: absolute; right: 70px; top: -8px; font-size: 11px; background: var(--surface); padding: 0 4px; color: var(--text-muted); }
  @media (min-width: 861px) { textarea { font-size: 14px; } }
</style>
