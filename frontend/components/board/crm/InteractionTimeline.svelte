<script>
  import Icon from '../../ui/Icon.svelte';
  import { api } from '../../../lib/api.js';
  import { pushToast } from '../../../lib/stores.svelte.js';
  import { t } from '../../../lib/i18n.js';

  let { taskId, interactions = [], canEdit, onLogged } = $props();

  const typeMeta = {
    call: { label: t('js.crm.type_call'), icon: '📞' },
    email: { label: t('js.crm.type_email'), icon: '✉️' },
    meeting: { label: t('js.crm.type_meeting'), icon: '🗓️' },
    note: { label: t('js.crm.type_note'), icon: '📝' },
    other: { label: t('js.crm.type_other'), icon: '•' },
  };

  let showForm = $state(false);
  let type = $state('note');
  let subject = $state('');
  let body = $state('');
  let outcome = $state('neutral');
  let nextAction = $state('');
  let nextActionAt = $state('');

  async function logInteraction() {
    try {
      const data = await api.post(`/api/tasks/${taskId}/interactions`, {
        type, subject, body, outcome,
        next_action: nextAction || null,
        next_action_at: nextActionAt || null,
        occurred_at: new Date().toISOString().slice(0, 19).replace('T', ' '),
      });
      onLogged(data.interaction);
      subject = '';
      body = '';
      nextAction = '';
      nextActionAt = '';
      showForm = false;
    } catch (e) {
      pushToast(e.error ?? t('js.crm.err_log'), 'error');
    }
  }
</script>

<div class="interaction-timeline">
  {#if canEdit}
    {#if !showForm}
      <button type="button" class="btn btn--ghost btn--sm" style="align-self:flex-start" onclick={() => (showForm = true)}>
        <Icon name="plus" size={14} strokeWidth={2} /> {t('js.crm.log_interaction')}
      </button>
    {:else}
      <div class="interaction-form">
        <div class="interaction-form__row">
          <select bind:value={type} class="input" style="height:38px">
            {#each Object.entries(typeMeta) as [id, m]}<option value={id}>{m.label}</option>{/each}
          </select>
          <select bind:value={outcome} class="input" style="height:38px">
            <option value="positive">{t('js.crm.outcome_positive')}</option>
            <option value="neutral">{t('js.crm.outcome_neutral')}</option>
            <option value="negative">{t('js.crm.outcome_negative')}</option>
          </select>
        </div>
        <input type="text" placeholder={t('js.crm.subject')} bind:value={subject} class="input" style="height:38px" />
        <textarea placeholder={t('js.crm.notes')} bind:value={body} class="input" rows="2"></textarea>
        <div class="interaction-form__row">
          <input type="text" placeholder={t('js.crm.next_action')} bind:value={nextAction} class="input" style="height:38px" />
          <input type="datetime-local" bind:value={nextActionAt} class="input" style="height:38px" />
        </div>
        <div style="display:flex;justify-content:flex-end;gap:8px">
          <button type="button" class="btn btn--ghost btn--sm" onclick={() => (showForm = false)}>{t('js.common.cancel')}</button>
          <button type="button" class="btn btn--primary btn--sm" onclick={logInteraction}>{t('js.common.save')}</button>
        </div>
      </div>
    {/if}
  {/if}

  <div class="interaction-list">
    {#each interactions as i (i.id)}
      <div class="interaction-item">
        <span class="interaction-item__icon">{typeMeta[i.type]?.icon ?? '•'}</span>
        <div style="flex:1;min-width:0">
          <div><strong>{i.subject || typeMeta[i.type]?.label || i.type}</strong> <span class="muted">· {i.occurred_at}</span></div>
          {#if i.body}<div class="muted" style="margin-top:2px">{i.body}</div>{/if}
          {#if i.next_action}<div class="next-action">{t('js.crm.next', { action: i.next_action, date: i.next_action_at })}</div>{/if}
        </div>
      </div>
    {/each}
    {#if interactions.length === 0}<p class="muted" style="text-align:center;padding:16px 0">{t('js.crm.none_yet')}</p>{/if}
  </div>
</div>

<style>
  .interaction-timeline { display: flex; flex-direction: column; gap: 16px; }
  .interaction-form { display: flex; flex-direction: column; gap: 8px; padding: 14px; background: var(--surface-sunken); border-radius: var(--radius-lg); }
  .interaction-form__row { display: flex; gap: 8px; }
  .interaction-form__row > * { flex: 1; }
  .interaction-list { display: flex; flex-direction: column; }
  .interaction-item { display: flex; gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--border-subtle); }
  .interaction-item:last-child { border-bottom: 0; }
  .interaction-item__icon { font-size: 16px; line-height: 1; flex: none; }
  .next-action { color: #B45309; font-size: 12px; margin-top: 2px; }
  .muted { color: var(--text-muted); font-size: 12px; }
</style>
