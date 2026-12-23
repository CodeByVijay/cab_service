/**
 * VeloCab Motion Architecture
 * - Hydrates 2.5D layered automotive hero scene (rotating wheels + moving road)
 * - Subtle desktop pointer parallax on hero stage only
 * - IntersectionObserver pauses offscreen animations to protect battery/FPS
 * - GSAP + ScrollTrigger short entrances (respects prefers-reduced-motion)
 */
(function () {
  'use strict';

  var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  var fineDesktop = window.matchMedia('(min-width: 1025px) and (hover: hover) and (pointer: fine)');
  var heroTemplate = document.getElementById('hero-motion-template');
  var heroStage = heroTemplate && heroTemplate.parentNode;

  // 1. Hydrate layered hero SVG once images load
  function hydrateHero() {
    if (!heroTemplate || !heroStage || reducedMotion.matches) return;
    if (!heroTemplate.parentNode) return;

    var motionSvg = heroTemplate.content.firstElementChild.cloneNode(true);
    var layerUrls = Array.from(motionSvg.querySelectorAll('image')).map(function (el) {
      return el.getAttribute('href');
    });

    var loads = layerUrls.map(function (src) {
      return new Promise(function (resolve, reject) {
        var img = new Image();
        img.onload = resolve;
        img.onerror = reject;
        img.src = src;
      });
    });

    heroTemplate.remove();
    Promise.all(loads).then(function () {
      heroStage.insertBefore(motionSvg, heroStage.querySelector('.hero-stage-overlay'));
      heroStage.classList.add('hero-motion-ready');
    }, function () {
      // Keep static hero photograph as graceful fallback
    });
  }

  // 2. Subtle desktop pointer parallax on hero stage
  function initHeroParallax() {
    var hero = document.querySelector('.hero-section');
    if (!hero || !heroStage || reducedMotion.matches || !fineDesktop.matches) return;

    var rafId = null;
    var tx = 0;
    var ty = 0;

    function apply() {
      rafId = null;
      heroStage.style.setProperty('--hero-px', tx.toFixed(2) + 'px');
      heroStage.style.setProperty('--hero-py', ty.toFixed(2) + 'px');
    }

    hero.addEventListener('pointermove', function (e) {
      if (reducedMotion.matches || !fineDesktop.matches || document.hidden) return;
      var rect = hero.getBoundingClientRect();
      tx = ((e.clientX - rect.left) / rect.width - 0.5) * -12;
      ty = ((e.clientY - rect.top) / rect.height - 0.5) * -8;
      if (!rafId) rafId = window.requestAnimationFrame(apply);
    }, { passive: true });

    hero.addEventListener('pointerleave', function () {
      tx = 0;
      ty = 0;
      if (!rafId) rafId = window.requestAnimationFrame(apply);
    }, { passive: true });
  }

  // 3. Observe motion zones so animations pause outside the viewport & hidden tabs
  function syncSvgMotion(zone, shouldRun) {
    var svg = zone && zone.querySelector('svg.route-map');
    if (!svg || typeof svg.pauseAnimations !== 'function') return;
    if (shouldRun && !reducedMotion.matches && !document.hidden) {
      svg.unpauseAnimations();
    } else {
      svg.pauseAnimations();
    }
  }

  if ('IntersectionObserver' in window) {
    var zoneObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        var zone = entry.target;
        zone.classList.toggle('motion-visible', entry.isIntersecting);
        syncSvgMotion(zone, entry.isIntersecting);
        if (entry.isIntersecting && zone === heroStage) {
          hydrateHero();
        }
      });
    }, { threshold: 0.08 });

    document.querySelectorAll('[data-motion-zone]').forEach(function (zone) {
      zoneObserver.observe(zone);
    });
  } else {
    hydrateHero();
    document.querySelectorAll('[data-motion-zone]').forEach(function (zone) {
      zone.classList.add('motion-visible');
      syncSvgMotion(zone, true);
    });
  }

  document.addEventListener('visibilitychange', function () {
    document.querySelectorAll('.route-visual').forEach(function (zone) {
      syncSvgMotion(zone, zone.classList.contains('motion-visible'));
    });
  });

  initHeroParallax();

  // 4. GSAP + ScrollTrigger section entrances (desktop & motion-enabled)
  if (!window.gsap || reducedMotion.matches || document.hidden) return;
  if (window.ScrollTrigger && typeof window.gsap.registerPlugin === 'function') {
    window.gsap.registerPlugin(window.ScrollTrigger);
  }

  var ctx = window.gsap.context(function () {
    window.gsap.fromTo('.hero-animate',
      { y: 12, opacity: 0.9 },
      { y: 0, opacity: 1, duration: 0.5, stagger: 0.06, ease: 'power2.out', clearProps: 'transform,opacity' }
    );

    if (window.ScrollTrigger) {
      document.querySelectorAll('.scroll-reveal').forEach(function (el) {
        window.gsap.fromTo(el,
          { y: 14, opacity: 0.85 },
          {
            y: 0,
            opacity: 1,
            duration: 0.42,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: el,
              start: 'top 90%',
              once: true
            }
          }
        );
      });
    }
  });

  if (reducedMotion.addEventListener) {
    reducedMotion.addEventListener('change', function () {
      if (reducedMotion.matches) ctx.revert();
    });
  }
})();
