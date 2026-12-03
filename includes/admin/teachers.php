<?php
declare(strict_types=1);

/**
 * Admin console — Teachers.
 *
 * @var array  $modules
 * @var string $view
 */

$teacherModel = new Teacher();
$teachers = $teacherModel->allWithStats();

$departmentLabels = [
    'cse'  => 'CSE',
    'ece'  => 'ECE',
    'mba'  => 'Management',
    'math' => 'Mathematics',
    'ds'   => 'Data Science',
    'ca'   => 'Computer Applications',
    'sci'  => 'Applied Sciences',
    'arch' => 'Architecture',
];

$departments = [];
$totalLoad = 0;
foreach ($teachers as $teacher) {
    $departments[(string) $teacher['department']] = true;
    $totalLoad += (int) $teacher['classes_per_week'];
}
$departments = array_keys($departments);
sort($departments);
?>
<section class="view<?= $view === 'teachers' ? ' active' : '' ?>" id="view-teachers">
  <div class="view-head">
    <div><p class="kicker mb-2">People</p><h2>Teachers</h2>
      <p><?= count($teachers) ?> faculty across <?= count($departments) ?> department<?= count($departments) === 1 ? '' : 's' ?> · <b data-result-count>0</b> shown.</p></div>
    <button class="btn btn-ink btn-sm" data-modal="teacher"><i class="bi bi-plus-lg"></i> Add teacher</button>
  </div>

  <div class="panel" data-search-scope>
    <div class="panel-head">
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <div class="search-bar"><i class="bi bi-search"></i>
          <input class="form-control" data-search placeholder="Search name, staff ID, subject…"></div>
        <button class="filter-chip active" data-chip="all" type="button">All</button>
        <?php foreach ($departments as $department): ?>
          <?php $tag = dept_tag($department); ?>
          <button class="filter-chip" data-chip="<?= e($tag) ?>" type="button"><?= e($departmentLabels[$tag] ?? $department) ?></button>
        <?php endforeach; ?>
      </div>
      <span class="small-cap">Faculty register</span>
    </div>
    <div class="table-wrap">
      <table class="table-ledger">
        <thead><tr><th>Staff ID</th><th>Name</th><th>Department</th><th>Subjects</th><th>Classes / wk</th><th>Contact</th><th class="no-print" style="width:150px">Action</th></tr></thead>
        <tbody id="teachersBody">
          <?php foreach ($teachers as $teacher): ?>
            <?php
              $record = [
                  'id'          => (int) $teacher['id'],
                  'staff_id'    => $teacher['staff_id'],
                  'name'        => $teacher['name'],
                  'email'       => $teacher['email'],
                  'department'  => $teacher['department'],
                  'designation' => $teacher['designation'],
                  'phone'       => $teacher['phone'],
                  'subjects'    => $teacherModel->subjectIds((int) $teacher['id']),
              ];
            ?>
            <tr data-row data-tag="<?= e(dept_tag((string) $teacher['department'])) ?>">
              <td class="tnum"><?= e($teacher['staff_id']) ?></td>
              <td><div class="d-flex gap-2 align-items-center"><span class="avatar"><?= e(initials((string) $teacher['name'])) ?></span>
                <div><b><?= e($teacher['name']) ?></b><div class="small-cap"><?= e($teacher['designation']) ?></div></div></div></td>
              <td><?= e($teacher['department']) ?></td>
              <td><?= e($teacher['subject_codes'] ?? '—') ?></td>
              <td class="num tnum"><?= (int) $teacher['classes_per_week'] ?></td>
              <td><?= e($teacher['email']) ?><?php if ($teacher['phone'] !== ''): ?><div class="small-cap"><?= e($teacher['phone']) ?></div><?php endif; ?></td>
              <td class="no-print">
                <button class="btn btn-line btn-xs" data-modal="teacher" data-record="<?= json_attr($record) ?>">Edit</button>
                <form method="post" action="admin.php" class="d-inline"
                      data-confirm="Delete <?= e($teacher['name']) ?>? Their papers and timetable slots become unassigned.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="task" value="delete_teacher">
                  <input type="hidden" name="id" value="<?= (int) $teacher['id'] ?>">
                  <button class="btn btn-line btn-xs" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if ($teachers === []): ?>
            <tr><td colspan="7" class="text-center py-4">No faculty member has been added yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="panel-body border-top d-flex justify-content-between align-items-center no-print" data-empty style="display:none">
      <span class="small-cap">No faculty members match this filter.</span>
    </div>
    <div class="panel-head border-top" style="border-bottom:0">
      <span class="small-cap tnum">Showing <b data-result-count>0</b> of <?= count($teachers) ?> records</span>
      <span class="small-cap">Average load <?= count($teachers) > 0 ? e(number_format($totalLoad / count($teachers), 1)) : '0' ?> periods / week</span>
    </div>
  </div>
</section>
