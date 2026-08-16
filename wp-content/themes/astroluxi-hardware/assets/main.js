/* AstroLuxi Hardware — JS nhẹ, không phụ thuộc thư viện */
(function () {
  'use strict';

  /* ---------- Hero slider ---------- */
  function initHero() {
    var track = document.querySelector('[data-hero-track]');
    var dotsWrap = document.querySelector('[data-hero-dots]');
    if (!track) return;

    var slides = track.children;
    var count = slides.length;
    if (count <= 1 && dotsWrap) { return; }

    var current = 0;
    var timer = null;

    // Tạo dots
    var dots = [];
    if (dotsWrap) {
      for (var i = 0; i < count; i++) {
        var b = document.createElement('button');
        b.setAttribute('aria-label', 'Slide ' + (i + 1));
        (function (idx) { b.addEventListener('click', function () { go(idx); }); })(i);
        dotsWrap.appendChild(b);
        dots.push(b);
      }
    }

    function render() {
      track.style.transform = 'translateX(' + (-current * 100) + '%)';
      dots.forEach(function (d, idx) {
        d.classList.toggle('active', idx === current);
      });
    }
    function go(idx) { current = (idx + count) % count; render(); restart(); }
    function next() { go(current + 1); }
    function prev() { go(current - 1); }
    function restart() { if (timer) clearInterval(timer); timer = setInterval(next, 6000); }

    var nextBtn = document.querySelector('[data-hero-next]');
    var prevBtn = document.querySelector('[data-hero-prev]');
    if (nextBtn) nextBtn.addEventListener('click', next);
    if (prevBtn) prevBtn.addEventListener('click', prev);

    render();
    restart();
  }

  /* ---------- Product tabs (chỉ chuyển trạng thái active) ---------- */
  function initTabs() {
    document.querySelectorAll('.tabs').forEach(function (group) {
      var btns = group.querySelectorAll('button');
      btns.forEach(function (btn) {
        btn.addEventListener('click', function () {
          btns.forEach(function (b) { b.classList.remove('active'); });
          btn.classList.add('active');
        });
      });
    });
  }

  /* ---------- Bật/tắt bộ lọc trên mobile ---------- */
  function initFilterToggle() {
    var btn = document.querySelector('[data-filter-toggle]');
    var panel = document.querySelector('[data-filter-panel]');
    if (!btn || !panel) return;
    btn.addEventListener('click', function () {
      panel.classList.toggle('is-open');
    });
  }

  /* ---------- Interactive kit builder ---------- */
  function formatMoney(n) {
    return '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function initBuilder() {
    var root = document.querySelector('[data-builder]');
    if (!root) return;

    var selects = root.querySelectorAll('[data-build-select]');
    var totalEl = root.querySelector('[data-build-total]');
    var countEl = root.querySelector('[data-build-count]');
    var addBtn = root.querySelector('[data-build-add]');
    var base = root.getAttribute('data-cart-base') || '/';

    function recalc() {
      var total = 0, count = 0, ids = [];
      selects.forEach(function (sel) {
        var opt = sel.options[sel.selectedIndex];
        var price = parseFloat(opt.getAttribute('data-price')) || 0;
        var rowPrice = sel.parentNode.querySelector('[data-build-rowprice]');
        if (sel.value) {
          total += price; count++; ids.push(sel.value);
          if (rowPrice) rowPrice.textContent = formatMoney(price);
          sel.parentNode.classList.add('is-chosen');
        } else {
          if (rowPrice) rowPrice.textContent = '$0.00';
          sel.parentNode.classList.remove('is-chosen');
        }
      });
      totalEl.textContent = formatMoney(total);
      countEl.textContent = count;
      addBtn.disabled = count === 0;
      addBtn.setAttribute('data-ids', ids.join(','));
    }

    selects.forEach(function (sel) {
      sel.addEventListener('change', recalc);
    });

    addBtn.addEventListener('click', function () {
      var ids = addBtn.getAttribute('data-ids');
      if (!ids) return;
      var sep = base.indexOf('?') >= 0 ? '&' : '?';
      window.location.href = base + sep + 'al_build=' + encodeURIComponent(ids);
    });

    recalc();
  }

  document.addEventListener('DOMContentLoaded', function () {
    initHero();
    initTabs();
    initFilterToggle();
    initBuilder();
  });
})();
