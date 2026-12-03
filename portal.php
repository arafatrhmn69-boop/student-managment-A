<?php
declare(strict_types=1);

/**
 * portal.php — Student and Teacher portal.
 *
 * One file, three states:
 *   1. not signed in            → login screen (two tabs)
 *   2. signed in as a teacher   → attendance, marks and routine
 *   3. signed in as a student   → ID card, attendance, marksheet, fees, notices
 *
 * Every panel is rendered from SQLite. Form posts go to the same URL with a
 * "task" field, are verified with a CSRF token and redirect back to the
 * relevant panel (Post / Redirect / Get).
 */

require_once __DIR__ . '/config/bootstrap.php';

Session::start();
Auth::touch();

$studentModel = new Student();
$teacherModel = new Teacher();
$subjectModel = new Subject();
$routineModel = new Routine();
$attendanceModel = new Attendance();
$resultModel = new Result();
$feeModel = new Fee();
$noticeModel = new Notice();

$role = Auth::role();
$userId = Auth::id();

/** @var array<int, array{type: string, message: string}> $flashes */
$flashes = Session::pullFlashes();

/* ------------------------------------------------------------------
 | Small helpers shared by the request handlers and the views
 * ------------------------------------------------------------------ */

/** "12|5|CSE-A" ⇄ class array. */
$classKey = static fn (array $class): string => $class['course_id'] . '|' . $class['semester'] . '|' . $class['section'];

$parseClass = static function (string $key): ?array {
    $parts = explode('|', $key);
    if (count($parts) !== 3 || (int) $parts[0] < 1 || (int) $parts[1] < 1 || trim($parts[2]) === '') {
        return null;
    }

    return [
        'course_id'    => (int) $parts[0],
        'semester'     => (int) $parts[1],
        'section'      => strtoupper(trim($parts[2])),
        'course_short' => '',
    ];
};

/** Classes a teacher may open for a subject: the timetable first, the roll list as a fallback. */
$classesForSubject = static function (array $subject) use ($routineModel, $studentModel, $userId): array {
    $classes = $routineModel->classesForSubject((int) $subject['id'], $userId);

    if ($classes === []) {
        foreach ($studentModel->classes([(int) $subject['course_id']]) as $class) {
            if ((int) $class['semester'] === (int) $subject['semester']) {
                $classes[] = $class;
            }
        }
    }

    return $classes;
};

/** Picks a requested class when it is allowed, otherwise the first one. */
$pickClass = static function (array $classes, string $requested) use ($classKey): ?array {
    foreach ($classes as $class) {
        if ($classKey($class) === $requested) {
            return $class;
        }
    }

    return $classes[0] ?? null;
};

/* ==================================================================
 | GET actions
 * ================================================================== */
if (is_get() && get('logout') === '1' && Auth::check()) {
    Auth::logout();
    redirect('portal.php?logged_out=1');
}

/* ==================================================================
 | POST actions
 * ================================================================== */
if (is_post()) {
    $task = post('task');

    if (!Auth::verifyCsrf(post('csrf_token'))) {
        Session::flash('error', 'Your form expired. Please try again.');
        redirect('portal.php#login');
    }

    /* ---------------- Sign in ---------------- */
    if ($task === 'login') {
        $kind = post('kind') === 'teacher' ? 'teacher' : 'student';
        $remember = post('remember') === '1';

        $outcome = $kind === 'teacher'
            ? Auth::attemptTeacher(post('staff_id'), post('pin'), $remember)
            : Auth::attemptStudent(post('roll_no'), post('pin'), $remember);

        if ($outcome['ok']) {
            Session::flash('success', 'Welcome back, ' . $outcome['name'] . '.');
            redirect('portal.php');
        }

        Session::flash('error', $outcome['error']);
        redirect('portal.php?tab=' . $kind . '#login');
    }

    if (!Auth::check()) {
        Session::flash('error', 'Your session has expired. Please sign in again.');
        redirect('portal.php#login');
    }

    /* ---------------- Teacher: attendance ---------------- */
    if ($task === 'save_attendance' && $role === Auth::ROLE_TEACHER) {
        $back = 'portal.php?view=attendance';

        $subject = null;
        foreach ($subjectModel->forTeacher($userId) as $candidate) {
            if ((int) $candidate['id'] === post_int('subject_id')) {
                $subject = $subjectModel->findWithDetails((int) $candidate['id']);
                break;
            }
        }

        $class = null;
        if ($subject !== null) {
            $class = $pickClass($classesForSubject($subject), post('class'));
        }

        $date = valid_date(post('date'), today());
        $period = post_int('period');

        if ($subject === null || $class === null) {
            Session::flash('error', 'Choose a subject and a section before saving the sheet.');
            redirect($back);
        }
        if ($date > today()) {
            Session::flash('error', 'Attendance cannot be recorded for a future date.');
            redirect($back);
        }
        if ($period < 1 || $period > 6) {
            Session::flash('error', 'Choose a valid period.');
            redirect($back);
        }

        $roster = $studentModel->roster((int) $class['course_id'], (int) $class['semester'], (string) $class['section']);
        if ($roster === []) {
            Session::flash('error', 'No students are enrolled in that section.');
            redirect($back);
        }

        $postedStatus = post_array('status');
        $postedRemark = post_array('remark');
        $statuses = [];
        $remarks = [];
        $absent = 0;

        foreach ($roster as $student) {
            $id = (int) $student['id'];
            $status = strtoupper(trim((string) ($postedStatus[$id] ?? 'P')));
            if (!in_array($status, Attendance::STATUSES, true)) {
                $status = 'P';
            }
            if ($status === 'A') {
                $absent++;
            }

            $statuses[$id] = $status;
            $remarks[$id] = is_scalar($postedRemark[$id] ?? '') ? (string) $postedRemark[$id] : '';
        }

        try {
            $saved = $attendanceModel->saveSheet(
                (int) $subject['id'],
                $date,
                $period,
                (string) $class['section'],
                $userId,
                $statuses,
                $remarks
            );
            Session::flash(
                'success',
                $saved . ' attendance entries saved for ' . $subject['code'] . ' · ' . $class['section']
                . ' (' . fmt_date($date) . ', period ' . $period . ')'
                . ($absent > 0 ? ' — ' . $absent . ' absent.' : '.')
            );
        } catch (Throwable $exception) {
            Session::flash('error', 'The sheet could not be saved: ' . $exception->getMessage());
        }

        redirect($back . '&subject_id=' . (int) $subject['id'] . '&class=' . rawurlencode($classKey($class))
            . '&date=' . urlencode((string) $date) . '&period=' . $period);
    }

    /* ---------------- Teacher: marks ---------------- */
    if ($task === 'save_marks' && $role === Auth::ROLE_TEACHER) {
        $back = 'portal.php?view=marks';

        $subject = null;
        foreach ($subjectModel->forTeacher($userId) as $candidate) {
            if ((int) $candidate['id'] === post_int('subject_id')) {
                $subject = $subjectModel->findWithDetails((int) $candidate['id']);
                break;
            }
        }

        $class = null;
        if ($subject !== null) {
            $class = $pickClass($classesForSubject($subject), post('class'));
        }

        $exam = post('exam');

        if ($subject === null || $class === null || $exam === '') {
            Session::flash('error', 'Choose a subject, a section and an examination before saving marks.');
            redirect($back);
        }

        $roster = $studentModel->roster((int) $class['course_id'], (int) $class['semester'], (string) $class['section']);
        if ($roster === []) {
            Session::flash('error', 'No students are enrolled in that section.');
            redirect($back);
        }

        $postedTheory = post_array('theory');
        $postedInternal = post_array('internal');
        $theory = [];
        $internal = [];
        $blank = 0;

        foreach ($roster as $student) {
            $id = (int) $student['id'];
            $theoryMark = isset($postedTheory[$id]) && is_scalar($postedTheory[$id]) ? trim((string) $postedTheory[$id]) : '';
            $internalMark = isset($postedInternal[$id]) && is_scalar($postedInternal[$id]) ? trim((string) $postedInternal[$id]) : '';

            if ($theoryMark === '' && $internalMark === '') {
                $blank++; // untouched rows are left exactly as they were
                continue;
            }

            $theory[$id] = $theoryMark;
            $internal[$id] = $internalMark;
        }

        if ($theory === []) {
            Session::flash('error', 'Enter marks for at least one student before saving.');
        } else {
            $publish = post('publish') === '1';
            try {
                $saved = $resultModel->saveMarks((int) $subject['id'], $exam, $theory, $internal, $publish);
                Session::flash(
                    'success',
                    $saved . ' result' . ($saved === 1 ? '' : 's') . ' saved for ' . $subject['code'] . ' · ' . $class['section']
                    . ' (' . $exam . ') — ' . ($publish ? 'published to the students\' marksheets.' : 'kept as a draft for the examination cell.')
                    . ($blank > 0 ? ' ' . $blank . ' row' . ($blank === 1 ? ' was' : 's were') . ' left blank.' : '')
                );
            } catch (InvalidArgumentException $exception) {
                Session::flash('error', $exception->getMessage());
            } catch (Throwable $exception) {
                Session::flash('error', 'The marks could not be saved: ' . $exception->getMessage());
            }
        }

        redirect($back . '&subject_id=' . (int) $subject['id'] . '&class=' . rawurlencode($classKey($class))
            . '&exam=' . rawurlencode($exam));
    }

    /* ---------------- Student: fee payment ---------------- */
    if ($task === 'pay_fee' && $role === Auth::ROLE_STUDENT) {
        try {
            $receipt = $feeModel->payFromPortal(post_int('fee_id'), $userId);
            Session::flash('success', 'Payment recorded. Receipt ' . $receipt . ' now appears in your fee ledger.');
        } catch (Throwable $exception) {
            Session::flash('error', $exception->getMessage());
        }

        redirect('portal.php?view=fees');
    }

    /* ---------------- Student: notice read ---------------- */
    if ($task === 'mark_notice' && $role === Auth::ROLE_STUDENT) {
        $noticeModel->markRead(post_int('notice_id'));
        redirect('portal.php?view=notices');
    }

    Session::flash('error', 'That request could not be completed.');
    redirect('portal.php');
}

/* ==================================================================
 | Login screen
 * ================================================================== */
if (!Auth::check()) {
    $loginTab = get('tab') === 'teacher' ? 'teacher' : 'student';
    $loginError = '';
    $loginNotice = '';

    foreach ($flashes as $message) {
        if ($message['type'] === 'error' && $loginError === '') {
            $loginError = $message['message'];
        } elseif ($message['type'] !== 'error' && $loginNotice === '') {
            $loginNotice = $message['message'];
        }
    }

    if ($loginError === '' && get('logged_out') === '1') {
        $loginNotice = 'You have been signed out of the portal.';
    }

    require __DIR__ . '/includes/portal_login.php';
    exit;
}

/* ==================================================================
 | Signed-in data
 * ================================================================== */
$teacher = null;
$student = null;
$subjects = [];

if ($role === Auth::ROLE_TEACHER) {
    $teacher = $teacherModel->findWithDetails($userId);
    if ($teacher === null) {
        Auth::logout();
        redirect('portal.php');
    }
    $subjects = $subjectModel->forTeacher($userId);
} elseif ($role === Auth::ROLE_STUDENT) {
    $student = $studentModel->findWithDetails($userId);
    if ($student === null) {
        Auth::logout();
        redirect('portal.php');
    }
} else {
    // An administrator reached the portal by mistake — send them to their own console.
    redirect('admin.php');
}

$allowedViews = $role === Auth::ROLE_TEACHER
    ? ['attendance', 'marks', 'routine']
    : ['id', 'attendance', 'results', 'fees', 'notices'];

$view = get('view');
if (!in_array($view, $allowedViews, true)) {
    $view = $allowedViews[0];
}

require __DIR__ . '/includes/portal_dashboard.php';
