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
  if (!('IntersectionObserver' in window) || (lowPower && !smallDevice.matches)) return;

  var heroTemplate = document.getElementById('hero-motion-template');
  var heroScene = heroTemplate && heroTemplate.parentNode;
  var desktopHero = window.matchMedia('(min-width: 1025px) and (prefers-reduced-motion: no-preference)');
  var shortLandscape = window.matchMedia('(orientation: landscape) and (max-height: 460px)');
  var heroMotion;
  var desktopView;
  var journey = document.querySelector('.booking-journey');
  var road = journey && journey.querySelector('.journey-road');
  var car = journey && journey.querySelector('.journey-car');
  var markers = journey && journey.querySelectorAll('.journey-marker');

  function placeJourneyPulses() {
    if (!smallDevice.matches || reducedMotion.matches || !road) return;
    var roadHeight = road.clientHeight;
    if (!roadHeight) return;
    var roadTop = road.getBoundingClientRect().top + road.clientTop;
    var carLength = car.offsetHeight;
    var travel = roadHeight + carLength;
    // The car starts and finishes a half-car beyond each end when measured from its center.
    markers.forEach(function (marker) {
      var frame = marker.getBoundingClientRect();
      var distance = frame.top + frame.height / 2 - roadTop + carLength / 2;
      marker.style.setProperty('--journey-pass', Math.max(0, Math.min(1, distance / travel)));
    });
    journey.classList.add('journey-pulses-ready');
  }

  function syncHeroMotion() {
    if (!heroScene || lowPower) return;
    var mobileHero = smallDevice.matches && !shortLandscape.matches && !reducedMotion.matches;
    if (heroMotion) {
      var view = mobileHero ? '160 155 1170 595' : desktopView;
      if (heroMotion.getAttribute('viewBox') !== view) heroMotion.setAttribute('viewBox', view);
      heroMotion.classList.toggle('hero-mobile-motion', mobileHero);
      heroScene.classList.toggle('hero-mobile-ready', mobileHero);
      return;
    }
    if (!heroTemplate.parentNode) return;
    if (!desktopHero.matches && !(mobileHero && !document.hidden && heroScene.classList.contains('motion-visible'))) return;

    var motion = heroTemplate.content.firstElementChild.cloneNode(true);
    desktopView = motion.getAttribute('viewBox');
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
      heroMotion = motion;
      heroScene.insertBefore(heroMotion, heroScene.querySelector('.hero-overlay'));
      heroScene.classList.add('hero-motion-ready');
      syncHeroMotion();
    }, function () {
      // Keep the configured hero photo when a motion layer cannot load.
    });
  }

  var zones = document.querySelectorAll('[data-motion-zone]');
  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      var zone = entry.target;
      zone.classList.toggle('motion-visible', entry.isIntersecting);
      if (entry.isIntersecting && zone.classList.contains('booking-journey')) {
        if (!zone.classList.contains('journey-started')) placeJourneyPulses();
        zone.classList.add('journey-started');
      }
      if (entry.isIntersecting && zone === heroScene) syncHeroMotion();
    });
  }, { threshold: 0.12 });

  zones.forEach(function (zone) { observer.observe(zone); });

  syncHeroMotion();
  [desktopHero, smallDevice, shortLandscape, reducedMotion].forEach(function (media) {
    if (media.addEventListener) {
      media.addEventListener('change', syncHeroMotion);
      if (media === smallDevice || media === reducedMotion) media.addEventListener('change', placeJourneyPulses);
    }
  });
  document.addEventListener('visibilitychange', syncHeroMotion);
  if (journey && 'ResizeObserver' in window) {
    var journeySize = new ResizeObserver(placeJourneyPulses);
    journeySize.observe(road);
    markers.forEach(function (marker) { journeySize.observe(marker.parentNode); });
  } else if (journey) {
    window.addEventListener('resize', placeJourneyPulses, { passive: true });
  }

  var gsap = window.gsap;
  if (!gsap || lowPower || reducedMotion.matches || smallDevice.matches || document.hidden) return;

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
