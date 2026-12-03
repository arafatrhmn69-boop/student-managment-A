<?php
declare(strict_types=1);

/**
 * Sign-in screen of portal.php.
 *
 * Rendered only when nobody is signed in. Both forms post to portal.php with
 * task=login; the tab that is active on load comes from ?tab= or #teacher.
 *
 * @var string $loginTab     'student' or 'teacher'
 * @var string $loginError   Message of the last failed attempt, if any
 * @var string $loginNotice  Informational message, if any
 */

$settings = (new Setting())->all();
$academicYear = $settings['academic_year'] ?? academic_year_for(new DateTimeImmutable('today'));
$currentTerm = $settings['current_term'] ?? term_for(new DateTimeImmutable('today'));
?>
<!DOCTYPE html>
<html lang="en" data-theme-default="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Student &amp; Teacher Portal — Meridian Institute</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700;1,9..144,500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body data-theme-default="light">

<!-- ================= AUTH ================= -->
<div id="authScreen" class="auth-shell">
  <aside class="auth-aside">
    <div>
      <a class="brand mb-4 d-inline-flex" href="index.php">
        <span class="brand-mark" style="border-color:#F6F1E7;color:#F6F1E7">M</span>
        <span class="brand-name text-white">Meridian Institute
          <span class="brand-sub d-block" style="color:#8E887C">Technology &amp; Management</span></span>
      </a>
      <p class="kicker mt-4" style="color:#F0A24A">Academic year <?= e($academicYear) ?> · <?= e($currentTerm) ?></p>
      <h1>The register, <em style="color:#F0A24A;font-style:italic">opened up</em>.</h1>
      <p style="color:#A8A296;max-width:44ch">One login for attendance, marks, fees and circulars — the same entries the registrar keeps, in real time.</p>
      <ul>
        <li><i class="bi bi-check2"></i> Attendance marked period by period, with caution notices at 75%</li>
        <li><i class="bi bi-check2"></i> Marks entered once, graded and published automatically</li>
        <li><i class="bi bi-check2"></i> Printable ID card, marksheet and fee receipts</li>
      </ul>
    </div>
    <div class="position-relative">
      <hr class="rule-h" style="background:rgba(255,255,255,.15)">
      <p class="quote mb-3">“Discipline recorded is opportunity measured.”</p>
      <div class="d-flex gap-4 small-cap" style="color:#8E887C">
        <span>Est. <?= e($settings['founded_year'] ?? '1962') ?></span><span>Pune, India</span><span>NAAC <?= e($settings['accreditation'] ?? 'A+') ?></span>
      </div>
    </div>
  </aside>

  <main class="auth-panel">
    <div class="auth-card" id="login">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
          <p class="kicker mb-2">Portal access</p>
          <h2 class="h-sec" style="font-size:1.9rem">Sign in to your ledger</h2>
        </div>
        <button class="icon-btn" data-theme-toggle type="button" aria-label="Switch theme"><i class="bi bi-moon-stars"></i></button>
      </div>

      <?php if ($loginError !== ''): ?>
        <div class="demo-note mt-0 mb-3" role="alert" style="border-left-color:var(--red);background:var(--red-soft)">
          <i class="bi bi-exclamation-triangle"></i> <?= e($loginError) ?>
        </div>
      <?php endif; ?>

      <?php if ($loginNotice !== ''): ?>
        <div class="demo-note mt-0 mb-3" role="status">
          <i class="bi bi-info-circle"></i> <?= e($loginNotice) ?>
        </div>
      <?php endif; ?>

      <div class="ledger-tabs" role="tablist">
        <button class="ledger-tab<?= $loginTab === 'student' ? ' active' : '' ?>" id="tabStudent" data-auth-tab="student" type="button" role="tab">Student login</button>
        <button class="ledger-tab<?= $loginTab === 'teacher' ? ' active' : '' ?>" id="tabTeacher" data-auth-tab="teacher" type="button" role="tab">Teacher login</button>
      </div>

      <!-- Student form -->
      <form class="panel p-4<?= $loginTab === 'student' ? '' : ' d-none' ?>" id="studentForm" data-auth-pane="student"
            method="post" action="portal.php#login" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="task" value="login">
        <input type="hidden" name="kind" value="student">
        <div class="mb-3">
          <label class="form-label" for="sRoll">Roll number</label>
          <div class="input-group"><span class="input-group-text"><i class="bi bi-person"></i></span>
            <input class="form-control tnum" id="sRoll" name="roll_no" value="MIT/24/1187" autocomplete="username" required></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="sPin">Portal PIN</label>
          <div class="input-group"><span class="input-group-text"><i class="bi bi-key"></i></span>
            <input class="form-control" id="sPin" name="pin" type="password" value="demo123" autocomplete="current-password" required></div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <label class="d-flex gap-2 align-items-center small" style="color:var(--muted)">
            <input type="checkbox" name="remember" value="1" checked> Keep me signed in</label>
          <a href="index.php#notices" class="small" style="color:var(--accent)">Forgot PIN?</a>
        </div>
        <button class="btn btn-ink w-100 justify-content-center" type="submit">Enter student dashboard <i class="bi bi-arrow-right"></i></button>
        <div class="demo-note"><b>Student demo:</b> MIT/24/1187 · PIN demo123 — checked against the SQLite database.</div>
      </form>

      <!-- Teacher form -->
      <form class="panel p-4<?= $loginTab === 'teacher' ? '' : ' d-none' ?>" id="teacherForm" data-auth-pane="teacher"
            method="post" action="portal.php#login" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="task" value="login">
        <input type="hidden" name="kind" value="teacher">
        <div class="mb-3">
          <label class="form-label" for="tId">Staff ID</label>
          <div class="input-group"><span class="input-group-text"><i class="bi bi-person-workspace"></i></span>
            <input class="form-control tnum" id="tId" name="staff_id" value="MIT-T-042" autocomplete="username" required></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="tPin">Portal PIN</label>
          <div class="input-group"><span class="input-group-text"><i class="bi bi-key"></i></span>
            <input class="form-control" id="tPin" name="pin" type="password" value="demo123" autocomplete="current-password" required></div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <label class="d-flex gap-2 align-items-center small" style="color:var(--muted)">
            <input type="checkbox" name="remember" value="1" checked> Keep me signed in</label>
          <a href="index.php#notices" class="small" style="color:var(--accent)">Forgot PIN?</a>
        </div>
        <button class="btn btn-ink w-100 justify-content-center" type="submit">Enter teacher dashboard <i class="bi bi-arrow-right"></i></button>
        <div class="demo-note"><b>Teacher demo:</b> MIT-T-042 · PIN demo123 — checked against the SQLite database.</div>
      </form>

      <p class="small mt-4 mb-0" style="color:var(--muted)">
        Need the registrar? <a href="admin.php" style="color:var(--accent);font-weight:600">Open the Admin console →</a>
      </p>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
<script>
(function () {
  'use strict';
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  /* ---------- auth tabs ---------- */
  function showTab(key) {
    $$('[data-auth-tab]').forEach(t => t.classList.toggle('active', t.dataset.authTab === key));
    $$('[data-auth-pane]').forEach(p => p.classList.toggle('d-none', p.dataset.authPane !== key));
  }
  $$('[data-auth-tab]').forEach(tab => tab.addEventListener('click', () => showTab(tab.dataset.authTab)));
  if (location.hash === '#teacher') showTab('teacher');

  /* ---------- clear the pre-filled demo PIN as soon as the visitor starts typing ---------- */
  $$('input[name="pin"]').forEach(input => {
    input.addEventListener('focus', () => { if (input.value === 'demo123') input.select(); });
  });
})();
</script>
</body>
</html>
