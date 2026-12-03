<?php
declare(strict_types=1);

/**
 * Admin console — Timetable.
 *
 * @var array  $modules
 * @var string $view
 */

$routineModel = new Routine();
$classes = $routineModel->classList();

$classOptions = [];
$slotCount = 0;
foreach ($classes as $row) {
    $courseId = (int) $row['course_id'];
    $semester = (int) $row['semester'];
    $section = (string) $row['section'];
    $key = $courseId . '|' . $semester . '|' . $section;
    $classOptions[$key] = [
        'key'       => $key,
        'course_id' => $courseId,
        'semester'  => $semester,
        'section'   => $section,
        'label'     => $row['course_short'] . ' · Semester ' . $semester . ' · ' . $section,
        'slots'     => (int) $row['slots'],
    ];
    $slotCount += (int) $row['slots'];
}

$selected = get('class');
if (!isset($classOptions[$selected])) {
    $selected = array_key_first($classOptions) ?? '';
}

$selectedClass = $selected !== '' ? $classOptions[$selected] : null;
$grid = $selectedClass !== null
    ? $routineModel->grid($selectedClass['course_id'], $selectedClass['semester'], $selectedClass['section'])
    : [];

$todayName = weekday_name(today());
?>
<section class="view<?= $view === 'routines' ? ' active' : '' ?>" id="view-routines">
  <div class="view-head">
    <div><p class="kicker mb-2">Academics</p><h2>Timetable</h2>
      <p><?= count($classOptions) ?> class<?= count($classOptions) === 1 ? '' : 'es' ?> · <?= $slotCount ?> scheduled periods per week.</p></div>
    <div class="d-flex gap-2 no-print align-items-end">
      <?php if ($classOptions !== []): ?>
        <form method="get" action="admin.php" class="d-flex gap-2 align-items-end">
          <input type="hidden" name="view" value="routines">
          <div><span class="small-cap d-block">Class</span>
            <select class="form-select form-select-sm" name="class" data-autosubmit>
              <?php foreach ($classOptions as $option): ?>
                <option value="<?= e($option['key']) ?>"<?= selected($selected, $option['key']) ?>><?= e($option['label']) ?></option>
              <?php endforeach; ?>
            </select></div>
          <noscript><button class="btn btn-line btn-sm" type="submit">Show</button></noscript>
        </form>
      <?php endif; ?>
      <button class="btn btn-ink btn-sm" data-modal="routine"><i class="bi bi-plus-lg"></i> Add period</button>
    </div>
  </div>

  <?php if ($selectedClass === null): ?>
    <div class="panel"><div class="panel-body"><p class="mb-0">No class has a timetable yet. Use “Add period” to create the first slot.</p></div></div>
  <?php else: ?>
    <div class="panel">
      <div class="panel-head">
        <div><h3>Weekly class routine · <?= e($selectedClass['label']) ?></h3>
          <span class="small-cap"><?= (int) $selectedClass['slots'] ?> periods scheduled · today's column is shaded</span></div>
        <span class="chip chip-n">Mon–Fri</span>
      </div>
      <div class="panel-body table-wrap">
        <div class="routine" id="routineGrid">
          <div class="r-head">Time</div>
          <?php foreach (Routine::DAYS as $day): ?>
            <div class="r-head" style="<?= $day === $todayName ? 'color:var(--accent)' : '' ?>"><?= e($day) ?><?= $day === $todayName ? ' · today' : '' ?></div>
          <?php endforeach; ?>

          <?php foreach (period_slots() as $period => $slot): ?>
            <div class="r-time"><?= e($slot[0]) ?><br><span style="color:var(--muted);font-weight:400"><?= e($slot[1]) ?></span></div>
            <?php foreach (Routine::DAYS as $day): ?>
              <?php $cell = $grid[$day][$period] ?? null; ?>
              <?php if ($cell === null): ?>
                <div class="<?= $day === $todayName ? 'today' : '' ?> r-free">Free</div>
              <?php else: ?>
                <?php
                  $record = [
                      'id'         => (int) $cell['id'],
                      'course_id'  => (int) $cell['course_id'],
                      'semester'   => (int) $cell['semester'],
                      'section'    => $cell['section'],
                      'day'        => $cell['day'],
                      'period'     => (int) $cell['period'],
                      'subject_id' => (int) $cell['subject_id'],
                      'teacher_id' => $cell['teacher_id'] !== null ? (int) $cell['teacher_id'] : '',
                      'room'       => $cell['room'],
                  ];
                ?>
                <div class="<?= $day === $todayName ? 'today' : '' ?> r-class">
                  <b><?= e($cell['subject_code']) ?></b>
                  <span><?= e($cell['room'] !== '' ? $cell['room'] : 'Room to be allotted') ?> · <?= e($cell['teacher_name'] ?? 'Faculty to be assigned') ?></span>
                  <div class="d-flex gap-1 mt-1 no-print">
                    <button class="btn btn-line btn-xs" data-modal="routine" data-record="<?= json_attr($record) ?>">Edit</button>
                    <form method="post" action="admin.php" class="d-inline"
                          data-confirm="Delete the <?= e($day) ?> period <?= (int) $period ?> slot of <?= e($cell['subject_code']) ?>?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="task" value="delete_routine">
                      <input type="hidden" name="id" value="<?= (int) $cell['id'] ?>">
                      <input type="hidden" name="return_class" value="<?= e($selected) ?>">
                      <button class="btn btn-line btn-xs" type="submit">Delete</button>
                    </form>
                  </div>
                </div>
              <?php endif; ?>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="panel-head border-top" style="border-bottom:0">
        <span class="small-cap"><?= e($selectedClass['label']) ?></span>
        <span class="small-cap">Free cells have no row in the timetable · “Add period” fills a slot</span>
      </div>
    </div>
  <?php endif; ?>
</section>
