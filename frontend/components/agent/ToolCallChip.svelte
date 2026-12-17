<script>
  import { t } from '../../lib/i18n.js';

  let { tool } = $props();
  let expanded = $state(false);

  const label = $derived(tool.name.replace(/^mcp_[a-z0-9]+_/, '').replace(/^skill_/, '').replace(/_/g, ' '));
  const state = $derived(
    tool.status === 'succeeded' ? 'ok'
      : ['failed', 'interrupted', 'denied'].includes(tool.status) ? 'err'
      : tool.status === 'awaiting_approval' ? 'wait'
      : 'run'
  );
</script>

<button type="button" class="chip chip--{state}" onclick={() => (expanded = !expanded)} aria-expanded={expanded}>
  <span class="chip__icon" aria-hidden="true">
    {#if state === 'ok'}✓{:else if state === 'err'}✕{:else if state === 'wait'}⏸{:else}<span class="spin"></span>{/if}
  </span>
  <span class="chip__label">{label}</span>
  <span class="sr-only">{state === 'ok' ? t('js.agent.tool_ok') : state === 'err' ? t('js.agent.tool_failed') : state === 'wait' ? t('js.agent.tool_waiting') : t('js.agent.tool_running')}</span>
</button>
{#if expanded && tool.summary}
  <div class="chip__detail">{tool.summary}</div>
{/if}

<style>
  .chip {
    display: inline-flex; align-items: center; gap: 6px; max-width: 100%;
    padding: 4px 10px; margin: 2px 4px 2px 0; border-radius: 999px;
    border: 1px solid var(--border); background: var(--surface-chip); color: var(--text-secondary);
    font: inherit; font-size: 12px; cursor: pointer; min-height: 26px;
  }
  .chip--ok .chip__icon { color: var(--status-green); }
  .chip--err { border-color: var(--danger); color: var(--danger); background: var(--danger-bg); }
  .chip--wait .chip__icon { color: var(--status-amber); }
  .chip__label { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; text-transform: capitalize; }
  .chip__detail {
    font-family: var(--font-mono, monospace); font-size: 11px; color: var(--text-muted);
    background: var(--surface-sunken); border: 1px solid var(--border-subtle); border-radius: var(--radius-md);
    padding: 6px 8px; margin: 2px 0 6px; word-break: break-word;
  }
  .spin {
    display: inline-block; width: 10px; height: 10px; border-radius: 50%;
    border: 2px solid var(--border-strong); border-top-color: var(--accent); animation: spin .8s linear infinite;
  }
  .sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
  @keyframes spin { to { transform: rotate(360deg); } }
  @media (prefers-reduced-motion: reduce) { .spin { animation-duration: 3s; } }
</style>
