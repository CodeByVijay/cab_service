/**
 * VeloCab Vehicle Gallery & Fullscreen Lightbox
 * - Multi-photo Swiper gallery with synced thumbnails
 * - Fullscreen lightbox modal with pinch-to-zoom & keyboard navigation
 * - Graceful missing-image fallback
 * - Swap button feedback
 */
(function () {
  'use strict';

  var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  function initSwapFeedback() {
    var swapBtn = document.getElementById('swap-cities-btn');
    if (!swapBtn || reducedMotion.matches) return;
    swapBtn.addEventListener('click', function () {
      swapBtn.classList.remove('is-swapping');
      void swapBtn.offsetWidth;
      swapBtn.classList.add('is-swapping');
      window.setTimeout(function () {
        swapBtn.classList.remove('is-swapping');
      }, 360);
    });
  }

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
    (root || document).querySelectorAll('img[data-vd-image]').forEach(function (img) {
      function handleError() {
        var parent = img.parentNode;
        if (!parent || parent.querySelector('.vd-missing-placeholder')) return;
        img.style.display = 'none';
        parent.appendChild(createMissingFallback(img.alt));
      }
      img.addEventListener('error', handleError, { once: true });
      if (img.complete && img.naturalWidth === 0) handleError();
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
    var mainSwiper = null;

    if (mainEl && total > 1 && typeof window.Swiper === 'function') {
      var thumbsSwiper = thumbsEl ? new window.Swiper(thumbsEl, {
        spaceBetween: 10,
        slidesPerView: 'auto',
        freeMode: true,
        watchOverflow: true,
        watchSlidesProgress: true,
        slideToClickedSlide: true
      }) : null;

      mainSwiper = new window.Swiper(mainEl, {
        spaceBetween: 12,
        speed: reducedMotion.matches ? 0 : 300,
        grabCursor: true,
        watchOverflow: true,
        keyboard: { enabled: true, onlyInViewport: true },
        navigation: {
          nextEl: gallery.querySelector('.vd-next'),
          prevEl: gallery.querySelector('.vd-prev')
        },
        thumbs: thumbsSwiper ? { swiper: thumbsSwiper } : undefined,
        on: {
          slideChange: function () {
            if (counterEl) counterEl.textContent = (this.realIndex + 1) + ' / ' + total;
          }
        }
      });

      if (thumbsEl) {
        Array.from(thumbsEl.querySelectorAll('.swiper-slide')).forEach(function (thumb, idx) {
          thumb.addEventListener('click', function () { mainSwiper.slideTo(idx); });
          thumb.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
              e.preventDefault();
              mainSwiper.slideTo(idx);
            }
          });
        });
      }
    }

    if (counterEl && total > 0) counterEl.textContent = '1 / ' + total;

    var lightbox = document.getElementById('vd-lightbox');
    var lightboxSwiper = null;
    var lastFocused = null;
    var isZoomed = false;

    function updateLightboxCounter(idx) {
      if (!lightbox) return;
      var lbCounter = lightbox.querySelector('[data-lb-counter]');
      var lbTitle = lightbox.querySelector('[data-lb-title]');
      if (lbCounter) lbCounter.textContent = (idx + 1) + ' / ' + total;
      if (lbTitle && slides[idx]) lbTitle.textContent = slides[idx].getAttribute('data-caption') || '';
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
          speed: reducedMotion.matches ? 0 : 260,
          watchOverflow: true,
          zoom: { maxRatio: 3, minRatio: 1 },
          navigation: {
            nextEl: lightbox.querySelector('.vd-lightbox-next'),
            prevEl: lightbox.querySelector('.vd-lightbox-prev')
          },
          on: {
            slideChange: function () {
              updateLightboxCounter(this.realIndex);
              if (mainSwiper && mainSwiper.realIndex !== this.realIndex) {
                mainSwiper.slideTo(this.realIndex);
              }
            }
          }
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
      isZoomed = false;
      var zoomBtn = lightbox.querySelector('[data-lb-zoom]');
      if (zoomBtn) {
        zoomBtn.setAttribute('aria-pressed', 'false');
        zoomBtn.classList.remove('is-zoomed');
      }
      if (lastFocused && typeof lastFocused.focus === 'function') {
        lastFocused.focus({ preventScroll: true });
      }
    }

    if (expandBtn) {
      expandBtn.addEventListener('click', function () {
        openLightbox(mainSwiper ? mainSwiper.realIndex : 0);
      });
    }
    if (mainEl) {
      mainEl.addEventListener('click', function (e) {
        if (e.target.closest('button')) return;
        openLightbox(mainSwiper ? mainSwiper.realIndex : 0);
      });
    }
    if (lightbox) {
      var closeBtn = lightbox.querySelector('[data-lb-close]');
      var zoomBtn = lightbox.querySelector('[data-lb-zoom]');
      if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
      if (zoomBtn) {
        zoomBtn.addEventListener('click', function () {
          if (lightboxSwiper && lightboxSwiper.zoom && typeof lightboxSwiper.zoom.toggle === 'function') {
            lightboxSwiper.zoom.toggle();
            isZoomed = !isZoomed;
            zoomBtn.setAttribute('aria-pressed', String(isZoomed));
            zoomBtn.classList.toggle('is-zoomed', isZoomed);
          }
        });
      }
      lightbox.addEventListener('click', function (e) {
        if (e.target === lightbox || e.target.classList.contains('vd-lightbox-body')) closeLightbox();
      });
      document.addEventListener('keydown', function (e) {
        if (!lightbox.classList.contains('is-open')) return;
        if (e.key === 'Escape') closeLightbox();
        else if (e.key === 'ArrowRight' && lightboxSwiper) lightboxSwiper.slideNext();
        else if (e.key === 'ArrowLeft' && lightboxSwiper) lightboxSwiper.slidePrev();
      });
    }
  }

  function boot() {
    initSwapFeedback();
    initVehicleGallery();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
