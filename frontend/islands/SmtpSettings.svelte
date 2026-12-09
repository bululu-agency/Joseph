<script>
  import { api } from '../lib/api.js';
  import { t } from '../lib/i18n.js';

  let to = $state('');
  let result = $state(null);
  let sending = $state(false);

  async function sendTest() {
    if (!to) return;
    sending = true;
    result = null;
    try {
      result = await api.post('/admin/settings/smtp/test', { to });
    } catch (e) {
      result = { ok: false, log: e.error ?? t('js.api.request_failed') };
    } finally {
      sending = false;
    }
  }
</script>

<h2>{t('js.smtp.title')}</h2>
<p class="muted">{t('js.smtp.help')}</p>
<div class="field">
  <label for="test-to">{t('js.smtp.send_to')}</label>
  <input id="test-to" type="email" bind:value={to} placeholder="you@example.com" />
</div>
<button type="button" class="btn btn--primary" onclick={sendTest} disabled={sending}>{sending ? t('js.smtp.sending') : t('js.smtp.send')}</button>

{#if result}
  <p class={result.ok ? 'success-text' : 'error-text'}>{result.ok ? t('js.smtp.ok') : t('js.smtp.failed')}</p>
  <pre class="transcript">{result.log}</pre>
{/if}

<style>
  .field { margin-bottom: 12px; }
  .success-text { color: #059669; }
  .error-text { color: #dc2626; }
  .transcript { background: #0f172a; color: #d1d5db; padding: 10px; border-radius: 6px; font-size: 12px; overflow-x: auto; white-space: pre-wrap; }
</style>
