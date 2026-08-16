/* AstroLuxi — Wishlist, Compare & Quick View (vanilla JS) */
(function () {
  'use strict';

  var CFG   = window.AL_SHOP || {};
  var AJAX  = CFG.ajax || '/wp-admin/admin-ajax.php';
  var ICON  = CFG.icons || { x: '✕', trash: '🗑' };
  var WL    = 'al_wishlist';
  var CMP   = 'al_compare';
  var CMPMAX = 4;

  /* ---------- storage helpers ---------- */
  function read(key) { try { return JSON.parse(localStorage.getItem(key)) || []; } catch (e) { return []; } }
  function write(key, arr) { localStorage.setItem(key, JSON.stringify(arr)); }
  function inList(key, id) { return read(key).indexOf(id) > -1; }
  function toggle(key, id, max) {
    var a = read(key), i = a.indexOf(id), added;
    if (i > -1) { a.splice(i, 1); added = false; }
    else { if (max && a.length >= max) return { full: true }; a.push(id); added = true; }
    write(key, a); return { added: added, list: a };
  }

  /* ---------- tiny toast ---------- */
  var toastTimer;
  function toast(msg) {
    var t = document.getElementById('al-toast');
    if (!t) { t = document.createElement('div'); t.id = 'al-toast'; document.body.appendChild(t); }
    t.textContent = msg; t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { t.classList.remove('show'); }, 2200);
  }

  /* ---------- modal ---------- */
  function modal() {
    var m = document.getElementById('al-modal');
    if (m) return m;
    m = document.createElement('div');
    m.id = 'al-modal';
    m.innerHTML = '<div class="al-modal__overlay" data-close></div>' +
      '<div class="al-modal__box" role="dialog" aria-modal="true">' +
      '<button class="al-modal__close" data-close aria-label="Close">' + ICON.x + '</button>' +
      '<div class="al-modal__body"></div></div>';
    document.body.appendChild(m);
    m.addEventListener('click', function (e) { if (e.target.hasAttribute('data-close')) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    return m;
  }
  function open(html, cls) {
    var m = modal();
    m.querySelector('.al-modal__body').innerHTML = html;
    m.querySelector('.al-modal__box').className = 'al-modal__box' + (cls ? ' ' + cls : '');
    m.classList.add('is-open');
    document.body.style.overflow = 'hidden';
  }
  function close() {
    var m = document.getElementById('al-modal');
    if (m) { m.classList.remove('is-open'); document.body.style.overflow = ''; }
  }

  /* ---------- AJAX ---------- */
  function getJSON(action, params) {
    var url = AJAX + '?action=' + action + '&' + params;
    return fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }

  /* ---------- UI sync ---------- */
  function syncButtons() {
    document.querySelectorAll('.pc-act[data-act="wishlist"]').forEach(function (b) {
      b.classList.toggle('is-active', inList(WL, +b.dataset.id));
    });
    document.querySelectorAll('.pc-act[data-act="compare"]').forEach(function (b) {
      b.classList.toggle('is-active', inList(CMP, +b.dataset.id));
    });
  }
  function badge(sel, count) {
    document.querySelectorAll(sel).forEach(function (el) {
      el.textContent = count; el.hidden = count === 0;
    });
  }
  function syncCounts() {
    badge('.al-wl-count', read(WL).length);
    badge('.al-cmp-count', read(CMP).length);
    compareBar();
  }

  /* ---------- compare floating bar ---------- */
  function compareBar() {
    var ids = read(CMP), bar = document.getElementById('al-cmp-bar');
    if (!ids.length) { if (bar) bar.remove(); return; }
    if (!bar) {
      bar = document.createElement('div');
      bar.id = 'al-cmp-bar';
      document.body.appendChild(bar);
      bar.addEventListener('click', function (e) {
        if (e.target.closest('[data-open-cmp]')) openCompare();
        if (e.target.closest('[data-clear-cmp]')) { write(CMP, []); syncButtons(); syncCounts(); }
      });
    }
    bar.innerHTML = '<span>Compare <b>' + ids.length + '</b> item' + (ids.length > 1 ? 's' : '') + '</span>' +
      '<button class="btn btn--primary" data-open-cmp>Compare now</button>' +
      '<button class="al-cmp-bar__clear" data-clear-cmp>Clear</button>';
  }

  /* ---------- Quick View ---------- */
  function quickView(id) {
    open('<div class="al-loading">Loading…</div>', 'al-modal__box--qv');
    getJSON('al_quickview', 'id=' + id).then(function (res) {
      if (res && res.success) open(res.data, 'al-modal__box--qv');
      else open('<p class="al-empty">Product not found.</p>');
    }).catch(function () { open('<p class="al-empty">Could not load product.</p>'); });
  }

  /* ---------- Wishlist panel ---------- */
  function openWishlist() {
    var ids = read(WL);
    if (!ids.length) { open('<div class="al-panel"><h2>Your Wishlist</h2><p class="al-empty">No items yet. Tap the ♥ on any product.</p></div>', 'al-modal__box--panel'); return; }
    open('<div class="al-loading">Loading…</div>', 'al-modal__box--panel');
    getJSON('al_cards', 'ids=' + ids.join(',')).then(function (res) {
      var items = (res && res.data) || [];
      var html = '<div class="al-panel"><h2>Your Wishlist <span>(' + items.length + ')</span></h2><div class="al-wl-list">';
      items.forEach(function (p) {
        html += '<div class="al-wl-item" data-row="' + p.id + '">' +
          '<a href="' + p.permalink + '"><img src="' + p.img + '" alt=""></a>' +
          '<div class="al-wl-item__info"><a href="' + p.permalink + '"><strong>' + p.title + '</strong></a>' +
          '<div class="al-wl-item__price">' + p.price + '</div></div>' +
          '<div class="al-wl-item__act">' +
          '<a class="btn btn--primary" href="' + p.add + '">Add to cart</a>' +
          '<button class="al-remove" data-remove="' + p.id + '" title="Remove">' + ICON.trash + '</button></div></div>';
      });
      html += '</div></div>';
      open(html, 'al-modal__box--panel');
    });
  }

  /* ---------- Compare table ---------- */
  function openCompare() {
    var ids = read(CMP);
    if (!ids.length) { open('<div class="al-panel"><h2>Compare</h2><p class="al-empty">No items to compare yet.</p></div>', 'al-modal__box--cmp'); return; }
    open('<div class="al-loading">Loading…</div>', 'al-modal__box--cmp');
    getJSON('al_cards', 'ids=' + ids.join(',')).then(function (res) {
      var items = (res && res.data) || [];
      // union of spec keys
      var keys = [];
      items.forEach(function (p) { Object.keys(p.specs || {}).forEach(function (k) { if (keys.indexOf(k) < 0) keys.push(k); }); });

      var h = '<div class="al-panel"><h2>Compare Products</h2><div class="al-cmp-scroll"><table class="al-cmp">';
      // image + title row
      h += '<tr><th></th>';
      items.forEach(function (p) {
        h += '<td><button class="al-remove al-cmp-x" data-remove-cmp="' + p.id + '">' + ICON.x + '</button>' +
          '<a href="' + p.permalink + '"><img src="' + p.img + '" alt=""><strong>' + p.title + '</strong></a></td>';
      });
      h += '</tr>';
      function row(label, fn) {
        var r = '<tr><th>' + label + '</th>';
        items.forEach(function (p) { r += '<td>' + fn(p) + '</td>'; });
        return r + '</tr>';
      }
      h += row('Price', function (p) { return p.price; });
      h += row('Category', function (p) { return p.cat || '—'; });
      h += row('Availability', function (p) { return p.stock; });
      h += row('Rating', function (p) { return p.rating ? p.rating.toFixed(1) + ' ★' : '—'; });
      keys.forEach(function (k) { h += row(k, function (p) { return (p.specs && p.specs[k]) || '—'; }); });
      h += '<tr><th></th>';
      items.forEach(function (p) { h += '<td><a class="btn btn--primary" href="' + p.add + '">Add to cart</a></td>'; });
      h += '</tr>';
      h += '</table></div></div>';
      open(h, 'al-modal__box--cmp');
    });
  }

  /* ---------- events ---------- */
  document.addEventListener('click', function (e) {
    var act = e.target.closest('.pc-act');
    if (act) {
      e.preventDefault();
      var id = +act.dataset.id, type = act.dataset.act;
      if (type === 'quickview') { quickView(id); return; }
      if (type === 'wishlist') {
        var r = toggle(WL, id);
        act.classList.toggle('is-active', r.added);
        toast(r.added ? 'Added to wishlist' : 'Removed from wishlist');
      }
      if (type === 'compare') {
        var c = toggle(CMP, id, CMPMAX);
        if (c.full) { toast('Compare list is full (max ' + CMPMAX + ')'); return; }
        act.classList.toggle('is-active', c.added);
        toast(c.added ? 'Added to compare' : 'Removed from compare');
      }
      syncButtons(); syncCounts();
      return;
    }

    // header openers
    if (e.target.closest('#al-wl-open')) { e.preventDefault(); openWishlist(); return; }
    if (e.target.closest('#al-cmp-open')) { e.preventDefault(); openCompare(); return; }

    // remove from wishlist panel
    var rm = e.target.closest('[data-remove]');
    if (rm) {
      var wid = +rm.dataset.remove, a = read(WL); a.splice(a.indexOf(wid), 1); write(WL, a);
      var row = rm.closest('[data-row]'); if (row) row.remove();
      syncButtons(); syncCounts();
      if (!a.length) close(), openWishlist();
      return;
    }
    // remove from compare table
    var rc = e.target.closest('[data-remove-cmp]');
    if (rc) {
      var cid = +rc.dataset.removeCmp, b = read(CMP); b.splice(b.indexOf(cid), 1); write(CMP, b);
      syncButtons(); syncCounts(); openCompare();
      return;
    }
  });

  document.addEventListener('DOMContentLoaded', function () { syncButtons(); syncCounts(); });
})();
