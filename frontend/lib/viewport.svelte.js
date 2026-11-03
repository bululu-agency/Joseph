// Shared mobile/desktop breakpoint, reactive via matchMedia. Used only
// where the interaction MODEL genuinely differs (board: all columns at
// once vs. one-at-a-time with a switcher), not for pure visual reflow —
// that's handled by plain CSS media queries everywhere else.
const BREAKPOINT = '(max-width: 860px)';

function makeIsMobile() {
  const mql = typeof window !== 'undefined' ? window.matchMedia(BREAKPOINT) : null;
  let value = $state(mql ? mql.matches : false);
  mql?.addEventListener('change', (e) => { value = e.matches; });
  return {
    get current() { return value; },
  };
}

export const viewport = makeIsMobile();
