// Web Notifications helper. Permission is only ever requested from a user gesture.
const KEY = 'joseph.agent.notify';

export const supported = () => typeof window !== 'undefined' && 'Notification' in window;

export const permission = () => (supported() ? Notification.permission : 'denied');

/** Whether to show the inline "enable notifications?" prompt. */
export function shouldPrompt() {
  return supported() && Notification.permission === 'default' && localStorage.getItem(KEY) !== 'dismissed';
}

export function dismissPrompt() {
  localStorage.setItem(KEY, 'dismissed');
}

export async function enable() {
  if (!supported()) return 'denied';
  const result = await Notification.requestPermission();
  localStorage.setItem(KEY, result);
  return result;
}

/** Shows a notification only when the tab is hidden. */
export function notifyIfHidden(title, body, tag, onClick) {
  if (!supported() || Notification.permission !== 'granted' || document.visibilityState !== 'hidden') return;
  const n = new Notification(title, { body: (body ?? '').slice(0, 120), tag, icon: document.querySelector('link[rel="icon"]')?.href });
  n.onclick = () => {
    window.focus();
    onClick?.();
    n.close();
  };
}
