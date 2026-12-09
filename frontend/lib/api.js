import { buildUrl } from './url.js';
import { t } from './i18n.js';

function csrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

async function request(method, path, body) {
  const res = await fetch(buildUrl(path), {
    method,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-Token': csrfToken(),
    },
    body: body !== undefined ? JSON.stringify(body) : undefined,
    credentials: 'same-origin',
  });

  if (res.status === 401) {
    window.location.href = buildUrl('/login');
    throw { status: 401, error: t('js.api.auth_required') };
  }

  let json;
  try {
    json = await res.json();
  } catch {
    throw { status: res.status, error: t('js.api.unexpected') };
  }

  if (!json.ok) {
    throw { status: res.status, error: json.error || t('js.api.request_failed'), fields: json.fields };
  }

  return json.data;
}

export const api = {
  get: (path) => request('GET', path),
  post: (path, body) => request('POST', path, body ?? {}),
  patch: (path, body) => request('PATCH', path, body ?? {}),
  del: (path, body) => request('DELETE', path, body),
};
