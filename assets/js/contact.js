/**
 * AJAX contact form
 */
(() => {
  const config = window.isoBlogContact;
  const form = document.querySelector('[data-contact-form]');
  if (!config || !form || !window.fetch) {
    return;
  }
  const status = document.querySelector('.contact-status');
  const submit = form.querySelector('[type=submit]');
  const fields = { name: 'c-name', email: 'c-email', message: 'c-message' };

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

  const showStatus = (text, ok) => {
    status.hidden = false;
    status.textContent = text;
    status.classList.toggle('text-green-700', ok);
    status.classList.toggle('text-red-700', !ok);
  };

  const clearErrors = () => {
    Object.values(fields).forEach((id) => {
      const input = document.getElementById(id);
      const error = document.getElementById(`${id}-error`);
      if (input) {
        input.removeAttribute('aria-invalid');
      }
      if (error) {
        error.hidden = true;
        error.textContent = '';
      }
    });
  };

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearErrors();
    submit.disabled = true;
    showStatus(config.sending, true);

    try {
      const { response, data } = await send(config.nonce, false);
      const ok = response.ok && data && data.ok;
      showStatus(data && data.message ? data.message : ok ? config.sent : config.error, ok);

      if (ok) {
        form.reset();
        status.focus();
        return;
      }
      const errors = (data && data.errors) || {};
      let first = null;
      Object.entries(errors).forEach(([key, message]) => {
        const id = fields[key];
        const input = id && document.getElementById(id);
        const error = id && document.getElementById(`${id}-error`);
        if (input) {
          input.setAttribute('aria-invalid', 'true');
          first = first || input;
        }
        if (error) {
          error.textContent = message;
          error.hidden = false;
        }
      });
      if (first) {
        first.focus();
      }
    } catch (error) {
      showStatus(config.error, false);
    } finally {
      submit.disabled = false;
    }
  });
})();
