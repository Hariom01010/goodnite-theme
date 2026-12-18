(() => {
  'use strict';
  const root = document.querySelector('[data-pdp]');
  const dataElement = document.getElementById('gn-pdp-data');
  if (!root || !dataElement) return;
  const data = JSON.parse(dataElement.textContent);
  const variants = data.variants || {};
  const optionSets = data.optionSets || {};
  const defaultOpts = data.defaultOptions || {};
  const variationPrices = data.variationPrices || {};
  const hasVariationMatrix = Object.keys(variationPrices).length > 0;
  const state = {
    variant: data.defaultVariant,
    height: defaultOpts.height || '',
    pillow: defaultOpts.pillow || 'without',
    firmness: defaultOpts.firmness || '',
    colour: defaultOpts.colour || '',
    unit: 'in',
    custom: null,
    image: 0
  };
  const money = (value, decimals = 0) => new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', minimumFractionDigits: decimals, maximumFractionDigits: decimals }).format(value);
  const toCm = (inches) => Math.round(Number(inches) * 2.54);
  const variantLabel = (variant) => {
    const heightMatch = String(state.height || '').match(/^(\d+(?:\.\d+)?)\s*in(?:\s*\((\d+(?:\.\d+)?)\s*cm\))?/i);
    let base;
    if (state.unit === 'cm') {
      const lCm = toCm(variant.length_in);
      const wCm = toCm(variant.width_in);
      const hCm = heightMatch ? (heightMatch[2] || toCm(heightMatch[1])) : '';
      base = hCm
        ? `${variant.category} — ${lCm} × ${wCm} × ${hCm} cm`
        : `${variant.category} — ${lCm} × ${wCm} cm`;
    } else {
      base = heightMatch
        ? `${variant.category} — ${variant.length_in} × ${variant.width_in} × ${heightMatch[1]} in`
        : `${variant.category} — ${variant.length_in} × ${variant.width_in} in${state.height ? ` × ${state.height}` : ''}`;
    }
    const parts = [base];
    if (state.firmness) parts.push(state.firmness);
    if ((optionSets.colours || []).length > 1 && state.colour) parts.push(state.colour);
    if ((optionSets.pillow_tops || []).length > 1 && state.pillow === 'with') parts.push('With Pillow Top');
    return parts.join(' · ');
  };
  const $ = (selector) => root.querySelector(selector);
  const priceBox = $('.gn-pdp-price');
  if (priceBox && !priceBox.querySelector('small')) {
    const taxNote = document.createElement('small');
    taxNote.textContent = 'Inclusive all taxes';
    priceBox.appendChild(taxNote);
  }

  // Keep PDP accordions mutually exclusive and animate both opening and closing.
  const accordionDetails = Array.from(root.querySelectorAll('.gn-pdp-panel__accordion, .gn-pdp-faq__item'));
  const animateAccordion = (detail, opening) => {
    const content = Array.from(detail.children).find((child) => child.tagName !== 'SUMMARY');
    if (!content) { detail.open = opening; return; }
    if (opening) {
      detail.open = true;
      content.style.overflow = 'hidden';
      content.style.height = '0px';
      const animation = content.animate(
        [{ height: '0px', opacity: 0 }, { height: `${content.scrollHeight}px`, opacity: 1 }],
        { duration: 260, easing: 'cubic-bezier(.2,.7,.2,1)' }
      );
      animation.onfinish = () => { content.style.height = ''; content.style.overflow = ''; };
      return;
    }
    const height = content.offsetHeight;
    content.style.overflow = 'hidden';
    const animation = content.animate(
      [{ height: `${height}px`, opacity: 1 }, { height: '0px', opacity: 0 }],
      { duration: 220, easing: 'cubic-bezier(.4,0,.2,1)' }
    );
    animation.onfinish = () => { detail.open = false; content.style.height = ''; content.style.overflow = ''; };
  };
  accordionDetails.forEach((detail) => detail.querySelector('summary')?.addEventListener('click', (event) => {
    event.preventDefault();
    if (detail.open) { animateAccordion(detail, false); return; }
    accordionDetails.forEach((other) => { if (other !== detail && other.open) animateAccordion(other, false); });
    animateAccordion(detail, true);
  }));

  function currentVariant() { return variants[state.variant] || null; }
  function matrixKey(variantId, height, pillow, firmness, colour) {
    return `${variantId}|${height || ''}|${pillow || 'without'}|${firmness || ''}|${colour || ''}`;
  }
  function lookupPrice() {
    if (hasVariationMatrix) {
      const k = matrixKey(state.variant, state.height, state.pillow, state.firmness, state.colour);
      if (Number.isFinite(variationPrices[k])) return variationPrices[k];
    }
    const variant = currentVariant();
    const priceKey = `${state.variant}:${state.pillow}`;
    return data.pricesApproved ? data.approvedPrices?.[priceKey] : variant && variant[state.pillow === 'with' ? 'reference_with_pt_inr' : 'reference_without_pt_inr'];
  }
  function refreshPrice() {
    const variant = currentVariant();
    const amount = lookupPrice();
    const displayedAmount = state.custom?.amount ?? amount;
    const text = Number.isFinite(displayedAmount) && displayedAmount > 0 ? money(displayedAmount, state.custom ? 2 : 0) : 'Price unavailable';
    $('[data-price]').textContent = text;
    if (state.custom) $('[data-size-value]').textContent = `${state.custom.length} × ${state.custom.width} in · Custom`;
    else if (variant) $('[data-size-value]').textContent = variantLabel(variant);
    updateWhatsapp();
  }

  const trigger = $('[data-size-trigger]');
  const sizeDialog = $('[data-size-dialog]');
  const categoryButtons = Array.from(root.querySelectorAll('[data-size-category]'));
  const dimensionButtons = Array.from(root.querySelectorAll('[data-size-dimension]'));
  const heightButtons = Array.from(root.querySelectorAll('[data-size-height]'));
  const pillowButtons = Array.from(root.querySelectorAll('[data-size-pillow-option]'));
  const firmnessButtons = Array.from(root.querySelectorAll('[data-size-firmness-option]'));
  const colourButtons = Array.from(root.querySelectorAll('[data-size-colour-option]'));
  const unitButtons = Array.from(root.querySelectorAll('[data-size-unit]'));
  let draftVariant = state.variant;
  let draftHeight = state.height;
  let draftPillow = state.pillow;
  let draftFirmness = state.firmness;
  let draftColour = state.colour;
  let draftUnit = state.unit;

  function reconcileDraftCombination() {
    if (!hasVariationMatrix) return;
    if (Number.isFinite(variationPrices[matrixKey(draftVariant, draftHeight, draftPillow, draftFirmness, draftColour)])) return;
    // Snap dependent options to the first valid match for the newly picked size/height.
    const prefix = `${draftVariant}|${draftHeight}|`;
    const matchKey = Object.keys(variationPrices).find((k) => k.startsWith(prefix))
      || Object.keys(variationPrices).find((k) => k.startsWith(`${draftVariant}|`));
    if (matchKey) {
      const parts = matchKey.split('|');
      draftHeight = parts[1] || '';
      draftPillow = parts[2] || 'without';
      draftFirmness = parts[3] || '';
      draftColour = parts[4] || '';
    }
  }

  function hasAnyMatchFor(test) {
    if (!hasVariationMatrix) return true;
    return Object.keys(variationPrices).some((k) => {
      const [v, h, p, f, c] = k.split('|');
      if (test.variant !== undefined && v !== test.variant) return false;
      if (test.height !== undefined && h !== test.height) return false;
      if (test.pillow !== undefined && p !== test.pillow) return false;
      if (test.firmness !== undefined && f !== test.firmness) return false;
      if (test.colour !== undefined && c !== test.colour) return false;
      return true;
    });
  }

  function renderSizeDialog() {
    const variant = variants[draftVariant];
    const category = variant?.category || categoryButtons[0]?.dataset.sizeCategory;
    categoryButtons.forEach((button) => button.classList.toggle('is-selected', button.dataset.sizeCategory === category));
    unitButtons.forEach((button) => {
      button.setAttribute('aria-pressed', String(button.dataset.sizeUnit === draftUnit));
    });
    dimensionButtons.forEach((button) => {
      const visible = button.dataset.sizeDimensionCategory === category;
      button.hidden = !visible;
      button.classList.toggle('is-selected', button.dataset.sizeDimension === draftVariant);
      const lenIn = button.dataset.lenIn;
      const widIn = button.dataset.widIn;
      if (lenIn && widIn) {
        button.textContent = draftUnit === 'cm'
          ? `${toCm(lenIn)} × ${toCm(widIn)} cm`
          : `${lenIn} × ${widIn} in`;
      }
    });
    heightButtons.forEach((button) => {
      const h = button.dataset.sizeHeight;
      button.disabled = hasVariationMatrix && !hasAnyMatchFor({ variant: draftVariant, height: h });
      button.classList.toggle('is-selected', h === draftHeight);
      const hm = String(h || '').match(/^(\d+(?:\.\d+)?)\s*in(?:\s*\((\d+(?:\.\d+)?)\s*cm\))?/i);
      if (hm) {
        button.textContent = draftUnit === 'cm' ? `${hm[2] || toCm(hm[1])} cm` : `${hm[1]} in`;
      }
    });
    pillowButtons.forEach((button) => {
      const p = button.dataset.sizePillowOption;
      button.disabled = hasVariationMatrix && !hasAnyMatchFor({ variant: draftVariant, height: draftHeight, pillow: p });
      button.classList.toggle('is-selected', p === draftPillow);
    });
    firmnessButtons.forEach((button) => {
      const f = button.dataset.sizeFirmnessOption;
      button.disabled = hasVariationMatrix && !hasAnyMatchFor({ variant: draftVariant, height: draftHeight, firmness: f });
      button.classList.toggle('is-selected', f === draftFirmness);
    });
    colourButtons.forEach((button) => {
      const c = button.dataset.sizeColourOption;
      button.disabled = hasVariationMatrix && !hasAnyMatchFor({ variant: draftVariant, height: draftHeight, colour: c });
      button.classList.toggle('is-selected', c === draftColour);
    });
  }
  function openSizeDialog() {
    draftVariant = state.variant;
    draftHeight = state.height;
    draftPillow = state.pillow;
    draftFirmness = state.firmness;
    draftColour = state.colour;
    draftUnit = state.unit;
    renderSizeDialog();
    sizeDialog.showModal();
  }
  function selectVariant(id, restoreFocus = false) {
    if (!variants[id]) return;
    state.variant = id;
    state.custom = null;
    $('[data-open-custom]')?.classList.remove('is-active');
    refreshPrice();
    if (restoreFocus) trigger.focus();
  }
  trigger.addEventListener('click', openSizeDialog);
  unitButtons.forEach((button) => button.addEventListener('click', () => {
    draftUnit = button.dataset.sizeUnit === 'cm' ? 'cm' : 'in';
    renderSizeDialog();
  }));
  categoryButtons.forEach((button) => button.addEventListener('click', () => {
    const matching = Object.values(variants).find((variant) => variant.category === button.dataset.sizeCategory);
    if (matching) draftVariant = matching.id;
    reconcileDraftCombination();
    renderSizeDialog();
  }));
  dimensionButtons.forEach((button) => button.addEventListener('click', () => {
    draftVariant = button.dataset.sizeDimension;
    reconcileDraftCombination();
    renderSizeDialog();
  }));
  heightButtons.forEach((button) => button.addEventListener('click', () => {
    if (button.disabled) return;
    draftHeight = button.dataset.sizeHeight;
    reconcileDraftCombination();
    renderSizeDialog();
  }));
  pillowButtons.forEach((button) => button.addEventListener('click', () => {
    if (button.disabled) return;
    draftPillow = button.dataset.sizePillowOption;
    renderSizeDialog();
  }));
  firmnessButtons.forEach((button) => button.addEventListener('click', () => {
    if (button.disabled) return;
    draftFirmness = button.dataset.sizeFirmnessOption;
    reconcileDraftCombination();
    renderSizeDialog();
  }));
  colourButtons.forEach((button) => button.addEventListener('click', () => {
    if (button.disabled) return;
    draftColour = button.dataset.sizeColourOption;
    renderSizeDialog();
  }));
  $('[data-size-confirm]').addEventListener('click', () => {
    state.height = draftHeight;
    state.pillow = draftPillow;
    state.firmness = draftFirmness;
    state.colour = draftColour;
    state.unit = draftUnit;
    selectVariant(draftVariant, true);
    sizeDialog.close();
  });
  root.querySelectorAll('input[name="pillow_top"]').forEach((input) => input.addEventListener('change', () => { if (input.checked) { state.pillow = input.value; refreshPrice(); } }));

  const dialogs = root.querySelectorAll('dialog');
  let dialogOpener = null;
  function openDialog(dialog, opener) {
    if (!dialog) return;
    dialogOpener = opener;
    dialog.showModal();
  }
  dialogs.forEach((dialog) => {
    dialog.querySelectorAll('[data-close-dialog]').forEach((button) => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => { if (dialogOpener && dialogOpener.isConnected) dialogOpener.focus(); dialogOpener = null; updateSticky(); });
  });
  $('[data-open-chart]')?.addEventListener('click', (event) => openDialog($('[data-chart-dialog]'), event.currentTarget));
  $('[data-open-custom]')?.addEventListener('click', (event) => openDialog($('[data-custom-dialog]'), event.currentTarget));
  $('[data-open-pillow]')?.addEventListener('click', (event) => openDialog($('[data-pillow-dialog]'), event.currentTarget));
  root.querySelectorAll('[data-open-store-locator]').forEach((button) => button.addEventListener('click', (event) => {
    const dialog = $('[data-store-locator-dialog]');
    const searchState = dialog?.querySelector('[data-store-search-state]');
    const results = dialog?.querySelector('[data-store-results]');
    const form = dialog?.querySelector('[data-store-form]');
    const input = form?.querySelector('input[name="q"]');
    if (!dialog || !searchState || !results) return;
    results.hidden = true;
    searchState.hidden = false;
    form?.reset();
    input?.removeAttribute('aria-invalid');
    dialog?.querySelector('[role="alert"]')?.setAttribute('hidden', '');
    openDialog(dialog, event.currentTarget);
  }));
  $('[data-open-help]')?.addEventListener('click', (event) => {
    const dialog = $('[data-help-dialog]');
    const form = dialog?.querySelector('[data-help-form]');
    form?.reset();
    dialog?.querySelector('[data-help-error]')?.setAttribute('hidden', '');
    dialog?.querySelector('[data-help-success]')?.setAttribute('hidden', '');
    dialog?.querySelectorAll('[data-help-form] input').forEach((input) => input.removeAttribute('aria-invalid'));
    dialog?.querySelector('[data-help-form] button[type="submit"]')?.removeAttribute('disabled');
    openDialog(dialog, event.currentTarget);
  });
  const helpForm = $('[data-help-form]');
  const helpName = helpForm?.elements.name;
  const helpMobile = helpForm?.elements.mobile;
  helpMobile?.addEventListener('input', () => {
    helpMobile.value = helpMobile.value.replace(/\D/g, '').slice(0, 10);
    helpMobile.removeAttribute('aria-invalid');
    helpForm.querySelector('[data-help-error]').hidden = true;
  });
  helpName?.addEventListener('input', () => {
    helpName.removeAttribute('aria-invalid');
    helpForm.querySelector('[data-help-error]').hidden = true;
  });
  helpForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    const name = helpForm.elements.name.value.trim();
    const mobile = helpForm.elements.mobile.value.replace(/\D/g, '').slice(0, 10);
    helpForm.elements.mobile.value = mobile;
    const validName = name.length > 1;
    const validMobile = /^\d{10}$/.test(mobile);
    const valid = validName && validMobile;
    helpName.toggleAttribute('aria-invalid', !validName);
    helpMobile.toggleAttribute('aria-invalid', !validMobile);
    helpForm.querySelector('[data-help-error]').hidden = valid;
    if (!valid) return;
    helpForm.querySelector('[data-help-success]').hidden = false;
    helpForm.querySelector('button[type="submit"]').disabled = true;
  });
  root.querySelectorAll('[data-chart-size]').forEach((button) => button.addEventListener('click', () => {
    if (button.dataset.chartHeight !== undefined) state.height = button.dataset.chartHeight;
    if (button.dataset.chartPillow) state.pillow = button.dataset.chartPillow;
    if (button.dataset.chartFirmness !== undefined) state.firmness = button.dataset.chartFirmness;
    selectVariant(button.dataset.chartSize);
    refreshPrice();
    $('[data-chart-dialog]').close();
  }));

  const gallery = $('[data-gallery]');
  const galleryImage = $('[data-gallery-image]');
  const zoomImage = $('[data-zoom-image]');
  const thumbs = Array.from(root.querySelectorAll('[data-gallery-thumb]'));
  const indicatorDots = Array.from(root.querySelectorAll('[data-gallery-indicator-dot]'));

  function resolveImageUrl(imgObj, index) {
    const rawSrc = typeof imgObj === 'string' ? imgObj : (imgObj?.src || '');
    if (rawSrc) {
      if (rawSrc.startsWith('http://') || rawSrc.startsWith('https://') || rawSrc.startsWith('//') || rawSrc.startsWith('/')) {
        return rawSrc;
      }
      const clean = rawSrc.replace(/^assets\//, '');
      const themeBase = (window.goodniteData && window.goodniteData.themeUrl) ? window.goodniteData.themeUrl : '/wp-content/themes/goodnite';
      return `${themeBase}/assets/${clean}`;
    }
    const thumbImg = thumbs[index]?.querySelector('img');
    if (thumbImg && thumbImg.src) {
      return thumbImg.src;
    }
    return '';
  }

  function showImage(index) {
    if (!data.gallery || !data.gallery.length) return;
    const total = data.gallery.length;
    state.image = ((index % total) + total) % total;
    const image = data.gallery[state.image];
    const resolvedUrl = resolveImageUrl(image, state.image);

    if (galleryImage && resolvedUrl) {
      galleryImage.src = resolvedUrl;
      galleryImage.alt = (image && image.alt) || '';
    }
    if (zoomImage && resolvedUrl) {
      zoomImage.src = resolvedUrl;
      zoomImage.alt = (image && image.alt) || '';
    }
    thumbs.forEach((thumb, i) => {
      const isActive = i === state.image;
      thumb.classList.toggle('is-active', isActive);
      thumb.setAttribute('aria-pressed', String(isActive));
      if (isActive) {
        thumb.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
      }
    });
    indicatorDots.forEach((dot, i) => {
      const isActive = i === state.image;
      dot.classList.toggle('is-active', isActive);
      dot.setAttribute('aria-selected', String(isActive));
    });
  }
  thumbs.forEach((thumb) => thumb.addEventListener('click', () => showImage(Number(thumb.dataset.galleryThumb))));
  indicatorDots.forEach((dot) => dot.addEventListener('click', () => showImage(Number(dot.dataset.galleryIndicatorDot))));
  gallery.querySelector('[data-gallery-prev]')?.addEventListener('click', () => showImage(state.image - 1));
  gallery.querySelector('[data-gallery-next]')?.addEventListener('click', () => showImage(state.image + 1));
  $('[data-gallery-zoom]')?.addEventListener('click', (event) => openDialog($('[data-zoom-dialog]'), event.currentTarget));
  gallery.addEventListener('keydown', (event) => { if (event.key === 'ArrowLeft') showImage(state.image - 1); if (event.key === 'ArrowRight') showImage(state.image + 1); });
  let touchStart = null;
  gallery.addEventListener('touchstart', (event) => { touchStart = event.changedTouches[0]?.clientX ?? null; }, { passive: true });
  gallery.addEventListener('touchend', (event) => { if (touchStart === null) return; const delta = (event.changedTouches[0]?.clientX ?? touchStart) - touchStart; if (Math.abs(delta) > 35) showImage(state.image + (delta < 0 ? 1 : -1)); touchStart = null; }, { passive: true });

  function standardMessage() {
    const variant = currentVariant();
    const extras = [
      state.height,
      state.firmness,
      (optionSets.colours || []).length > 1 ? state.colour : '',
      state.pillow === 'with' ? 'with Pillow Top' : 'without Pillow Top'
    ].filter(Boolean).join(', ');
    return `Hello Goodnite, I'm interested in the ${data.name} mattress. My preferred size is ${variant ? `${variant.length_in} × ${variant.width_in} inches` : 'not yet selected'} (${extras}). Could you help me with the details?`;
  }
  function updateWhatsapp() {
    const link = $('[data-whatsapp]');
    if (link && data.whatsapp) link.href = `https://wa.me/${data.whatsapp}?text=${encodeURIComponent(standardMessage())}`;
  }

  const customForm = $('[data-custom-form]');
  const customDialog = $('[data-custom-dialog]');
  const customError = $('[data-custom-error]');
  const customLength = customForm.querySelector('input[name="length"]');
  const customWidth = customForm.querySelector('input[name="width"]');
  const customPrice = $('[data-custom-price]');
  const customSummary = $('[data-custom-summary]');
  const customSubmit = $('[data-custom-submit]');
  const customRates = data.custom || { rate_without_pt: 12.55, rate_with_pt: 13.26, preview_max_dimension_in: 240 };
  function customValues(showError = false) {
    const length = Number(customLength.value);
    const width = Number(customWidth.value);
    const selectedPillow = customForm.querySelector('input[name="custom_pillow"]:checked')?.value || 'without';
    const max = Number(customRates.preview_max_dimension_in) || 240;
    const rate = selectedPillow === 'with' ? Number(customRates.rate_with_pt) : Number(customRates.rate_without_pt);
    const valid = customLength.value.trim() !== '' && customWidth.value.trim() !== '' &&
      Number.isFinite(length) && Number.isFinite(width) && length > 0 && width > 0 && length <= max && width <= max;
    customError.hidden = true;
    const warning = (!customLength.value.trim() || !customWidth.value.trim())
      ? 'Enter dimensions to calculate'
      : `Enter positive dimensions no larger than ${max} inches for this preview.`;
    if (customSubmit) customSubmit.disabled = !valid;
    customPrice.classList.toggle('is-warning', !valid);
    customPrice.textContent = valid ? money(length * width * rate, 2) : warning;
    customSummary.textContent = valid ? `${length} × ${width} in · ${selectedPillow === 'with' ? 'With' : 'Without'} Pillow Top` : '';
    return valid ? { length, width, pillow: selectedPillow, amount: length * width * rate } : null;
  }
  ['input', 'change', 'keyup', 'blur'].forEach((eventName) => customForm.addEventListener(eventName, () => customValues()));
  customValues();
  // Keep the estimate in sync even when a browser autofill or number-stepper changes
  // the field value without emitting a normal input event.
  window.setInterval(() => { if (customDialog?.open) customValues(); }, 150);
  customForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const value = customValues(true);
    if (!value) return;
    state.custom = value;
    $('[data-open-custom]')?.classList.add('is-active');
    refreshPrice();
    customDialog.close();
  });

  function initHorizontalCarousel(grid, controls, label) {
    if (!grid || !controls) return;
    const cards = Array.from(grid.children);
    if (!cards.length) {
      controls.hidden = true;
      return;
    }
    controls.innerHTML = `<button class="products-carousel-arrow products-carousel-prev" type="button" aria-label="Previous ${label}"><svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></button><div class="products-carousel-dots" role="tablist" aria-label="Choose ${label}"></div><button class="products-carousel-arrow products-carousel-next" type="button" aria-label="Next ${label}"><svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg></button>`;
    const dots = controls.querySelector('.products-carousel-dots');
    let stops = [];
    const getCardX = (card) => card.getBoundingClientRect().left - grid.getBoundingClientRect().left + grid.scrollLeft;
    const computeStops = () => {
      const maxScroll = Math.max(0, grid.scrollWidth - grid.clientWidth);
      const list = [];
      if (maxScroll <= 12) return list;
      cards.forEach((card) => {
        const x = Math.min(maxScroll, Math.max(0, Math.round(getCardX(card))));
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
      let distance = Infinity;
      stops.forEach((x, index) => {
        const nextDistance = Math.abs(x - grid.scrollLeft);
        if (nextDistance < distance) { distance = nextDistance; nearest = index; }
      });
      return nearest;
    };
    const updateDots = () => {
      const nearest = activeIndex();
      Array.from(dots.children).forEach((dot, index) => dot.classList.toggle('is-active', index === nearest));
    };
    const buildDots = () => {
      stops = computeStops();
      dots.innerHTML = '';
      controls.hidden = stops.length < 2;
      stops.forEach((x, index) => {
        const dot = document.createElement('button');
        dot.className = `products-carousel-dot${index === 0 ? ' is-active' : ''}`;
        dot.type = 'button';
        dot.setAttribute('aria-label', `Show ${label} ${index + 1}`);
        dot.addEventListener('click', () => grid.scrollTo({ left: x, behavior: 'smooth' }));
        dots.appendChild(dot);
      });
      updateDots();
    };
    const move = (direction) => {
      if (!stops.length) return;
      const current = activeIndex();
      const next = Math.max(0, Math.min(stops.length - 1, current + direction));
      grid.scrollTo({ left: stops[next], behavior: 'smooth' });
    };
    controls.querySelector('.products-carousel-prev').addEventListener('click', () => move(-1));
    controls.querySelector('.products-carousel-next').addEventListener('click', () => move(1));
    grid.addEventListener('scroll', updateDots, { passive: true });
    window.addEventListener('resize', buildDots, { passive: true });
    buildDots();
  }

  initHorizontalCarousel($('.gn-pdp-tech__grid'), $('[data-tech-carousel-controls]'), 'technology');
  initHorizontalCarousel($('.gn-home-products__grid'), $('[data-products-carousel-controls]'), 'product');

  const sticky = $('[data-sticky-bar]');
  let purchaseVisible = true;
  let footerVisible = false;
  function updateSticky() {
    sticky.hidden = window.innerWidth > 767 || purchaseVisible || footerVisible || !!root.querySelector('dialog[open]');
  }
  const purchaseObserver = new IntersectionObserver(([entry]) => { purchaseVisible = entry.isIntersecting; updateSticky(); });
  purchaseObserver.observe($('[data-purchase-area]'));
  const footer = document.querySelector('.site-footer');
  if (footer) new IntersectionObserver(([entry]) => { footerVisible = entry.isIntersecting; updateSticky(); }).observe(footer);
  window.addEventListener('resize', updateSticky);
  refreshPrice();
})();
