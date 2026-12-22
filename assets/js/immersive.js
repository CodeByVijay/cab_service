/**
 * VeloCab — Lightweight 2.5D Interactions & Vehicle Gallery
 * - Subtle desktop pointer parallax on decorative hero layer only
 * - Subtle desktop 2.5D perspective tilt & specular glare on fleet cards
 * - Swap button tactile icon spin
 * - Vehicle details Swiper gallery + synced thumbs + lightbox + pinch-to-zoom
 * - Graceful missing-image fallback
 *
 * Strictly respects prefers-reduced-motion, touch devices, and tab visibility.
 */
(function () {
  'use strict';

  var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  var fineDesktop = window.matchMedia('(min-width: 1025px) and (hover: hover) and (pointer: fine)');

  // 1. Decorative hero parallax (never moves text or booking form)
  function initHeroParallax() {
    var hero = document.querySelector('.hero-section');
    var scene = hero && hero.querySelector('.hero-scene');
    if (!hero || !scene || reducedMotion.matches || !fineDesktop.matches) return;

    var rafId = null;
    var targetX = 0;
    var targetY = 0;

    function apply() {
      rafId = null;
      scene.style.setProperty('--hero-px', targetX.toFixed(2) + 'px');
      scene.style.setProperty('--hero-py', targetY.toFixed(2) + 'px');
    }

    hero.addEventListener('pointermove', function (event) {
      if (reducedMotion.matches || !fineDesktop.matches || document.hidden) return;
      var rect = hero.getBoundingClientRect();
      var nx = (event.clientX - rect.left) / rect.width - 0.5;
      var ny = (event.clientY - rect.top) / rect.height - 0.5;
      targetX = nx * -14;
      targetY = ny * -8;
      if (!rafId) rafId = window.requestAnimationFrame(apply);
    }, { passive: true });

    hero.addEventListener('pointerleave', function () {
      targetX = 0;
      targetY = 0;
      if (!rafId) rafId = window.requestAnimationFrame(apply);
    }, { passive: true });
  }

  // 2. Subtle 2.5D tilt & glare on fleet showroom cards (desktop fine-pointer only)
  function initCardTilt() {
    if (reducedMotion.matches || !fineDesktop.matches) return;
    var cards = document.querySelectorAll('.vehicle-card');
    cards.forEach(function (card) {
      var rafId = null;
      var rx = 0;
      var ry = 0;
      var gx = 50;
      var gy = 20;

      function apply() {
        rafId = null;
        card.style.setProperty('--tilt-x', rx.toFixed(2) + 'deg');
        card.style.setProperty('--tilt-y', ry.toFixed(2) + 'deg');
        card.style.setProperty('--glare-x', gx.toFixed(1) + '%');
        card.style.setProperty('--glare-y', gy.toFixed(1) + '%');
        card.style.setProperty('--glare-opacity', '1');
      }

      card.addEventListener('pointermove', function (event) {
        if (reducedMotion.matches || !fineDesktop.matches || document.hidden) return;
        var rect = card.getBoundingClientRect();
        var px = (event.clientX - rect.left) / rect.width;
        var py = (event.clientY - rect.top) / rect.height;
        rx = (0.5 - py) * 5;   // max +-2.5deg
        ry = (px - 0.5) * 6;   // max +-3deg
        gx = px * 100;
        gy = py * 100;
        if (!rafId) rafId = window.requestAnimationFrame(apply);
      }, { passive: true });

      card.addEventListener('pointerleave', function () {
        if (rafId) {
          window.cancelAnimationFrame(rafId);
          rafId = null;
        }
        card.style.setProperty('--tilt-x', '0deg');
        card.style.setProperty('--tilt-y', '0deg');
        card.style.setProperty('--glare-opacity', '0');
      }, { passive: true });
    });
  }

  // 3. Swap button tactile rotation
  function initSwapFeedback() {
    var swapBtn = document.getElementById('swap-cities-btn');
    if (!swapBtn || reducedMotion.matches) return;
    swapBtn.addEventListener('click', function () {
      swapBtn.classList.remove('is-swapping');
      // Force reflow once so repeated clicks replay the crisp spin
      void swapBtn.offsetWidth;
      swapBtn.classList.add('is-swapping');
      window.setTimeout(function () {
        swapBtn.classList.remove('is-swapping');
      }, 360);
    });
  }

  // 4. Vehicle details Swiper gallery + synced thumbs + fullscreen lightbox
  function createMissingFallback(altText) {
    var wrap = document.createElement('div');
    wrap.className = 'vd-missing-placeholder';
    wrap.setAttribute('role', 'img');
    wrap.setAttribute('aria-label', altText || 'Vehicle photo unavailable');
    wrap.innerHTML =
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9L18 10l-2-4c-.4-.7-1.1-1-1.9-1H9.9c-.8 0-1.5.3-1.9 1L6 10l-2.5 1.1C2.7 11.3 2 12.1 2 13v3c0 .6.4 1 1 1h2"/>' +
        '<circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>' +
      '</svg>' +
      '<strong>Photo unavailable</strong>' +
      '<span>This image could not be loaded. Future admin uploads will appear here.</span>';
    return wrap;
  }

  function initImageFallbacks(root) {
    var images = (root || document).querySelectorAll('img[data-vd-image]');
    images.forEach(function (img) {
      function handleError() {
        var parent = img.parentNode;
        if (!parent || parent.querySelector('.vd-missing-placeholder')) return;
        img.style.display = 'none';
        parent.appendChild(createMissingFallback(img.alt));
      }
      img.addEventListener('error', handleError, { once: true });
      if (img.complete && img.naturalWidth === 0) {
        handleError();
      }
    });
  }

  function initVehicleGallery() {
    var gallery = document.querySelector('[data-vd-gallery]');
    if (!gallery) return;

    initImageFallbacks(gallery);

    var mainEl = gallery.querySelector('.vd-main-swiper');
    var thumbsEl = gallery.querySelector('.vd-thumbs-swiper');
    var counterEl = gallery.querySelector('[data-vd-counter]');
    var expandBtn = gallery.querySelector('[data-vd-expand]');
    var slides = gallery.querySelectorAll('.vd-main-swiper .swiper-slide');
    var total = slides.length;

    if (!mainEl || total <= 1 || typeof window.Swiper !== 'function') {
      if (counterEl && total > 0) counterEl.textContent = '1 / ' + total;
      if (expandBtn && total > 0) {
        expandBtn.addEventListener('click', function () {
          openLightbox(0);
        });
      }
      if (mainEl && total === 1) {
        mainEl.addEventListener('click', function () {
          openLightbox(0);
        });
      }
      return;
    }

    var thumbsSwiper = null;
    if (thumbsEl) {
      thumbsSwiper = new window.Swiper(thumbsEl, {
        spaceBetween: 10,
        slidesPerView: 'auto',
        freeMode: true,
        watchSlidesProgress: true,
        slideToClickedSlide: true,
      });
    }

    var mainSwiper = new window.Swiper(mainEl, {
      spaceBetween: 12,
      speed: reducedMotion.matches ? 0 : 320,
      grabCursor: true,
      keyboard: { enabled: true, onlyInViewport: true },
      navigation: {
        nextEl: gallery.querySelector('.vd-next'),
        prevEl: gallery.querySelector('.vd-prev'),
      },
      pagination: {
        el: gallery.querySelector('.vd-pagination'),
        clickable: true,
      },
      thumbs: thumbsSwiper ? { swiper: thumbsSwiper } : undefined,
      on: {
        slideChange: function () {
          if (counterEl) {
            counterEl.textContent = (this.realIndex + 1) + ' / ' + total;
          }
        },
      },
    });

    if (counterEl) counterEl.textContent = '1 / ' + total;

    // Deterministic thumbnail-to-slide sync for mouse, touch, and keyboard.
    if (thumbsEl) {
      var thumbSlides = Array.from(thumbsEl.querySelectorAll('.swiper-slide'));
      thumbSlides.forEach(function (thumb, idx) {
        thumb.addEventListener('click', function () {
          mainSwiper.slideTo(idx);
        });
        thumb.addEventListener('keydown', function (event) {
          if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            mainSwiper.slideTo(idx);
          }
        });
      });
    }

    // Lightbox modal with pinch-to-zoom (Swiper zoom module)
    var lightbox = document.getElementById('vd-lightbox');
    var lightboxSwiper = null;
    var lastFocused = null;

    function updateLightboxCounter(idx) {
      var lbCounter = lightbox && lightbox.querySelector('[data-lb-counter]');
      var lbTitle = lightbox && lightbox.querySelector('[data-lb-title]');
      if (lbCounter) lbCounter.textContent = (idx + 1) + ' / ' + total;
      if (lbTitle) {
        var slide = slides[idx];
        lbTitle.textContent = slide ? (slide.getAttribute('data-caption') || '') : '';
      }
    }

    function openLightbox(index) {
      if (!lightbox) return;
      lastFocused = document.activeElement;
      lightbox.classList.add('is-open');
      lightbox.setAttribute('aria-hidden', 'false');
      document.body.classList.add('vd-lightbox-open');
      initImageFallbacks(lightbox);

      if (!lightboxSwiper && typeof window.Swiper === 'function') {
        lightboxSwiper = new window.Swiper(lightbox.querySelector('.vd-lightbox-swiper'), {
          initialSlide: index,
          spaceBetween: 20,
          speed: reducedMotion.matches ? 0 : 280,
          zoom: { maxRatio: 3, minRatio: 1 },
          navigation: {
            nextEl: lightbox.querySelector('.vd-lightbox-next'),
            prevEl: lightbox.querySelector('.vd-lightbox-prev'),
          },
          on: {
            slideChange: function () {
              updateLightboxCounter(this.realIndex);
              if (mainSwiper && mainSwiper.realIndex !== this.realIndex) {
                mainSwiper.slideTo(this.realIndex);
              }
            },
          },
        });
      } else if (lightboxSwiper) {
        lightboxSwiper.slideTo(index, 0);
        if (lightboxSwiper.zoom && lightboxSwiper.zoom.out) lightboxSwiper.zoom.out();
      }
      updateLightboxCounter(index);
      var closeBtn = lightbox.querySelector('[data-lb-close]');
      if (closeBtn) closeBtn.focus({ preventScroll: true });
    }

    function closeLightbox() {
      if (!lightbox || !lightbox.classList.contains('is-open')) return;
      lightbox.classList.remove('is-open');
      lightbox.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('vd-lightbox-open');
      if (lastFocused && typeof lastFocused.focus === 'function') {
        lastFocused.focus({ preventScroll: true });
      }
    }

    if (expandBtn) {
      expandBtn.addEventListener('click', function () {
        openLightbox(mainSwiper ? mainSwiper.realIndex : 0);
      });
    }

    mainEl.addEventListener('click', function (event) {
      if (event.target.closest('button')) return;
      openLightbox(mainSwiper ? mainSwiper.realIndex : 0);
    });

    if (lightbox) {
      var closeBtn = lightbox.querySelector('[data-lb-close]');
      var zoomBtn = lightbox.querySelector('[data-lb-zoom]');
      var isZoomed = false;
      function syncZoomUi(state) {
        isZoomed = Boolean(state);
        if (zoomBtn) {
          zoomBtn.setAttribute('aria-pressed', String(isZoomed));
          zoomBtn.classList.toggle('is-zoomed', isZoomed);
        }
      }
      if (closeBtn) closeBtn.addEventListener('click', function () {
        syncZoomUi(false);
        closeLightbox();
      });
      if (zoomBtn) {
        zoomBtn.addEventListener('click', function () {
          if (lightboxSwiper && lightboxSwiper.zoom && typeof lightboxSwiper.zoom.toggle === 'function') {
            lightboxSwiper.zoom.toggle();
            syncZoomUi(!isZoomed);
          }
        });
      }
      lightbox.addEventListener('click', function (event) {
        if (event.target === lightbox || event.target.classList.contains('vd-lightbox-body')) {
          syncZoomUi(false);
          closeLightbox();
        }
      });
      document.addEventListener('keydown', function (event) {
        if (!lightbox.classList.contains('is-open')) return;
        if (event.key === 'Escape') {
          syncZoomUi(false);
          closeLightbox();
        } else if (event.key === 'ArrowRight' && lightboxSwiper) {
          syncZoomUi(false);
          lightboxSwiper.slideNext();
        } else if (event.key === 'ArrowLeft' && lightboxSwiper) {
          syncZoomUi(false);
          lightboxSwiper.slidePrev();
        }
      });
    }
  }

  function boot() {
    initHeroParallax();
    initCardTilt();
    initSwapFeedback();
    initVehicleGallery();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
