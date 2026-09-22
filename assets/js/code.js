/**
 * Code blocks
 */
(() => {
  const t = window.isoBlogCode || { copied: 'Copied', failed: 'Copy failed' };

  const flash = (el, text, restore, ms) => {
    el.textContent = text;
    window.setTimeout(() => {
      el.textContent = restore;
    }, ms);
  };

  document.querySelectorAll('.sc-copy').forEach((button) => {
    const label = button.textContent;
    button.addEventListener('click', async () => {
      const box = button.closest('.sc-code');
      const pre = box && box.querySelector('pre:not([hidden])');
      if (!pre) {
        return;
      }
      try {
        await navigator.clipboard.writeText(pre.innerText);
        flash(button, t.copied, label, 1400);
      } catch (error) {
        flash(button, t.failed, label, 1400);
      }
    });
  });

  document.querySelectorAll('[data-copy]').forEach((swatch) => {
    swatch.addEventListener('click', async () => {
      const code = swatch.querySelector('code');
      if (!code) {
        return;
      }
      const value = code.textContent;
      try {
        await navigator.clipboard.writeText(swatch.dataset.copy);
        flash(code, t.copied, value, 1200);
      } catch (error) {
        flash(code, t.failed, value, 1200);
      }
    });
  });

  document.querySelectorAll('.sc-tabs').forEach((tabset) => {
    const tabs = [...tabset.querySelectorAll('[role=tab]')];
    const select = (tab) => {
      tabs.forEach((other) => {
        const on = other === tab;
        other.setAttribute('aria-selected', String(on));
        other.tabIndex = on ? 0 : -1;
        const panel = document.getElementById(other.getAttribute('aria-controls'));
        if (panel) {
          panel.hidden = !on;
        }
      });
    };
    tabs.forEach((tab, i) => {
      tab.addEventListener('click', () => select(tab));
      tab.addEventListener('keydown', (event) => {
        let step = 0;
        if (event.key === 'ArrowRight') {
          step = 1;
        } else if (event.key === 'ArrowLeft') {
          step = -1;
        }
        if (!step) {
          return;
        }
        const next = tabs[(i + step + tabs.length) % tabs.length];
        select(next);
        next.focus();
      });
    });
  });
})();
