<?php
declare(strict_types=1);

/**
 * Layout of the admin console: sidebar, top bar, one section per module,
 * the shared form modal and the page script.
 *
 * Included by admin.php with $adminUser, $modules, $view and $flashes.
 */

$stats = new Stats();
$kpi = $stats->dashboard();
$settings = (new Setting())->all();
$academicYear = $settings['academic_year'] ?? academic_year_for(new DateTimeImmutable('today'));

$viewLabels = [
    'dashboard'  => 'Dashboard',
    'students'   => 'Students',
    'teachers'   => 'Teachers',
    'courses'    => 'Courses & Subjects',
    'attendance' => 'Attendance',
    'results'    => 'Results',
    'routines'   => 'Routines',
    'fees'       => 'Fees',
    'notices'    => 'Notices',
    'settings'   => 'Settings',
];

$nav = [
    'Overview' => [
        ['dashboard', 'bi-speedometer2', 'Dashboard', null],
    ],
    'People' => [
        ['students', 'bi-people', 'Students', number_format((int) $kpi['students'])],
        ['teachers', 'bi-person-workspace', 'Teachers', number_format((int) $kpi['faculty'])],
    ],
    'Academics' => [
        ['courses', 'bi-book', 'Courses & Subjects', null],
        ['attendance', 'bi-clipboard-check', 'Attendance', null],
        ['results', 'bi-award', 'Results', null],
        ['routines', 'bi-calendar3-week', 'Routines', null],
    ],
    'Office' => [
        ['fees', 'bi-cash-coin', 'Fees', $kpi['fees']['overdue_count'] > 0 ? (string) $kpi['fees']['overdue_count'] : null],
        ['notices', 'bi-megaphone', 'Notices', null],
    ],
    'Account' => [
        ['settings', 'bi-sliders', 'Settings', null],
    ],
];

$viewFiles = [
    'dashboard'  => __DIR__ . '/admin/dashboard.php',
    'students'   => __DIR__ . '/admin/students.php',
    'teachers'   => __DIR__ . '/admin/teachers.php',
    'courses'    => __DIR__ . '/admin/courses.php',
    'attendance' => __DIR__ . '/admin/attendance.php',
    'results'    => __DIR__ . '/admin/results.php',
    'routines'   => __DIR__ . '/admin/routines.php',
    'fees'       => __DIR__ . '/admin/fees.php',
    'notices'    => __DIR__ . '/admin/notices.php',
    'settings'   => __DIR__ . '/admin/settings.php',
];
?>
<!DOCTYPE html>
<html lang="en" data-theme-default="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Console — Meridian Institute</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700;1,9..144,500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body data-theme-default="light">

<!-- ================= ADMIN SHELL ================= -->
<div id="adminShell" class="admin-shell">
  <div class="side-overlay"></div>

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-head">
      <span class="brand-mark" style="flex:0 0 38px">M</span>
      <span class="brand-text">
        <span class="brand-name d-block">Meridian Admin</span>
        <span class="brand-sub"><?= e($adminUser['scope']) ?> console</span>
      </span>
    </div>

    <div class="side-scroll">
      <?php foreach ($nav as $group => $links): ?>
        <?php
          $visible = array_values(array_filter($links, static fn (array $link): bool => in_array($link[0], $modules, true)));
          if ($visible === []) {
              continue;
          }
        ?>
        <div class="side-group"><?= e($group) ?></div>
        <?php foreach ($visible as [$id, $icon, $label, $badge]): ?>
          <a class="side-link<?= $view === $id ? ' active' : '' ?>" data-view="<?= e($id) ?>" href="admin.php?view=<?= e($id) ?>">
            <i class="bi <?= e($icon) ?>"></i><span><?= e($label) ?></span>
            <?php if ($badge !== null): ?><span class="side-badge"><?= e($badge) ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>

      <div class="side-group">Session</div>
      <a class="side-link" id="sideSignout" href="admin.php?logout=1"><i class="bi bi-box-arrow-left"></i><span>Sign out</span></a>
    </div>

    <div class="sidebar-foot">
      <div class="d-flex align-items-center gap-2"><span class="live-dot"></span> SQLite · <?= e(Database::fileSize()) ?></div>
      <div class="mt-1">Core PHP <?= e(PHP_VERSION) ?> · v<?= e(APP_VERSION) ?></div>
    </div>
  </aside>

  <!-- Main -->
  <div class="main">
    <header class="topbar no-print">
      <button class="icon-btn" data-side-toggle type="button" aria-label="Toggle sidebar"><i class="bi bi-layout-sidebar"></i></button>
      <div class="page-crumb">Admin / <b data-crumb><?= e($viewLabels[$view]) ?></b></div>

      <div class="search-bar top-search ms-2">
        <i class="bi bi-search"></i>
        <input class="form-control" placeholder="Search this module… (⌘K)" data-global-search>
      </div>

      <div class="ms-auto d-flex align-items-center gap-2">
        <span class="clock" id="adminClock">—</span>
        <button class="icon-btn" data-theme-toggle type="button" aria-label="Switch theme"><i class="bi bi-moon-stars"></i></button>
        <button class="icon-btn" data-toast="<?= e($stats->alertText()) ?>" type="button" aria-label="Alerts"><i class="bi bi-bell"></i></button>
        <div class="user-pill">
          <span class="avatar"><?= e(initials((string) $adminUser['name'])) ?></span>
          <div class="d-none d-md-block"><b><?= e($adminUser['name']) ?></b><span><?= e($adminUser['scope']) ?></span></div>
        </div>
      </div>
    </header>

    <div class="admin-content" id="viewBody">

      <?php foreach ($flashes as $message): ?>
        <?php
          $isError = $message['type'] === 'error';
          $accent = $isError ? 'var(--red)' : ($message['type'] === 'success' ? 'var(--green)' : 'var(--accent)');
          $tint = $isError ? 'var(--red-soft)' : ($message['type'] === 'success' ? 'var(--green-soft)' : 'var(--accent-soft)');
          $icon = $isError ? 'bi-exclamation-triangle' : ($message['type'] === 'success' ? 'bi-check2-circle' : 'bi-info-circle');
        ?>
        <div class="demo-note mt-0 mb-3 d-flex justify-content-between align-items-start gap-3 no-print"
             role="<?= $isError ? 'alert' : 'status' ?>" style="border-left-color:<?= $accent ?>;background:<?= $tint ?>">
          <span><i class="bi <?= $icon ?>"></i> <?= e($message['message']) ?></span>
          <button type="button" class="btn-close" style="font-size:.6rem" aria-label="Dismiss" onclick="this.parentElement.remove()"></button>
        </div>
      <?php endforeach; ?>

      <?php foreach ($viewFiles as $id => $file): ?>
        <?php if (in_array($id, $modules, true)) { require $file; } ?>
      <?php endforeach; ?>

    </div><!-- /admin-content -->
  </div><!-- /main -->
</div><!-- /admin-shell -->

<!-- ================= MODAL FORM ================= -->
<div class="modal fade" id="formModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" style="background:var(--panel);border:1px solid var(--rule);border-radius:2px;border-top:3px solid var(--accent)">
      <div class="modal-header border-bottom" style="border-color:var(--rule)!important">
        <div><h3 class="modal-title fs-6 mb-0" id="formTitle">Add record</h3>
          <span class="small-cap" id="formSub">Registrar's entry form</span></div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="entityForm" method="post" action="admin.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="task" id="formTask" value="">
        <input type="hidden" name="id" id="formId" value="">
        <input type="hidden" name="return_date" id="formDate" value="">
        <input type="hidden" name="return_exam" id="formExam" value="">
        <input type="hidden" name="return_class" id="formClass" value="">
        <div class="modal-body d-grid gap-3" id="formFields"></div>
        <div class="modal-footer border-top" style="border-color:var(--rule)!important">
          <button type="button" class="btn btn-line btn-sm" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-ink btn-sm"><i class="bi bi-check2"></i> Save record</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================= READER (notice / receipt preview) ================= -->
<div class="modal fade" id="viewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" style="background:var(--panel);border:1px solid var(--rule);border-radius:2px;border-top:3px solid var(--accent)">
      <div class="modal-header border-bottom" style="border-color:var(--rule)!important">
        <div><h3 class="modal-title fs-6 mb-0" id="viewTitle">Circular</h3>
          <span class="small-cap" id="viewMeta"></span></div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="print-area" id="viewBody" style="white-space:pre-line;color:var(--ink-2)"></div>
      </div>
      <div class="modal-footer border-top" style="border-color:var(--rule)!important">
        <button type="button" class="btn btn-line btn-sm" id="printView"><i class="bi bi-printer"></i> Print</button>
        <button type="button" class="btn btn-ink btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/admin_forms.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="assets/js/script.js"></script>
<script>
(function () {
  'use strict';
  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const MITM = window.MITM || {};
  const toast = MITM.toast || function () {};

  /* ---------------- clock ---------------- */
  const tick = () => {
    const el = $('#adminClock'); if (!el) return;
    const d = new Date();
    el.textContent = d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' }) + ' · ' +
                     d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  };
  tick(); setInterval(tick, 1000);

  /* ---------------- module switching (keeps the URL in step) ---------------- */
  function activate(id, push) {
    const link = $('.side-link[data-view="' + id + '"]');
    if (!link) return false;
    $$('.side-link[data-view]').forEach(l => l.classList.toggle('active', l === link));
    $$('.view').forEach(v => v.classList.toggle('active', v.id === 'view-' + id));
    const crumb = $('[data-crumb]');
    if (crumb) crumb.textContent = (link.querySelector('span') || {}).textContent || id;
    if (push && window.history && history.pushState) history.pushState({ view: id }, '', link.getAttribute('href'));
    if (window.__mitmResizeCharts) window.__mitmResizeCharts();
    return true;
  }

  $$('.side-link[data-view]').forEach(link => {
    link.addEventListener('click', e => {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
      e.preventDefault();
      activate(link.dataset.view, true);
      window.scrollTo({ top: 0, behavior: 'auto' });
    });
  });

  window.addEventListener('popstate', () => {
    const id = new URL(window.location.href).searchParams.get('view') || 'dashboard';
    activate(id, false);
  });

  document.addEventListener('click', e => {
    const jump = e.target.closest('[data-view-jump]');
    if (jump) {
      e.preventDefault();
      const link = $('.side-link[data-view="' + jump.dataset.viewJump + '"]');
      if (link) link.click();
    }
  });

  /* ---------------- global search → routes to a module ---------------- */
  const globalSearch = $('[data-global-search]');
  if (globalSearch) {
    globalSearch.addEventListener('keydown', e => {
      if (e.key !== 'Enter') return;
      const q = e.target.value.trim(); if (!q) return;
      const lower = q.toLowerCase();
      const map = { student: 'students', teacher: 'teachers', course: 'courses', subject: 'courses',
        routine: 'routines', attendance: 'attendance', result: 'results', fee: 'fees',
        notice: 'notices', setting: 'settings', dashboard: 'dashboard' };
      const key = Object.keys(map).find(k => lower.includes(k));
      const target = key ? map[key] : 'students';
      if (!activate(target, true)) { toast('That module is not available in this console scope.'); return; }
      const scope = $('#view-' + target + ' [data-search]');
      if (scope) { scope.value = q; scope.dispatchEvent(new Event('input')); scope.focus(); }
      e.target.value = '';
    });
    document.addEventListener('keydown', e => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); globalSearch.focus(); }
    });
  }

  /* ---------------- print the module that is on screen ---------------- */
  const printView = $('#printView');
  if (printView) printView.addEventListener('click', () => window.print());

  /* ---------------- auto-submitting filter forms ---------------- */
  document.addEventListener('change', e => {
    const el = e.target.closest('[data-autosubmit]');
    if (el && el.form && typeof el.form.requestSubmit === 'function') el.form.requestSubmit();
  });

  /* ---------------- charts ---------------- */
  const charts = [];
  const v = n => getComputedStyle(document.documentElement).getPropertyValue(n).trim();

  function buildCharts() {
    const data = window.MITM_CHARTS;
    if (charts.length || typeof Chart === 'undefined' || !data || !Chart.defaults) return;
    try {
      drawCharts(data);
    } catch (err) {
      // A missing or broken Chart.js build must never take the console down with it.
      console.warn('Charts could not be drawn:', err);
    }
  }

  function drawCharts(data) {
    Chart.defaults.font.family = 'Archivo, sans-serif';
    Chart.defaults.font.size = 11;
    Chart.defaults.color = v('--muted');

    const grid = { color: v('--rule') };
    const ticks = { color: v('--muted'), font: { size: 10 } };

    const enrolment = $('#chartEnrolment');
    if (enrolment) charts.push(new Chart(enrolment, {
      type: 'line',
      data: {
        labels: data.enrolment.labels,
        datasets: [{
          label: 'Students on roll',
          data: data.enrolment.data,
          borderColor: v('--accent'), backgroundColor: v('--accent-soft'),
          fill: true, tension: .35, borderWidth: 2,
          pointRadius: 3, pointBackgroundColor: v('--panel'), pointBorderColor: v('--accent'), pointBorderWidth: 2
        }]
      },
      options: {
        maintainAspectRatio: false, plugins: { legend: { display: false } },
        scales: { x: { grid: { display: false }, ticks }, y: { grid, ticks, beginAtZero: true } }
      }
    }));

    const attendance = $('#chartAttendance');
    if (attendance) charts.push(new Chart(attendance, {
      type: 'doughnut',
      data: {
        labels: data.attendance.labels,
        datasets: [{ data: data.attendance.data,
          backgroundColor: [v('--green'), v('--red'), v('--accent')],
          borderColor: v('--panel'), borderWidth: 3, hoverOffset: 8 }]
      },
      options: {
        maintainAspectRatio: false, cutout: '66%',
        plugins: {
          legend: { position: 'bottom', labels: { color: v('--ink-2'), boxWidth: 10, padding: 14, font: { size: 11 } } },
          tooltip: { callbacks: { label: c => ' ' + c.label + ': ' + c.parsed + '%' } }
        }
      }
    }));

    const fees = $('#chartFees');
    if (fees) charts.push(new Chart(fees, {
      type: 'bar',
      data: {
        labels: data.fees.labels,
        datasets: [{ label: '₹ lakh', data: data.fees.data,
          backgroundColor: v('--ink'), borderRadius: 1, barPercentage: .62,
          hoverBackgroundColor: v('--accent') }]
      },
      options: {
        maintainAspectRatio: false, plugins: { legend: { display: false } },
        scales: { x: { grid: { display: false }, ticks }, y: { grid, ticks, beginAtZero: true } }
      }
    }));

    const departments = $('#chartDepartments');
    if (departments) charts.push(new Chart(departments, {
      type: 'bar',
      data: {
        labels: data.departments.labels,
        datasets: [{ label: 'Students', data: data.departments.data,
          backgroundColor: [v('--accent'), v('--ink'), v('--ink-2'), v('--green'), v('--gold'), v('--muted')],
          borderRadius: 1, barPercentage: .7 }]
      },
      options: {
        indexAxis: 'y', maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { x: { grid, ticks, beginAtZero: true }, y: { grid: { display: false }, ticks } }
      }
    }));
  }

  window.__mitmRedrawCharts = function () {
    if (!charts.length) return;
    charts.forEach(c => c.destroy());
    charts.length = 0;
    buildCharts();
  };
  window.__mitmResizeCharts = function () {
    if (typeof Chart === 'undefined') return;
    requestAnimationFrame(() => charts.forEach(c => c.resize()));
  };

  buildCharts();

  /* ---------------- modal forms ---------------- */
  const modalEl = $('#formModal');
  const bsModal = modalEl && window.bootstrap ? new bootstrap.Modal(modalEl) : null;

  function fillForm(fields, record) {
    fields.querySelectorAll('[name]').forEach(el => {
      const name = el.getAttribute('name').replace(/\[\]$/, '');
      if (el.type === 'file' || el.type === 'submit' || el.type === 'button') return;

      const value = record ? record[name] : undefined;

      if (el.type === 'checkbox') {
        if (Array.isArray(value)) el.checked = value.map(String).includes(el.value);
        else if (record) el.checked = value === true || value === 1 || value === '1';
        return;
      }
      if (el.multiple) {
        const wanted = (Array.isArray(value) ? value : []).map(String);
        Array.from(el.options).forEach(o => { o.selected = wanted.includes(o.value); });
        return;
      }
      if (record) el.value = value === undefined || value === null ? '' : String(value);
    });
  }

  function buildSheetRows(fields, rows) {
    const host = fields.querySelector('[data-sheet-rows]');
    if (!host) return;
    host.textContent = '';
    (rows || []).forEach(row => {
      const tr = document.createElement('tr');

      const roll = document.createElement('td'); roll.className = 'tnum'; roll.textContent = row.roll_no;
      const name = document.createElement('td'); name.textContent = row.name;

      const statusCell = document.createElement('td');
      const select = document.createElement('select');
      select.className = 'form-select form-select-sm';
      select.name = 'status[' + row.student_id + ']';
      [['P', 'Present'], ['A', 'Absent'], ['L', 'Late']].forEach(([code, label]) => {
        const option = document.createElement('option');
        option.value = code; option.textContent = label;
        if (row.status === code) option.selected = true;
        select.appendChild(option);
      });
      statusCell.appendChild(select);

      const remarkCell = document.createElement('td');
      const remark = document.createElement('input');
      remark.className = 'form-control form-control-sm';
      remark.name = 'remark[' + row.student_id + ']';
      remark.maxLength = 160;
      remark.value = row.remark || '';
      remark.placeholder = 'Optional remark';
      remarkCell.appendChild(remark);

      tr.append(roll, name, statusCell, remarkCell);
      host.appendChild(tr);
    });
  }

  function openForm(key, record) {
    const tpl = document.querySelector('template[data-form="' + key + '"]');
    if (!tpl || !bsModal) return;

    const fields = $('#formFields');
    fields.textContent = '';
    fields.appendChild(tpl.content.cloneNode(true));

    const isEdit = !!(record && record.id);
    $('#formTask').value = tpl.dataset.task || '';
    $('#formId').value = isEdit ? record.id : '';
    $('#formTitle').textContent = isEdit && tpl.dataset.editTitle ? tpl.dataset.editTitle : (tpl.dataset.title || 'Add record');
    $('#formSub').textContent = tpl.dataset.sub || '';

    fillForm(fields, record || null);
    buildSheetRows(fields, record ? record.rows : null);

    // carry the filters the module is currently showing into the redirect
    const url = new URL(window.location.href);
    const carry = { date: '#formDate', exam: '#formExam', class: '#formClass' };
    Object.keys(carry).forEach(k => {
      const input = $(carry[k]);
      if (input) input.value = url.searchParams.get(k) || '';
    });

    bsModal.show();
  }

  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-modal]');
    if (!btn) return;
    e.preventDefault();
    let record = null;
    if (btn.dataset.record) {
      try { record = JSON.parse(btn.dataset.record); } catch (err) { record = null; }
    }
    openForm(btn.dataset.modal, record);
  });

  /* ---------------- attendance sheet editor ---------------- */
  document.addEventListener('click', async e => {
    const btn = e.target.closest('[data-sheet]');
    if (!btn) return;
    e.preventDefault();

    const params = new URLSearchParams({
      sheet: '1',
      subject_id: btn.dataset.subjectId || '',
      date: btn.dataset.date || '',
      period: btn.dataset.period || '',
      section: btn.dataset.section || '',
      course_id: btn.dataset.courseId || '',
      semester: btn.dataset.semester || ''
    });

    try {
      const response = await fetch('admin.php?' + params.toString(), { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
      if (!response.ok) throw new Error('Request failed');
      const data = await response.json();
      if (!data.rows || !data.rows.length) { toast('No students are enrolled in that section.'); return; }
      openForm('sheet', {
        subject_id: btn.dataset.subjectId, date: btn.dataset.date,
        period: btn.dataset.period, section: btn.dataset.section, rows: data.rows
      });
    } catch (err) {
      toast('The session could not be loaded.');
    }
  });

  /* ---------------- reader modal ---------------- */
  const viewModalEl = $('#viewModal');
  if (viewModalEl && window.bootstrap) {
    const viewModal = new bootstrap.Modal(viewModalEl);
    document.addEventListener('click', e => {
      const btn = e.target.closest('[data-view-record]');
      if (!btn) return;
      e.preventDefault();
      let record;
      try { record = JSON.parse(btn.dataset.viewRecord); } catch (err) { return; }
      $('#viewTitle').textContent = record.title || '';
      $('#viewMeta').textContent = record.meta || '';
      $('#viewBody').textContent = record.body || '';
      viewModal.show();
    });
  }

  /* ---------------- confirm destructive posts ---------------- */
  document.addEventListener('submit', e => {
    const form = e.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) e.preventDefault();
  });
})();
</script>
</body>
</html>
