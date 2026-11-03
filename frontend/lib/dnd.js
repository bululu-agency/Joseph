// Pointer-based drag & drop, shared by card and column dragging (§13.4).
// Deliberately NOT HTML5 DnD: pointer events give one code path for mouse
// and touch (long-press lifts on touch).
//
// Uses explicit Pointer Capture (setPointerCapture) so that, once a drag
// starts, every subsequent pointermove/pointerup for that pointer is
// delivered to the element that started the drag — regardless of what
// else is under the cursor or how the DOM mutates mid-drag (a sibling
// card re-rendering, a column's task list changing reference, etc).
// Without capture, rapid sequential drags can lose events to Chromium's
// own hit-test-based event targeting once the page has re-rendered.

/** Module-level drag state, shared across all draggable/dropzone instances. */
const state = {
  type: null, // 'card' | 'column'
  id: null,
  sourceEl: null,
  ghost: null,
  placeholder: null,
  lifted: false,
};

const LIFT_THRESHOLD = 6;
const LONG_PRESS_MS = 200;

function clearDrag() {
  state.ghost?.remove();
  state.placeholder?.remove();
  state.sourceEl?.classList.remove('card--dragging', 'column--dragging');
  if (state.sourceEl) state.sourceEl.style.visibility = '';
  document.querySelectorAll('.column--blocked').forEach((el) => el.classList.remove('column--blocked'));
  state.lifted = false;
  state.ghost = null;
  state.placeholder = null;
  state.sourceEl = null;
}

function makeGhost(sourceEl) {
  const rect = sourceEl.getBoundingClientRect();
  const ghost = sourceEl.cloneNode(true);
  ghost.style.position = 'fixed';
  ghost.style.left = `${rect.left}px`;
  ghost.style.top = `${rect.top}px`;
  ghost.style.width = `${rect.width}px`;
  ghost.style.pointerEvents = 'none';
  ghost.style.zIndex = '9999';
  ghost.style.opacity = '0.9';
  ghost.style.margin = '0';
  ghost.classList.add('drag-ghost');
  document.body.appendChild(ghost);
  return ghost;
}

function lift(node, type, id) {
  state.sourceEl = node;
  state.type = type;
  state.id = id;
  state.ghost = makeGhost(node);
  node.classList.add(type === 'card' ? 'card--dragging' : 'column--dragging');

  const placeholder = document.createElement(type === 'card' ? 'div' : 'span');
  placeholder.className = type === 'card' ? 'card-placeholder' : 'column-placeholder';
  const rect = node.getBoundingClientRect();
  placeholder.style.height = `${rect.height}px`;
  node.parentNode.insertBefore(placeholder, node.nextSibling);
  // visibility:hidden (not display:none) keeps the node's layout box and
  // keeps it a valid pointer-capture target, while still being invisible
  // and excluded from elementFromPoint hit-testing.
  node.style.visibility = 'hidden';
  state.placeholder = placeholder;
  state.lifted = true;
}

function moveGhost(x, y) {
  if (!state.ghost) return;
  const rect = state.sourceEl.getBoundingClientRect();
  state.ghost.style.left = `${x - rect.width / 2}px`;
  state.ghost.style.top = `${y - 20}px`;
}

/**
 * use:draggable={{ type: 'card'|'column', id }}
 */
export function draggable(node, params) {
  let p = params;
  let longPressTimer = null;
  let pointerDownPos = null;
  let capturedPointerId = null;
  let justDragged = false;

  function onPointerDown(e) {
    if (e.target.closest('[data-no-drag]')) return;
    if (e.button !== undefined && e.button !== 0) return; // left click / primary touch only

    pointerDownPos = { x: e.clientX, y: e.clientY };

    if (e.pointerType === 'touch') {
      longPressTimer = setTimeout(() => {
        beginCapture(e.pointerId);
        lift(node, p.type, p.id);
      }, LONG_PRESS_MS);
    }

    node.addEventListener('pointermove', onPointerMove);
    node.addEventListener('pointerup', onPointerUp);
    node.addEventListener('pointercancel', onPointerCancel);
  }

  // Because pointer capture ties the browser's native click synthesis to
  // this element regardless of where the pointer ends up, a genuine drag
  // still produces a trailing 'click' on the origin node. Swallow that
  // one click (capture phase, so it never reaches onOpen/onclick above).
  function onClickCapture(e) {
    if (justDragged) {
      e.preventDefault();
      e.stopPropagation();
      justDragged = false;
    }
  }
  node.addEventListener('click', onClickCapture, true);

  function beginCapture(pointerId) {
    try {
      node.setPointerCapture(pointerId);
      capturedPointerId = pointerId;
    } catch {
      // Some elements/browsers may refuse capture; dragging still works,
      // just without the robustness guarantee.
    }
  }

  function onPointerMove(e) {
    if (!state.lifted) {
      const dx = e.clientX - pointerDownPos.x;
      const dy = e.clientY - pointerDownPos.y;
      if (Math.hypot(dx, dy) > LIFT_THRESHOLD) {
        clearTimeout(longPressTimer);
        beginCapture(e.pointerId);
        lift(node, p.type, p.id);
      } else {
        return;
      }
    }
    moveGhost(e.clientX, e.clientY);

    const el = document.elementFromPoint(e.clientX, e.clientY);
    const zone = el?.closest(`[data-dropzone="${p.type}"]`);
    zone?.dispatchEvent(new CustomEvent('dnd-over', { detail: { x: e.clientX, y: e.clientY } }));
  }

  function finish(e) {
    clearTimeout(longPressTimer);
    node.removeEventListener('pointermove', onPointerMove);
    node.removeEventListener('pointerup', onPointerUp);
    node.removeEventListener('pointercancel', onPointerCancel);
    if (capturedPointerId !== null) {
      try {
        node.releasePointerCapture(capturedPointerId);
      } catch {
        // already released
      }
      capturedPointerId = null;
    }
  }

  function onPointerUp(e) {
    const wasLifted = state.lifted;
    const x = e.clientX;
    const y = e.clientY;
    finish(e);

    if (wasLifted) {
      justDragged = true;
      const el = document.elementFromPoint(x, y);
      const zone = el?.closest(`[data-dropzone="${p.type}"]`);
      if (zone) {
        zone.dispatchEvent(new CustomEvent('dnd-drop', { detail: { id: p.id } }));
      }
      clearDrag();
    }
  }

  function onPointerCancel(e) {
    const wasLifted = state.lifted;
    finish(e);
    if (wasLifted) clearDrag();
  }

  node.addEventListener('pointerdown', onPointerDown);

  return {
    update(newParams) {
      p = newParams;
    },
    destroy() {
      node.removeEventListener('pointerdown', onPointerDown);
      node.removeEventListener('click', onClickCapture, true);
      finish();
    },
  };
}

/**
 * use:dropzone={{ type: 'card'|'column', onOver(x,y), onDrop(id) }}
 * The dropzone computes the insertion point itself (it knows its children)
 * and calls back with the dragged id plus whatever neighbour info it wants.
 */
export function dropzone(node, params) {
  let p = params;
  node.dataset.dropzone = p.type;

  function onOver(e) {
    p.onOver?.(e.detail.x, e.detail.y);
  }
  function onDropEvt(e) {
    p.onDrop?.(e.detail.id);
  }

  node.addEventListener('dnd-over', onOver);
  node.addEventListener('dnd-drop', onDropEvt);

  return {
    update(newParams) {
      p = newParams;
      node.dataset.dropzone = p.type;
    },
    destroy() {
      node.removeEventListener('dnd-over', onOver);
      node.removeEventListener('dnd-drop', onDropEvt);
    },
  };
}

export function blockDropzone(node, blocked) {
  node.classList.toggle('column--blocked', !!blocked);
}
