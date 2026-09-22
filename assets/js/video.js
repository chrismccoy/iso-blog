/**
 * Custom video player skin
 */
(() => {
  const t = window.isoBlogVideo || {};
  const icons = t.icons || {};
  const fmt = (s) => (Number.isFinite(s) ? `${Math.floor(s / 60)}:${String(Math.floor(s % 60)).padStart(2, '0')}` : '0:00');
  const rates = [1, 1.5, 2, 0.5];

  document.querySelectorAll('.sc-video').forEach((wrap) => {
    const video = wrap.querySelector('video');
    const big = wrap.querySelector('[data-play]');
    const bar = wrap.querySelector('[data-bar]');
    const toggleBtn = wrap.querySelector('[data-toggle]');
    const seek = wrap.querySelector('[data-seek]');
    const cur = wrap.querySelector('[data-cur]');
    const dur = wrap.querySelector('[data-dur]');
    const mute = wrap.querySelector('[data-mute]');
    const vol = wrap.querySelector('[data-vol]');
    const speed = wrap.querySelector('[data-speed]');
    const fs = wrap.querySelector('[data-fs]');
    if (!video || !bar) {
      return;
    }

    video.removeAttribute('controls');
    bar.hidden = false;
    big.hidden = false;

    const toggle = () => (video.paused ? video.play() : video.pause());
    const setPlaying = (playing) => {
      wrap.classList.toggle('is-playing', playing);
      toggleBtn.innerHTML = playing ? icons.pause || '' : icons.play || '';
      toggleBtn.setAttribute('aria-label', playing ? t.pause || 'Pause' : t.play || 'Play');
    };

    big.addEventListener('click', toggle);
    toggleBtn.addEventListener('click', toggle);
    video.addEventListener('click', toggle);
    video.addEventListener('play', () => setPlaying(true));
    video.addEventListener('pause', () => setPlaying(false));
    video.addEventListener('ended', () => setPlaying(false));
    video.addEventListener('loadedmetadata', () => {
      dur.textContent = fmt(video.duration);
    });
    video.addEventListener('timeupdate', () => {
      cur.textContent = fmt(video.currentTime);
      const pos = video.duration ? (video.currentTime / video.duration) * 1000 : 0;
      seek.value = String(pos);
      seek.style.setProperty('--p', `${pos / 10}%`);
    });
    seek.addEventListener('input', () => {
      if (video.duration) {
        video.currentTime = (Number(seek.value) / 1000) * video.duration;
      }
      seek.style.setProperty('--p', `${Number(seek.value) / 10}%`);
    });

    const volumeUI = () => {
      const level = video.muted ? 0 : video.volume;
      vol.value = String(level);
      vol.style.setProperty('--p', `${level * 100}%`);
      let icon = icons.volumeHigh;
      if (level === 0) {
        icon = icons.volumeXmark;
      } else if (level < 0.5) {
        icon = icons.volumeLow;
      }
      mute.innerHTML = icon || '';
      mute.setAttribute('aria-label', video.muted ? t.unmute || 'Unmute' : t.mute || 'Mute');
    };
    mute.addEventListener('click', () => {
      video.muted = !video.muted;
    });
    vol.addEventListener('input', () => {
      video.volume = Number(vol.value);
      video.muted = Number(vol.value) === 0;
    });
    video.addEventListener('volumechange', volumeUI);

    speed.addEventListener('click', () => {
      const next = rates[(rates.indexOf(video.playbackRate) + 1) % rates.length];
      video.playbackRate = next;
      speed.textContent = `${next}×`;
    });

    fs.addEventListener('click', () => {
      if (document.fullscreenElement) {
        document.exitFullscreen();
      } else if (wrap.requestFullscreen) {
        wrap.requestFullscreen();
      }
    });
    document.addEventListener('fullscreenchange', () => {
      const on = document.fullscreenElement === wrap;
      fs.innerHTML = on ? icons.compress || '' : icons.expand || '';
      fs.setAttribute('aria-label', on ? t.exitFullscreen || 'Exit full screen' : t.fullscreen || 'Full screen');
    });

    wrap.addEventListener('keydown', (event) => {
      if (event.target.matches('input[type=range]') && event.key.startsWith('Arrow')) {
        return;
      }
      const key = event.key.toLowerCase();
      if (key === ' ' || key === 'k') {
        event.preventDefault();
        toggle();
      } else if (key === 'arrowright') {
        video.currentTime = Math.min(video.duration || 0, video.currentTime + 5);
      } else if (key === 'arrowleft') {
        video.currentTime = Math.max(0, video.currentTime - 5);
      } else if (key === 'm') {
        video.muted = !video.muted;
      } else if (key === 'f') {
        fs.click();
      }
    });
  });
})();
