<script>
  import { t } from '../../lib/i18n.js';

  let { approval, busy = false, onDecide } = $props();
  const label = $derived(approval.tool_name.replace(/^mcp_[a-z0-9]+_/, '').replace(/_/g, ' '));
</script>

<div class="card" role="group" aria-label={t('js.agent.approval_title', { tool: label })}>
  <div class="card__title">{t('js.agent.approval_title', { tool: label })}</div>
  {#if approval.arguments_summary}<div class="card__args">{approval.arguments_summary}</div>{/if}
  <div class="card__actions">
    <button type="button" class="btn btn--primary" disabled={busy} onclick={() => onDecide(approval.tool_call_id, true)}>{t('js.agent.approve')}</button>
    <button type="button" class="btn" disabled={busy} onclick={() => onDecide(approval.tool_call_id, false)}>{t('js.agent.deny')}</button>
  </div>
</div>

<style>
  .card { border: 1px solid var(--status-amber); background: var(--surface); border-radius: var(--radius-lg); padding: 10px 12px; margin: 8px 0; }
  .card__title { font-size: 13px; font-weight: 600; color: var(--text); text-transform: none; }
  .card__args { font-family: var(--font-mono, monospace); font-size: 11px; color: var(--text-muted); margin: 4px 0; word-break: break-word; }
  .card__actions { display: flex; gap: 8px; margin-top: 8px; }
  .btn { min-height: 40px; padding: 0 14px; border-radius: var(--radius-md); border: 1px solid var(--border-strong); background: var(--surface); color: var(--text); font: inherit; font-size: 13px; cursor: pointer; }
  .btn--primary { background: var(--accent); border-color: var(--accent); color: var(--text-on-accent); }
  .btn:disabled { opacity: .6; cursor: default; }
</style>
