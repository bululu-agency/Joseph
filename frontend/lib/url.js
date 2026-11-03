// Mirrors the PHP url() helper (app/Core/Helpers.php): builds application
// URLs honoring url_mode so the frontend and backend agree on link shape.
export function appUrl() {
  return document.querySelector('meta[name="app-url"]')?.content?.replace(/\/$/, '') ?? '';
}

export function urlMode() {
  return document.querySelector('meta[name="url-mode"]')?.content ?? 'rewrite';
}

export function buildUrl(path) {
  const p = '/' + path.replace(/^\//, '');
  if (urlMode() === 'query') {
    return p === '/' ? `${appUrl()}/index.php` : `${appUrl()}/index.php?r=${p}`;
  }
  return `${appUrl()}${p}`;
}
