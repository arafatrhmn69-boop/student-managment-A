<?php
declare(strict_types=1);

/**
 * Admin console — Programmes and subjects.
 *
 * @var array  $modules
 * @var string $view
 */

$courses = (new Course())->allWithCounts();
$subjects = (new Subject())->allWithDetails();

$levelTags = ['UG' => 'ug', 'PG' => 'pg', 'Diploma' => 'diploma'];
$levelByCourse = [];
foreach ($courses as $course) {
    $levelByCourse[(int) $course['id']] = $levelTags[(string) $course['level']] ?? 'ug';
}

$totalCredits = 0;
foreach ($subjects as $subject) {
    $totalCredits += (int) $subject['credits'];
}
$recordCount = count($courses) + count($subjects);
?>
<section class="view<?= $view === 'courses' ? ' active' : '' ?>" id="view-courses">
  <div class="view-head">
    <div><p class="kicker mb-2">Academics</p><h2>Courses &amp; subjects</h2>
      <p><?= count($courses) ?> programmes · <?= count($subjects) ?> subjects · <b data-result-count>0</b> shown.</p></div>
    <div class="d-flex gap-2 no-print">
      <button class="btn btn-line btn-sm" data-modal="subject"><i class="bi bi-plus-lg"></i> Add subject</button>
      <button class="btn btn-ink btn-sm" data-modal="course"><i class="bi bi-plus-lg"></i> Add course</button>
    </div>
  </div>

  <div class="panel" data-search-scope>
    <div class="panel-head">
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <div class="search-bar"><i class="bi bi-search"></i>
          <input class="form-control" data-search placeholder="Search code, title, department…"></div>
        <button class="filter-chip active" data-chip="all" type="button">All</button>
        <button class="filter-chip" data-chip="ug" type="button">Undergraduate</button>
        <button class="filter-chip" data-chip="pg" type="button">Postgraduate</button>
        <button class="filter-chip" data-chip="diploma" type="button">Diploma</button>
      </div>
      <span class="small-cap">Credit structure <?= e($academicYear) ?></span>
    </div>

    <!-- Programmes -->
    <div class="table-wrap">
      <table class="table-ledger">
        <thead><tr><th>Code</th><th>Course / subject</th><th>Department</th><th>Credits</th><th>Faculty</th><th>Intake</th><th>Status</th><th class="no-print" style="width:150px">Action</th></tr></thead>
        <tbody id="coursesBody">
          <?php foreach ($courses as $course): ?>
            <?php $record = $course; ?>
            <tr data-row data-tag="<?= e($levelByCourse[(int) $course['id']] ?? 'ug') ?>">
              <td class="tnum"><?= e($course['code']) ?></td>
              <td><b><?= e($course['name']) ?></b><div class="small-cap"><?= e($course['level']) ?> · <?= (int) $course['semesters'] ?> semesters · <?= (int) $course['student_count'] ?> students on roll</div></td>
              <td><?= e($course['department']) ?></td>
              <td class="num tnum"><?= (int) $course['credits'] ?></td>
              <td>—</td>
              <td class="tnum"><?= (int) $course['intake'] ?></td>
              <td><span class="chip chip-p">Running</span></td>
              <td class="no-print">
                <button class="btn btn-line btn-xs" data-modal="course" data-record="<?= json_attr($record) ?>">Edit</button>
                <form method="post" action="admin.php" class="d-inline"
                      data-confirm="Delete <?= e($course['short_name']) ?>? Its subjects and timetable slots are removed as well.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="task" value="delete_course">
                  <input type="hidden" name="id" value="<?= (int) $course['id'] ?>">
                  <button class="btn btn-line btn-xs" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if ($courses === []): ?>
            <tr><td colspan="8" class="text-center py-4">No programme has been created yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Subjects -->
    <div class="panel-head border-top">
      <div><h3 class="mb-0">Subjects</h3><span class="small-cap">Papers taught inside the programmes above</span></div>
      <span class="small-cap tnum"><?= count($subjects) ?> on record</span>
    </div>
    <div class="table-wrap">
      <table class="table-ledger">
        <thead><tr><th>Code</th><th>Course / subject</th><th>Department</th><th>Credits</th><th>Faculty</th><th>Intake</th><th>Status</th><th class="no-print" style="width:150px">Action</th></tr></thead>
        <tbody id="subjectsBody">
          <?php foreach ($subjects as $subject): ?>
            <?php $record = $subject; ?>
            <tr data-row data-tag="<?= e($levelByCourse[(int) $subject['course_id']] ?? 'ug') ?>">
              <td class="tnum"><?= e($subject['code']) ?></td>
              <td><b><?= e($subject['title']) ?></b><div class="small-cap"><?= e($subject['type']) ?> · Semester <?= (int) $subject['semester'] ?> · <?= e($subject['course_short']) ?></div></td>
              <td><?= e($subject['department']) ?></td>
              <td class="num tnum"><?= (int) $subject['credits'] ?></td>
              <td><?= e($subject['teacher_name'] ?? '—') ?></td>
              <td class="tnum"><?= (int) $subject['intake'] ?></td>
              <td>
                <?php if ($subject['status'] === 'Running'): ?>
                  <span class="chip chip-p">Running</span>
                <?php elseif ($subject['status'] === 'New'): ?>
                  <span class="chip chip-l">New</span>
                <?php else: ?>
                  <span class="chip chip-n">Archived</span>
                <?php endif; ?>
              </td>
              <td class="no-print">
                <button class="btn btn-line btn-xs" data-modal="subject" data-record="<?= json_attr($record) ?>">Edit</button>
                <form method="post" action="admin.php" class="d-inline"
                      data-confirm="Delete <?= e($subject['code']) ?>? Its attendance, results and timetable slots are removed as well.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="task" value="delete_subject">
                  <input type="hidden" name="id" value="<?= (int) $subject['id'] ?>">
                  <button class="btn btn-line btn-xs" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if ($subjects === []): ?>
            <tr><td colspan="8" class="text-center py-4">No subject has been created yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="panel-body border-top d-flex justify-content-between align-items-center no-print" data-empty style="display:none">
      <span class="small-cap">No courses or subjects match this filter.</span>
    </div>
    <div class="panel-head border-top" style="border-bottom:0">
      <span class="small-cap tnum">Showing <b data-result-count>0</b> of <?= $recordCount ?> records</span>
      <span class="small-cap">Total credits on offer · <?= $totalCredits ?></span>
    </div>
  </div>
</section>
