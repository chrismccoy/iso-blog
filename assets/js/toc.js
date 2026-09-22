/**
 * Table of Contents
 */
(() => {
  const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const links = document.querySelectorAll('.sc-toc a[href^="#"], .post-meta a[href^="#"]');

  links.forEach((link) => {
    link.addEventListener('click', (event) => {
      const target = document.getElementById(decodeURIComponent(link.getAttribute('href').slice(1)));
      if (!target) {
        return;
      }
      event.preventDefault();
      target.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto', block: 'start' });
      if (!target.hasAttribute('tabindex')) {
        target.setAttribute('tabindex', '-1');
      }
      target.focus({ preventScroll: true });
    });
  });
})();
