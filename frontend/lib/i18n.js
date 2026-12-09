// Browser-side translations. PHP renders window.__I18N__ = { locale, messages }
// into every page with the "js." keys for the active locale (see Core\I18n).
//
//   import { t } from '../lib/i18n.js';
//   t(KEY)                          plain text
//   t(KEY, { count: 3 })            message "{count} task|{count} tasks" picks the plural form
//   t(KEY, { name })                message "Hello {name}"
// KEY must be a string literal starting with "js." so cli/check-i18n.php can verify it.
const data = (typeof window !== 'undefined' && window.__I18N__) || { locale: 'en', messages: {} };

export const locale = data.locale;

export function t(key, params = {}) {
  let text = data.messages[key] ?? key;
  if (params.count !== undefined && text.includes('|')) {
    const forms = text.split('|');
    text = Number(params.count) === 1 ? forms[0] : (forms[1] ?? forms[0]);
  }
  for (const [name, value] of Object.entries(params)) {
    text = text.split(`{${name}}`).join(String(value));
  }
  return text;
}

/** Locale-aware date/number formatting that follows the user's language. */
export const formatDate = (value, opts = { dateStyle: 'medium' }) => {
  // Accepts a Date, or a server timestamp like "2026-12-09 11:43:13".
  const d = value instanceof Date ? value : new Date(String(value).replace(' ', 'T'));
  return Number.isNaN(d.getTime()) ? String(value) : new Intl.DateTimeFormat(locale, opts).format(d);
};
export const formatNumber = (value, opts) => new Intl.NumberFormat(locale, opts).format(value);
