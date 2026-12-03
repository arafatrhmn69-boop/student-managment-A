<?php
declare(strict_types=1);

/**
 * admin.php — the registrar's console.
 *
 * A separate entry point with its own authentication. Every form on the page
 * posts back here with a "task" field; the controller checks the CSRF token
 * and the administrator's scope, hands the input to the table class, then
 * redirects back to the module (Post / Redirect / Get).
 */

require_once __DIR__ . '/config/bootstrap.php';

Session::start();
Auth::touch();

/** @var array<int, array{type: string, message: string}> $flashes */
$flashes = Session::pullFlashes();

if (is_get() && get('logout') === '1' && Auth::role() === Auth::ROLE_ADMIN) {
    Auth::logout();
    redirect('admin.php?logged_out=1');
}

$studentModel = new Student();
$teacherModel = new Teacher();
$courseModel = new Course();
$subjectModel = new Subject();
$routineModel = new Routine();
$attendanceModel = new Attendance();
$resultModel = new Result();
$feeModel = new Fee();
$noticeModel = new Notice();
$settingModel = new Setting();

/* ------------------------------------------------------------------
 | JSON: the marks of one attendance session (used by the sheet editor)
 * ------------------------------------------------------------------ */
if (is_get() && get('sheet') === '1' && Auth::role() === Auth::ROLE_ADMIN) {
    if (!Auth::adminCan('attendance')) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['error' => 'Your console scope does not allow attendance changes.']);
        exit;
    }

    $subjectId = get_int('subject_id');
    $date = valid_date(get('date'), today());
    $period = get_int('period');
    $section = get('section');

    $rows = $attendanceModel->sessionRecords($subjectId, (string) $date, $period, $section);

    if ($rows === []) {
        // Nobody has marked this session yet — offer the class with everyone present.
        $courseId = get_int('course_id');
        $semester = get_int('semester');
        if ($courseId < 1 || $semester < 1) {
            $subject = $subjectModel->findById($subjectId);
            $courseId = (int) ($subject['course_id'] ?? 0);
            $semester = (int) ($subject['semester'] ?? 0);
        }
        foreach ($studentModel->roster($courseId, $semester, $section) as $student) {
            $rows[] = [
                'student_id' => (int) $student['id'],
                'roll_no'    => $student['roll_no'],
                'name'       => $student['name'],
                'status'     => 'P',
                'remark'     => '',
            ];
        }
    }

    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode(
        ['rows' => $rows, 'subject_id' => $subjectId, 'date' => $date, 'period' => $period, 'section' => $section],
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
    );
    exit;
}

// Teachers and students have their own portal; they can never open the console.
if (Auth::check() && Auth::role() !== Auth::ROLE_ADMIN) {
    redirect('portal.php');
}

/** Which console module each task belongs to (used for the scope check). */
const TASK_MODULE = [
    'save_student' => 'students', 'delete_student' => 'students',
    'save_teacher' => 'teachers', 'delete_teacher' => 'teachers',
    'save_course' => 'courses', 'delete_course' => 'courses',
    'save_subject' => 'courses', 'delete_subject' => 'courses',
    'log_attendance' => 'attendance', 'save_sheet' => 'attendance', 'delete_session' => 'attendance',
    'save_result' => 'results', 'publish_subject' => 'results', 'publish_all' => 'results', 'delete_results' => 'results',
    'save_fee' => 'fees', 'record_payment' => 'fees', 'delete_fee' => 'fees',
    'save_notice' => 'notices', 'notice_status' => 'notices', 'delete_notice' => 'notices',
    'save_routine' => 'routines', 'delete_routine' => 'routines',
    'save_settings' => 'settings',
];

/** Sends the administrator back to a module with a one-shot message. */
$respond = static function (string $view, string $type, string $message, array $query = []): void {
    Session::flash($type, $message);

    $url = 'admin.php?view=' . rawurlencode($view);
    foreach ($query as $key => $value) {
        if ($value !== null && $value !== '') {
            $url .= '&' . rawurlencode((string) $key) . '=' . rawurlencode((string) $value);
        }
    }

    redirect($url);
};

if (is_post()) {
    if (!Auth::verifyCsrf(post('csrf_token'))) {
        Session::flash('error', 'Your form expired. Please try again.');
        redirect('admin.php');
    }

    $task = post('task');

    /* ---------------- Sign in ---------------- */
    if ($task === 'login') {
        $scope = post('scope');
        if (!in_array($scope, Auth::ADMIN_SCOPES, true)) {
            $scope = Auth::ADMIN_SCOPES[0];
        }

        $outcome = Auth::attemptAdmin(post('email'), post('password'), $scope, post('remember') === '1');
        if ($outcome['ok']) {
            Session::flash('success', 'Signed in as ' . $outcome['name'] . ' · ' . $scope . '.');
            redirect('admin.php');
        }

        Session::flash('error', $outcome['error']);
        redirect('admin.php?scope=' . rawurlencode($scope));
    }

    if (Auth::role() !== Auth::ROLE_ADMIN) {
        Session::flash('error', 'Sign in to the console first.');
        redirect('admin.php');
    }

    $module = TASK_MODULE[$task] ?? null;
    if ($module === null) {
        $respond('dashboard', 'error', 'That request is not recognised.');
    }
    if (!Auth::adminCan($module)) {
        $respond('dashboard', 'error', 'Your console scope does not allow changes to the ' . $module . ' module.');
    }

    // Query values the module was showing when the form was submitted.
    $backQuery = [];
    foreach (['return_date', 'return_exam', 'return_class'] as $key) {
        $value = $_POST[$key] ?? null;
        if (is_string($value) && $value !== '') {
            $backQuery[substr($key, 7)] = $value;
        }
    }

    try {
        switch ($task) {
            /* ---------------- Students ---------------- */
            case 'save_student':
                $id = post_int('id') ?: null;
                $photo = $_FILES['photo'] ?? null;
                $studentModel->save($_POST, $id, is_array($photo) ? $photo : null);
                $respond(
                    'students',
                    'success',
                    $id === null
                        ? 'Student enrolled — roll ' . strtoupper(post('roll_no')) . '.'
                        : 'Student record updated.'
                );

                break;
            case 'delete_student':
                $deleted = $studentModel->deleteStudent(post_int('id'));
                $respond(
                    'students',
                    $deleted ? 'success' : 'error',
                    $deleted
                        ? 'Student removed with their attendance, results, fees and photograph.'
                        : 'That student record no longer exists.'
                );
                break;

            /* ---------------- Teachers ---------------- */
            case 'save_teacher':
                $id = post_int('id') ?: null;
                $teacherModel->save($_POST, $id);
                $respond('teachers', 'success', $id === null ? 'Faculty member added to the register.' : 'Faculty record updated.');

                break;
            case 'delete_teacher':
                $respond(
                    'teachers',
                    $teacherModel->deleteTeacher(post_int('id')) ? 'success' : 'error',
                    'Faculty member removed. Their papers and timetable slots are now unassigned.'
                );
                break;

            /* ---------------- Programmes & subjects ---------------- */
            case 'save_course':
                $id = post_int('id') ?: null;
                $courseModel->save($_POST, $id);
                $respond('courses', 'success', $id === null ? 'Programme added.' : 'Programme updated.');

                break;
            case 'delete_course':
                $deleted = $courseModel->deleteCourse(post_int('id'));
                $respond(
                    'courses',
                    $deleted ? 'success' : 'error',
                    $deleted ? 'Programme deleted with its subjects and timetable.' : 'That programme no longer exists.'
                );

                break;
            case 'save_subject':
                $id = post_int('id') ?: null;
                $subjectModel->save($_POST, $id);
                $respond('courses', 'success', $id === null ? 'Subject added to the programme.' : 'Subject updated.');

                break;
            case 'delete_subject':
                $respond(
                    'courses',
                    $subjectModel->deleteSubject(post_int('id')) ? 'success' : 'error',
                    'Subject deleted with its attendance, results and timetable slots.'
                );
                break;

            /* ---------------- Attendance ---------------- */
            case 'log_attendance':
                $attendanceModel->logException($_POST);
                $respond('attendance', 'success', 'Attendance entry recorded.', $backQuery);

                break;
            case 'save_sheet':
                $date = valid_date(post('date'), today());
                $saved = $attendanceModel->saveSheet(
                    post_int('subject_id'),
                    (string) $date,
                    post_int('period'),
                    post('section'),
                    null,
                    post_array('status'),
                    post_array('remark')
                );
                $respond('attendance', 'success', $saved . ' attendance entries updated.', $backQuery);

                break;
            case 'delete_session':
                $removed = $attendanceModel->deleteSession(
                    post_int('subject_id'),
                    (string) valid_date(post('date'), today()),
                    post_int('period'),
                    post('section')
                );
                $respond(
                    'attendance',
                    $removed > 0 ? 'success' : 'error',
                    $removed > 0 ? 'Session removed from the register.' : 'That session was not found.',
                    $backQuery
                );
                break;

            /* ---------------- Results ---------------- */
            case 'save_result':
                $resultModel->save($_POST);
                $respond('results', 'success', 'Result saved and graded.', $backQuery);

                break;
            case 'publish_subject':
                $published = post('state') === '1';
                $changed = $resultModel->setPublished(post_int('subject_id'), post('exam'), $published);
                $respond(
                    'results',
                    'success',
                    $changed . ' result' . ($changed === 1 ? '' : 's') . ($published ? ' published to the students.' : ' withdrawn from the students.'),
                    $backQuery
                );

                break;
            case 'publish_all':
                $changed = $resultModel->publishAll(post('exam'));
                $respond('results', 'success', $changed . ' result' . ($changed === 1 ? '' : 's') . ' published.', $backQuery);

                break;
            case 'delete_results':
                $removed = $resultModel->deleteForSubject(post_int('subject_id'), post('exam'));
                $respond(
                    'results',
                    $removed > 0 ? 'success' : 'error',
                    $removed > 0 ? $removed . ' result' . ($removed === 1 ? '' : 's') . ' deleted.' : 'No results matched that subject and examination.',
                    $backQuery
                );
                break;

            /* ---------------- Fees ---------------- */
            case 'save_fee':
                $id = post_int('id') ?: null;
                $feeModel->save($_POST, $id);
                $respond('fees', 'success', $id === null ? 'Invoice raised.' : 'Invoice updated.');

                break;
            case 'record_payment':
                $amount = (float) post('amount');
                if ($amount <= 0) {
                    throw new InvalidArgumentException('Enter an amount greater than zero.');
                }
                if (!$feeModel->recordPayment(post_int('invoice_id'), $amount, post('mode'), valid_date(post('paid_date'), today()))) {
                    throw new InvalidArgumentException('That invoice is already settled or no longer exists.');
                }
                $respond('fees', 'success', 'Payment recorded and receipt issued.');

                break;
            case 'delete_fee':
                $respond('fees', $feeModel->deleteFee(post_int('id')) ? 'success' : 'error', 'Invoice deleted from the ledger.');
                break;

            /* ---------------- Notices ---------------- */
            case 'save_notice':
                $id = post_int('id') ?: null;
                $noticeModel->save($_POST, $id);
                $respond('notices', 'success', $id === null ? 'Circular issued to the notice board and both portals.' : 'Circular updated.');

                break;
            case 'notice_status':
                $status = post('status');
                $respond(
                    'notices',
                    $noticeModel->setStatus(post_int('id'), $status) ? 'success' : 'error',
                    'Circular marked as ' . strtolower($status) . '.'
                );

                break;
            case 'delete_notice':
                $respond('notices', $noticeModel->deleteNotice(post_int('id')) ? 'success' : 'error', 'Circular deleted.');
                break;

            /* ---------------- Routines ---------------- */
            case 'save_routine':
                $id = post_int('id') ?: null;
                $routineModel->save($_POST, $id);
                $respond('routines', 'success', $id === null ? 'Period added to the timetable.' : 'Period updated.', $backQuery);

                break;
            case 'delete_routine':
                $respond(
                    'routines',
                    $routineModel->deleteRoutine(post_int('id')) ? 'success' : 'error',
                    'Period removed from the timetable.',
                    $backQuery
                );
                break;

            /* ---------------- Settings ---------------- */
            case 'save_settings':
                $keys = [
                    'academic_year', 'current_term', 'placement_rate', 'recruiters', 'founded_year',
                    'accreditation', 'accreditation_cycle', 'principal', 'contact_phone', 'contact_email', 'campus_address',
                ];
                $values = [];
                foreach ($keys as $key) {
                    $value = $_POST[$key] ?? '';
                    if (is_scalar($value)) {
                        $values[$key] = str_limit(trim((string) $value), 200);
                    }
                }
                if (isset($values['placement_rate']) && (!is_numeric($values['placement_rate'])
                    || (float) $values['placement_rate'] < 0 || (float) $values['placement_rate'] > 100)) {
                    throw new InvalidArgumentException('Placement rate must be a number between 0 and 100.');
                }
                if ($values === []) {
                    throw new InvalidArgumentException('Nothing to save.');
                }
                $settingModel->setMany($values);
                $respond('settings', 'success', 'Institution details saved. The home page now shows the new figures.');
        }
    } catch (InvalidArgumentException $exception) {
        $respond($module, 'error', $exception->getMessage(), $backQuery);
    } catch (PDOException $exception) {
        $respond($module, 'error', db_error_message($exception), $backQuery);
    } catch (Throwable $exception) {
        $respond($module, 'error', 'The change could not be saved: ' . $exception->getMessage(), $backQuery);
    }
}

if (Auth::role() !== Auth::ROLE_ADMIN) {
    require __DIR__ . '/includes/admin_login.php';
    exit;
}

$adminUser = Auth::user();
$modules = Auth::adminModules();

$view = get('view');
if (!in_array($view, $modules, true)) {
    $view = 'dashboard';
}

require __DIR__ . '/includes/admin_shell.php';
