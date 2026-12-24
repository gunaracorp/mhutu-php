/* ═══════════════════════════════════════════════════════════════
   MHUTU — Interaksi Storefront (vanilla JS, tanpa library)
   Reveal-on-scroll · Typewriter · Counter-up · Nav mobile ·
   Header shadow · Semua halaman
   ═══════════════════════════════════════════════════════════════ */
(function () {
  'use strict';

  /* ---------- Reveal on scroll ---------- */
  var reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.12 });
    reveals.forEach(function (el) { io.observe(el); });
  } else {
    reveals.forEach(function (el) { el.classList.add('in'); });
  }

  /* ---------- Typewriter hero ---------- */
  document.querySelectorAll('[data-typewriter]').forEach(function (el) {
    var words = [];
    try { words = JSON.parse(el.getAttribute('data-typewriter')); } catch (e) {}
    if (!words.length) return;
    var wi = 0, ci = 0, del = false;
    (function tick() {
      var word = words[wi];
      ci += del ? -1 : 1;
      el.textContent = word.slice(0, ci);
      var speed = del ? 40 : 90;
      if (!del && ci === word.length) { del = true; speed = 1600; }
      else if (del && ci === 0) { del = false; wi = (wi + 1) % words.length; speed = 320; }
      setTimeout(tick, speed);
    })();
  });

  /* ---------- Counter-up statistik ---------- */
  function animateCount(el) {
    var target = parseInt(el.getAttribute('data-count') || '0', 10);
    var suffix = el.getAttribute('data-suffix') || '';
    var start = null, dur = 1600;
    function step(ts) {
      if (!start) start = ts;
      var p = Math.min((ts - start) / dur, 1);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(target * eased).toLocaleString('id-ID') + suffix;
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  var counters = document.querySelectorAll('[data-count]');
  if ('IntersectionObserver' in window && counters.length) {
    var io2 = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { animateCount(en.target); io2.unobserve(en.target); }
      });
    }, { threshold: 0.4 });
    counters.forEach(function (el) { io2.observe(el); });
  } else {
    counters.forEach(animateCount);
  }

  /* ---------- Nav mobile ---------- */
  var toggle = document.getElementById('navToggle');
  var nav = document.getElementById('mainNav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    nav.addEventListener('click', function (e) {
      if (e.target.tagName === 'A') { nav.classList.remove('open'); toggle.setAttribute('aria-expanded', 'false'); }
    });
  }

  /* ---------- Header shadow saat scroll ---------- */
  var header = document.getElementById('siteHeader');
  if (header) {
    var onScroll = function () {
      header.classList.toggle('scrolled', window.scrollY > 12);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ---------- Anchor smooth untuk link # ---------- */
  document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      var id = a.getAttribute('href');
      if (id.length > 1) {
        var el = document.querySelector(id);
        if (el) { e.preventDefault(); el.scrollIntoView({ behavior: 'smooth' }); }
      }
    });
  });
})();
