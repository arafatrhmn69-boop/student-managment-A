<?php
declare(strict_types=1);

/**
 * Administrator sign-in screen of admin.php.
 *
 * The console is a separate entry point: it never shares a session with the
 * student / teacher portal, and the chosen scope decides which modules the
 * account may open.
 *
 * @var array<int, array{type: string, message: string}> $flashes
 */

$loginError = '';
$loginNotice = '';
foreach ($flashes as $message) {
    if ($message['type'] === 'error' && $loginError === '') {
        $loginError = $message['message'];
    } elseif ($message['type'] !== 'error' && $loginNotice === '') {
        $loginNotice = $message['message'];
    }
}
if ($loginNotice === '' && get('logged_out') === '1') {
    $loginNotice = 'The console has been locked. Sign in again to continue.';
}

$scopes = [
    'Registrar' => 'Registrar — full access',
    'Accounts' => 'Accounts — fees only',
    'Examination cell' => 'Examination cell — results only',
];
$selectedScope = get('scope');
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

<!-- ================= ADMIN LOGIN ================= -->
<div id="adminAuth" class="auth-shell">
  <aside class="auth-aside">
    <div>
      <a class="brand mb-4 d-inline-flex" href="index.php">
        <span class="brand-mark" style="border-color:#F6F1E7;color:#F6F1E7">M</span>
        <span class="brand-name text-white">Meridian Admin
          <span class="brand-sub d-block" style="color:#8E887C">Registrar's console</span></span>
      </a>
      <p class="kicker mt-4" style="color:#F0A24A">Restricted · staff only</p>
      <h1>The whole <em style="color:#F0A24A;font-style:italic">ledger</em>, in one console.</h1>
      <p style="color:#A8A296;max-width:44ch">Students, teachers, courses, attendance, results, fees and circulars —
        every table in the institute, with charts on top.</p>
      <ul>
        <li><i class="bi bi-check2"></i> 10 management modules with live search and filters</li>
        <li><i class="bi bi-check2"></i> Chart.js analytics for enrolment, attendance and fees</li>
        <li><i class="bi bi-check2"></i> Every form writes straight to SQLite through PDO</li>
      </ul>
    </div>
    <div class="position-relative">
      <hr class="rule-h" style="background:rgba(255,255,255,.15)">
      <p class="quote mb-3">“Nothing is entered twice, and nothing is entered twice without a date.”</p>
      <div class="d-flex gap-4 small-cap" style="color:#8E887C"><span>Session <?= e(academic_year_for(new DateTimeImmutable('today'))) ?></span><span>v<?= e(APP_VERSION) ?> · live</span></div>
    </div>
  </aside>

  <main class="auth-panel">
    <div class="auth-card">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
          <p class="kicker mb-2">Admin access</p>
          <h2 class="h-sec" style="font-size:1.9rem">Sign in to the console</h2>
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

      <form class="panel p-4" id="adminForm" method="post" action="admin.php" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="task" value="login">
        <div class="mb-3">
          <label class="form-label" for="aEmail">Administrator email</label>
          <div class="input-group"><span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input class="form-control" id="aEmail" name="email" type="email" value="registrar@meridian.edu" autocomplete="username" required></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="aPass">Password</label>
          <div class="input-group"><span class="input-group-text"><i class="bi bi-key"></i></span>
            <input class="form-control" id="aPass" name="password" type="password" value="admin123" autocomplete="current-password" required></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="aRole">Console scope</label>
          <select class="form-select" id="aRole" name="scope">
            <?php foreach ($scopes as $value => $label): ?>
              <option value="<?= e($value) ?>"<?= selected($selectedScope, $value) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <label class="d-flex gap-2 align-items-center small" style="color:var(--muted)">
            <input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
        </div>
        <button class="btn btn-ink w-100 justify-content-center" type="submit">Open console <i class="bi bi-arrow-right"></i></button>
        <div class="demo-note"><b>Admin demo:</b> registrar@meridian.edu · admin123 — checked against the SQLite database.</div>
      </form>

      <p class="small mt-4 mb-0" style="color:var(--muted)">
        Not an administrator? <a href="portal.php" style="color:var(--accent);font-weight:600">Go to the student &amp; teacher portal →</a>
      </p>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
</body>
</html>
