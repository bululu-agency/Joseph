import { api } from './api.js';

// Adaptive polling for one agent session: 1s for the first 10s of activity, then 2s, then 4s;
// 15s while the tab is hidden. Stops by itself once the server reports no active run.
export function createAgentClient({ sessionId, getAfter, onPayload, onError }) {
  let timer = null;
  let stopped = false;
  let activeSince = Date.now();
  let inFlight = false;

  function delay(serverHint) {
    if (document.visibilityState === 'hidden') return 15000;
    const elapsed = Date.now() - activeSince;
    const base = elapsed < 10000 ? 1000 : elapsed < 30000 ? 2000 : 4000;
    return Math.max(base, serverHint || 0);
  }

  async function tick() {
    if (stopped || inFlight) return;
    inFlight = true;
    try {
      const payload = await api.get(`/api/agent/sessions/${sessionId}/events?after=${getAfter()}`);
      onPayload(payload);
      if (!stopped && payload.pollAfterMs > 0) {
        timer = setTimeout(tick, delay(payload.pollAfterMs));
      }
    } catch (e) {
      onError?.(e);
      if (!stopped) timer = setTimeout(tick, 5000);
    } finally {
      inFlight = false;
    }
  }

  const onVisible = () => {
    if (document.visibilityState === 'visible' && timer) {
      clearTimeout(timer);
      tick();
    }
  };
  document.addEventListener('visibilitychange', onVisible);

  return {
    /** Fetch now and keep polling while a run is active. */
    kick() {
      activeSince = Date.now();
      clearTimeout(timer);
      tick();
    },
    stop() {
      stopped = true;
      clearTimeout(timer);
      document.removeEventListener('visibilitychange', onVisible);
    },
  };
}
