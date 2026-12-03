<?php
declare(strict_types=1);

/**
 * Signed-in portal dashboard (teacher or student).
 *
 * Included by portal.php, which has already authenticated the visitor and
 * prepared: $role, $userId, $view, $flashes, $teacher|$student, $subjects
 * and the small class helpers ($classKey, $pickClass, $classesForSubject).
 */

$settings = (new Setting())->all();
$academicYear = $settings['academic_year'] ?? academic_year_for(new DateTimeImmutable('today'));
$currentTerm = $settings['current_term'] ?? term_for(new DateTimeImmutable('today'));
$now = new DateTimeImmutable('now');
$hour = (int) $now->format('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

$isTeacher = $role === Auth::ROLE_TEACHER;

/** Finds one of the signed-in teacher's subjects. */
$ownSubject = static function (int $id) use ($subjects, $subjectModel): ?array {
    foreach ($subjects as $subject) {
        if ((int) $subject['id'] === $id) {
            return $subjectModel->findWithDetails($id);
        }
    }

    return null;
};

/* ==================================================================
 | Teacher data
 * ================================================================== */
$attSubject = $attClasses = $attClass = $attRoster = $attSheet = null;
$attDate = today();
$attPeriod = 1;
$attPeriods = [];
$marksSubject = $marksClasses = $marksClass = $marksRoster = $marksRows = null;
$marksExam = '';
$examOptions = [];
$routineClasses = $routineClass = $routineGrid = null;
$routineCount = 0;
$todayPeriods = [];

if ($isTeacher) {
    $firstSubjectId = isset($subjects[0]) ? (int) $subjects[0]['id'] : 0;

    /* ---- attendance sheet ---- */
    $attSubject = $ownSubject(get_int('subject_id')) ?? $ownSubject($firstSubjectId);
    $attDate = valid_date(get('date'), today()) ?? today();
    if ($attSubject !== null) {
        $attClasses = $classesForSubject($attSubject);
        $attClass = $pickClass($attClasses, get('class'));

        if ($attClass !== null) {
            $attPeriods = $routineModel->periodsOn(
                (int) $attClass['course_id'],
                (int) $attClass['semester'],
                (string) $attClass['section'],
                weekday_name($attDate),
                (int) $attSubject['id']
            );
            $attPeriod = get_int('period');
            if ($attPeriod < 1 || $attPeriod > 6) {
                $attPeriod = $attPeriods[0] ?? 1;
            }

            $attRoster = $studentModel->roster(
                (int) $attClass['course_id'],
                (int) $attClass['semester'],
                (string) $attClass['section']
            );
            $attSheet = $attendanceModel->sheet(
                (int) $attSubject['id'],
                $attDate,
                $attPeriod,
                (string) $attClass['section']
            );
        }
    }

    /* ---- marks entry ---- */
    $examOptions = $resultModel->exams();
    $marksSubject = $ownSubject(get_int('subject_id')) ?? $ownSubject($firstSubjectId);
    $marksExam = get('exam');
    if ($marksExam === '') {
        $marksExam = $resultModel->latestExam() ?? ('End-semester ' . date('Y'));
    }
    if ($marksSubject !== null) {
        $marksClasses = $classesForSubject($marksSubject);
        $marksClass = $pickClass($marksClasses, get('class'));

        if ($marksClass !== null) {
            $marksRoster = $studentModel->roster(
                (int) $marksClass['course_id'],
                (int) $marksClass['semester'],
                (string) $marksClass['section']
            );
            $marksRows = $resultModel->marksFor(
                (int) $marksSubject['id'],
                $marksExam,
                (int) $marksClass['course_id'],
                (int) $marksClass['semester'],
                (string) $marksClass['section']
            );
        }
    }

    /* ---- weekly routine ---- */
    $routineClasses = $routineModel->classesForTeacher($userId);
    if ($routineClasses === []) {
        foreach ($subjects as $subject) {
            foreach ($classesForSubject($subject) as $class) {
                $routineClasses[$classKey($class)] = $class;
            }
        }
        $routineClasses = array_values($routineClasses);
    }
    $routineClass = $pickClass($routineClasses, get('class'));
    if ($routineClass !== null) {
        $routineGrid = $routineModel->grid(
            (int) $routineClass['course_id'],
            (int) $routineClass['semester'],
            (string) $routineClass['section']
        );
        $routineCount = $routineModel->periodsPerWeek(
            (int) $routineClass['course_id'],
            (int) $routineClass['semester'],
            (string) $routineClass['section']
        );
    }

    $todayPeriods = $routineModel->teacherOn(weekday_name(today()), $userId);
}

/* ==================================================================
 | Student data
 * ================================================================== */
$attendanceSummary = $subjectWise = $monthly = $recentAttendance = [];
$monthSummary = ['held' => 0, 'present' => 0, 'late' => 0, 'absent' => 0, 'attended' => 0, 'pct' => 0.0];
$labSummary = ['held' => 0, 'attended' => 0, 'pct' => 0.0, 'label' => 'Laboratory'];
$examList = [];
$marksheet = [];
$feeRows = $feeSummary = [];
$notices = [];
$nextClass = null;
$creditsEarned = 0;

if (!$isTeacher) {
    $attendanceSummary = $attendanceModel->studentSummary($userId);
    $subjectWise = $attendanceModel->subjectWise($userId);
    $monthly = $attendanceModel->monthly($userId, 6);
    $recentAttendance = $attendanceModel->recentForStudent($userId, 10);

    $monthStart = $now->modify('first day of this month')->format('Y-m-d');
    $monthSummary = $attendanceModel->studentSummary($userId, $monthStart, today());

    $labHeld = 0;
    $labAttended = 0;
    foreach ($subjectWise as $row) {
        if ($row['type'] === 'Practical') {
            $labHeld += (int) $row['held'];
            $labAttended += (int) $row['attended'];
        }
    }
    if ($labHeld > 0) {
        $labSummary = [
            'held' => $labHeld,
            'attended' => $labAttended,
            'pct' => round($labAttended / $labHeld * 100, 1),
            'label' => 'Laboratory',
        ];
    } else {
        $last30 = $attendanceModel->studentSummary($userId, $now->modify('-30 days')->format('Y-m-d'), today());
        $labSummary = [
            'held' => $last30['held'],
            'attended' => $last30['attended'],
            'pct' => $last30['pct'],
            'label' => 'Last 30 days',
        ];
    }

    $examList = $resultModel->exams();
    $marksheet = $resultModel->marksheet($userId, get('exam') !== '' ? get('exam') : null);
    $creditsEarned = $resultModel->creditsEarned($userId);

    $feeRows = $feeModel->forStudent($userId);
    $feeSummary = $feeModel->summary($userId);
    $notices = $noticeModel->forStudents(12);

    $nextClass = $routineModel->nextForClass(
        (int) $student['course_id'],
        (int) $student['semester'],
        (string) $student['section'],
        $now
    );
}

/** Counts of the attendance sheet as currently saved. */
$sheetCounts = ['P' => 0, 'A' => 0, 'L' => 0];
if (is_array($attRoster)) {
    foreach ($attRoster as $row) {
        $status = $attSheet[(int) $row['id']]['status'] ?? 'P';
        $sheetCounts[$status] = ($sheetCounts[$status] ?? 0) + 1;
    }
}

$paneMap = $isTeacher
    ? ['attendance' => 't-attendance', 'marks' => 't-marks', 'routine' => 't-routine']
    : ['id' => 's-id', 'attendance' => 's-attendance', 'results' => 's-results', 'fees' => 's-fees', 'notices' => 's-notices'];
$activePane = $paneMap[$view];

$pageTitle = $isTeacher
    ? 'Teacher Portal — ' . APP_SHORT_NAME
    : 'Student Portal — ' . APP_SHORT_NAME;
?>
<!DOCTYPE html>
<html lang="en" data-theme-default="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700;1,9..144,500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body data-theme-default="light">

<!-- ================= DASHBOARD ================= -->
<div id="dashScreen">
  <div class="dash-topbar no-print">
    <a class="brand" href="index.php">
      <span class="brand-mark">M</span>
      <span class="brand-name">Meridian Portal<span class="brand-sub d-block"><?= e($currentTerm) ?> · <?= e($academicYear) ?></span></span>
    </a>
    <span class="chip chip-l ms-1" id="roleChip">
      <?php if ($isTeacher): ?>
        Teacher · <?= e(strtoupper(dept_tag((string) $teacher['department']))) ?>
      <?php else: ?>
        Student · <?= e($student['course_short']) ?> Sem <?= (int) $student['semester'] ?>
      <?php endif; ?>
    </span>
    <div class="ms-auto d-flex align-items-center gap-2">
      <span class="small-cap d-none d-md-inline" id="clockTop"><?= e($now->format('H:i')) ?> IST</span>
      <button class="icon-btn" data-theme-toggle type="button" aria-label="Switch theme"><i class="bi bi-moon-stars"></i></button>
      <a class="btn btn-line btn-sm" href="portal.php?logout=1" data-signout><i class="bi bi-box-arrow-right"></i> <span class="d-none d-sm-inline">Sign out</span></a>
    </div>
  </div>

  <div class="dash-body">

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
        <button type="button" class="btn-close" style="font-size:.6rem" aria-label="Dismiss"
                onclick="this.parentElement.remove()"></button>
      </div>
    <?php endforeach; ?>

    <?php if ($isTeacher): ?>
    <!-- ===== TEACHER ===== -->
    <section id="teacherDash">
      <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
          <p class="kicker mb-2">Teacher dashboard · <?= e($teacher['department']) ?></p>
          <h1 class="dash-title"><?= e($greeting) ?>, <span id="tName"><?= e($teacher['name']) ?></span></h1>
          <p class="mb-0" style="color:var(--muted);font-size:.9rem">
            Staff ID <?= e($teacher['staff_id']) ?> ·
            <?php if ($todayPeriods === []): ?>
              no classes scheduled today<?= isset($subjects[0]) ? ' · ' . count($subjects) . ' paper' . (count($subjects) === 1 ? '' : 's') . ' this term' : '' ?>
            <?php else: ?>
              <?= count($todayPeriods) ?> class<?= count($todayPeriods) === 1 ? '' : 'es' ?> today ·
              first period <?= e(period_slots()[(int) $todayPeriods[0]['period']][0] ?? '') ?>, <?= e($todayPeriods[0]['room']) ?>
            <?php endif; ?>
          </p>
        </div>
        <div class="d-flex gap-2 no-print">
          <a class="btn btn-line btn-sm" href="portal.php?view=marks"><i class="bi bi-award"></i> Marks entry</a>
          <button class="btn btn-ink btn-sm" data-print="#teacherSheet"><i class="bi bi-printer"></i> Print sheet</button>
        </div>
      </div>

      <div class="pill-nav no-print" id="teacherPills">
        <button class="<?= $view === 'attendance' ? 'active' : '' ?>" data-pane="t-attendance" type="button">Daily attendance</button>
        <button class="<?= $view === 'marks' ? 'active' : '' ?>" data-pane="t-marks" type="button">Exam marks entry</button>
        <button class="<?= $view === 'routine' ? 'active' : '' ?>" data-pane="t-routine" type="button">Weekly routine</button>
      </div>

      <!-- Attendance sheet -->
      <div id="t-attendance" data-pane-body class="<?= $view === 'attendance' ? '' : 'd-none' ?>">
        <div class="panel" id="teacherSheet">
          <?php if ($attSubject === null || $attClass === null): ?>
            <div class="panel-body">
              <p class="mb-0">No subject has been allotted to your account yet. The registrar can assign papers from the Admin console.</p>
            </div>
          <?php else: ?>
            <div class="panel-head">
              <form class="d-flex flex-wrap gap-3 align-items-center" method="get" action="portal.php">
                <input type="hidden" name="view" value="attendance">
                <div><span class="small-cap d-block">Subject</span>
                  <select class="form-select form-select-sm" style="min-width:230px" name="subject_id" data-autosubmit>
                    <?php foreach ($subjects as $subject): ?>
                      <option value="<?= (int) $subject['id'] ?>"<?= selected($attSubject['id'], $subject['id']) ?>>
                        <?= e($subject['code']) ?> · <?= e($subject['title']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select></div>
                <div><span class="small-cap d-block">Date</span>
                  <input class="form-control form-control-sm tnum" type="date" id="attDate" name="date"
                         value="<?= e($attDate) ?>" max="<?= e(today()) ?>" data-autosubmit></div>
                <div><span class="small-cap d-block">Section</span>
                  <select class="form-select form-select-sm" name="class" data-autosubmit>
                    <?php foreach ($attClasses as $class): ?>
                      <option value="<?= e($classKey($class)) ?>"<?= selected($classKey($attClass), $classKey($class)) ?>>
                        <?= e($class['section']) ?> · <?= e($class['course_short']) ?> Sem <?= (int) $class['semester'] ?>
                      </option>
                    <?php endforeach; ?>
                  </select></div>
                <div><span class="small-cap d-block">Period</span>
                  <select class="form-select form-select-sm tnum" name="period" data-autosubmit>
                    <?php foreach (period_slots() as $number => $slot): ?>
                      <option value="<?= $number ?>"<?= selected($attPeriod, $number) ?>>
                        <?= $number ?> · <?= e($slot[0]) ?>–<?= e($slot[1]) ?><?= in_array($number, $attPeriods, true) ? ' · scheduled' : '' ?>
                      </option>
                    <?php endforeach; ?>
                  </select></div>
                <noscript><button class="btn btn-line btn-sm" type="submit">Load sheet</button></noscript>
              </form>
              <div class="d-flex gap-2 no-print">
                <button class="filter-chip" type="button" id="allPresent">Mark all present</button>
                <button class="btn btn-ochre btn-sm" type="submit" form="attendanceForm"<?= $attRoster === [] ? ' disabled' : '' ?>>Submit sheet</button>
              </div>
            </div>

            <?php if ($attPeriods === []): ?>
              <div class="panel-body py-2 border-bottom">
                <span class="small-cap">No timetable slot for <?= e($attSubject['code']) ?> on <?= e(weekday_name($attDate)) ?> — you can still record a substitute session.</span>
              </div>
            <?php endif; ?>

            <form id="attendanceForm" method="post" action="portal.php">
              <?= csrf_field() ?>
              <input type="hidden" name="task" value="save_attendance">
              <input type="hidden" name="subject_id" value="<?= (int) $attSubject['id'] ?>">
              <input type="hidden" name="class" value="<?= e($classKey($attClass)) ?>">
              <input type="hidden" name="date" value="<?= e($attDate) ?>">
              <input type="hidden" name="period" value="<?= (int) $attPeriod ?>">

              <div class="table-wrap">
                <table class="table-ledger">
                  <thead><tr>
                    <th style="width:150px">Roll no.</th><th>Student name</th><th style="width:88px">Year</th>
                    <th style="width:250px">Status</th><th style="width:200px" class="no-print">Remark</th>
                  </tr></thead>
                  <tbody id="rosterBody">
                    <?php foreach ($attRoster as $row): ?>
                      <?php
                        $studentId = (int) $row['id'];
                        $saved = $attSheet[$studentId] ?? ['status' => 'P', 'remark' => ''];
                        $status = in_array($saved['status'], Attendance::STATUSES, true) ? $saved['status'] : 'P';
                        $labels = ['P' => 'Present', 'A' => 'Absent', 'L' => 'Late'];
                        $chips = ['P' => 'chip-p', 'A' => 'chip-a', 'L' => 'chip-l'];
                      ?>
                      <tr>
                        <td class="tnum"><?= e($row['roll_no']) ?></td>
                        <td><div class="d-flex gap-2 align-items-center"><?= avatar_html((string) $row['name'], student_photo($row)) ?><b><?= e($row['name']) ?></b></div></td>
                        <td class="tnum"><?= (int) $row['batch_year'] ?></td>
                        <td>
                          <input type="hidden" name="status[<?= $studentId ?>]" value="<?= e($status) ?>">
                          <div class="d-flex gap-1 no-print" data-status>
                            <?php foreach ($labels as $code => $label): ?>
                              <button type="button" class="filter-chip<?= $status === $code ? ' active' : '' ?>" data-s="<?= $code ?>"><?= $label ?></button>
                            <?php endforeach; ?>
                          </div>
                          <span class="chip <?= $chips[$status] ?> d-none d-print-inline"><?= $labels[$status] ?></span>
                        </td>
                        <td class="no-print"><input class="form-control form-control-sm" name="remark[<?= $studentId ?>]"
                              value="<?= e($saved['remark']) ?>" maxlength="160" placeholder="Optional remark"></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ($attRoster === []): ?>
                      <tr><td colspan="5" class="text-center py-4">No students are enrolled in this section.</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </form>

            <div class="panel-head border-top" style="border-bottom:0">
              <div class="d-flex gap-4 align-items-center flex-wrap">
                <span class="small-cap">Present <b class="tnum" id="cPresent" style="color:var(--green);font-size:1rem"><?= $sheetCounts['P'] ?></b></span>
                <span class="small-cap">Absent <b class="tnum" id="cAbsent" style="color:var(--red);font-size:1rem"><?= $sheetCounts['A'] ?></b></span>
                <span class="small-cap">Late <b class="tnum" id="cLate" style="color:var(--accent);font-size:1rem"><?= $sheetCounts['L'] ?></b></span>
                <div style="min-width:180px" class="d-none d-md-block">
                  <div class="small-cap mb-1">Session turnout <b class="tnum" id="cPct" style="color:var(--ink)">
                    <?= count($attRoster) > 0 ? round($sheetCounts['P'] / count($attRoster) * 100) : 0 ?>%</b></div>
                  <div class="progress-rule"><span id="cBar" style="width:<?= count($attRoster) > 0 ? round($sheetCounts['P'] / count($attRoster) * 100) : 0 ?>%"></span></div>
                </div>
              </div>
              <span class="small-cap">Signature · <?= e($teacher['name']) ?></span>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Marks entry -->
      <div id="t-marks" data-pane-body class="<?= $view === 'marks' ? '' : 'd-none' ?>">
        <div class="panel">
          <?php if ($marksSubject === null || $marksClass === null): ?>
            <div class="panel-body">
              <p class="mb-0">No subject has been allotted to your account yet. The registrar can assign papers from the Admin console.</p>
            </div>
          <?php else: ?>
            <div class="panel-head">
              <form class="d-flex flex-wrap gap-3 align-items-center" method="get" action="portal.php">
                <input type="hidden" name="view" value="marks">
                <div><span class="small-cap d-block">Subject</span>
                  <select class="form-select form-select-sm" style="min-width:230px" name="subject_id" data-autosubmit>
                    <?php foreach ($subjects as $subject): ?>
                      <option value="<?= (int) $subject['id'] ?>"<?= selected($marksSubject['id'], $subject['id']) ?>>
                        <?= e($subject['code']) ?> · <?= e($subject['title']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select></div>
                <div><span class="small-cap d-block">Section</span>
                  <select class="form-select form-select-sm" name="class" data-autosubmit>
                    <?php foreach ($marksClasses as $class): ?>
                      <option value="<?= e($classKey($class)) ?>"<?= selected($classKey($marksClass), $classKey($class)) ?>>
                        <?= e($class['section']) ?> · <?= e($class['course_short']) ?> Sem <?= (int) $class['semester'] ?>
                      </option>
                    <?php endforeach; ?>
                  </select></div>
                <div><span class="small-cap d-block">Examination</span>
                  <input class="form-control form-control-sm" style="min-width:200px" name="exam" list="examOptions"
                         value="<?= e($marksExam) ?>" maxlength="80" data-autosubmit></div>
                <datalist id="examOptions">
                  <?php foreach ($examOptions as $option): ?>
                    <option value="<?= e($option['exam']) ?>"></option>
                  <?php endforeach; ?>
                </datalist>
                <noscript><button class="btn btn-line btn-sm" type="submit">Load marks</button></noscript>
              </form>
              <div class="d-flex gap-2 no-print">
                <button class="filter-chip" type="submit" form="marksForm" name="publish" value="0">Save draft</button>
                <button class="btn btn-ochre btn-sm" type="submit" form="marksForm" name="publish" value="1">Publish results</button>
              </div>
            </div>

            <div class="panel-body py-3 border-bottom">
              <h3 class="mb-1"><?= e($marksSubject['code']) ?> · <?= e($marksExam) ?> — marks entry</h3>
              <span class="small-cap">Theory /<?= (int) $marksSubject['max_theory'] ?> · Internal /<?= (int) $marksSubject['max_internal'] ?> · Auto-graded to a 10-point scale · Pass marks <?= Result::PASS_MARK ?></span>
            </div>

            <form id="marksForm" method="post" action="portal.php">
              <?= csrf_field() ?>
              <input type="hidden" name="task" value="save_marks">
              <input type="hidden" name="subject_id" value="<?= (int) $marksSubject['id'] ?>">
              <input type="hidden" name="class" value="<?= e($classKey($marksClass)) ?>">
              <input type="hidden" name="exam" value="<?= e($marksExam) ?>">

              <div class="table-wrap">
                <table class="table-ledger">
                  <thead><tr>
                    <th>Roll no.</th><th>Student</th><th style="width:110px">Theory /<?= (int) $marksSubject['max_theory'] ?></th>
                    <th style="width:110px">Internal /<?= (int) $marksSubject['max_internal'] ?></th><th style="width:90px">Total</th>
                    <th style="width:80px">Grade</th><th style="width:140px" class="no-print">Result</th>
                  </tr></thead>
                  <tbody id="marksBody"
                         data-max-theory="<?= (int) $marksSubject['max_theory'] ?>"
                         data-max-internal="<?= (int) $marksSubject['max_internal'] ?>">
                    <?php foreach ($marksRoster as $row): ?>
                      <?php
                        $studentId = (int) $row['id'];
                        $saved = $marksRows[$studentId] ?? null;
                      ?>
                      <tr data-roll="<?= e($row['roll_no']) ?>">
                        <td class="tnum"><?= e($row['roll_no']) ?></td><td><b><?= e($row['name']) ?></b></td>
                        <td><input class="form-control marks-input" type="number" min="0" max="<?= (int) $marksSubject['max_theory'] ?>"
                                   name="theory[<?= $studentId ?>]" value="<?= $saved !== null ? (int) $saved['theory'] : '' ?>" data-th></td>
                        <td><input class="form-control marks-input" type="number" min="0" max="<?= (int) $marksSubject['max_internal'] ?>"
                                   name="internal[<?= $studentId ?>]" value="<?= $saved !== null ? (int) $saved['internal'] : '' ?>" data-it></td>
                        <td class="num tnum" data-total><?= $saved !== null ? (int) $saved['total'] : '—' ?></td>
                        <td data-grade><?= $saved !== null ? grade_badge((string) $saved['grade']) : '—' ?></td>
                        <td data-result class="no-print"><?= $saved !== null ? result_chip((string) $saved['result']) : '<span class="small-cap">Not entered</span>' ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ($marksRoster === []): ?>
                      <tr><td colspan="7" class="text-center py-4">No students are enrolled in this section.</td></tr>
                    <?php endif; ?>
                  </tbody>
                  <tfoot><tr style="background:var(--paper-2)">
                    <td colspan="4" class="small-cap">Class average</td>
                    <td class="num tnum" id="avgTotal">—</td>
                    <td>—</td>
                    <td class="small-cap no-print">Pass marks <?= Result::PASS_MARK ?></td>
                  </tr></tfoot>
                </table>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <!-- Routine -->
      <div id="t-routine" data-pane-body class="<?= $view === 'routine' ? '' : 'd-none' ?>">
        <div class="panel">
          <?php if ($routineClass === null): ?>
            <div class="panel-body"><p class="mb-0">No class has been scheduled for you yet.</p></div>
          <?php else: ?>
            <div class="panel-head">
              <div>
                <h3>Weekly class routine · Semester <?= (int) $routineClass['semester'] ?>, <?= e($routineClass['section']) ?></h3>
                <span class="small-cap"><?= e($routineClass['course_short']) ?> · effective <?= e(fmt_date(today())) ?> · today's periods are shaded</span>
              </div>
              <div class="d-flex gap-2 align-items-center">
                <?php if (count($routineClasses) > 1): ?>
                  <form method="get" action="portal.php" class="d-flex gap-2 align-items-center">
                    <input type="hidden" name="view" value="routine">
                    <select class="form-select form-select-sm" name="class" data-autosubmit aria-label="Class">
                      <?php foreach ($routineClasses as $class): ?>
                        <option value="<?= e($classKey($class)) ?>"<?= selected($classKey($routineClass), $classKey($class)) ?>>
                          <?= e($class['section']) ?> · <?= e($class['course_short']) ?> Sem <?= (int) $class['semester'] ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <noscript><button class="btn btn-line btn-sm" type="submit">Show</button></noscript>
                  </form>
                <?php endif; ?>
                <span class="chip chip-n"><?= $routineCount ?> periods / week</span>
              </div>
            </div>
            <div class="panel-body table-wrap">
              <div class="routine" id="routineGrid">
                <div class="r-head">Time</div>
                <?php $todayName = weekday_name(today()); ?>
                <?php foreach (Routine::DAYS as $day): ?>
                  <div class="r-head" style="<?= $day === $todayName ? 'color:var(--accent)' : '' ?>"><?= $day ?><?= $day === $todayName ? ' · today' : '' ?></div>
                <?php endforeach; ?>

                <?php foreach (period_slots() as $number => $slot): ?>
                  <div class="r-time"><?= e($slot[0]) ?><br><span style="color:var(--muted);font-weight:400"><?= e($slot[1]) ?></span></div>
                  <?php foreach (Routine::DAYS as $day): ?>
                    <?php $cell = $routineGrid[$day][$number] ?? null; ?>
                    <?php if ($cell === null): ?>
                      <div class="<?= $day === $todayName ? 'today' : '' ?> r-free">Free</div>
                    <?php else: ?>
                      <div class="<?= $day === $todayName ? 'today' : '' ?> r-class">
                        <b><?= e($cell['subject_code']) ?></b>
                        <span><?= e($cell['room']) ?> · <?= e($cell['teacher_name'] ?? '—') ?></span>
                      </div>
                    <?php endif; ?>
                  <?php endforeach; ?>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <?php else: ?>
    <!-- ===== STUDENT ===== -->
    <?php
      $standing = attendance_standing((float) $attendanceSummary['pct']);
      $courseCredits = max(1, (int) $student['course_credits']);
      $creditPct = min(100, round($creditsEarned / $courseCredits * 100));
      $nextFee = $feeSummary['next'];
      $photoUrl = student_photo($student);
    ?>
    <section id="studentDash">
      <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
          <p class="kicker mb-2">Student dashboard · <?= e($student['course_short']) ?>, Semester <?= (int) $student['semester'] ?></p>
          <h1 class="dash-title"><?= e($student['name']) ?></h1>
          <p class="mb-0" style="color:var(--muted);font-size:.9rem">
            Roll <?= e($student['roll_no']) ?> · Section <?= e($student['section']) ?>
            <?php if ($student['guardian_name'] !== ''): ?> · Guardian: <?= e($student['guardian_name']) ?><?php endif; ?>
            <?php if ($student['hostel'] !== ''): ?> · <?= e($student['hostel']) ?><?php endif; ?>
          </p>
        </div>
        <div class="d-flex gap-2 no-print">
          <a class="btn btn-line btn-sm" href="portal.php?view=fees"><i class="bi bi-receipt"></i> Fee ledger</a>
          <button class="btn btn-ink btn-sm" id="printMark"><i class="bi bi-printer"></i> Print marksheet</button>
        </div>
      </div>

      <div class="pill-nav no-print" id="studentPills">
        <button class="<?= $view === 'id' ? 'active' : '' ?>" data-pane="s-id" type="button">ID card</button>
        <button class="<?= $view === 'attendance' ? 'active' : '' ?>" data-pane="s-attendance" type="button">Attendance</button>
        <button class="<?= $view === 'results' ? 'active' : '' ?>" data-pane="s-results" type="button">Exam results</button>
        <button class="<?= $view === 'fees' ? 'active' : '' ?>" data-pane="s-fees" type="button">Fees</button>
        <button class="<?= $view === 'notices' ? 'active' : '' ?>" data-pane="s-notices" type="button">Notices</button>
      </div>

      <!-- ID card -->
      <div id="s-id" data-pane-body class="<?= $view === 'id' ? '' : 'd-none' ?>">
        <div class="grid-id">
          <div>
            <div class="id-card print-area" id="idCard">
              <div class="id-head">
                <span class="brand-mark">M</span>
                <div><b>Meridian Institute</b><span>Technology &amp; Management · Est. <?= e($settings['founded_year'] ?? '1962') ?></span></div>
              </div>
              <div class="id-photo-row">
                <div class="id-photo">
                  <?php if ($photoUrl !== null): ?>
                    <img src="<?= e($photoUrl) ?>" alt="<?= e($student['name']) ?>">
                  <?php else: ?>
                    <?= e(initials((string) $student['name'])) ?>
                  <?php endif; ?>
                </div>
                <div>
                  <p class="id-name"><?= e($student['name']) ?></p>
                  <span class="chip chip-p mt-1">Valid · <?= e($currentTerm) ?></span>
                  <div class="small-cap mt-2" style="letter-spacing:.12em">Student identity card</div>
                </div>
              </div>
              <div class="id-fields">
                <div class="id-field"><span>Roll number</span><b class="tnum"><?= e($student['roll_no']) ?></b></div>
                <div class="id-field"><span>Programme</span><b><?= e($student['course_short']) ?></b></div>
                <div class="id-field"><span>Semester</span><b class="tnum"><?= (int) $student['semester'] ?> · Section <?= e(preg_replace('/^[A-Za-z-]+-/', '', (string) $student['section']) ?: $student['section']) ?></b></div>
                <div class="id-field"><span>Blood group</span><b><?= e($student['blood_group'] !== '' ? $student['blood_group'] : '—') ?></b></div>
                <div class="id-field"><span>Valid till</span><b class="tnum"><?= e(Student::validTill()) ?></b></div>
                <div class="id-field"><span>Library no.</span><b class="tnum"><?= e($student['library_no'] !== '' ? $student['library_no'] : '—') ?></b></div>
              </div>
              <div class="id-foot">
                <div><span class="small-cap d-block">Principal</span><b style="font-family:var(--font-display)"><?= e($settings['principal'] ?? 'Dr. R. K. Vaidya') ?></b></div>
                <canvas class="qr" id="qrCanvas" width="116" height="116" aria-label="Verification code"></canvas>
              </div>
              <div class="id-strip">If found · <?= e($settings['contact_phone'] ?? '') ?> · <?= e($settings['contact_email'] ?? '') ?></div>
            </div>
            <div class="d-flex gap-2 mt-3 no-print">
              <button class="btn btn-ink btn-sm flex-grow-1 justify-content-center" data-print="#idCard"><i class="bi bi-printer"></i> Print ID card</button>
              <a class="btn btn-line btn-sm" href="portal.php?view=results" title="Statement of marks" aria-label="Statement of marks"><i class="bi bi-file-earmark-text"></i></a>
            </div>
          </div>

          <div class="d-grid gap-3">
            <div class="panel">
              <div class="panel-head"><h3>Enrolment summary</h3><span class="chip chip-n"><?= e($currentTerm) ?></span></div>
              <div class="panel-body grid-3">
                <div class="ring-card">
                  <div class="ring" style="--p:<?= e($attendanceSummary['pct']) ?>;--ring-color:<?= $standing['color'] ?>"><div class="text-center"><b class="tnum"><?= round((float) $attendanceSummary['pct']) ?>%</b><small>Overall</small></div></div>
                  <div><span class="small-cap d-block">Attendance</span><b style="font-family:var(--font-display);font-size:1.05rem"><?= e($standing['label']) ?></b>
                    <p class="mb-0 small" style="color:var(--muted)"><?= (int) $attendanceSummary['attended'] ?> of <?= (int) $attendanceSummary['held'] ?> periods attended</p></div>
                </div>
                <div>
                  <span class="small-cap d-block mb-2">Credit progress</span>
                  <div class="d-flex justify-content-between small mb-1"><span>Completed</span><b class="tnum"><?= $creditsEarned ?> / <?= $courseCredits ?></b></div>
                  <div class="progress-rule mb-3"><span style="width:<?= $creditPct ?>%"></span></div>
                  <div class="d-flex justify-content-between small mb-1"><span>Term GPA</span><b class="tnum"><?= e(number_format((float) $marksheet['sgpa'], 1)) ?> / 10</b></div>
                  <div class="progress-rule"><span style="width:<?= min(100, round((float) $marksheet['sgpa'] * 10)) ?>%;background:var(--green)"></span></div>
                </div>
                <div>
                  <span class="small-cap d-block mb-2">Next up</span>
                  <?php if ($nextClass !== null): ?>
                    <div class="d-flex gap-2 mb-2"><i class="bi bi-clock" style="color:var(--accent)"></i><span class="small"><b><?= e($nextClass['subject_code']) ?> · <?= e($nextClass['room']) ?></b><br><?= e($nextClass['when']) ?> <?= e($nextClass['start_time']) ?></span></div>
                  <?php else: ?>
                    <div class="d-flex gap-2 mb-2"><i class="bi bi-clock" style="color:var(--accent)"></i><span class="small"><b>No class scheduled</b><br>Check the routine for your section.</span></div>
                  <?php endif; ?>
                  <?php if ($nextFee !== null): ?>
                    <div class="d-flex gap-2"><i class="bi bi-cash-coin" style="color:var(--red)"></i><span class="small"><b><?= e(inr((float) $nextFee['amount'] - (float) $nextFee['paid_amount'])) ?> due</b><br><?= e($nextFee['description']) ?> · <?= e(fmt_date((string) $nextFee['due_date'])) ?></span></div>
                  <?php else: ?>
                    <div class="d-flex gap-2"><i class="bi bi-cash-coin" style="color:var(--green)"></i><span class="small"><b>No dues pending</b><br>All invoices are settled.</span></div>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <div class="panel">
              <div class="panel-head"><h3>Attendance history · last <?= count($recentAttendance) ?> periods</h3>
                <span class="small-cap">Minimum required <?= (int) Attendance::MINIMUM_PCT ?>%</span></div>
              <div class="table-wrap">
                <table class="table-ledger">
                  <thead><tr><th>Date</th><th>Period</th><th>Subject</th><th>Faculty</th><th>Status</th></tr></thead>
                  <tbody>
                    <?php foreach ($recentAttendance as $row): ?>
                      <tr>
                        <td class="tnum"><?= e(fmt_date((string) $row['date'])) ?></td>
                        <td class="tnum"><?= (int) $row['period'] ?></td>
                        <td><?= e($row['subject_code']) ?> <?= e(str_limit((string) $row['subject_title'], 26)) ?></td>
                        <td><?= e($row['teacher_name'] ?? '—') ?></td>
                        <td><?= attendance_chip((string) $row['status']) ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ($recentAttendance === []): ?>
                      <tr><td colspan="5" class="text-center py-4">No attendance has been recorded for you yet.</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Attendance -->
      <div id="s-attendance" data-pane-body class="print-area <?= $view === 'attendance' ? '' : 'd-none' ?>">
        <div class="grid-3 mb-3">
          <div class="panel p-3"><div class="ring-card">
            <div class="ring" style="--p:<?= e($attendanceSummary['pct']) ?>;--ring-color:<?= $standing['color'] ?>"><div class="text-center"><b class="tnum"><?= round((float) $attendanceSummary['pct']) ?>%</b><small>Overall</small></div></div>
            <div><b style="font-family:var(--font-display)"><?= (int) $attendanceSummary['attended'] ?> / <?= (int) $attendanceSummary['held'] ?></b><p class="small mb-0" style="color:var(--muted)">Periods attended this term</p></div>
          </div></div>
          <div class="panel p-3"><div class="ring-card">
            <?php $monthStanding = attendance_standing((float) $monthSummary['pct']); ?>
            <div class="ring" style="--p:<?= e($monthSummary['pct']) ?>;--ring-color:<?= $monthStanding['color'] ?>"><div class="text-center"><b class="tnum"><?= round((float) $monthSummary['pct']) ?>%</b><small>This month</small></div></div>
            <div><b style="font-family:var(--font-display)"><?= e($now->format('F Y')) ?></b><p class="small mb-0" style="color:var(--muted)"><?= (int) $monthSummary['absent'] ?> absent · <?= (int) $monthSummary['late'] ?> late</p></div>
          </div></div>
          <div class="panel p-3"><div class="ring-card">
            <?php $labStanding = attendance_standing((float) $labSummary['pct']); ?>
            <div class="ring" style="--p:<?= e($labSummary['pct']) ?>;--ring-color:<?= $labStanding['color'] ?>"><div class="text-center"><b class="tnum"><?= round((float) $labSummary['pct']) ?>%</b><small><?= e($labSummary['label']) ?></small></div></div>
            <div><b style="font-family:var(--font-display)"><?= (int) $labSummary['attended'] ?> / <?= (int) $labSummary['held'] ?></b><p class="small mb-0" style="color:var(--muted)"><?= $labSummary['pct'] >= Attendance::MINIMUM_PCT ? 'Eligible for end-term' : 'Below the minimum requirement' ?></p></div>
          </div></div>
        </div>

        <div class="grid-2">
          <div class="panel">
            <div class="panel-head"><h3>Monthly attendance</h3><span class="small-cap"><?= e($academicYear) ?></span></div>
            <div class="panel-body d-grid gap-3">
              <?php foreach ($monthly as $month): ?>
                <div>
                  <div class="d-flex justify-content-between small mb-1"><span><?= e($month['label']) ?></span><b class="tnum"><?= e(number_format((float) $month['pct'], 0)) ?>%</b></div>
                  <div class="progress-rule"><span style="width:<?= e($month['pct']) ?>%;<?= $month['pct'] >= 90 ? 'background:var(--green)' : ($month['pct'] < Attendance::MINIMUM_PCT ? 'background:var(--red)' : '') ?>"></span></div>
                </div>
              <?php endforeach; ?>
              <?php if ($monthly === []): ?>
                <p class="mb-0 small" style="color:var(--muted)">No attendance has been recorded for you yet.</p>
              <?php endif; ?>
            </div>
          </div>

          <div class="panel">
            <div class="panel-head"><h3>Subject-wise standing</h3>
              <button class="btn btn-line btn-xs no-print" data-print="#s-attendance"><i class="bi bi-printer"></i> Statement</button></div>
            <div class="table-wrap">
              <table class="table-ledger">
                <thead><tr><th>Code</th><th>Subject</th><th>Held</th><th>Attended</th><th>%</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach ($subjectWise as $row): ?>
                    <tr>
                      <td class="tnum"><?= e($row['code']) ?></td>
                      <td><?= e(str_limit((string) $row['title'], 28)) ?></td>
                      <td class="tnum"><?= (int) $row['held'] ?></td>
                      <td class="tnum"><?= (int) $row['attended'] ?></td>
                      <td class="num tnum"><?= e(number_format((float) $row['pct'], 0)) ?></td>
                      <td><?= $row['pct'] >= Attendance::MINIMUM_PCT ? '<span class="chip chip-p">Clear</span>' : '<span class="chip chip-a">Short</span>' ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($subjectWise === []): ?>
                    <tr><td colspan="6" class="text-center py-4">No subject has recorded attendance yet.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Results -->
      <div id="s-results" data-pane-body class="<?= $view === 'results' ? '' : 'd-none' ?>">
        <div class="panel print-area" id="marksheet">
          <div class="panel-head">
            <div class="d-flex gap-3 align-items-center">
              <span class="brand-mark" style="width:44px;height:44px">M</span>
              <div><h3 class="mb-0">Statement of Marks · <?= e($marksheet['exam'] !== '' ? $marksheet['exam'] : 'No examination on record') ?></h3>
                <span class="small-cap">Meridian Institute of Technology &amp; Management · Semester <?= (int) $student['semester'] ?>, <?= e($student['course_name']) ?></span></div>
            </div>
            <div class="d-flex gap-2 align-items-center no-print">
              <?php if (count($examList) > 1): ?>
                <form method="get" action="portal.php" class="d-flex gap-2">
                  <input type="hidden" name="view" value="results">
                  <select class="form-select form-select-sm" name="exam" data-autosubmit aria-label="Examination">
                    <?php foreach ($examList as $option): ?>
                      <option value="<?= e($option['exam']) ?>"<?= selected($marksheet['exam'], $option['exam']) ?>><?= e($option['exam']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <noscript><button class="btn btn-line btn-sm" type="submit">Show</button></noscript>
                </form>
              <?php endif; ?>
              <span class="chip chip-n">Provisional</span>
              <button class="btn btn-ink btn-sm" data-print="#marksheet"><i class="bi bi-printer"></i> Print</button>
            </div>
          </div>
          <div class="panel-body">
            <div class="grid-3 mb-4 pb-3" style="border-bottom:1px solid var(--rule)">
              <div class="id-field"><span>Candidate</span><b><?= e($student['name']) ?></b></div>
              <div class="id-field"><span>Roll number</span><b class="tnum"><?= e($student['roll_no']) ?></b></div>
              <div class="id-field"><span>Examination</span><b class="tnum"><?= e($marksheet['exam'] !== '' ? $marksheet['exam'] : '—') ?></b></div>
              <div class="id-field"><span>Programme</span><b><?= e($student['course_name']) ?></b></div>
              <div class="id-field"><span>Seat number</span><b class="tnum"><?= e(Student::seatNumber($student)) ?></b></div>
              <div class="id-field"><span>Result date</span><b class="tnum"><?= e($marksheet['result_date'] !== null ? fmt_date((string) $marksheet['result_date'], 'd F Y') : '—') ?></b></div>
            </div>

            <?php if ($marksheet['rows'] === []): ?>
              <p class="mb-0">No result has been published for this examination yet. The examination cell publishes marks after moderation.</p>
            <?php else: ?>
              <div class="table-wrap">
                <table class="table-ledger">
                  <thead><tr>
                    <th>Subject code</th><th>Subject name</th><th style="width:80px">Max</th>
                    <th style="width:90px">Theory</th><th style="width:90px">Internal</th>
                    <th style="width:80px">Total</th><th style="width:80px">Grade</th><th style="width:90px">Result</th>
                  </tr></thead>
                  <tbody>
                    <?php foreach ($marksheet['rows'] as $row): ?>
                      <tr>
                        <td class="tnum"><?= e($row['code']) ?></td>
                        <td><?= e($row['title']) ?></td>
                        <td class="tnum"><?= (int) $row['max_theory'] + (int) $row['max_internal'] ?></td>
                        <td class="num tnum"><?= (int) $row['theory'] ?></td>
                        <td class="num tnum"><?= (int) $row['internal'] ?></td>
                        <td class="num tnum"><?= (int) $row['total'] ?></td>
                        <td><?= grade_badge((string) $row['grade']) ?></td>
                        <td><?= result_chip((string) $row['result']) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                  <tfoot><tr style="background:var(--paper-2)">
                    <td colspan="5" class="small-cap">Aggregate · <?= (int) $marksheet['total_max'] ?> maximum</td>
                    <td class="num tnum"><?= (int) $marksheet['total'] ?></td>
                    <td class="num tnum"><?= e(number_format((float) $marksheet['sgpa'], 2)) ?></td>
                    <td class="small-cap">SGPA</td>
                  </tr></tfoot>
                </table>
              </div>

              <div class="grid-3 mt-4 pt-3" style="border-top:1px solid var(--rule)">
                <div class="id-field"><span>Result</span><b style="color:<?= $marksheet['passed'] ? 'var(--green)' : 'var(--red)' ?>"><?= e($marksheet['result']) ?></b></div>
                <div class="id-field"><span>Rank in section</span><b class="tnum"><?= $marksheet['rank'] !== null ? (int) $marksheet['rank'] . ' of ' . (int) $marksheet['class_size'] : '—' ?></b></div>
                <div class="id-field"><span>Verified by</span><b>Controller of Examinations</b></div>
              </div>
              <p class="small mt-3 mb-0" style="color:var(--muted)">This is a computer-generated statement drawn from the institute's SQLite register. Grades follow the 10-point scale (O ≥ 90, A+ ≥ 80, A ≥ 70, B+ ≥ 60, B ≥ 50, C ≥ 40, below 40 is a fail).</p>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Fees -->
      <div id="s-fees" data-pane-body class="<?= $view === 'fees' ? '' : 'd-none' ?>">
        <div class="grid-id">
          <div class="d-grid gap-3">
            <div class="panel panel-accent">
              <div class="panel-body">
                <span class="small-cap d-block">Fees · <?= e($student['course_short']) ?> · <?= e($academicYear) ?></span>
                <div class="stat-num tnum mt-2" style="font-size:2.6rem"><?= e(inr((float) $feeSummary['billed'])) ?></div>
                <div class="d-flex justify-content-between small mt-3 mb-1"><span>Paid</span><b class="tnum" style="color:var(--green)"><?= e(inr((float) $feeSummary['paid'])) ?></b></div>
                <div class="progress-rule mb-3"><span style="width:<?= $feeSummary['billed'] > 0 ? round($feeSummary['paid'] / $feeSummary['billed'] * 100) : 0 ?>%;background:var(--green)"></span></div>
                <div class="d-flex justify-content-between small mb-1"><span>Outstanding</span><b class="tnum" style="color:<?= $feeSummary['due'] > 0 ? 'var(--red)' : 'var(--green)' ?>"><?= e(inr((float) $feeSummary['due'])) ?></b></div>
                <div class="progress-rule"><span style="width:<?= $feeSummary['billed'] > 0 ? round($feeSummary['due'] / $feeSummary['billed'] * 100) : 0 ?>%;background:var(--red)"></span></div>
                <?php if ($nextFee !== null): ?>
                  <div class="demo-note mb-0"><b>Due <?= e(fmt_date((string) $nextFee['due_date'], 'd F Y')) ?>.</b>
                    <?= $nextFee['due_date'] < today() ? 'This invoice is overdue — please settle it at the earliest.' : 'Payments made inside the term window carry no late fee.' ?></div>
                <?php else: ?>
                  <div class="demo-note mb-0"><b>All dues cleared.</b> Every invoice on your account is settled.</div>
                <?php endif; ?>
              </div>
            </div>
            <div class="panel p-3">
              <span class="small-cap d-block mb-2">Payment methods</span>
              <div class="d-grid gap-2 small">
                <div class="d-flex gap-2"><i class="bi bi-credit-card" style="color:var(--accent)"></i> UPI / net banking via the institute gateway</div>
                <div class="d-flex gap-2"><i class="bi bi-building" style="color:var(--accent)"></i> Accounts office, Block A · 10:00–16:00</div>
                <div class="d-flex gap-2"><i class="bi bi-file-earmark-text" style="color:var(--accent)"></i> Demand draft in favour of “Meridian Institute”</div>
              </div>
              <?php if ($nextFee !== null): ?>
                <form method="post" action="portal.php" class="mt-3">
                  <?= csrf_field() ?>
                  <input type="hidden" name="task" value="pay_fee">
                  <input type="hidden" name="fee_id" value="<?= (int) $nextFee['id'] ?>">
                  <button class="btn btn-ochre w-100 justify-content-center" type="submit">
                    Pay <?= e(inr((float) $nextFee['amount'] - (float) $nextFee['paid_amount'])) ?> now
                  </button>
                </form>
                <p class="small mt-2 mb-0" style="color:var(--muted)">Settles <?= e($nextFee['description']) ?> (<?= e($nextFee['invoice_no']) ?>). A receipt is issued immediately.</p>
              <?php else: ?>
                <button class="btn btn-line w-100 justify-content-center mt-3" type="button" disabled>No dues pending</button>
              <?php endif; ?>
            </div>
          </div>

          <div class="panel">
            <div class="panel-head">
              <div><h3>Fee ledger</h3><span class="small-cap">Account <?= e($student['roll_no']) ?> · all amounts in INR</span></div>
              <button class="btn btn-line btn-sm no-print" data-print="#s-fees"><i class="bi bi-printer"></i> Statement</button>
            </div>
            <div class="table-wrap">
              <table class="table-ledger">
                <thead><tr><th>Receipt</th><th>Description</th><th>Due date</th><th>Amount</th><th>Paid on</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach ($feeRows as $fee): ?>
                    <tr>
                      <td class="tnum"><?= e($fee['receipt_no'] ?? '—') ?></td>
                      <td><?= e($fee['description']) ?><div class="small-cap"><?= e($fee['invoice_no']) ?> · <?= e($fee['category']) ?></div></td>
                      <td class="tnum"><?= e(fmt_date((string) $fee['due_date'])) ?></td>
                      <td class="num tnum"><?= e(inr((float) $fee['amount'])) ?></td>
                      <td class="tnum"><?= e($fee['paid_date'] !== null ? fmt_date((string) $fee['paid_date']) : '—') ?></td>
                      <td>
                        <?= fee_status_chip((string) $fee['status'], (bool) $fee['is_overdue']) ?>
                        <?php if ($fee['status'] !== 'Paid'): ?>
                          <form method="post" action="portal.php" class="d-inline no-print">
                            <?= csrf_field() ?>
                            <input type="hidden" name="task" value="pay_fee">
                            <input type="hidden" name="fee_id" value="<?= (int) $fee['id'] ?>">
                            <button class="btn btn-line btn-xs ms-1" type="submit">Pay</button>
                          </form>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($feeRows === []): ?>
                    <tr><td colspan="6" class="text-center py-4">No invoice has been raised on your account.</td></tr>
                  <?php endif; ?>
                </tbody>
                <tfoot><tr style="background:var(--paper-2)">
                  <td colspan="3" class="small-cap">Total settled · <?= e(inr((float) $feeSummary['paid'])) ?> of <?= e(inr((float) $feeSummary['billed'])) ?></td>
                  <td class="num tnum"><?= e(inr((float) $feeSummary['billed'])) ?></td>
                  <td colspan="2" class="small-cap">Balance <?= e(inr((float) $feeSummary['due'])) ?></td>
                </tr></tfoot>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Notices -->
      <div id="s-notices" data-pane-body class="<?= $view === 'notices' ? '' : 'd-none' ?>">
        <div class="grid-id">
          <div class="panel panel-accent">
            <div class="panel-body">
              <span class="small-cap d-block mb-2">Addressed to you</span>
              <?php if ($attendanceSummary['pct'] < Attendance::MINIMUM_PCT): ?>
                <?php
                  $shortSubjects = [];
                  foreach ($subjectWise as $row) {
                      if ($row['pct'] < Attendance::MINIMUM_PCT) {
                          $shortSubjects[] = $row['code'] . ' (' . number_format((float) $row['pct'], 0) . '%)';
                      }
                  }
                ?>
                <h3 style="font-size:1.15rem">Caution notice · attendance below <?= (int) Attendance::MINIMUM_PCT ?>%</h3>
                <p class="small" style="color:var(--muted)">Your overall attendance stands at <?= e(number_format((float) $attendanceSummary['pct'], 1)) ?>%
                  <?= $shortSubjects !== [] ? ' — ' . e(implode(', ', $shortSubjects)) : '' ?>.
                  Two consecutive absences will restrict your examination eligibility.</p>
                <div class="d-flex gap-2">
                  <a class="btn btn-ink btn-sm" href="portal.php?view=attendance">View detail</a>
                  <a class="btn btn-line btn-sm" href="portal.php?view=results">Exam results</a>
                </div>
              <?php else: ?>
                <h3 style="font-size:1.15rem">Good standing · <?= e(number_format((float) $attendanceSummary['pct'], 1)) ?>% attendance</h3>
                <p class="small" style="color:var(--muted)">You are above the minimum requirement of <?= (int) Attendance::MINIMUM_PCT ?>% for every paper on record. Keep it that way — the class advisor is notified automatically if a paper slips below the threshold.</p>
                <div class="d-flex gap-2">
                  <a class="btn btn-ink btn-sm" href="portal.php?view=attendance">Attendance detail</a>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="bulletin">
            <div class="bulletin-row" style="grid-template-columns:88px 132px minmax(0,1fr) auto;background:var(--paper-2)">
              <span class="small-cap">Date</span><span class="small-cap">Category</span><span class="small-cap">Circular</span><span class="small-cap no-print">Action</span>
            </div>
            <?php foreach ($notices as $notice): ?>
              <div class="bulletin-row">
                <div class="bulletin-date"><b class="tnum"><?= e(date('d', strtotime((string) $notice['issued_on']))) ?></b><span><?= e(date('M', strtotime((string) $notice['issued_on']))) ?></span></div>
                <div><span class="tag <?= e(notice_tag_class((string) $notice['category'])) ?>"><?= e($notice['category']) ?></span></div>
                <div><div class="bulletin-title"><?= e($notice['title']) ?></div>
                  <div class="bulletin-sub"><?= e($notice['office']) ?> · <?= e($notice['audience']) ?></div></div>
                <div class="b-action no-print">
                  <button class="btn btn-line btn-xs" type="button"
                          data-notice="<?= json_attr([
                              'id'    => (int) $notice['id'],
                              'title' => $notice['title'],
                              'meta'  => $notice['ref_no'] . ' · ' . $notice['office'] . ' · ' . fmt_date((string) $notice['issued_on']),
                              'body'  => $notice['body'],
                              'tag'   => $notice['category'],
                          ]) ?>">Open</button>
                </div>
              </div>
            <?php endforeach; ?>
            <?php if ($notices === []): ?>
              <div class="bulletin-row"><div class="bulletin-date"><b class="tnum">—</b><span>&nbsp;</span></div>
                <div><span class="tag tag-admin">Office</span></div>
                <div><div class="bulletin-title">No circulars are live right now</div>
                  <div class="bulletin-sub">New notices appear here as soon as the registrar issues them.</div></div>
                <div class="b-action no-print"></div></div>
            <?php endif; ?>
            <div class="bulletin-foot"><span class="tnum"><?= count($notices) ?> circular<?= count($notices) === 1 ? '' : 's' ?> addressed to students</span>
              <a href="index.php#notices" class="small-cap no-print">Public notice board →</a></div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= NOTICE READER ================= -->
    <div class="modal fade" id="noticeModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background:var(--panel);border:1px solid var(--rule);border-radius:2px;border-top:3px solid var(--accent)">
          <div class="modal-header border-bottom" style="border-color:var(--rule)!important">
            <div>
              <span class="tag tag-acad" id="noticeModalTag">Academic</span>
              <h3 class="modal-title fs-6 mb-0 mt-2" id="noticeModalTitle">Circular</h3>
              <span class="small-cap" id="noticeModalMeta"></span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p class="mb-0" id="noticeModalBody" style="white-space:pre-line;color:var(--ink-2)"></p>
          </div>
          <div class="modal-footer border-top" style="border-color:var(--rule)!important">
            <button type="button" class="btn btn-ink btn-sm" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
<script>
(function () {
  'use strict';
  const $  = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const MITM = window.MITM || {};
  const toast = MITM.toast || function () {};
  const stateMap = { P: 'Present', A: 'Absent', L: 'Late' };
  const chipMap  = { P: 'chip-p',  A: 'chip-a',  L: 'chip-l' };
  const TAG_CLASSES = { Academic: 'tag-acad', Event: 'tag-event', Admin: 'tag-admin', Urgent: 'tag-urgent' };

  /* ---------- pane switching ---------- */
  const VIEW_BY_PANE = {
    't-attendance': 'attendance', 't-marks': 'marks', 't-routine': 'routine',
    's-id': 'id', 's-attendance': 'attendance', 's-results': 'results', 's-fees': 'fees', 's-notices': 'notices'
  };

  function showPane(id) {
    const nav = $$('.pill-nav').find(n => n.querySelector('[data-pane="' + id + '"]'));
    if (!nav) return false;
    $$('button', nav).forEach(b => b.classList.toggle('active', b.dataset.pane === id));
    const scope = nav.parentElement;
    $$('[data-pane-body]', scope).forEach(p => p.classList.toggle('d-none', p.id !== id));
    if (id === 's-id') setTimeout(drawQR, 60);
    animateRings();
    return true;
  }

  $$('.pill-nav').forEach(nav => {
    $$('button', nav).forEach(btn => btn.addEventListener('click', () => {
      if (!showPane(btn.dataset.pane)) return;
      const view = VIEW_BY_PANE[btn.dataset.pane];
      if (view && window.history && history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.set('view', view);
        history.replaceState(null, '', url.toString());
      }
    }));
  });

  /* ---------- filter selects reload the page ---------- */
  $$('[data-autosubmit]').forEach(el => {
    el.addEventListener('change', () => {
      if (el.form) el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit();
    });
  });

  /* ---------- teacher: attendance sheet ---------- */
  const body = $('#rosterBody');
  if (body) {
    const tally = () => {
      let p = 0, a = 0, l = 0;
      $$('input[type="hidden"][name^="status"]', body).forEach(input => {
        if (input.value === 'P') p++; else if (input.value === 'A') a++; else if (input.value === 'L') l++;
      });
      const total = p + a + l;
      $('#cPresent').textContent = p; $('#cAbsent').textContent = a; $('#cLate').textContent = l;
      const pct = total ? Math.round((p / total) * 100) : 0;
      $('#cPct').textContent = pct + '%';
      $('#cBar').style.width = pct + '%';
    };
    body.addEventListener('click', e => {
      const btn = e.target.closest('[data-s]'); if (!btn) return;
      const group = btn.parentElement;
      const cell = group.parentElement;
      $$('button', group).forEach(b => b.classList.toggle('active', b === btn));
      const hidden = $('input[type="hidden"]', cell);
      if (hidden) hidden.value = btn.dataset.s;
      const chip = $('.d-print-inline', cell);
      if (chip) { chip.className = 'chip ' + chipMap[btn.dataset.s] + ' d-none d-print-inline'; chip.textContent = stateMap[btn.dataset.s]; }
      tally();
    });
    const allPresent = $('#allPresent');
    if (allPresent) allPresent.addEventListener('click', () => {
      $$('[data-status]', body).forEach(group => {
        const first = $('button[data-s="P"]', group);
        if (first) first.click();
      });
      toast('All ' + $$('tr', body).length + ' students marked present.');
    });
    tally();
  }

  /* ---------- teacher: marks entry ---------- */
  const mBody = $('#marksBody');
  if (mBody) {
    const gradeOf = t => t >= 90 ? ['O', 'grade-a'] : t >= 80 ? ['A+', 'grade-a'] : t >= 70 ? ['A', 'grade-a']
                      : t >= 60 ? ['B+', 'grade-b'] : t >= 50 ? ['B', 'grade-c'] : t >= 40 ? ['C', 'grade-c'] : ['F', 'grade-f'];
    const recalc = () => {
      let sum = 0, n = 0;
      $$('tr', mBody).forEach(tr => {
        const thInput = $('[data-th]', tr), itInput = $('[data-it]', tr);
        if (!thInput || !itInput) return;
        const maxTh = +thInput.max, maxIt = +itInput.max;
        const th = Math.min(maxTh, Math.max(0, +thInput.value || 0));
        const it = Math.min(maxIt, Math.max(0, +itInput.value || 0));
        const total = th + it;
        const [g, cls] = gradeOf(total);
        $('[data-total]', tr).textContent = total;
        $('[data-grade]', tr).innerHTML = '<span class="grade-badge ' + cls + '">' + g + '</span>';
        $('[data-result]', tr).innerHTML = total >= 40
          ? '<span class="chip chip-p">Pass</span>' : '<span class="chip chip-a">Fail</span>';
        if (thInput.value !== '' || itInput.value !== '') { sum += total; n++; }
      });
      $('#avgTotal').textContent = n ? (sum / n).toFixed(1) : '—';
    };
    mBody.addEventListener('input', recalc);
    recalc();
  }

  /* ---------- rings ---------- */
  function animateRings() {
    $$('.ring').forEach(r => {
      const p = r.style.getPropertyValue('--p');
      r.style.setProperty('--p', 0);
      requestAnimationFrame(() => requestAnimationFrame(() => r.style.setProperty('--p', p)));
    });
  }

  /* ---------- verification code on the ID card ---------- */
  function drawQR() {
    const c = $('#qrCanvas'); if (!c) return;
    const ctx = c.getContext && c.getContext('2d'); if (!ctx) return;
    const n = 116; const cell = n / 11;
    ctx.fillStyle = '#FFFDF8'; ctx.fillRect(0, 0, n, n);
    ctx.fillStyle = '#10192B';
    let seed = <?= $isTeacher ? 1187 : ((int) $student['id'] * 7919 + 1187) ?>;
    const rnd = () => (seed = (seed * 1103515245 + 12345) % 2147483648) / 2147483648;
    for (let y = 0; y < 11; y++) for (let x = 0; x < 11; x++) {
      const finder = (x < 3 && y < 3) || (x > 7 && y < 3) || (x < 3 && y > 7);
      if (finder) continue;
      if (rnd() > 0.52) ctx.fillRect(x * cell, y * cell, cell, cell);
    }
    const finder = (ox, oy) => {
      ctx.fillStyle = '#10192B'; ctx.fillRect(ox * cell, oy * cell, 3 * cell, 3 * cell);
      ctx.fillStyle = '#FFFDF8'; ctx.fillRect((ox + .7) * cell, (oy + .7) * cell, 1.6 * cell, 1.6 * cell);
      ctx.fillStyle = '#10192B'; ctx.fillRect((ox + 1) * cell, (oy + 1) * cell, cell, cell);
    };
    finder(0, 0); finder(8, 0); finder(0, 8);
  }

  /* ---------- notice reader ---------- */
  const noticeModalEl = $('#noticeModal');
  if (noticeModalEl && window.bootstrap) {
    const modal = new bootstrap.Modal(noticeModalEl);
    document.addEventListener('click', e => {
      const btn = e.target.closest('[data-notice]');
      if (!btn) return;
      let notice;
      try { notice = JSON.parse(btn.dataset.notice); } catch (err) { return; }
      $('#noticeModalTitle').textContent = notice.title;
      $('#noticeModalMeta').textContent = notice.meta;
      $('#noticeModalBody').textContent = notice.body;
      const tag = $('#noticeModalTag');
      tag.textContent = notice.tag;
      tag.className = 'tag ' + (TAG_CLASSES[notice.tag] || 'tag-acad');
      modal.show();

      // Opening a circular counts as a read in the SQLite notices table.
      if (notice.id && !btn.dataset.read) {
        btn.dataset.read = '1';
        const token = $('input[name="csrf_token"]');
        const body = new URLSearchParams({ task: 'mark_notice', notice_id: String(notice.id), csrf_token: token ? token.value : '' });
        fetch('portal.php', { method: 'POST', body, keepalive: true }).catch(() => {});
      }
    });
  }

  /* ---------- print + clock ---------- */
  const printMark = $('#printMark');
  if (printMark) printMark.addEventListener('click', () => {
    showPane('s-results');
    setTimeout(() => { if (MITM.printTarget) MITM.printTarget('#marksheet'); else window.print(); }, 160);
  });

  const clock = () => {
    const el = $('#clockTop'); if (!el) return;
    el.textContent = new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }) + ' IST';
  };
  clock(); setInterval(clock, 30000);

  drawQR();
  animateRings();
})();
</script>
</body>
</html>
