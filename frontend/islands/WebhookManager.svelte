<script>
  import { api } from '../lib/api.js';
  import { pushToast } from '../lib/stores.svelte.js';
  import { t } from '../lib/i18n.js';

  // projectId === null → global webhooks (admins). Otherwise this project's.
  let { projectId = null, eventGroups = {}, columns = [], webhooks: initial = [] } = $props();

  let webhooks = $state(initial);
  let editing = $state(null); // null | 'new' | webhook id
  let form = $state(blank());
  let saving = $state(false);
  let revealed = $state({}); // id → true
  let openDeliveries = $state(null);
  let deliveries = $state([]);

  const allEvents = $derived(Object.values(eventGroups).flatMap((g) => Object.keys(g)));
  const scopeLabel = $derived(projectId === null ? t('js.webhooks.scope_global') : t('js.webhooks.scope_project'));

  function blank() {
    return { name: '', url: '', events: [], from_column_id: '', to_column_id: '', is_active: true };
  }

  function startNew() {
    form = blank();
    editing = 'new';
  }

  function startEdit(wh) {
    form = {
      name: wh.name,
      url: wh.url,
      events: wh.events.includes('*') ? [...allEvents] : [...wh.events],
      from_column_id: wh.filters?.from_column_id ?? '',
      to_column_id: wh.filters?.to_column_id ?? '',
      is_active: wh.is_active,
    };
    editing = wh.id;
  }

  function toggleEvent(ev) {
    form.events = form.events.includes(ev) ? form.events.filter((e) => e !== ev) : [...form.events, ev];
  }

  function toggleGroup(group) {
    const names = Object.keys(eventGroups[group]);
    const all = names.every((n) => form.events.includes(n));
    form.events = all ? form.events.filter((e) => !names.includes(e)) : [...new Set([...form.events, ...names])];
  }

  function payload() {
    const everything = allEvents.length > 0 && allEvents.every((e) => form.events.includes(e));
    const filters = {};
    if (form.events.includes('task.moved')) {
      if (form.from_column_id) filters.from_column_id = Number(form.from_column_id);
      if (form.to_column_id) filters.to_column_id = Number(form.to_column_id);
    }
    return {
      name: form.name,
      url: form.url,
      events: everything ? ['*'] : form.events,
      filters,
      is_active: form.is_active,
    };
  }

  async function save() {
    saving = true;
    try {
      if (editing === 'new') {
        const data = await api.post('/api/webhooks', { ...payload(), project_id: projectId });
        webhooks = [data.webhook, ...webhooks];
        revealed = { ...revealed, [data.webhook.id]: true };
        pushToast(t('js.webhooks.created'), 'success');
      } else {
        const data = await api.patch(`/api/webhooks/${editing}`, payload());
        webhooks = webhooks.map((w) => (w.id === editing ? data.webhook : w));
        pushToast(t('js.webhooks.saved'), 'success');
      }
      editing = null;
    } catch (e) {
      const detail = e.fields ? ' ' + Object.values(e.fields).join(' ') : '';
      pushToast((e.error ?? t('js.webhooks.err_save')) + detail, 'error');
    } finally {
      saving = false;
    }
  }

  async function toggleActive(wh) {
    try {
      const data = await api.patch(`/api/webhooks/${wh.id}`, { is_active: !wh.is_active });
      webhooks = webhooks.map((w) => (w.id === wh.id ? data.webhook : w));
    } catch (e) {
      pushToast(e.error ?? t('js.webhooks.err_update'), 'error');
    }
  }

  async function remove(wh) {
    if (!window.confirm(t('js.webhooks.confirm_delete', { name: wh.name }))) return;
    try {
      await api.del(`/api/webhooks/${wh.id}`);
      webhooks = webhooks.filter((w) => w.id !== wh.id);
    } catch (e) {
      pushToast(e.error ?? t('js.webhooks.err_delete'), 'error');
    }
  }

  async function test(wh) {
    try {
      const r = await api.post(`/api/webhooks/${wh.id}/test`);
      pushToast(r.ok ? t('js.webhooks.test_ok', { status: r.status }) : t('js.webhooks.test_failed', { error: r.error || 'HTTP ' + r.status }), r.ok ? 'success' : 'error');
    } catch (e) {
      pushToast(e.error ?? t('js.webhooks.test_failed_plain'), 'error');
    }
  }

  async function rotate(wh) {
    if (!window.confirm(t('js.webhooks.confirm_rotate'))) return;
    try {
      const data = await api.post(`/api/webhooks/${wh.id}/rotate-secret`);
      webhooks = webhooks.map((w) => (w.id === wh.id ? data.webhook : w));
      revealed = { ...revealed, [wh.id]: true };
    } catch (e) {
      pushToast(e.error ?? t('js.webhooks.err_rotate'), 'error');
    }
  }

  async function copy(text) {
    try {
      await navigator.clipboard.writeText(text);
      pushToast(t('js.webhooks.copied'), 'success');
    } catch {
      pushToast(t('js.webhooks.copy_failed'), 'error');
    }
  }

  async function showDeliveries(wh) {
    if (openDeliveries === wh.id) {
      openDeliveries = null;
      return;
    }
    try {
      const data = await api.get(`/api/webhooks/${wh.id}/deliveries`);
      deliveries = data.deliveries;
      openDeliveries = wh.id;
    } catch (e) {
      pushToast(e.error ?? t('js.webhooks.err_deliveries'), 'error');
    }
  }

  async function redeliver(d, wh) {
    try {
      await api.post(`/api/webhook-deliveries/${d.id}/redeliver`);
      const data = await api.get(`/api/webhooks/${wh.id}/deliveries`);
      deliveries = data.deliveries;
    } catch (e) {
      pushToast(e.error ?? t('js.webhooks.err_redeliver'), 'error');
    }
  }

  function statusLabel(s) {
    switch (s) {
      case 'success': return t('js.webhooks.status_success');
      case 'failed': return t('js.webhooks.status_failed');
      case 'pending': return t('js.webhooks.status_pending');
      default: return s;
    }
  }

  function summary(wh) {
    if (wh.events.includes('*')) return t('js.webhooks.all_events');
    return wh.events.length <= 3 ? wh.events.join(', ') : t('js.webhooks.events_count', { count: wh.events.length });
  }
</script>

<div class="wh">
  <div class="wh__top">
    <p class="wh__scope">{scopeLabel}{t('js.webhooks.intro_before')}<code>POST</code>{t('js.webhooks.intro_middle')}<code>X-Joseph-Signature</code>{t('js.webhooks.intro_after')}</p>
    {#if editing === null}
      <button type="button" class="btn btn--primary" onclick={startNew}>{t('js.webhooks.new')}</button>
    {/if}
  </div>

  {#if editing !== null}
    <form class="card-surface wh__form" onsubmit={(e) => { e.preventDefault(); save(); }}>
      <h2 class="wh__h">{editing === 'new' ? t('js.webhooks.new') : t('js.webhooks.edit')}</h2>
      <div class="field"><label class="field-label" for="wh-name">{t('js.webhooks.name')}</label><input id="wh-name" class="input" bind:value={form.name} placeholder={t('js.webhooks.name_placeholder')} required maxlength="100" /></div>
      <div class="field"><label class="field-label" for="wh-url">{t('js.webhooks.url')}</label><input id="wh-url" class="input" type="url" bind:value={form.url} placeholder="https://example.com/hooks/joseph" required /></div>

      <div class="field">
        <span class="field-label">{t('js.webhooks.events')}</span>
        <div class="wh__groups">
          {#each Object.entries(eventGroups) as [group, events]}
            <div class="wh__group">
              <button type="button" class="wh__grouphead" onclick={() => toggleGroup(group)}>{group}</button>
              {#each Object.entries(events) as [ev, desc]}
                <label class="wh__ev" title={desc}>
                  <input type="checkbox" checked={form.events.includes(ev)} onchange={() => toggleEvent(ev)} />
                  <span><code>{ev}</code><small>{desc}</small></span>
                </label>
              {/each}
            </div>
          {/each}
        </div>
      </div>

      {#if projectId !== null && form.events.includes('task.moved') && columns.length}
        <div class="field">
          <span class="field-label">{t('js.webhooks.only_moves')} <small>{t('js.webhooks.optional')}</small></span>
          <div class="wh__row">
            <select class="input" bind:value={form.from_column_id}>
              <option value="">{t('js.webhooks.from_any')}</option>
              {#each columns as c}<option value={c.id}>{t('js.webhooks.from_column', { name: c.name })}</option>{/each}
            </select>
            <select class="input" bind:value={form.to_column_id}>
              <option value="">{t('js.webhooks.to_any')}</option>
              {#each columns as c}<option value={c.id}>{t('js.webhooks.to_column', { name: c.name })}</option>{/each}
            </select>
          </div>
        </div>
      {/if}

      <label class="wh__check"><input type="checkbox" bind:checked={form.is_active} /> {t('js.webhooks.active')}</label>

      <div class="wh__actions">
        <button type="button" class="btn btn--default" onclick={() => (editing = null)}>{t('js.webhooks.cancel')}</button>
        <button type="submit" class="btn btn--primary" disabled={saving || form.events.length === 0}>{saving ? t('js.webhooks.saving') : t('js.webhooks.save')}</button>
      </div>
    </form>
  {/if}

  {#if webhooks.length === 0 && editing === null}
    <div class="card-surface wh__empty">{t('js.webhooks.empty')}</div>
  {/if}

  {#each webhooks as wh (wh.id)}
    <div class="card-surface wh__item" class:wh__item--off={!wh.is_active}>
      <div class="wh__head">
        <div class="wh__title">
          <strong>{wh.name}</strong>
          <span class="chip">{wh.is_active ? t('js.webhooks.active') : t('js.webhooks.paused')}</span>
          {#if wh.last_delivery}
            <span class="chip" class:wh__bad={wh.last_delivery.status === 'failed'} class:wh__ok={wh.last_delivery.status === 'success'}>{t('js.webhooks.last', { status: statusLabel(wh.last_delivery.status) })}</span>
          {/if}
        </div>
        <div class="wh__btns">
          <button type="button" class="btn btn--ghost btn--sm" onclick={() => toggleActive(wh)}>{wh.is_active ? t('js.webhooks.pause') : t('js.webhooks.resume')}</button>
          <button type="button" class="btn btn--ghost btn--sm" onclick={() => test(wh)}>{t('js.webhooks.send_test')}</button>
          <button type="button" class="btn btn--ghost btn--sm" onclick={() => showDeliveries(wh)}>{t('js.webhooks.deliveries')}</button>
          <button type="button" class="btn btn--default btn--sm" onclick={() => startEdit(wh)}>{t('js.webhooks.edit_btn')}</button>
          <button type="button" class="btn btn--ghost btn--sm wh__del" onclick={() => remove(wh)}>{t('js.webhooks.delete')}</button>
        </div>
      </div>
      <div class="wh__meta"><code>{wh.url}</code> · {summary(wh)}</div>

      <div class="wh__secret">
        <span>{t('js.webhooks.signing_secret')}</span>
        {#if revealed[wh.id]}
          <code>{wh.secret}</code>
          <button type="button" class="btn btn--ghost btn--sm" onclick={() => copy(wh.secret)}>{t('js.webhooks.copy')}</button>
          <button type="button" class="btn btn--ghost btn--sm" onclick={() => (revealed = { ...revealed, [wh.id]: false })}>{t('js.webhooks.hide')}</button>
        {:else}
          <code>••••••••••••••••</code>
          <button type="button" class="btn btn--ghost btn--sm" onclick={() => (revealed = { ...revealed, [wh.id]: true })}>{t('js.webhooks.reveal')}</button>
        {/if}
        <button type="button" class="btn btn--ghost btn--sm" onclick={() => rotate(wh)}>{t('js.webhooks.rotate')}</button>
      </div>

      {#if openDeliveries === wh.id}
        <table class="simple wh__table">
          <thead><tr><th>{t('js.webhooks.col_when')}</th><th>{t('js.webhooks.col_event')}</th><th>{t('js.webhooks.col_status')}</th><th>{t('js.webhooks.col_http')}</th><th></th></tr></thead>
          <tbody>
            {#each deliveries as d (d.id)}
              <tr>
                <td>{d.created_at}</td><td><code>{d.event}</code></td>
                <td>{statusLabel(d.status)}{d.attempts > 1 ? ` (${t('js.webhooks.tries', { count: d.attempts })})` : ''}</td>
                <td title={d.error ?? ''}>{d.response_code ?? '—'}</td>
                <td><button type="button" class="btn btn--ghost btn--sm" onclick={() => redeliver(d, wh)}>{t('js.webhooks.redeliver')}</button></td>
              </tr>
            {:else}
              <tr><td colspan="5" class="wh__none">{t('js.webhooks.no_deliveries')}</td></tr>
            {/each}
          </tbody>
        </table>
      {/if}
    </div>
  {/each}
</div>

<style>
  .wh { display: flex; flex-direction: column; gap: 16px; max-width: 880px; }
  .wh__top { display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center; }
  .wh__scope { margin: 0; color: var(--text-muted); font-size: 13px; max-width: 560px; }
  .wh__form, .wh__item, .wh__empty { padding: 20px; display: flex; flex-direction: column; gap: 14px; }
  .wh__empty { color: var(--text-muted); font-size: 14px; }
  .wh__h { margin: 0; font-size: 16px; font-weight: 600; }
  .wh__groups { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; }
  .wh__group { display: flex; flex-direction: column; gap: 6px; border: 1px solid var(--border-subtle); border-radius: var(--radius-lg); padding: 10px 12px; }
  .wh__grouphead { all: unset; cursor: pointer; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--text-muted); }
  .wh__ev { display: flex; gap: 8px; align-items: flex-start; font-size: 13px; font-weight: normal; }
  .wh__ev span { display: flex; flex-direction: column; }
  .wh__ev small { color: var(--text-muted); font-size: 11px; }
  .wh__row { display: flex; gap: 10px; flex-wrap: wrap; }
  .wh__row .input { flex: 1; min-width: 160px; }
  .wh__check { display: flex; gap: 8px; align-items: center; font-size: 14px; font-weight: normal; }
  .wh__actions { display: flex; justify-content: flex-end; gap: 10px; }
  .wh__item--off { opacity: .7; }
  .wh__head { display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; align-items: center; }
  .wh__title { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
  .wh__btns { display: flex; flex-wrap: wrap; gap: 2px; }
  .wh__meta { font-size: 13px; color: var(--text-muted); word-break: break-all; }
  .wh__secret { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; font-size: 12px; color: var(--text-muted); }
  .wh__secret code { color: var(--text); word-break: break-all; }
  .wh__del { color: var(--danger); }
  .wh__bad { background: var(--danger-bg); color: #9B1C1C; }
  .wh__ok { background: #E3F5EC; color: #0A6B3F; }
  .wh__table { min-width: 0; font-size: 13px; }
  .wh__none { text-align: center; color: var(--text-muted); }
</style>
