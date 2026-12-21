/**
 * Short entrances supplement the visible static page.
 * Observe decorative zones independently so their motion stops off-screen.
 */
(function () {
  'use strict';

  var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  var smallDevice = window.matchMedia('(max-width: 1024px)');
  var lowPower = (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2) ||
    (navigator.deviceMemory && navigator.deviceMemory <= 2);
  if (!('IntersectionObserver' in window) || lowPower) return;

  var zones = document.querySelectorAll('[data-motion-zone]');
  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      var zone = entry.target;
      zone.classList.toggle('motion-visible', entry.isIntersecting);
      if (entry.isIntersecting && zone.classList.contains('booking-journey')) {
        zone.classList.add('journey-started');
      }
    });
  }, { threshold: 0.12 });

  zones.forEach(function (zone) { observer.observe(zone); });

  var heroTemplate = document.getElementById('hero-motion-template');
  if (heroTemplate) {
    var heroMotionPreference = window.matchMedia('(min-width: 1025px) and (prefers-reduced-motion: no-preference)');

    function loadHeroMotion() {
      if (!heroMotionPreference.matches || !heroTemplate.parentNode) return;

      var scene = heroTemplate.parentNode;
      var motion = heroTemplate.content.firstElementChild.cloneNode(true);
      heroTemplate.remove();
      var layers = Array.from(motion.querySelectorAll('image')).map(function (layer) {
        return new Promise(function (resolve, reject) {
          var image = new Image();
          image.onload = resolve;
          image.onerror = reject;
          image.src = layer.getAttribute('href');
        });
      });

      Promise.all(layers).then(function () {
        scene.insertBefore(motion, scene.querySelector('.hero-overlay'));
        scene.classList.add('hero-motion-ready');
      }, function () {
        // Keep the configured hero photo when a motion layer cannot load.
      });
    }

    loadHeroMotion();
    if (heroMotionPreference.addEventListener) {
      heroMotionPreference.addEventListener('change', loadHeroMotion);
    }
  }

  var gsap = window.gsap;
  if (!gsap || reducedMotion.matches || smallDevice.matches || document.hidden) return;

  var entrances = gsap.context(function () {
    gsap.fromTo('.hero-animate', { y: 8 }, {
      y: 0, duration: 0.45, stagger: 0.05, ease: 'power2.out', clearProps: 'transform',
    });
    gsap.fromTo('.hero-highlight', { opacity: 0.82 }, {
      opacity: 1, duration: 0.5, ease: 'power2.out', clearProps: 'opacity',
    });
  });

  var reveal = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (!entry.isIntersecting || document.hidden) return;
      reveal.unobserve(entry.target);
      entrances.add(function () {
        gsap.fromTo(entry.target, { y: 8 }, {
          y: 0, duration: 0.36, ease: 'power2.out', clearProps: 'transform',
        });
      });
    });
  }, { threshold: 0.14 });

  document.querySelectorAll('.scroll-reveal, .scroll-stagger-item').forEach(function (element) {
    reveal.observe(element);
  });

  function stopEntrances() {
    reveal.disconnect();
    entrances.revert();
  }
  if (reducedMotion.addEventListener) {
    reducedMotion.addEventListener('change', function () {
      if (reducedMotion.matches) stopEntrances();
    });
  }
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) stopEntrances();
  });
})();
