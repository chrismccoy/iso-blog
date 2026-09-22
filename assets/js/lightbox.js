/**
 * Gallery lightbox
 */
(() => {
  const dialog = document.querySelector('.sc-lightbox');
  if (!dialog || typeof dialog.showModal !== 'function') {
    return;
  }
  const countFormat = (window.isoBlogLightbox && window.isoBlogLightbox.count) || '%1$s of %2$s';
  const img = dialog.querySelector('img');
  const caption = dialog.querySelector('.cap');
  const count = dialog.querySelector('.count');
  let items = [];
  let index = 0;
  let opener = null;

  const show = (i) => {
    index = (i + items.length) % items.length;
    const link = items[index];
    img.src = link.dataset.full;
    img.alt = link.dataset.caption || '';
    caption.textContent = link.dataset.caption || '';
    count.textContent = countFormat.replace('%1$s', String(index + 1)).replace('%2$s', String(items.length));
  };

  document.querySelectorAll('.sc-gallery').forEach((gallery) => {
    const list = [...gallery.querySelectorAll('a[data-full]')];
    list.forEach((link, i) => {
      link.addEventListener('click', (event) => {
        event.preventDefault();
        items = list;
        opener = link;
        show(i);
        dialog.showModal();
      });
    });
  });

  dialog.querySelector('[data-prev]').addEventListener('click', () => show(index - 1));
  dialog.querySelector('[data-next]').addEventListener('click', () => show(index + 1));
  dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
      dialog.close();
    }
  });
  dialog.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowRight') {
      show(index + 1);
    } else if (event.key === 'ArrowLeft') {
      show(index - 1);
    }
  });
  dialog.addEventListener('close', () => {
    if (opener) {
      opener.focus();
    }
  });
})();
