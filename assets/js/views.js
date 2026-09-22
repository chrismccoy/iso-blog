/**
 * Count one view per visitor per post per day for the Trending widget.
 */
(() => {
  const config = window.isoBlogViews;
  if (!config || !config.endpoint || !config.postId || !navigator.sendBeacon) {
    return;
  }

  const today = new Date().toISOString().slice(0, 10);
  const key = `isoBlogViewed:${config.postId}`;
  try {
    if (window.localStorage.getItem(key) === today) {
      return;
    }
    window.localStorage.setItem(key, today);
  } catch (error) {
    // Storage unavailable
  }

  const body = new FormData();
  body.append('id', String(config.postId));
  navigator.sendBeacon(config.endpoint, body);
})();
