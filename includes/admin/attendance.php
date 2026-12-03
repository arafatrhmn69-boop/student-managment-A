<?php
declare(strict_types=1);

/**
 * Admin console — Attendance register.
 *
 * @var array  $modules
 * @var string $view
 */

$attendanceModel = new Attendance();
$date = valid_date(get('date'), today()) ?? today();

$sessions = $attendanceModel->sessions($date);
$pending = $attendanceModel->pendingSessions($date);
$summary = $attendanceModel->dateSummary($date);
$below = $attendanceModel->studentsBelow();

$rows = [];
foreach ($sessions as $session) {
    $rows[] = [
        'period'        => (int) $session['period'],
        'section'       => (string) $session['section'],
        'subject_id'    => (int) $session['subject_id'],
        'subject_code'  => (string) $session['subject_code'],
        'subject_title' => (string) $session['subject_title'],
        'teacher_name'  => (string) ($session['teacher_name'] ?? '—'),
        'present'       => (int) $session['present'],
        'late'          => (int) $session['late'],
        'absent'        => (int) $session['absent'],
        'total'         => (int) $session['total'],
        'pct'           => (float) $session['pct'],
        'submitted'     => true,
        'course_id'     => 0,
        'semester'      => 0,
    ];
}
foreach ($pending as $session) {
    $rows[] = [
        'period'        => (int) $session['period'],
        'section'       => (string) $session['section'],
        'subject_id'    => (int) $session['subject_id'],
        'subject_code'  => (string) $session['subject_code'],
        'subject_title' => (string) $session['subject_title'],
        'teacher_name'  => (string) ($session['teacher_name'] ?? '—'),
        'present'       => 0,
        'late'          => 0,
        'absent'        => 0,
        'total'         => 0,
        'pct'           => 0.0,
        'submitted'     => false,
        'course_id'     => (int) $session['course_id'],
        'semester'      => (int) $session['semester'],
    ];
}
usort($rows, static fn (array $a, array $b): int => [$a['period'], $a['subject_code'], $a['section']] <=> [$b['period'], $b['subject_code'], $b['section']]);

$scheduled = count($sessions) + count($pending);
?>
<section class="view<?= $view === 'attendance' ? ' active' : '' ?>" id="view-attendance">
  <div class="view-head">
    <div><p class="kicker mb-2">Academics</p><h2>Attendance register</h2>
      <p>Period-wise submission for <?= e(fmt_date($date, 'd F Y')) ?> (<?= e(weekday_name($date)) ?>) · <b data-result-count>0</b> sessions.</p></div>
    <div class="d-flex gap-2 no-print align-items-end">
      <form method="get" action="admin.php" class="d-flex gap-2 align-items-end">
        <input type="hidden" name="view" value="attendance">
        <div><span class="small-cap d-block">Date</span>
          <input class="form-control form-control-sm tnum" type="date" name="date" value="<?= e($date) ?>" max="<?= e(today()) ?>" data-autosubmit></div>
        <noscript><button class="btn btn-line btn-sm" type="submit">Show</button></noscript>
      </form>
      <?php if ($date !== today()): ?>
        <a class="btn btn-line btn-sm" href="admin.php?view=attendance">Today</a>
      <?php endif; ?>
      <button class="btn btn-ink btn-sm" data-modal="attendance"><i class="bi bi-plus-lg"></i> Log exception</button>
    </div>
  </div>

  <div class="kpi-grid">
    <div class="kpi"><div class="kpi-label">Sessions submitted <i class="bi bi-check2-all"></i></div>
      <div class="kpi-value" data-count="<?= count($sessions) ?>">0</div><div class="kpi-delta up">of <?= $scheduled ?> scheduled</div></div>
    <div class="kpi"><div class="kpi-label">Present <i class="bi bi-person-check"></i></div>
      <div class="kpi-value" data-count="<?= (int) $summary['attended'] ?>">0</div><div class="kpi-delta up"><?= e(number_format((float) $summary['pct'], 1)) ?>% of marks</div></div>
    <div class="kpi"><div class="kpi-label">Absent <i class="bi bi-person-x"></i></div>
      <div class="kpi-value" data-count="<?= (int) $summary['absent'] ?>">0</div><div class="kpi-delta down"><?= (int) $summary['late'] ?> late arrivals</div></div>
    <div class="kpi"><div class="kpi-label">Below <?= (int) Attendance::MINIMUM_PCT ?>% <i class="bi bi-exclamation-triangle"></i></div>
      <div class="kpi-value" data-count="<?= count($below) ?>">0</div><div class="kpi-delta down">students restricted</div></div>
  </div>

  <div class="panel" data-search-scope>
    <div class="panel-head">
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <div class="search-bar"><i class="bi bi-search"></i>
          <input class="form-control" data-search placeholder="Search subject, faculty, section…"></div>
        <button class="filter-chip active" data-chip="all" type="button">All</button>
        <button class="filter-chip" data-chip="submitted" type="button">Submitted</button>
        <button class="filter-chip" data-chip="pending" type="button">Pending</button>
        <button class="filter-chip" data-chip="low" type="button">Below <?= (int) Attendance::MINIMUM_PCT ?>%</button>
      </div>
      <span class="small-cap">Day sheet · <?= e(fmt_date($date)) ?></span>
    </div>
    <div class="table-wrap">
      <table class="table-ledger">
        <thead><tr><th>Period</th><th>Time</th><th>Subject</th><th>Section</th><th>Faculty</th><th>Present</th><th>Absent</th><th>%</th><th>Status</th><th class="no-print" style="width:150px">Action</th></tr></thead>
        <tbody id="attendanceBody">
          <?php foreach ($rows as $row): ?>
            <?php
              $tags = $row['submitted'] ? 'submitted' : 'pending';
              if ($row['submitted'] && $row['pct'] < Attendance::MINIMUM_PCT) {
                  $tags .= ' low';
              }
            ?>
            <tr data-row data-tag="<?= e($tags) ?>">
              <td class="tnum"><?= $row['period'] ?></td>
              <td class="tnum"><?= e(period_range($row['period'])) ?></td>
              <td><b><?= e($row['subject_code']) ?> <?= e(str_limit($row['subject_title'], 26)) ?></b></td>
              <td class="tnum"><?= e($row['section']) ?></td>
              <td><?= e($row['teacher_name']) ?></td>
              <td class="num tnum"><?= $row['submitted'] ? $row['present'] + $row['late'] : '—' ?></td>
              <td class="num tnum"><?= $row['submitted'] ? $row['absent'] : '—' ?></td>
              <td class="num tnum"<?= $row['submitted'] && $row['pct'] < Attendance::MINIMUM_PCT ? ' style="color:var(--red)"' : '' ?>>
                <?= $row['submitted'] ? e(number_format($row['pct'], 1)) : '—' ?>
              </td>
              <td>
                <?php if (!$row['submitted']): ?>
                  <span class="chip chip-l">Pending</span>
                <?php elseif ($row['pct'] < Attendance::MINIMUM_PCT): ?>
                  <span class="chip chip-a">Below <?= (int) Attendance::MINIMUM_PCT ?>%</span>
                <?php else: ?>
                  <span class="chip chip-p">Submitted</span>
                <?php endif; ?>
              </td>
              <td class="no-print">
                <button class="btn btn-line btn-xs" type="button" data-sheet
                        data-subject-id="<?= $row['subject_id'] ?>" data-date="<?= e($date) ?>"
                        data-period="<?= $row['period'] ?>" data-section="<?= e($row['section']) ?>"
                        data-course-id="<?= $row['course_id'] ?>" data-semester="<?= $row['semester'] ?>">
                  <?= $row['submitted'] ? 'Edit' : 'Mark' ?>
                </button>
                <?php if ($row['submitted']): ?>
                  <form method="post" action="admin.php" class="d-inline"
                        data-confirm="Delete the <?= e($row['subject_code']) ?> · <?= e($row['section']) ?> session of <?= e(fmt_date($date)) ?> (period <?= $row['period'] ?>)?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="task" value="delete_session">
                    <input type="hidden" name="subject_id" value="<?= $row['subject_id'] ?>">
                    <input type="hidden" name="date" value="<?= e($date) ?>">
                    <input type="hidden" name="period" value="<?= $row['period'] ?>">
                    <input type="hidden" name="section" value="<?= e($row['section']) ?>">
                    <input type="hidden" name="return_date" value="<?= e($date) ?>">
                    <button class="btn btn-line btn-xs" type="submit">Delete</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if ($rows === []): ?>
            <tr><td colspan="10" class="text-center py-4">No period is scheduled on this day. Pick another date or log an exception.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="panel-body border-top d-flex justify-content-between align-items-center no-print" data-empty style="display:none">
      <span class="small-cap">No sessions match this filter.</span>
    </div>
    <div class="panel-head border-top" style="border-bottom:0">
      <span class="small-cap tnum"><b data-result-count>0</b> sessions listed</span>
      <span class="small-cap">Synced with the teacher portal · <?= e(date('H:i')) ?> IST</span>
    </div>
  </div>

  <?php if ($below !== []): ?>
    <div class="panel mt-3">
      <div class="panel-head">
        <div><h3>Students below <?= (int) Attendance::MINIMUM_PCT ?>%</h3><span class="small-cap">Caution list · overall attendance</span></div>
        <span class="chip chip-a"><?= count($below) ?> student<?= count($below) === 1 ? '' : 's' ?></span>
      </div>
      <div class="table-wrap">
        <table class="table-ledger">
          <thead><tr><th>Roll no.</th><th>Student</th><th>Class</th><th>Held</th><th>Attended</th><th>%</th><th>Guardian contact</th></tr></thead>
          <tbody>
            <?php foreach ($below as $student): ?>
              <tr>
                <td class="tnum"><?= e($student['roll_no']) ?></td>
                <td><b><?= e($student['name']) ?></b></td>
                <td class="tnum"><?= e($student['course_short']) ?> · Sem <?= (int) $student['semester'] ?> · <?= e($student['section']) ?></td>
                <td class="num tnum"><?= (int) $student['held'] ?></td>
                <td class="num tnum"><?= (int) $student['attended'] ?></td>
                <td class="num tnum" style="color:var(--red)"><?= e(number_format((float) $student['pct'], 1)) ?></td>
                <td><?= e($student['email']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</section>
