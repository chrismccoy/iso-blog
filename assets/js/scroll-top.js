/**
 * Floating back-to-top cube
 */
(() => {
  const button = document.querySelector('[data-scroll-top]');
  if (!button) {
    return;
  }

  const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
  let ticking = false;

  const update = () => {
    ticking = false;
    const past = window.scrollY > Math.max(400, window.innerHeight * 0.8);
    button.dataset.show = String(past);
  };

  const onScroll = () => {
    if (!ticking) {
      ticking = true;
      window.requestAnimationFrame(update);
    }
  };

  button.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: calm.matches ? 'auto' : 'smooth' });
    const first = document.querySelector('#masthead a[rel="home"]') || document.getElementById('masthead');
    if (first) {
      first.setAttribute('tabindex', '-1');
      first.focus({ preventScroll: true });
    }
  });

  window.addEventListener('scroll', onScroll, { passive: true });
  update();
})();
