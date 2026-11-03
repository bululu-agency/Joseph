// Shared reactive state across islands, in a .svelte.js module so runes
// ($state) can be exported and imported by any component.
export const toasts = $state({ items: [] });

let nextToastId = 1;

export function pushToast(message, kind = 'info') {
  const id = nextToastId++;
  toasts.items.push({ id, message, kind });
  setTimeout(() => {
    toasts.items = toasts.items.filter((t) => t.id !== id);
  }, 4000);
}

export function currentUser() {
  return {
    id: Number(document.querySelector('meta[name="current-user-id"]')?.content ?? 0),
    role: document.querySelector('meta[name="current-user-role"]')?.content ?? 'viewer',
  };
}
