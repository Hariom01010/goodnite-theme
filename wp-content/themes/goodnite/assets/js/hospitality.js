/**
 * Goodnite Hospitality Page Script
 * Handles logo disclosure, carousels, stats count-up, mobile disclosures,
 * FAQ accordion, and AJAX enquiry submission.
 *
 * @package Goodnite
 */

(() => {
  'use strict';

  /* 1. Mobile hospitality logo reveal. */
  const initInnerLogoToggle = () => {
    document.querySelectorAll('.inner-logos').forEach((list) => {
      const button = list.parentElement?.querySelector('.inner-logos-more');
      if (!button) return;
      const label = button.querySelector('[data-inner-logos-label]');
      button.addEventListener('click', () => {
        const expanded = list.classList.toggle('is-expanded');
        button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        if (label) {
          label.textContent = expanded ? 'View less' : 'View more';
        }
      });
    });
  };

  /* 2. Hospitality range carousel: keep all mattress cards in one browsable row. */
  const initHospitalityRangeCarousel = () => {
    document.querySelectorAll('.hospitality-range__grid').forEach((grid) => {
      if (grid.dataset.carouselReady) return;
      const cards = [...grid.children];
      const section = grid.closest('.hospitality-range');
      const controls = section?.querySelector('.hospitality-range__controls');
      const dots = controls?.querySelector('.hospitality-range__dots');
      if (!cards.length || !controls || !dots) return;
      grid.dataset.carouselReady = 'true';

      let stops = [];
      const computeStops = () => {
        const maxScroll = Math.max(0, grid.scrollWidth - grid.clientWidth);
        const list = [];
        if (maxScroll <= 12) return list;
        cards.forEach((card) => {
          const x = Math.min(maxScroll, Math.max(0, Math.round(card.offsetLeft)));
          if (!list.length || x - list[list.length - 1] > 12) list.push(x);
        });
        if (list.length) list[list.length - 1] = maxScroll;
        return list;
      };

      const activeIndex = () => {
        if (!stops.length) return 0;
        const maxScroll = Math.max(0, grid.scrollWidth - grid.clientWidth);
        if (maxScroll > 0 && grid.scrollLeft >= maxScroll - 4) return stops.length - 1;
        let nearest = 0;
        let min = Infinity;
        stops.forEach((x, i) => {
          const distance = Math.abs(x - grid.scrollLeft);
          if (distance < min) {
            min = distance;
            nearest = i;
          }
        });
        return nearest;
      };

      const active = () => {
        const nearest = activeIndex();
        [...dots.children].forEach((dot, i) => {
          dot.classList.toggle('is-active', i === nearest);
          dot.setAttribute('aria-selected', i === nearest ? 'true' : 'false');
        });
      };

      const buildDots = () => {
        stops = computeStops();
        dots.innerHTML = '';
        controls.hidden = stops.length < 2;
        stops.forEach((x, i) => {
          const dot = document.createElement('button');
          dot.className = 'products-carousel-dot' + (i === 0 ? ' is-active' : '');
          dot.type = 'button';
          dot.setAttribute('role', 'tab');
          dot.setAttribute('aria-label', 'Show hospitality mattress ' + (i + 1));
          dot.setAttribute('aria-selected', i === 0 ? 'true' : 'false');
          dot.addEventListener('click', () => {
            grid.scrollTo({ left: x, behavior: 'smooth' });
          });
          dots.appendChild(dot);
        });
        active();
      };

      const move = (direction) => {
        if (!stops.length) return;
        const current = activeIndex();
        const next = Math.max(0, Math.min(stops.length - 1, current + direction));
        grid.scrollTo({ left: stops[next], behavior: 'smooth' });
      };

      controls.querySelector('.hospitality-range__prev')?.addEventListener('click', () => move(-1));
      controls.querySelector('.hospitality-range__next')?.addEventListener('click', () => move(1));
      grid.addEventListener(
        'wheel',
        (event) => {
          if (Math.abs(event.deltaX) <= Math.abs(event.deltaY) || !event.deltaX) return;
          event.preventDefault();
          grid.scrollLeft += event.deltaX;
        },
        { passive: false }
      );
      grid.addEventListener('scroll', active, { passive: true });
      window.addEventListener('resize', buildDots, { passive: true });
      buildDots();
    });
  };

  /* 3. Collection carousel dots for property solutions and room essentials. */
  const initCollectionIndicators = () => {
    document.querySelectorAll('.collections-section .collection-grid').forEach((grid) => {
      const indicator = grid.parentElement?.querySelector('.collection-carousel-dots');
      const cards = [...grid.children];
      if (!indicator || cards.length < 2) return;

      let colStops = [];
      const getColStops = () => {
        const maxScroll = Math.max(0, grid.scrollWidth - grid.clientWidth);
        const list = [];
        if (maxScroll <= 12) return list;
        cards.forEach((card) => {
          const x = Math.min(maxScroll, Math.max(0, Math.round(card.offsetLeft)));
          if (!list.length || x - list[list.length - 1] > 12) list.push(x);
        });
        if (list.length) list[list.length - 1] = maxScroll;
        return list;
      };

      const update = () => {
        const maxScroll = Math.max(0, grid.scrollWidth - grid.clientWidth);
        let nearest = 0;
        let min = Infinity;
        if (maxScroll > 0 && grid.scrollLeft >= maxScroll - 4) {
          nearest = Math.max(0, colStops.length - 1);
        } else {
          colStops.forEach((x, i) => {
            const distance = Math.abs(x - grid.scrollLeft);
            if (distance < min) {
              min = distance;
              nearest = i;
            }
          });
        }
        [...indicator.children].forEach((dot, i) => {
          dot.classList.toggle('is-active', i === nearest);
          dot.setAttribute('aria-selected', i === nearest ? 'true' : 'false');
        });
      };

      const buildCol = () => {
        colStops = getColStops();
        indicator.innerHTML = '';
        indicator.hidden = colStops.length < 2;
        colStops.forEach((x, i) => {
          const dot = document.createElement('button');
          dot.className = 'products-carousel-dot' + (i === 0 ? ' is-active' : '');
          dot.type = 'button';
          dot.setAttribute('role', 'tab');
          dot.setAttribute('aria-label', 'Show collection ' + (i + 1));
          dot.setAttribute('aria-selected', i === 0 ? 'true' : 'false');
          dot.addEventListener('click', () => {
            grid.scrollTo({ left: x, behavior: 'smooth' });
          });
          indicator.appendChild(dot);
        });
        update();
      };

      grid.addEventListener('scroll', update, { passive: true });
      window.addEventListener('resize', buildCol, { passive: true });
      buildCol();
    });
  };

  /* 4. Inner stats count up when each stats section enters the viewport. */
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

  /* 5. Highlight dark-section steps as the user scrolls through them. */
  const initInnerStepProgress = () => {
    document.querySelectorAll('.section--dark .inner-steps').forEach((list) => {
      const section = list.closest('.section--dark');
      const items = [...list.querySelectorAll(':scope > li')];
      let ticking = false;
      if (!section || !items.length) return;

      const update = () => {
        ticking = false;
        const rect = section.getBoundingClientRect();
        const listRect = list.getBoundingClientRect();
        const startTop = window.innerHeight * 0.72;
        const span = Math.max(window.innerHeight * 0.42, listRect.height * 0.85);
        let index = -1;
        if (listRect.top <= startTop && rect.bottom > window.innerHeight * 0.12) {
          const progress = Math.max(
            0,
            Math.min(0.999, (startTop - listRect.top) / span)
          );
          index = Math.max(0, Math.min(items.length - 1, Math.floor(progress * items.length)));
        }
        items.forEach((item, i) => item.classList.toggle('is-active', i === index));
      };

      const requestUpdate = () => {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(update);
      };

      window.addEventListener('scroll', requestUpdate, { passive: true });
      window.addEventListener('resize', requestUpdate, { passive: true });
      update();
    });
  };

  /* 6. Mobile Patented Technology disclosures. */
  const initPatentDisclosures = () => {
    document.querySelectorAll('[data-section="patents"]').forEach((section) => {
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
          button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
          item.classList.toggle('is-open', !expanded);
        });
      });
    });
  };

  /* 7. Keep the mobile FAQ as a single-open accordion. */
  const initMobileFaqAccordion = () => {
    const section = document.querySelector('.section--white[data-section="faq"]');
    if (!section) return;
    section.querySelectorAll('details').forEach((detail) => {
      detail.addEventListener('toggle', () => {
        if (!detail.open || !window.matchMedia('(max-width: 767px)').matches) return;
        section.querySelectorAll('details[open]').forEach((other) => {
          if (other !== detail) other.open = false;
        });
      });
    });
  };

  /* 8. Hospitality project enquiry form with AJAX submission. */
  const initEnquiryForm = () => {
    const form = document.querySelector('[data-enquiry-form]');
    if (!form) return;

    const error = form.querySelector('[data-enquiry-error]');
    const success = form.querySelector('[data-enquiry-success]');
    const submitBtn = form.querySelector('.inner-form__submit');
    const fields = () =>
      [...form.querySelectorAll('input, select, textarea')].filter(
        (field) =>
          field.name &&
          field.name !== 'goodnite_hp' &&
          field.name !== 'action' &&
          field.name !== 'goodnite_hospitality_nonce' &&
          field.type !== 'hidden'
      );

    const NAME = /^[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ .'-]{1,79}$/;
    const MOBILE = /^[6-9]\d{9}$/;
    const phoneDigits = (value) => {
      const digits = value.replace(/\D/g, '');
      return digits.startsWith('91') && digits.length === 12 ? digits.slice(2) : digits;
    };

    const isValid = (field) => {
      if (field.type === 'checkbox') return !field.required || field.checked;
      const value = field.value.trim();
      if (!value) return !field.required;
      if (field.name === 'name') return NAME.test(value);
      if (field.type === 'tel') return MOBILE.test(phoneDigits(value));
      if (field.name === 'company' || field.name === 'city') return value.length >= 2;
      return true;
    };

    const mark = (field) => field.setAttribute('aria-invalid', String(!isValid(field)));

    fields().forEach((field) => {
      field.addEventListener('blur', () => {
        if (field.required || field.value) mark(field);
      });
      field.addEventListener('input', () => {
        if (field.name === 'name') field.value = field.value.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ .'-]/g, '');
        if (field.type === 'tel') field.value = field.value.replace(/\D/g, '').slice(0, 10);
        if (field.getAttribute('aria-invalid') === 'true') mark(field);
      });
      field.addEventListener('change', () => {
        if (field.required || field.value) mark(field);
      });
    });

    const interest = form.querySelector('[name="interest"]');
    document.querySelectorAll('a[href="#enquiry"]:not([data-enquiry-sticky])').forEach((link) => {
      link.addEventListener('click', () => {
        if (interest) {
          interest.value = link.dataset.enquiryProduct || '';
        }
      });
    });

    const sticky = document.querySelector('[data-enquiry-sticky]');
    if (sticky && 'IntersectionObserver' in window) {
      const onScreen = new Set();
      const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => onScreen[entry.isIntersecting ? 'add' : 'delete'](entry.target));
        sticky.classList.toggle('is-visible', onScreen.size === 0);
      });
      ['.hero', '#enquiry', 'footer'].forEach((selector) => {
        const target = document.querySelector(selector);
        if (target) observer.observe(target);
      });
    }

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (success) success.hidden = true;

      const currentFields = fields();
      const invalid = currentFields.filter((field) => !isValid(field));
      currentFields.forEach(mark);

      if (invalid.length) {
        if (error) {
          error.textContent = 'Please check the highlighted fields and try again.';
          error.hidden = false;
        }
        invalid[0].focus();
        return;
      }

      if (error) error.hidden = true;

      const originalBtnHTML = submitBtn ? submitBtn.innerHTML : '';
      if (submitBtn) submitBtn.disabled = true;

      const formData = new FormData(form);
      formData.set('action', 'goodnite_submit_hospitality');

      const ajaxUrl =
        (window.goodnite_hospitality_params && window.goodnite_hospitality_params.ajax_url) ||
        '/wp-admin/admin-ajax.php';
      const nonce =
        (window.goodnite_hospitality_params && window.goodnite_hospitality_params.nonce) ||
        (form.elements['goodnite_hospitality_nonce'] ? form.elements['goodnite_hospitality_nonce'].value : '');

      if (nonce) {
        formData.set('nonce', nonce);
      }

      try {
        const response = await fetch(ajaxUrl, {
          method: 'POST',
          body: formData,
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const result = await response.json();

        if (result && result.success) {
          if (success) {
            if (result.data && result.data.message) {
              success.textContent = result.data.message;
            }
            success.hidden = false;
          }
          if (error) error.hidden = true;
          form.reset();
          if (interest) interest.value = '';
          currentFields.forEach((field) => field.removeAttribute('aria-invalid'));
        } else {
          if (error) {
            error.textContent =
              (result && result.data && result.data.message) ||
              'Please check the highlighted fields and try again.';
            error.hidden = false;
          }
          if (success) success.hidden = true;
        }
      } catch {
        if (error) {
          error.textContent = 'A network error occurred. Please try again later.';
          error.hidden = false;
        }
        if (success) success.hidden = true;
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          if (originalBtnHTML) submitBtn.innerHTML = originalBtnHTML;
        }
      }
    });
  };

  const onReady = () => {
    initInnerLogoToggle();
    initHospitalityRangeCarousel();
    initCollectionIndicators();
    initInnerStats();
    initInnerStepProgress();
    initPatentDisclosures();
    initMobileFaqAccordion();
    initEnquiryForm();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', onReady);
  } else {
    onReady();
  }
})();
