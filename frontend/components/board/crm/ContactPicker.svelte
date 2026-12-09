<script>
  import Icon from '../../ui/Icon.svelte';
  import { api } from '../../../lib/api.js';
  import { t } from '../../../lib/i18n.js';

  let { projectId, contact = null, onSelect } = $props();

  let query = $state('');
  let results = $state([]);
  let showNewForm = $state(false);
  let newName = $state('');
  let newCompany = $state('');

  async function search() {
    if (query.length < 2) { results = []; return; }
    const data = await api.get(`/api/projects/${projectId}/contacts?q=${encodeURIComponent(query)}`);
    results = data.contacts;
  }

  async function createContact() {
    if (!newName.trim()) return;
    const data = await api.post(`/api/projects/${projectId}/contacts`, { name: newName, company: newCompany });
    onSelect(data.contact);
    showNewForm = false;
    newName = '';
    newCompany = '';
  }
</script>

<div class="contact-picker">
  <p class="eyebrow">{t('js.crm.contact')}</p>
  {#if contact}
    <div class="contact-picker__current">
      <span class="avatar avatar--md">{contact.name.split(/\s+/).map((w) => w[0]).join('').slice(0,2).toUpperCase()}</span>
      <span style="flex:1;min-width:0">
        <strong>{contact.name}</strong>{#if contact.company}<span class="muted"> · {contact.company}</span>{/if}
      </span>
      <button type="button" class="btn btn--ghost btn--sm" onclick={() => onSelect(null)}>{t('js.crm.change')}</button>
    </div>
  {:else}
    <div style="position:relative">
      <Icon name="search" size={14} class="contact-picker__icon" />
      <input type="text" placeholder={t('js.crm.search_contacts')} bind:value={query} oninput={search} class="input" style="height:38px;padding-left:32px" />
    </div>
    {#if results.length}
      <div class="contact-picker__results">
        {#each results as c}
          <button type="button" class="contact-picker__result" onclick={() => onSelect(c)}>{c.name} {#if c.company}<span class="muted">· {c.company}</span>{/if}</button>
        {/each}
      </div>
    {/if}
    {#if !showNewForm}
      <button type="button" class="btn btn--ghost btn--sm" style="align-self:flex-start" onclick={() => (showNewForm = true)}>
        <Icon name="plus" size={14} strokeWidth={2} /> {t('js.crm.new_contact')}
      </button>
    {:else}
      <div class="contact-picker__new">
        <input type="text" placeholder={t('js.crm.name')} bind:value={newName} class="input" style="height:38px" />
        <input type="text" placeholder={t('js.crm.company_optional')} bind:value={newCompany} class="input" style="height:38px" />
        <button type="button" class="btn btn--primary btn--sm" onclick={createContact}>{t('js.common.create')}</button>
      </div>
    {/if}
  {/if}
</div>

<style>
  .contact-picker { display: flex; flex-direction: column; gap: 10px; }
  .contact-picker__current { display: flex; align-items: center; gap: 10px; padding: 10px 12px; background: var(--surface-chip); border-radius: var(--radius-lg); }
  .muted { color: var(--text-muted); }
  :global(.contact-picker__icon) { position: absolute; left: 10px; top: 12px; color: var(--text-muted); pointer-events: none; }
  .contact-picker__results { display: flex; flex-direction: column; gap: 2px; }
  .contact-picker__result {
    display: block; width: 100%; text-align: left; padding: 8px 10px; border: 0; border-radius: var(--radius-md);
    background: transparent; cursor: pointer; font-size: 14px;
  }
  .contact-picker__result:hover { background: var(--surface-chip); }
  .contact-picker__new { display: flex; flex-direction: column; gap: 8px; max-width: 320px; }
</style>
