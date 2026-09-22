/**
 * AJAX comments
 */
(() => {
  const config = window.isoBlogComments;
  const form = document.getElementById('commentform');
  if (!config || !form || !window.fetch) {
    return;
  }
  const status = form.querySelector('.comment-status');
  const submit = form.querySelector('[type=submit]');
  const list = document.querySelector('#comments .comment-list');
  const title = document.querySelector('[data-comments-title]');

  const send = async (nonce, retried) => {
    const response = await fetch(config.endpoint, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-WP-Nonce': nonce },
      body: new FormData(form),
    });
    const data = await response.json();
    const expired = response.status === 403 && data && /nonce/.test(String(data.code));
    if (expired && !retried && config.refresh) {
      const fresh = await fetch(config.refresh, { credentials: 'same-origin', cache: 'no-store' }).then((r) => r.json());
      if (fresh && fresh.success && fresh.data && fresh.data.nonce) {
        config.nonce = fresh.data.nonce;
        return send(config.nonce, true);
      }
    }
    return { response, data };
  };

  const announce = (text, ok) => {
    if (!status) {
      return;
    }
    status.textContent = text;
    status.classList.toggle('text-green-700', ok);
    status.classList.toggle('text-red-700', !ok);
  };

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) {
      return;
    }
    submit.disabled = true;
    announce(config.sending, true);

    try {
      const { response, data } = await send(config.nonce, false);
      if (!response.ok) {
        announce(data && data.message ? data.message : config.error, false);
        return;
      }

      const holder = document.createElement('div');
      holder.innerHTML = data.html;
      const item = holder.firstElementChild;
      let placed = false;

      if (item && data.parent) {
        const parent = document.getElementById(`comment-${data.parent}`);
        let children = parent && parent.querySelector(':scope > ol.children');
        if (parent && !children) {
          children = document.createElement('ol');
          children.className = 'children p-0 mx-0 mt-2 mb-0 list-none [grid-column:2]';
          parent.appendChild(children);
        }
        const target = children || list;
        if (target) {
          if (target === list) {
            list.hidden = false;
          }
          target.appendChild(item);
          placed = true;
        }
      } else if (item && list) {
        list.hidden = false;
        list.appendChild(item);
        placed = true;
      }

      if (title && data.countText && data.count > 0) {
        title.textContent = data.countText;
      }

      const textarea = form.querySelector('#comment');
      if (textarea) {
        textarea.value = '';
      }
      const cancel = document.getElementById('cancel-comment-reply-link');
      if (cancel && data.parent) {
        cancel.click();
      }
      announce(data.approved ? config.posted : config.held, true);
      if (placed) {
        item.setAttribute('tabindex', '-1');
        item.scrollIntoView({ block: 'center', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        item.focus({ preventScroll: true });
      }
    } catch (error) {
      announce(config.error, false);
    } finally {
      submit.disabled = false;
    }
  });
})();
