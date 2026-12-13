/* Progressive enhancement: accessible scroll motion, editorial polish and directory controls. */
(() => {
  'use strict';

  const motionPreference = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  const reduceMotion = () => Boolean(motionPreference && motionPreference.matches);
  const main = document.querySelector('main');

  if (main && !document.querySelector('.velora-skip-link')) {
    const skip = document.createElement('a');
    skip.className = 'velora-skip-link';
    skip.href = '#wp--skip-link--target';
    skip.textContent = 'Skip to content';
    document.body.prepend(skip);
    if (!main.id) main.id = 'wp--skip-link--target';
  }

  // Respect the visitor's operating-system motion preference for the homepage film.
  const heroVideo = document.querySelector('.site-header-hero video');
  if (heroVideo) {
    const pauseForPreference = () => {
      if (reduceMotion()) {
        heroVideo.pause();
        heroVideo.removeAttribute('autoplay');
      }
    };
    pauseForPreference();
    if (motionPreference && motionPreference.addEventListener) motionPreference.addEventListener('change', pauseForPreference);
    const hero = heroVideo.closest('.site-header-hero');
    if (hero && !hero.querySelector('.velora-motion-toggle')) {
      const control = document.createElement('button');
      control.type = 'button';
      control.className = 'velora-motion-toggle';
      control.setAttribute('aria-pressed', String(!heroVideo.paused));
      const label = () => {
        const playing = !heroVideo.paused;
        control.textContent = playing ? 'Pause background video' : 'Play background video';
        control.setAttribute('aria-pressed', String(playing));
      };
      control.addEventListener('click', () => {
        if (heroVideo.paused) {
          const play = heroVideo.play();
          if (play && typeof play.catch === 'function') play.catch(() => {});
        } else heroVideo.pause();
        label();
      });
      heroVideo.addEventListener('play', label);
      heroVideo.addEventListener('pause', label);
      hero.append(control);
      label();
    }
  }

  // Scroll reveals are progressive: content remains visible if IntersectionObserver is unavailable.
  if (!reduceMotion() && 'IntersectionObserver' in window && main) {
    const revealTargets = main.querySelectorAll(
      ':scope > .wp-block-group:not(.site-header-hero), .vip-model-card, .velora-service-card, .locations-featured-card, .wp-block-query .wp-block-post-template > li, .velora-testimonial'
    );
    const revealObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      });
    }, { root: null, rootMargin: '0px 0px -48px 0px', threshold: 0.12 });
    revealTargets.forEach((element, index) => {
      if (element.closest('[hidden],.admin-body')) return;
      element.classList.add('velora-reveal');
      element.style.setProperty('--velora-reveal-delay', Math.min(index % 6, 5) * 55 + 'ms');
      revealObserver.observe(element);
    });
  }

  // Thin reading-progress indicator and a discreet back-to-top control.
  if (!document.querySelector('.velora-scroll-progress')) {
    const progress = document.createElement('div');
    progress.className = 'velora-scroll-progress';
    progress.setAttribute('aria-hidden', 'true');
    const bar = document.createElement('span');
    bar.className = 'velora-scroll-progress__bar';
    progress.append(bar);
    document.body.append(progress);

    const topButton = document.createElement('button');
    topButton.className = 'velora-back-to-top';
    topButton.type = 'button';
    topButton.setAttribute('aria-label', 'Back to top');
    topButton.title = 'Back to top';
    topButton.textContent = '↑';
    topButton.hidden = false;
    topButton.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: reduceMotion() ? 'auto' : 'smooth' });
    });
    document.body.append(topButton);

    const stickyHeaders = document.querySelectorAll('.velora-header-bar--sticky, header.is-sticky');
    let framePending = false;
    const updateScrollChrome = () => {
      const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
      const progressRatio = Math.min(1, Math.max(0, window.scrollY / maxScroll));
      bar.style.transform = 'scaleX(' + progressRatio + ')';
      const hasScrolled = window.scrollY > 28;
      stickyHeaders.forEach((header) => header.classList.toggle('is-scrolled', hasScrolled));
      topButton.classList.toggle('is-visible', window.scrollY > 600);
      framePending = false;
    };
    const scheduleScrollUpdate = () => {
      if (framePending) return;
      framePending = true;
      window.requestAnimationFrame(updateScrollChrome);
    };
    window.addEventListener('scroll', scheduleScrollUpdate, { passive: true });
    window.addEventListener('resize', scheduleScrollUpdate, { passive: true });
    updateScrollChrome();
  }

  // Profile-directory behavior is owned by velora-features.js so only one controller mutates cards and filters.
})();
