<?php
declare(strict_types=1);

/**
 * Admin console — Institution settings.
 *
 * @var array  $modules
 * @var string $view
 * @var array  $settings
 */

$adminModel = new Admin();
$admins = $adminModel->allOrdered();

$scopeModules = [
    'Registrar'        => 'Every module',
    'Accounts'         => 'Dashboard, fees',
    'Examination cell' => 'Dashboard, results',
];

$dbPath = Database::path();
$dbSize = Database::fileSize(); // already formatted, e.g. "1.1 MB"

$tableCounts = [];
$tables = [
    'students' => 'Students',
    'teachers' => 'Teachers',
    'courses' => 'Programmes',
    'subjects' => 'Subjects',
    'routines' => 'Timetable slots',
    'attendance' => 'Attendance marks',
    'results' => 'Result lines',
    'fees' => 'Fee invoices',
    'notices' => 'Notices',
];
foreach ($tables as $table => $label) {
    $tableCounts[$table] = [
        'label' => $label,
        'rows' => Database::connection()->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn(),
    ];
}
$rowTotal = 0;
foreach ($tableCounts as $info) {
    $rowTotal += (int) $info['rows'];
}
?>
<section class="view<?= $view === 'settings' ? ' active' : '' ?>" id="view-settings">
  <div class="view-head">
    <div><p class="kicker mb-2">Office</p><h2>Institution settings</h2>
      <p>Institute profile, academic session and console access. These values are used on the home page, the portals and the ID cards.</p></div>
  </div>

  <div class="grid-2" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1.25rem">
    <div class="panel">
      <div class="panel-head"><div><h3>Institute profile</h3><span class="small-cap">Shown on the home page and printed documents</span></div></div>
      <div class="panel-body">
        <form method="post" action="admin.php">
          <?= csrf_field() ?>
          <input type="hidden" name="task" value="save_settings">
          <div class="row g-3">
            <div class="col-12"><label class="form-label">Academic year</label>
              <input class="form-control" name="academic_year" value="<?= e((string) $settings['academic_year']) ?>" required></div>
            <div class="col-12"><label class="form-label">Current term</label>
              <input class="form-control" name="current_term" value="<?= e((string) $settings['current_term']) ?>" required></div>
            <div class="col-12"><label class="form-label">Principal</label>
              <input class="form-control" name="principal" value="<?= e((string) $settings['principal']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Founded in</label>
              <input class="form-control tnum" name="founded_year" value="<?= e((string) $settings['founded_year']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Placement rate (%)</label>
              <input class="form-control tnum" type="number" min="0" max="100" step="0.1" name="placement_rate" value="<?= e((string) $settings['placement_rate']) ?>" required></div>
            <div class="col-12"><label class="form-label">Accreditation</label>
              <input class="form-control" name="accreditation" value="<?= e((string) $settings['accreditation']) ?>" required></div>
            <div class="col-12"><label class="form-label">Accreditation cycle</label>
              <input class="form-control" name="accreditation_cycle" value="<?= e((string) $settings['accreditation_cycle']) ?>" required></div>
            <div class="col-12"><label class="form-label">Recruiting partners</label>
              <input class="form-control" name="recruiters" value="<?= e((string) $settings['recruiters']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Contact phone</label>
              <input class="form-control tnum" name="contact_phone" value="<?= e((string) $settings['contact_phone']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Contact email</label>
              <input class="form-control" type="email" name="contact_email" value="<?= e((string) $settings['contact_email']) ?>" required></div>
            <div class="col-12"><label class="form-label">Campus address</label>
              <input class="form-control" name="campus_address" value="<?= e((string) $settings['campus_address']) ?>" required></div>
          </div>
          <div class="d-flex justify-content-end mt-3">
            <button class="btn btn-ink" type="submit"><i class="bi bi-check2"></i> Save settings</button>
          </div>
        </form>
      </div>
    </div>

    <div class="d-flex flex-column gap-3">
      <div class="panel">
        <div class="panel-head"><div><h3>Console access</h3><span class="small-cap">Administrators and their scopes</span></div>
          <span class="chip chip-n"><?= count($admins) ?> accounts</span></div>
        <div class="table-wrap">
          <table class="table-ledger">
            <thead><tr><th>Name</th><th>Email</th><th>Scope</th><th>Modules</th></tr></thead>
            <tbody>
              <?php foreach ($admins as $account): ?>
                <tr<?= (int) $account['id'] === (int) $adminUser['id'] ? ' style="background:var(--paper-2)"' : '' ?>>
                  <td><b><?= e($account['name']) ?></b><?php if ((int) $account['id'] === (int) $adminUser['id']): ?> <span class="chip chip-p">You</span><?php endif; ?><div class="small-cap"><?= e($account['designation']) ?></div></td>
                  <td><?= e($account['email']) ?></td>
                  <td><?= e($account['role']) ?></td>
                  <td><?= e($scopeModules[$account['role']] ?? '—') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="panel-body border-top">
          <p class="small mb-0" style="color:var(--muted)">Scope decides which modules an account may open. Registrar has every module, Accounts sees the dashboard and fees, Examination cell sees the dashboard and results.</p>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head"><div><h3>Database</h3><span class="small-cap">SQLite file · created automatically</span></div>
          <span class="chip chip-n">SQLite <?= e((string) Database::connection()->query('SELECT sqlite_version()')->fetchColumn()) ?></span></div>
        <div class="panel-body">
          <div class="grid-2" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem">
            <div class="id-field"><span>File</span><b class="tnum" style="word-break:break-all"><?= e(basename($dbPath)) ?></b></div>
            <div class="id-field"><span>Size on disk</span><b class="tnum"><?= e($dbSize) ?></b></div>
            <div class="id-field"><span>Rows stored</span><b class="tnum"><?= number_format($rowTotal) ?></b></div>
            <div class="id-field"><span>Application</span><b class="tnum">v<?= e(APP_VERSION) ?></b></div>
          </div>
          <div class="table-wrap mt-3">
            <table class="table-ledger">
              <thead><tr><th>Table</th><th class="text-end">Rows</th></tr></thead>
              <tbody>
                <?php foreach ($tableCounts as $info): ?>
                  <tr><td><?= e($info['label']) ?></td><td class="num tnum"><?= number_format((int) $info['rows']) ?></td></tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
