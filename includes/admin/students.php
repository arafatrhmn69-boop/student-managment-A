<?php
declare(strict_types=1);

/**
 * Admin console — Students.
 *
 * @var array  $modules
 * @var string $view
 */

$students = (new Student())->allWithStats();

$shortCount = 0;
$dueCount = 0;
foreach ($students as $student) {
    if ((int) $student['periods_held'] > 0 && (float) $student['attendance_pct'] < Attendance::MINIMUM_PCT) {
        $shortCount++;
    }
    if ((float) $student['fee_due'] > 0) {
        $dueCount++;
    }
}
?>
<section class="view<?= $view === 'students' ? ' active' : '' ?>" id="view-students">
  <div class="view-head">
    <div><p class="kicker mb-2">People</p><h2>Students</h2>
      <p><?= number_format(count($students)) ?> on roll · <?= $shortCount ?> below <?= (int) Attendance::MINIMUM_PCT ?>% attendance · <?= $dueCount ?> with fee dues ·
        showing <b data-result-count>0</b> records in this view.</p></div>
    <div class="d-flex gap-2 no-print">
      <button class="btn btn-ink btn-sm" data-modal="student"><i class="bi bi-plus-lg"></i> Add student</button>
    </div>
  </div>

  <div class="panel" data-search-scope>
    <div class="panel-head">
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <div class="search-bar"><i class="bi bi-search"></i>
          <input class="form-control" data-search placeholder="Search name, roll, programme…"></div>
        <button class="filter-chip active" data-chip="all" type="button">All</button>
        <button class="filter-chip" data-chip="regular" type="button">In good standing</button>
        <button class="filter-chip" data-chip="dues" type="button">Fee dues</button>
        <button class="filter-chip" data-chip="short" type="button">Short attendance</button>
      </div>
      <span class="small-cap">Sorted by roll number</span>
    </div>
    <div class="table-wrap">
      <table class="table-ledger">
        <thead><tr>
          <th>Roll no.</th><th>Student</th><th>Programme</th><th>Section</th>
          <th>Attendance</th><th>Fee status</th><th>Guardian</th><th class="no-print" style="width:150px">Action</th>
        </tr></thead>
        <tbody id="studentsBody">
          <?php foreach ($students as $student): ?>
            <?php
              $held = (int) $student['periods_held'];
              $pct = (float) $student['attendance_pct'];
              $due = (float) $student['fee_due'];
              $isShort = $held > 0 && $pct < Attendance::MINIMUM_PCT;
              $tags = [];
              if ($due > 0) {
                  $tags[] = 'dues';
              }
              if ($isShort) {
                  $tags[] = 'short';
              }
              if ($tags === []) {
                  $tags[] = 'regular';
              }
              $record = [
                  'id'             => (int) $student['id'],
                  'roll_no'        => $student['roll_no'],
                  'name'           => $student['name'],
                  'email'          => $student['email'],
                  'course_id'      => (int) $student['course_id'],
                  'semester'       => (int) $student['semester'],
                  'section'        => $student['section'],
                  'batch_year'     => (int) $student['batch_year'],
                  'guardian_name'  => $student['guardian_name'],
                  'guardian_phone' => $student['guardian_phone'],
                  'phone'          => $student['phone'],
                  'blood_group'    => $student['blood_group'],
                  'hostel'         => $student['hostel'],
                  'library_no'     => $student['library_no'],
                  'status'         => $student['status'],
              ];
            ?>
            <tr data-row data-tag="<?= e(implode(' ', $tags)) ?>">
              <td class="tnum"><?= e($student['roll_no']) ?></td>
              <td><div class="d-flex gap-2 align-items-center"><?= avatar_html((string) $student['name'], student_photo($student)) ?>
                <div><b><?= e($student['name']) ?></b><div class="small-cap"><?= e($student['email']) ?></div></div></div></td>
              <td><?= e($student['course_short']) ?><div class="small-cap">Semester <?= (int) $student['semester'] ?> · batch <?= (int) $student['batch_year'] ?></div></td>
              <td class="tnum"><?= e($student['section']) ?></td>
              <td class="num tnum"<?= $isShort ? ' style="color:var(--red)"' : '' ?>><?= $held > 0 ? e(number_format($pct, 0)) . '%' : '—' ?></td>
              <td>
                <?php if ($due > 0): ?>
                  <span class="chip chip-due"><?= e(inr($due)) ?> due</span>
                <?php else: ?>
                  <span class="chip chip-paid">Paid</span>
                <?php endif; ?>
              </td>
              <td><?= e($student['guardian_name'] !== '' ? $student['guardian_name'] : '—') ?></td>
              <td class="no-print">
                <button class="btn btn-line btn-xs" data-modal="student" data-record="<?= json_attr($record) ?>">Edit</button>
                <form method="post" action="admin.php" class="d-inline"
                      data-confirm="Delete <?= e($student['name']) ?> (<?= e($student['roll_no']) ?>)? Their attendance, results and fees are removed as well.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="task" value="delete_student">
                  <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                  <button class="btn btn-line btn-xs" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if ($students === []): ?>
            <tr><td colspan="8" class="text-center py-4">No student has been enrolled yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="panel-body border-top d-flex justify-content-between align-items-center no-print" data-empty style="display:none">
      <span class="small-cap">No students match this filter.</span>
      <button class="filter-chip" type="button" onclick="this.closest('[data-search-scope]').querySelector('[data-search]').value='';this.closest('[data-search-scope]').querySelector('[data-search]').dispatchEvent(new Event('input'))">Clear search</button>
    </div>
    <div class="panel-head border-top" style="border-bottom:0">
      <span class="small-cap tnum">Showing <b data-result-count>0</b> of <?= number_format(count($students)) ?> records</span>
      <span class="small-cap">Every change is written to SQLite immediately</span>
    </div>
  </div>
</section>
