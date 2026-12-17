<script>
  import { t } from '../../lib/i18n.js';
  import MessageBubble from './MessageBubble.svelte';
  import ApprovalCard from './ApprovalCard.svelte';
  import RunStatus from './RunStatus.svelte';
  import ErrorCard from './ErrorCard.svelte';
  import Composer from './Composer.svelte';

  let {
    messages, run, approvals, sessions, sessionId, now, isAdmin, sending, decisionBusy,
    notifyPrompt, mobile,
    onSend, onStop, onDecide, onRetry, onNewChat, onSelectSession, onClose, onEnableNotify, onDismissNotify,
    onHeaderPointerDown,
  } = $props();

  let listEl = $state(null);
  let pinned = $state(true);
  let showJump = $state(false);
  let composer = $state(null);
  let historyOpen = $state(false);

  const active = $derived(run && ['queued', 'running', 'retry_wait', 'waiting_approval'].includes(run.status));
  const working = $derived(run && ['queued', 'running', 'retry_wait'].includes(run.status));
  const noticeKey = $derived(run?.status === 'completed' ? run.notice : null);

  export function focusComposer() {
    composer?.focus();
  }

  function onScroll() {
    if (!listEl) return;
    pinned = listEl.scrollHeight - listEl.scrollTop - listEl.clientHeight < 60;
    if (pinned) showJump = false;
  }

  function scrollToBottom() {
    if (listEl) listEl.scrollTop = listEl.scrollHeight;
    showJump = false;
  }

  $effect(() => {
    messages.length; run?.status; approvals.length;
    queueMicrotask(() => (pinned ? scrollToBottom() : (showJump = true)));
  });
</script>

<div class="panel" role="dialog" aria-modal={mobile ? 'true' : 'false'} aria-label={t('js.agent.title')}>
  <header class="head" onpointerdown={onHeaderPointerDown}>
    {#if mobile}<span class="grab" aria-hidden="true"></span>{/if}
    <div class="head__row">
      <strong class="head__title">{t('js.agent.title')}</strong>
      <div class="head__actions">
        <button type="button" class="icon" onclick={() => (historyOpen = !historyOpen)} aria-expanded={historyOpen} aria-label={t('js.agent.history')}>☰</button>
        <button type="button" class="icon" onclick={onNewChat} aria-label={t('js.agent.new_chat')}>＋</button>
        <button type="button" class="icon" onclick={onClose} aria-label={t('js.agent.close')}>✕</button>
      </div>
    </div>
    {#if historyOpen}
      <ul class="history">
        {#each sessions as s (s.id)}
          <li><button type="button" class:current={s.id === sessionId} onclick={() => { historyOpen = false; onSelectSession(s.id); }}>{s.title ?? t('js.agent.untitled')}</button></li>
        {:else}
          <li class="muted">{t('js.agent.no_history')}</li>
        {/each}
      </ul>
    {/if}
  </header>

  <div class="list" bind:this={listEl} onscroll={onScroll}>
    {#if messages.length === 0 && !active}
      <div class="empty">
        <p><strong>{t('js.agent.empty_title')}</strong></p>
        <p>{t('js.agent.empty_hint')}</p>
      </div>
    {/if}

    {#each messages as m (m.seq)}<MessageBubble message={m} />{/each}

    {#if run?.status === 'waiting_approval'}
      {#each approvals as a (a.tool_call_id)}<ApprovalCard approval={a} busy={decisionBusy} onDecide={onDecide} />{/each}
    {/if}

    {#if working}<RunStatus {run} {now} />{/if}
    {#if run?.status === 'failed'}<ErrorCard {run} {isAdmin} {onRetry} />{/if}
    {#if run?.status === 'cancelled'}<p class="note">{t('js.agent.stopped')}</p>{/if}
    {#if noticeKey === 'truncated'}<p class="note">{t('js.agent.notice_truncated')}</p>{/if}
    {#if noticeKey === 'refused'}<p class="note">{t('js.agent.notice_refused')}</p>{/if}
    {#if noticeKey === 'step_limit'}<p class="note">{t('js.agent.notice_step_limit')}</p>{/if}
  </div>

  {#if showJump}<button type="button" class="jump" onclick={scrollToBottom}>{t('js.agent.new_messages')} ↓</button>{/if}

  {#if notifyPrompt}
    <div class="notify">
      <span>{t('js.agent.notify_prompt')}</span>
      <button type="button" onclick={onEnableNotify}>{t('js.agent.notify_enable')}</button>
      <button type="button" class="ghost" onclick={onDismissNotify}>{t('js.agent.notify_dismiss')}</button>
    </div>
  {/if}

  <Composer bind:this={composer} busy={working || sending} disabled={run?.status === 'waiting_approval'} {onSend} {onStop} />
</div>

<style>
  .panel { display: flex; flex-direction: column; height: 100%; min-height: 0; background: var(--surface); position: relative; }
  .head { padding: 8px 12px 6px; border-bottom: 1px solid var(--border); touch-action: none; }
  .grab { display: block; width: 40px; height: 4px; border-radius: 2px; background: var(--border-strong); margin: 0 auto 8px; }
  .head__row { display: flex; align-items: center; justify-content: space-between; }
  .head__title { font-size: 14px; color: var(--text); }
  .head__actions { display: flex; gap: 2px; }
  .icon { width: 44px; height: 44px; border: 0; background: transparent; color: var(--text-secondary); font-size: 16px; border-radius: var(--radius-md); cursor: pointer; }
  .icon:hover { background: var(--surface-chip); }
  .history { list-style: none; margin: 4px 0 6px; padding: 0; max-height: 180px; overflow: auto; }
  .history button { width: 100%; text-align: left; border: 0; background: transparent; padding: 10px 8px; font: inherit; font-size: 13px; color: var(--text); border-radius: var(--radius-sm); cursor: pointer; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .history button.current { background: var(--accent-soft-bg); color: var(--accent-soft-text); }
  .muted { color: var(--text-muted); font-size: 13px; padding: 8px; }
  .list { flex: 1; min-height: 0; overflow-y: auto; padding: 8px 12px; overscroll-behavior: contain; -webkit-overflow-scrolling: touch; }
  .empty { color: var(--text-muted); font-size: 13px; text-align: center; padding: 28px 12px; }
  .note { color: var(--text-muted); font-size: 12px; margin: 6px 2px; }
  .jump { position: absolute; left: 50%; transform: translateX(-50%); bottom: 76px; border: 1px solid var(--border-strong); background: var(--surface); border-radius: 999px; padding: 6px 12px; font-size: 12px; box-shadow: var(--shadow-md); cursor: pointer; }
  .notify { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; padding: 8px 12px; background: var(--accent-soft-bg); color: var(--accent-soft-text); font-size: 12px; }
  .notify button { border: 0; background: var(--accent); color: var(--text-on-accent); border-radius: var(--radius-sm); padding: 6px 10px; font: inherit; font-size: 12px; cursor: pointer; min-height: 32px; }
  .notify .ghost { background: transparent; color: var(--accent-soft-text); }
</style>
