<script>
  import { t } from '../../lib/i18n.js';

  let { run, now } = $props();

  const startedMs = $derived(run?.started_at ? new Date(run.started_at.replace(' ', 'T') + 'Z').getTime() : null);
  const elapsed = $derived(startedMs ? Math.max(0, Math.floor((now - startedMs) / 1000)) : 0);
  const retryIn = $derived(
    run?.next_attempt_at ? Math.max(0, Math.ceil((new Date(run.next_attempt_at.replace(' ', 'T') + 'Z').getTime() - now) / 1000)) : 0
  );
  const tool = $derived((run?.phase_detail ?? '').replace(/^mcp_[a-z0-9]+_/, '').replace(/_/g, ' '));

  const text = $derived.by(() => {
    if (!run) return '';
    if (run.status === 'retry_wait') return t('js.agent.retry_in', { seconds: retryIn });
    if (run.status === 'queued') return elapsed > 10 ? t('js.agent.queued_slow') : t('js.agent.sending');
    if (run.phase === 'tool') return t('js.agent.working', { tool });
    return elapsed > 5 ? t('js.agent.thinking_elapsed', { seconds: elapsed }) : t('js.agent.thinking');
  });
</script>

{#if run}
  <div class="status" aria-live="polite">
    <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span>
    <span>{text}</span>
  </div>
  {#if run.status === 'queued' || run.phase === 'thinking'}
    <div class="skeleton" aria-hidden="true"><div></div><div></div><div></div></div>
  {/if}
{/if}

<style>
  .status { display: flex; align-items: center; gap: 8px; color: var(--text-muted); font-size: 13px; padding: 6px 2px; }
  .dots { display: inline-flex; gap: 3px; }
  .dots i { width: 5px; height: 5px; border-radius: 50%; background: var(--text-faint); animation: bounce 1.2s infinite ease-in-out; }
  .dots i:nth-child(2) { animation-delay: .15s; }
  .dots i:nth-child(3) { animation-delay: .3s; }
  .skeleton { display: grid; gap: 6px; max-width: 80%; margin: 4px 0 8px; }
  .skeleton div { height: 10px; border-radius: 6px; background: linear-gradient(90deg, var(--surface-muted), var(--surface-chip), var(--surface-muted)); background-size: 200% 100%; animation: shimmer 1.4s infinite; }
  .skeleton div:nth-child(2) { width: 85%; }
  .skeleton div:nth-child(3) { width: 60%; }
  @keyframes bounce { 0%, 80%, 100% { transform: translateY(0); opacity: .5; } 40% { transform: translateY(-4px); opacity: 1; } }
  @keyframes shimmer { to { background-position: -200% 0; } }
  @media (prefers-reduced-motion: reduce) { .dots i, .skeleton div { animation: none; } }
</style>
