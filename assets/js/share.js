/**
 * Share row
 */
(() => {
  const strings = window.isoBlogShare || { copied: 'Link copied', failed: 'Could not copy the link' };

  document.querySelectorAll('[data-copy-link]').forEach((button) => {
    button.addEventListener('click', async () => {
      const message = button.parentElement.querySelector('.share-msg');
      let text = strings.copied;
      try {
        await navigator.clipboard.writeText(button.dataset.copyLink || window.location.href);
      } catch (error) {
        text = strings.failed;
      }
      if (message) {
        message.textContent = text;
        window.setTimeout(() => {
          message.textContent = '';
        }, 1800);
      }
    });
  });
})();
