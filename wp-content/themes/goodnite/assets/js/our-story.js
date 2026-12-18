/**
 * Goodnite Our Story Page Script
 * Handles technology disclosures, stats count-up, award artwork fallback,
 * YouTube manufacturing player, awards horizontal controls, and scroll timeline.
 *
 * @package Goodnite
 */

(() => {
  'use strict';

  /* 1. Mobile technology disclosures. */
  const initTechnologyDisclosures = () => {
    const section = document.querySelector('.section[data-section="technologies"]');
    if (!section) return;

    section.querySelectorAll('.inner-tech-toggle').forEach((button) => {
      const item = button.closest('li');
      if (!item) return;

      button.addEventListener('click', () => {
        const expanded = button.getAttribute('aria-expanded') === 'true';
        if (window.matchMedia('(max-width: 767px)').matches && !expanded) {
          section.querySelectorAll('.inner-tech-toggle[aria-expanded="true"]').forEach((other) => {
            other.setAttribute('aria-expanded', 'false');
            other.closest('li')?.classList.remove('is-open');
          });
        }
        button.setAttribute('aria-expanded', String(!expanded));
        item.classList.toggle('is-open', !expanded);
      });
    });
  };

  /* 2. Inner stats count up when each stats section enters the viewport. */
  const initInnerStats = () => {
    const stats = [...document.querySelectorAll('.inner-stats')];
    if (!stats.length) return;

    stats.forEach((group) => {
      group.querySelectorAll('strong:not([data-static-stat])').forEach((el) => {
        const text = el.textContent.trim();
        const match = text.match(/^(.*?)([0-9][0-9,]*(?:\.[0-9]+)?)(.*)$/);
        if (!match) return;
        const prefix = match[1];
        const raw = match[2];
        const suffix = match[3];
        const target = Number(raw.replace(/,/g, ''));
        const decimals = (raw.split('.')[1] || '').length;
        el.dataset.countTarget = String(target);
        el.dataset.countPrefix = prefix;
        el.dataset.countSuffix = suffix;
        el.dataset.countDecimals = String(decimals);
        el.textContent = prefix + (decimals ? '0.' + '0'.repeat(decimals) : '0') + suffix;
      });
    });

    const render = (el, value) => {
      const decimals = Number(el.dataset.countDecimals || 0);
      const formatted = value.toLocaleString('en-IN', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
      });
      el.textContent = (el.dataset.countPrefix || '') + formatted + (el.dataset.countSuffix || '');
    };

    const count = (group) => {
      if (group.dataset.counted) return;
      group.dataset.counted = 'true';
      const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      const start = performance.now();
      const duration = 1200;

      group.querySelectorAll('strong[data-count-target]').forEach((el) => {
        const target = Number(el.dataset.countTarget);
        if (reduce) {
          render(el, target);
          return;
        }
        const step = (now) => {
          const progress = Math.min((now - start) / duration, 1);
          const eased = 1 - Math.pow(1 - progress, 3);
          render(el, target * eased);
          if (progress < 1) {
            window.requestAnimationFrame(step);
          }
        };
        window.requestAnimationFrame(step);
      });
    };

    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              count(entry.target);
              observer.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.25 }
      );
      stats.forEach((group) => observer.observe(group));
    } else {
      stats.forEach(count);
    }
  };

  /* 3. Award artwork fallback when remote images fail to load. */
  const initAwardImageFallbacks = () => {
    const fallbackSrc =
      (window.goodnite_our_story_params && window.goodnite_our_story_params.award_placeholder_url) || '';
    if (!fallbackSrc) return;

    document.querySelectorAll('[data-story-award-image]').forEach((image) => {
      const usePlaceholderArtwork = () => {
        if (image.dataset.fallbackApplied) return;
        image.dataset.fallbackApplied = 'true';
        image.classList.add('is-award-placeholder');
        image.src = fallbackSrc;
      };

      if (image.complete && image.naturalWidth === 0) {
        usePlaceholderArtwork();
      } else {
        image.addEventListener('error', usePlaceholderArtwork, { once: true });
      }
    });
  };

  /* 4. Manufacturing YouTube embed player. */
  const initManufacturingVideo = () => {
    const frame = document.getElementById('manufacturing-player');
    const status = document.querySelector('[data-manufacturing-video-status]');
    if (!frame || !status) return;

    const showStatus = (message) => {
      status.textContent = message;
      status.hidden = false;
    };

    if (window.location.protocol === 'file:') {
      frame.hidden = true;
      showStatus('Open this page through a web server to play the embedded video.');
      return;
    }

    try {
      const videoUrl = new URL(frame.src);
      videoUrl.searchParams.set('origin', window.location.origin);
      frame.src = videoUrl.href;
    } catch {
      return;
    }

    const attachPlayer = () => {
      if (!window.YT?.Player) return;
      new window.YT.Player(frame, {
        events: {
          onReady({ target }) {
            target.mute();
            target.playVideo();
          },
          onError({ data }) {
            if (data === 101 || data === 150) {
              showStatus('The video owner has disabled embedded playback.');
            } else if (data === 153) {
              showStatus('YouTube could not verify this page as the source of the video request.');
            } else {
              showStatus('YouTube could not play this video here.');
            }
          },
        },
      });
    };

    if (window.YT?.Player) {
      attachPlayer();
    } else {
      window.onYouTubeIframeAPIReady = attachPlayer;
      const api = document.createElement('script');
      api.src = 'https://www.youtube.com/iframe_api';
      api.async = true;
      document.head.append(api);
    }
  };

  /* 5. Awards horizontal scroll controls (homepage-style bottom-right arrows + dots). */
  const initAwardsCarousel = () => {
    const track = document.getElementById('story-awards-track');
    const controls = document.querySelector('.story-awards__controls');
    if (!track || !controls || !track.firstElementChild) return;

    const cards = [...track.children];
    const previous = controls.querySelector('.story-awards__prev');
    const next = controls.querySelector('.story-awards__next');
    const dots = controls.querySelector('.story-awards__dots');
    const viewport = track.parentElement;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let stops = [];

    const getCardX = (card) =>
      card.getBoundingClientRect().left - track.getBoundingClientRect().left + track.scrollLeft;

    const computeStops = () => {
      const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
      const list = [];
      if (maxScroll <= 12) return list;

      cards.forEach((card) => {
        const x = Math.min(maxScroll, Math.max(0, Math.round(getCardX(card))));
        if (!list.length || x - list[list.length - 1] > 12) list.push(x);
      });

      if (list.length && maxScroll - list[list.length - 1] > 12) {
        list.push(maxScroll);
      } else if (list.length) {
        list[list.length - 1] = maxScroll;
      }
      return list;
    };

    const activeIndex = () => {
      if (!stops.length) return 0;
      const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
      if (maxScroll > 0 && track.scrollLeft >= maxScroll - 4) return stops.length - 1;
      let nearest = 0;
      let min = Infinity;
      stops.forEach((x, i) => {
        const distance = Math.abs(x - track.scrollLeft);
        if (distance < min) {
          min = distance;
          nearest = i;
        }
      });
      return nearest;
    };

    const updateControls = () => {
      const hasPrevious = track.scrollLeft > 2;
      const hasNext = track.scrollLeft < track.scrollWidth - track.clientWidth - 2;
      if (previous) previous.setAttribute('aria-disabled', String(!hasPrevious));
      if (next) next.setAttribute('aria-disabled', String(!hasNext));
      if (viewport) {
        viewport.toggleAttribute('data-more-before', hasPrevious);
        viewport.toggleAttribute('data-more-after', hasNext);
      }
      if (dots) {
        const nearest = activeIndex();
        [...dots.children].forEach((dot, i) => {
          dot.classList.toggle('is-active', i === nearest);
          dot.setAttribute('aria-selected', i === nearest ? 'true' : 'false');
        });
      }
    };

    const buildDots = () => {
      stops = computeStops();
      if (dots) dots.innerHTML = '';
      controls.hidden = stops.length < 2;
      if (!dots) return;

      stops.forEach((x, i) => {
        const dot = document.createElement('button');
        dot.className = 'products-carousel-dot';
        dot.type = 'button';
        dot.setAttribute('role', 'tab');
        dot.setAttribute('aria-label', `Show award ${i + 1}`);
        dot.addEventListener('click', () => {
          track.scrollTo({
            left: x,
            behavior: reducedMotion.matches ? 'instant' : 'smooth',
          });
        });
        dots.appendChild(dot);
      });
      updateControls();
    };

    controls.addEventListener('click', (event) => {
      const button = event.target.closest('[data-award-direction]');
      if (!button || button.getAttribute('aria-disabled') === 'true') return;

      const idx = activeIndex();
      const dir = Number(button.dataset.awardDirection);
      const targetIdx = Math.max(0, Math.min(stops.length - 1, idx + dir));
      const targetLeft = stops[targetIdx] ?? track.scrollLeft;
      track.scrollTo({
        left: targetLeft,
        behavior: reducedMotion.matches ? 'instant' : 'smooth',
      });
    });

    track.addEventListener('scroll', updateControls, { passive: true });
    window.addEventListener('resize', buildDots, { passive: true });
    if ('ResizeObserver' in window) new ResizeObserver(buildDots).observe(track);
    buildDots();
  };

  /* 6. Advance the Our Story timeline as each year crosses the reading area. */
  const initStoryTimeline = () => {
    const track = document.querySelector('.story-journey__track');
    const yearDisplay = document.querySelector('[data-story-year]');
    if (!track || !yearDisplay) return;

    const steps = [...track.querySelectorAll('.story-milestones > li')];
    if (!steps.length) return;

    const markers = steps.map((step) => step.querySelector('.story-milestones__marker'));
    const years = steps.map((step) => step.querySelector('time')?.textContent || '');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let active = -1;
    let frame = 0;

    const render = () => {
      frame = 0;
      if (reducedMotion.matches) {
        if (active >= 0) steps[active].removeAttribute('aria-current');
        active = -1;
        yearDisplay.hidden = true;
        return;
      }

      const anchor = window.innerHeight * 0.55;
      const centers = markers.map((marker) => {
        const bounds = marker.getBoundingClientRect();
        return bounds.top + bounds.height / 2;
      });
      const first = centers[0];
      const length = centers[centers.length - 1] - first;
      const progress = length > 0 ? Math.max(0, Math.min(1, (anchor - first) / length)) : 0;

      let next = 0;
      for (let i = centers.length - 1; i >= 0; i--) {
        if (centers[i] <= anchor) {
          next = i;
          break;
        }
      }

      track.style.setProperty('--journey-length', `${length}px`);
      track.style.setProperty('--journey-progress', String(progress));
      if (next !== active) {
        if (active >= 0) steps[active].removeAttribute('aria-current');
        steps[next].setAttribute('aria-current', 'step');
        yearDisplay.textContent = years[next];
        yearDisplay.hidden = false;
        active = next;
      }
    };

    const schedule = () => {
      if (!frame) frame = window.requestAnimationFrame(render);
    };

    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
    window.addEventListener('pageshow', schedule, { passive: true });
    reducedMotion.addEventListener('change', schedule);
    if ('ResizeObserver' in window) new ResizeObserver(schedule).observe(track);
    document.fonts?.ready.then(schedule);
    schedule();
  };

  const onReady = () => {
    initTechnologyDisclosures();
    initInnerStats();
    initAwardImageFallbacks();
    initManufacturingVideo();
    initAwardsCarousel();
    initStoryTimeline();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', onReady);
  } else {
    onReady();
  }
})();
