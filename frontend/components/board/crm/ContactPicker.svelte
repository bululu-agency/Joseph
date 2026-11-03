<script>
  import { api } from '../../../lib/api.js';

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
    const data = await api.post(`/api/projects/${projectId}/contacts`, { name: newName, company: newCompany });
    onSelect(data.contact);
    showNewForm = false;
    newName = '';
    newCompany = '';
  }
</script>

<div class="contact-picker">
  {#if contact}
    <div class="contact-picker__current">
      <strong>{contact.name}</strong>{#if contact.company} · {contact.company}{/if}
      <button type="button" onclick={() => onSelect(null)}>Change</button>
    </div>
  {:else}
    <input type="text" placeholder="Search contacts…" bind:value={query} oninput={search} />
    {#each results as c}
      <button type="button" class="contact-picker__result" onclick={() => onSelect(c)}>{c.name} {#if c.company}· {c.company}{/if}</button>
    {/each}
    {#if !showNewForm}
      <button type="button" onclick={() => (showNewForm = true)}>+ New contact</button>
    {:else}
      <input type="text" placeholder="Name" bind:value={newName} />
      <input type="text" placeholder="Company" bind:value={newCompany} />
      <button type="button" onclick={createContact}>Create</button>
    {/if}
  {/if}
</div>

<style>
  .contact-picker__result { display: block; width: 100%; text-align: left; margin-top: 4px; }
</style>
