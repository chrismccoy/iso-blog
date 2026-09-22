/**
 * Header navigation
 */
(() => {
  const panels = {
    menu: {
      btn: document.querySelector('[aria-controls="site-menu"]'),
      el: document.getElementById('site-menu'),
    },
    search: {
      btn: document.querySelector('[aria-controls="nav-search"]'),
      el: document.getElementById('nav-search'),
    },
  };

  const set = (name, open) => {
    const panel = panels[name];
    if (!panel.btn || !panel.el) {
      return;
    }
    panel.btn.setAttribute('aria-expanded', String(open));
    const label = panel.btn.dataset[open ? 'labelClose' : 'labelOpen'];
    if (label) {
      panel.btn.setAttribute('aria-label', label);
    }
    panel.el.hidden = !open;
  };

  Object.entries(panels).forEach(([name, panel]) => {
    if (!panel.btn || !panel.el) {
      return;
    }
    panel.btn.addEventListener('click', () => {
      const open = panel.btn.getAttribute('aria-expanded') !== 'true';
      Object.keys(panels).forEach((other) => other !== name && set(other, false));
      set(name, open);
      if (open && name === 'search') {
        const input = document.getElementById('nav-search-input');
        if (input) {
          input.focus();
        }
      }
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
      return;
    }
    Object.entries(panels).forEach(([name, panel]) => {
      if (panel.el && !panel.el.hidden) {
        set(name, false);
        panel.btn.focus();
      }
    });
  });

  window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
    if (event.matches) {
      set('menu', false);
    }
  });
})();
