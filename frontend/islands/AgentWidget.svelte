<script>
  import { onMount } from 'svelte';
  import { t } from '../lib/i18n.js';
  import { api } from '../lib/api.js';
  import { buildUrl } from '../lib/url.js';
  import { viewport } from '../lib/viewport.svelte.js';
  import { createAgentClient } from '../lib/agent-client.js';
  import * as notify from '../lib/notify.js';
  import AgentPanel from '../components/agent/AgentPanel.svelte';

  let { projectId, projectType = 'task', projectName = '' } = $props();

  const STORE_KEY = `joseph.agent.${projectId}`;
  const ACTIVE = ['queued', 'running', 'retry_wait', 'waiting_approval'];

  let loaded = $state(false);
  let enabled = $state(false);
  let reason = $state(null);
  let isAdmin = $state(false);
  let open = $state(false);
  let sessions = $state([]);
  let sessionId = $state(null);
  let messages = $state([]);
  let toolStatus = $state({});
  let run = $state(null);
  let approvals = $state([]);
  let sending = $state(false);
  let decisionBusy = $state(false);
  let unseen = $state(false);
  let notifyPrompt = $state(false);
  let sheetFull = $state(false);
  let keyboardInset = $state(0);
  let now = $state(Date.now());
  let panel = $state(null);
  let bubbleEl = $state(null);

  let lastSeq = 0;
  let lastMutations = null;
  let client = null;

  const mobile = $derived(viewport.current);
  const isActive = $derived(run ? ACTIVE.includes(run.status) : false);
  const view = $derived(messages.map((m) => ({ ...m, tools: (m.tools ?? []).map((c) => ({ ...c, ...(toolStatus[c.id] ?? {}) })) })));
  const showBubble = $derived(loaded && (enabled || (reason === 'not_configured' && isAdmin)));

  function persist() {
    try {
      localStorage.setItem(STORE_KEY, JSON.stringify({ open, sessionId }));
    } catch {
      // storage unavailable (private mode): the widget just won't remember its state
    }
  }

  function resetConversation() {
    client?.stop();
    client = null;
    messages = [];
    toolStatus = {};
    run = null;
    approvals = [];
    lastSeq = 0;
    lastMutations = null;
  }

  function attach(id) {
    resetConversation();
    sessionId = id;
    persist();
    client = createAgentClient({ sessionId: id, getAfter: () => lastSeq, onPayload: handlePayload });
    client.kick();
  }

  function handlePayload(p) {
    const wasActive = isActive;
    const hadApprovals = approvals.length > 0;

    if (p.messages.length) {
      const known = new Set(messages.map((m) => m.seq));
      messages = [...messages, ...p.messages.filter((m) => !known.has(m.seq))];
    }
    lastSeq = Math.max(lastSeq, p.lastSeq);
    toolStatus = p.toolStatuses ?? toolStatus;
    run = p.run;
    approvals = p.pendingApprovals;

    if (lastMutations !== null && p.mutations > lastMutations) {
      window.dispatchEvent(new CustomEvent('joseph:board-changed', { detail: { projectId } }));
    }
    lastMutations = p.mutations;

    const nowActive = p.run ? ACTIVE.includes(p.run.status) : false;
    const lastReply = [...p.messages].reverse().find((m) => m.role === 'assistant' && m.text)?.text ?? '';
    if (wasActive && !nowActive && p.run) {
      if (!open) unseen = true;
      const title = p.run.status === 'completed' ? t('js.agent.notify_done') : p.run.status === 'failed' ? t('js.agent.notify_failed') : null;
      if (title) notify.notifyIfHidden(title, lastReply, `joseph-agent-${sessionId}`, () => openPanel());
    }
    if (!hadApprovals && p.pendingApprovals.length) {
      if (!open) unseen = true;
      notify.notifyIfHidden(t('js.agent.notify_approval'), p.pendingApprovals[0].tool_name, `joseph-agent-${sessionId}`, () => openPanel());
    }
  }

  async function loadState() {
    try {
      const s = await api.get(`/api/agent/projects/${projectId}/state`);
      enabled = s.enabled;
      reason = s.reason;
      isAdmin = s.isAdmin;
      sessions = s.sessions;

      let saved = {};
      try {
        saved = JSON.parse(localStorage.getItem(STORE_KEY) ?? '{}');
      } catch {
        saved = {};
      }
      const wanted = new URLSearchParams(window.location.search).get('agent');
      const pick = [Number(wanted), saved.sessionId, s.activeSessionId].find((id) => id && s.sessions.some((x) => x.id === id));
      open = Boolean(wanted) || (saved.open && s.enabled);
      if (s.enabled && pick) attach(pick);
    } catch {
      enabled = false;
    } finally {
      loaded = true;
    }
  }

  async function ensureSession() {
    if (sessionId) return sessionId;
    const { session } = await api.post(`/api/agent/projects/${projectId}/sessions`);
    sessions = [{ id: session.id, title: null, updated_at: session.updated_at }, ...sessions];
    attach(session.id);
    return session.id;
  }

  async function send(text) {
    sending = true;
    try {
      const id = await ensureSession();
      await api.post(`/api/agent/sessions/${id}/messages`, { text });
      run = { id: 0, status: 'queued', phase: 'waiting', started_at: null };
      client?.kick();
      if (notify.shouldPrompt()) notifyPrompt = true;
    } catch (e) {
      run = { id: 0, status: 'failed', error_code: e.status === 409 && String(e.error).includes('unavailable') ? 'not_configured' : 'internal_error', error_meta: null };
    } finally {
      sending = false;
    }
  }

  async function stop() {
    if (run?.id) await api.post(`/api/agent/runs/${run.id}/cancel`).catch(() => {});
    client?.kick();
  }

  async function decide(toolCallId, approve) {
    decisionBusy = true;
    try {
      await api.post(`/api/agent/tool-calls/${toolCallId}/decision`, { approve });
      client?.kick();
    } catch {
      client?.kick();
    } finally {
      decisionBusy = false;
    }
  }

  async function retry() {
    try {
      await api.post(`/api/agent/runs/${run.id}/retry`);
      client?.kick();
    } catch {
      client?.kick();
    }
  }

  async function newChat() {
    const { session } = await api.post(`/api/agent/projects/${projectId}/sessions`);
    sessions = [{ id: session.id, title: null, updated_at: session.updated_at }, ...sessions];
    attach(session.id);
  }

  async function enableNotify() {
    await notify.enable();
    notifyPrompt = false;
  }

  function dismissNotify() {
    notify.dismissPrompt();
    notifyPrompt = false;
  }

  function openPanel() {
    open = true;
    unseen = false;
    persist();
    queueMicrotask(() => panel?.focusComposer());
  }

  function closePanel() {
    open = false;
    persist();
    bubbleEl?.focus();
  }

  function toggle() {
    open ? closePanel() : openPanel();
  }

  let dragStart = null;
  function headerDown(e) {
    if (!mobile || e.target.closest('button')) return;
    dragStart = e.clientY;
    const up = (ev) => {
      const dy = ev.clientY - dragStart;
      if (dy < -40) sheetFull = true;
      else if (dy > 40) (sheetFull ? (sheetFull = false) : closePanel());
      dragStart = null;
      window.removeEventListener('pointerup', up);
    };
    window.addEventListener('pointerup', up);
  }

  onMount(() => {
    loadState();
    const tick = setInterval(() => (now = Date.now()), 1000);
    const onKey = (e) => e.key === 'Escape' && open && closePanel();
    const vv = window.visualViewport;
    const onResize = () => {
      keyboardInset = vv ? Math.max(0, window.innerHeight - vv.height - vv.offsetTop) : 0;
    };
    window.addEventListener('keydown', onKey);
    vv?.addEventListener('resize', onResize);
    return () => {
      clearInterval(tick);
      window.removeEventListener('keydown', onKey);
      vv?.removeEventListener('resize', onResize);
      client?.stop();
    };
  });
</script>

{#if showBubble}
  {#if open && mobile}<button type="button" class="backdrop" aria-label={t('js.agent.close')} onclick={closePanel}></button>{/if}

  {#if open}
    <div class="dock" class:dock--sheet={mobile} class:dock--full={mobile && sheetFull} style:bottom={mobile ? `${keyboardInset}px` : null}>
      {#if enabled}
        <AgentPanel
          bind:this={panel}
          messages={view} {run} {approvals} {sessions} {sessionId} {now} {isAdmin} {sending} {decisionBusy} {notifyPrompt} {mobile}
          onSend={send} onStop={stop} onDecide={decide} onRetry={retry} onNewChat={newChat}
          onSelectSession={attach} onClose={closePanel} onEnableNotify={enableNotify} onDismissNotify={dismissNotify}
          onHeaderPointerDown={headerDown}
        />
      {:else}
        <div class="setup">
          <p>{t('js.agent.not_configured_admin')}</p>
          <a href={buildUrl('/admin/settings/agent')}>{t('js.agent.open_settings')}</a>
          <button type="button" onclick={closePanel}>{t('js.agent.close')}</button>
        </div>
      {/if}
    </div>
  {/if}

  <button
    bind:this={bubbleEl}
    type="button"
    class="bubble"
    class:bubble--hidden={open && mobile}
    class:bubble--busy={isActive}
    aria-expanded={open}
    aria-label={t('js.agent.open')}
    onclick={toggle}
  >
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8z" />
      <path d="M18.5 15l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8z" />
    </svg>
    {#if unseen}<span class="dot" aria-hidden="true"></span>{/if}
  </button>
{/if}

<style>
  .bubble {
    position: fixed; z-index: 40; left: calc(var(--sidebar-width, 248px) + 16px); bottom: 20px; width: 56px; height: 56px; border-radius: 50%;
    border: 0; background: var(--accent); color: var(--text-on-accent); cursor: pointer;
    display: grid; place-items: center; box-shadow: var(--shadow-md), 0 0 0 1px rgba(0, 0, 0, .04);
  }
  .bubble:hover { background: var(--accent-hover); }
  .bubble:focus-visible { outline: 3px solid var(--accent-soft-bg); outline-offset: 2px; }
  .bubble--busy::after {
    content: ''; position: absolute; inset: -4px; border-radius: 50%;
    border: 3px solid transparent; border-top-color: var(--accent); animation: spin 1s linear infinite;
  }
  .dot { position: absolute; top: 4px; right: 4px; width: 12px; height: 12px; border-radius: 50%; background: var(--danger); border: 2px solid var(--surface); }
  .dock {
    position: fixed; z-index: 41; left: calc(var(--sidebar-width, 248px) + 16px); bottom: 88px; width: min(420px, calc(100vw - var(--sidebar-width, 248px) - 32px));
    height: min(640px, calc(100vh - 120px)); border: 1px solid var(--border); border-radius: var(--radius-2xl);
    background: var(--surface); box-shadow: var(--shadow-panel); overflow: hidden;
  }
  .backdrop { position: fixed; inset: 0; z-index: 41; border: 0; background: rgba(23, 23, 26, .35); }
  .setup { padding: 20px; display: grid; gap: 12px; font-size: 14px; }
  @keyframes spin { to { transform: rotate(360deg); } }

  @media (max-width: 860px) {
    .bubble { left: 14px; bottom: calc(76px + env(safe-area-inset-bottom)); }
    .bubble--hidden { display: none; }
    .dock {
      left: 0; right: 0; width: auto; z-index: 42; border-radius: 16px 16px 0 0; border-width: 1px 0 0;
      height: 60vh; height: 60dvh; transition: height .2s ease; padding-bottom: env(safe-area-inset-bottom);
    }
    .dock--full { height: 92vh; height: 92dvh; }
  }
  @media (prefers-reduced-motion: reduce) {
    .bubble--busy::after { animation-duration: 3s; }
    .dock { transition: none; }
  }
</style>
