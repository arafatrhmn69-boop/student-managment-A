/* ============================================================
   MERIDIAN INSTITUTE — shared behaviour
   theme switch · sidebar toggle · reveal & counters ·
   live table search/filter · print triggers · live notice board
   ============================================================ */
(function () {
  'use strict';

  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Theme (persisted) ---------- */
  const stored = localStorage.getItem('mitm-theme');
  if (stored) document.documentElement.setAttribute('data-theme', stored);
  else if (window.matchMedia('(prefers-color-scheme: dark)').matches && document.body.dataset.themeDefault === 'light') {
    /* default stays light — prospectus paper */
  }

  function syncThemeIcons() {
    const dark = document.documentElement.getAttribute('data-theme') === 'dark';
    $$('[data-theme-toggle]').forEach(btn => {
      const icon = $('i', btn);
      if (icon) icon.className = dark ? 'bi bi-sun' : 'bi bi-moon-stars';
      btn.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
      btn.title = dark ? 'Light mode' : 'Dark mode';
    });
    // re-draw charts if the admin page exposes a redraw hook
    if (window.__mitmRedrawCharts) window.__mitmRedrawCharts(dark);
  }

  function toggleTheme() {
    const dark = document.documentElement.getAttribute('data-theme') === 'dark';
    if (dark) document.documentElement.removeAttribute('data-theme');
    else document.documentElement.setAttribute('data-theme', 'dark');
    localStorage.setItem('mitm-theme', dark ? 'light' : 'dark');
    syncThemeIcons();
  }

  /* ---------- Sidebar (admin) ---------- */
  function initSidebar() {
    const shell = $('.admin-shell');
    if (!shell) return;
    const btn = $('[data-side-toggle]');
    const overlay = $('.side-overlay');
    const mobile = () => window.matchMedia('(max-width: 991px)').matches;

    const toggle = () => {
      if (mobile()) shell.classList.toggle('is-mobile-open');
      else shell.classList.toggle('is-collapsed');
    };
    if (btn) btn.addEventListener('click', toggle);
    if (overlay) overlay.addEventListener('click', () => shell.classList.remove('is-mobile-open'));
    window.addEventListener('resize', () => { if (!mobile()) shell.classList.remove('is-mobile-open'); });

    // section switching
    $$('.side-link[data-view]').forEach(link => {
      link.addEventListener('click', () => {
        const id = link.dataset.view;
        $$('.side-link[data-view]').forEach(l => l.classList.toggle('active', l === link));
        $$('.view').forEach(v => v.classList.toggle('active', v.id === 'view-' + id));
        const label = (link.querySelector('span') || {}).textContent || id;
        const crumb = $('[data-crumb]');
        if (crumb) crumb.textContent = label.trim();
        if (mobile()) shell.classList.remove('is-mobile-open');
        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
        if (window.__mitmResizeCharts) window.__mitmResizeCharts();
      });
    });
  }

  /* ---------- Sticky nav shadow ---------- */
  function initNav() {
    const nav = $('.site-nav');
    if (!nav) return;
    const onScroll = () => nav.classList.toggle('scrolled', window.scrollY > 12);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---------- Reveal on scroll ---------- */
  function initReveal() {
    const els = $$('.reveal');
    if (!els.length) return;
    if (reduce || !('IntersectionObserver' in window)) { els.forEach(e => e.classList.add('in')); return; }
    const io = new IntersectionObserver((entries) => {
      entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { threshold: 0.14, rootMargin: '0px 0px -40px' });
    els.forEach(el => io.observe(el));
  }

  /* ---------- Tabular counters ---------- */
  function initCounters() {
    const els = $$('[data-count]');
    if (!els.length) return;
    const run = (el) => {
      const target = parseFloat(el.dataset.count);
      const dec = parseInt(el.dataset.decimals || '0', 10);
      const suffix = el.dataset.suffix || '';
      const prefix = el.dataset.prefix || '';
      if (reduce) { el.textContent = prefix + target.toFixed(dec) + suffix; return; }
      const dur = 1500, t0 = performance.now();
      const step = (t) => {
        const p = Math.min((t - t0) / dur, 1);
        const eased = 1 - Math.pow(1 - p, 3);
        const val = target * eased;
        el.textContent = prefix + (dec ? val.toFixed(dec) : Math.round(val).toLocaleString('en-US')) + suffix;
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    };
    if (!('IntersectionObserver' in window)) { els.forEach(run); return; }
    const io = new IntersectionObserver((entries) => {
      entries.forEach(e => { if (e.isIntersecting) { run(e.target); io.unobserve(e.target); } });
    }, { threshold: 0.5 });
    els.forEach(el => io.observe(el));
  }

  /* ---------- Live table search + filter chips ---------- */
  const filterState = new Map(); // container -> active tag

  function applyFilters(container) {
    const q = ($('[data-search]', container)?.value || '').trim().toLowerCase();
    const tag = filterState.get(container) || 'all';
    let shown = 0;
    $$('tbody tr[data-row]', container).forEach(row => {
      const text = row.textContent.toLowerCase();
      const tags = (row.dataset.tag || '').split(/\s+/);
      const ok = (!q || text.includes(q)) && (tag === 'all' || tags.includes(tag));
      row.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });
    const root = container.closest('.view') || container;
    $$('[data-result-count]', root).forEach(c => { c.textContent = shown; });
    const empty = $('[data-empty]', container);
    if (empty) empty.style.display = shown ? 'none' : '';
  }

  function initSearch() {
    $$('[data-search-scope]').forEach(scope => {
      filterState.set(scope, 'all');
      const input = $('[data-search]', scope);
      if (input) input.addEventListener('input', () => applyFilters(scope));
      $$('[data-chip]', scope).forEach(chip => {
        chip.addEventListener('click', () => {
          $$('[data-chip]', scope).forEach(c => c.classList.toggle('active', c === chip));
          filterState.set(scope, chip.dataset.chip);
          applyFilters(scope);
        });
      });
      applyFilters(scope);
    });
  }

  /* ---------- Print triggers ---------- */
  function printTarget(selector) {
    const el = selector ? $(selector) : null;
    if (!el) { window.print(); return; }
    document.body.classList.add('print-only');
    const done = () => {
      document.body.classList.remove('print-only');
      window.removeEventListener('afterprint', done);
    };
    window.addEventListener('afterprint', done);
    setTimeout(() => { window.print(); setTimeout(done, 800); }, 60);
  }

  function initPrint() {
    $$('[data-print]').forEach(btn => {
      btn.addEventListener('click', () => printTarget(btn.dataset.print));
    });
  }

  /* ---------- Lightweight toast ---------- */
  let toastEl = null, toastTimer = null;
  function toast(message) {
    if (!toastEl) {
      toastEl = document.createElement('div');
      toastEl.className = 'toast-lite';
      toastEl.setAttribute('role', 'status');
      document.body.appendChild(toastEl);
    }
    toastEl.textContent = message;
    requestAnimationFrame(() => toastEl.classList.add('show'));
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove('show'), 3200);
  }

  function initToasts() {
    // delegated, so rows written into tables later still respond
    document.addEventListener('click', (e) => {
      const el = e.target.closest('[data-toast]');
      if (!el) return;
      if (el.tagName === 'BUTTON' && el.type === 'submit') e.preventDefault();
      toast(el.dataset.toast);
    });
    $$('form[data-demo-form]').forEach(form => {
      form.addEventListener('submit', (e) => { e.preventDefault(); toast(form.dataset.demoForm || 'Saved.'); });
    });
  }

  /* ---------- Live notice board (index.html) ---------- */
  const PENDING = [
    { tag: 'Academic', cls: 'tag-acad', title: 'Mid-semester II timetable published for all departments',
      sub: 'Examination Cell · Semester 3 & 5 · Rooms 201–214' },
    { tag: 'Event', cls: 'tag-event', title: 'Meridian Tech Fair 2026 — project registrations close Friday',
      sub: 'Innovation Cell · Main Auditorium · 10:00 AM' },
    { tag: 'Admin', cls: 'tag-admin', title: 'Library books due before the Diwali recess',
      sub: 'Central Library · Renew online via the student portal' },
    { tag: 'Urgent', cls: 'tag-urgent', title: 'Fee window for Term 4 extended to 18 March',
      sub: 'Accounts Office · Late fee waiver applied automatically' },
    { tag: 'Academic', cls: 'tag-acad', title: 'Placements 2026: 42 recruiters confirmed for the spring drive',
      sub: 'Training & Placement Cell · Eligibility: 65% and above' },
    { tag: 'Event', cls: 'tag-event', title: 'Annual sports meet trials — sign up at the physical education office',
      sub: 'Athletics Board · 07:00 AM, North Ground' }
  ];

  function initNotices() {
    const feed = $('[data-notice-feed]');
    if (!feed) return;
    let i = 0;
    const stamp = $('[data-notice-stamp]');
    const tick = () => {
      const n = PENDING[i % PENDING.length]; i++;
      const now = new Date();
      const row = document.createElement('div');
      row.className = 'bulletin-row is-new';
      row.innerHTML =
        '<div class="bulletin-date"><b>' + String(now.getDate()).padStart(2, '0') + '</b><span>' +
        now.toLocaleString('en', { month: 'short' }) + '</span></div>' +
        '<div><span class="tag ' + n.cls + '">' + n.tag + '</span></div>' +
        '<div><div class="bulletin-title">' + n.title + '</div><div class="bulletin-sub">' + n.sub + '</div></div>' +
        '<div class="b-action"><a class="btn btn-line btn-xs no-print" href="portal.html">Read notice</a></div>';
      feed.prepend(row);
      while (feed.children.length > 6) feed.lastElementChild.remove();
      if (stamp) stamp.textContent = now.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    };
    if (stamp) stamp.textContent = new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    if (!reduce) setInterval(tick, 7000);
  }

  /* ---------- Generic helpers exposed to page scripts ---------- */
  window.MITM = { $, $$, toast, printTarget };

  /* ---------- Boot ---------- */
  document.addEventListener('DOMContentLoaded', () => {
    syncThemeIcons();
    $$('[data-theme-toggle]').forEach(b => b.addEventListener('click', toggleTheme));
    initNav();
    initSidebar();
    initReveal();
    initCounters();
    initSearch();
    initPrint();
    initToasts();
    initNotices();
  });
})();
