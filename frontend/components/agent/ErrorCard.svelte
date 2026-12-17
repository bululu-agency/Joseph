<script>
  import { t, formatDate } from '../../lib/i18n.js';
  import { buildUrl } from '../../lib/url.js';

  let { run, isAdmin = false, onRetry } = $props();

  const code = $derived(run.error_code ?? '');
  const resets = $derived(run.error_meta?.resets_at ? formatDate(new Date(run.error_meta.resets_at), { dateStyle: 'medium', timeStyle: 'short' }) : '');
  const adminCodes = ['auth_failed', 'model_not_found', 'invalid_request', 'not_configured', 'provider_quota'];
  const showSettings = $derived(isAdmin && adminCodes.includes(code));
  const retryable = $derived(['rate_limited', 'provider_unavailable', 'timeout', 'network', 'internal_error', 'quota_exceeded'].includes(code));

  const message = $derived.by(() => {
    switch (code) {
      case 'quota_exceeded':
        if (run.error_meta?.scope === 'project_monthly') return t('js.agent.err_quota_project', { when: resets });
        if (run.error_meta?.scope === 'global_monthly') return t('js.agent.err_quota_global', { when: resets });
        return t('js.agent.err_quota_user', { when: resets });
      case 'provider_quota': return isAdmin ? t('js.agent.err_provider_quota_admin') : t('js.agent.err_provider_quota');
      case 'rate_limited': return t('js.agent.err_rate_limited');
      case 'provider_unavailable': return t('js.agent.err_unavailable');
      case 'timeout': return t('js.agent.err_timeout');
      case 'network': return t('js.agent.err_network');
      case 'context_too_long': return t('js.agent.err_context');
      case 'access_revoked': return t('js.agent.err_access');
      case 'auth_failed': case 'model_not_found': case 'invalid_request': case 'not_configured':
        return isAdmin ? t('js.agent.err_config_admin') : t('js.agent.err_config');
      default: return t('js.agent.err_generic');
    }
  });
</script>

<div class="err" role="alert">
  <div>{message}</div>
  <div class="err__actions">
    {#if retryable}<button type="button" class="btn" onclick={onRetry}>{t('js.agent.retry')}</button>{/if}
    {#if showSettings}<a class="btn" href={buildUrl('/admin/settings/agent')}>{t('js.agent.open_settings')}</a>{/if}
  </div>
</div>

<style>
  .err { border: 1px solid var(--danger); background: var(--danger-bg); color: var(--text); border-radius: var(--radius-lg); padding: 10px 12px; margin: 8px 0; font-size: 13px; }
  .err__actions { display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap; }
  .btn { display: inline-flex; align-items: center; min-height: 40px; padding: 0 14px; border-radius: var(--radius-md); border: 1px solid var(--border-strong); background: var(--surface); color: var(--text); font: inherit; font-size: 13px; cursor: pointer; text-decoration: none; }
</style>
