import { mount } from 'svelte';
import './app.css';

// Island mounter: finds every [data-island] element, lazy-imports the
// matching component, and mounts it with the JSON props PHP wrote.
// See docs/TECHNICAL_PLAN.md §13.2.
const islands = import.meta.glob('./islands/*.svelte');

function bootIsland(el) {
  const name = el.dataset.island;
  const propsRaw = el.dataset.props;
  let props = {};
  if (propsRaw) {
    try {
      props = JSON.parse(propsRaw);
    } catch (e) {
      console.error(`Joseph: could not parse props for island "${name}"`, e);
    }
  }

  const loader = islands[`./islands/${name}.svelte`];
  if (!loader) {
    console.warn(`Joseph: unknown island "${name}"`);
    return;
  }

  loader().then((mod) => {
    el.innerHTML = '';
    mount(mod.default, { target: el, props });
  });
}

document.querySelectorAll('[data-island]').forEach(bootIsland);
