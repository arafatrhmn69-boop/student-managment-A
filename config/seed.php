<?php
declare(strict_types=1);

/**
 * First-run demo data for database.sqlite.
 *
 * The file returns an ordered array of table => rows. Database.php inserts
 * the tables in foreign-key order, so ids are predictable: the first row of
 * a table has id 1, the second id 2, and so on.
 *
 * Dates are generated relative to the day the database is created, which
 * keeps the demo fresh whenever it is installed: attendance covers the last
 * six months, fee instalments fall due next week, and the newest circular is
 * always "today".
 *
 * All demo accounts share the credentials listed in config/config.php and are
 * stored as password_hash() digests.
 */

$today = new DateTimeImmutable('today');
$now = new DateTimeImmutable('now');
$year = (int) $today->format('Y');
$academicStart = (int) $today->format('n') >= 6 ? $year : $year - 1;

$day = static fn (string $expression): string => $today->modify($expression)->format('Y-m-d');
$stamp = static fn (string $expression): string => $today->modify($expression)->format('Y-m-d H:i:s');
$roll = static fn (int $batch, string $sequence): string => 'MIT/' . substr((string) $batch, -2) . '/' . $sequence;

$exam = 'End-semester ' . $year;
$slots = period_slots();

/* ==================================================================
 | Administrators
 * ================================================================== */
$admins = [
    [
        'name' => 'Dr. R. K. Vaidya', 'email' => 'registrar@meridian.edu',
        'password_hash' => password_hash(DEMO_ADMIN_PASSWORD, PASSWORD_DEFAULT),
        'role' => 'Registrar', 'designation' => 'Registrar', 'created_at' => $stamp('-900 days'),
    ],
    [
        'name' => 'CA Meenakshi Joshi', 'email' => 'accounts@meridian.edu',
        'password_hash' => password_hash(DEMO_ADMIN_PASSWORD, PASSWORD_DEFAULT),
        'role' => 'Accounts', 'designation' => 'Accounts Officer', 'created_at' => $stamp('-900 days'),
    ],
    [
        'name' => 'Dr. Vivek Kulkarni', 'email' => 'exams@meridian.edu',
        'password_hash' => password_hash(DEMO_ADMIN_PASSWORD, PASSWORD_DEFAULT),
        'role' => 'Examination cell', 'designation' => 'Controller of Examinations', 'created_at' => $stamp('-900 days'),
    ],
];

/* ==================================================================
 | Teachers
 * ================================================================== */
$teacherRows = [
    ['MIT-T-042', 'Dr. Nandita Sen', 'n.sen@meridian.edu', 'Computer Science', 'Professor', '+91 20 4455 2042'],
    ['MIT-T-017', 'Prof. Amit Kulkarni', 'a.kulkarni@meridian.edu', 'Computer Science', 'Associate Professor', '+91 20 4455 2017'],
    ['MIT-T-088', 'Prof. Rhea Iyer', 'r.iyer@meridian.edu', 'Computer Science', 'Assistant Professor', '+91 20 4455 2088'],
    ['MIT-T-005', 'Dr. Sameer Dixit', 's.dixit@meridian.edu', 'Electronics & Comm.', 'Professor', '+91 20 4455 2005'],
    ['MIT-T-061', 'Dr. Priya Menon', 'p.menon@meridian.edu', 'Management Studies', 'Professor', '+91 20 4455 2061'],
    ['MIT-T-103', 'Mr. Vikram Ghosh', 'v.ghosh@meridian.edu', 'Computer Science', 'Laboratory Instructor', '+91 20 4455 2103'],
    ['MIT-T-072', 'Dr. Hema Bhosale', 'h.bhosale@meridian.edu', 'Electronics & Comm.', 'Associate Professor', '+91 20 4455 2072'],
    ['MIT-T-031', 'Dr. Pranav Bhatt', 'p.bhatt@meridian.edu', 'Mathematics', 'Assistant Professor', '+91 20 4455 2031'],
    ['MIT-T-054', 'Dr. Aniket Rane', 'a.rane@meridian.edu', 'Data Science', 'Associate Professor', '+91 20 4455 2054'],
];

$teachers = [];
$teacherId = [];
foreach ($teacherRows as $index => $row) {
    $id = $index + 1;
    $teacherId[$row[0]] = $id;
    $teachers[] = [
        'id' => $id,
        'staff_id' => $row[0], 'name' => $row[1], 'email' => $row[2],
        'password_hash' => password_hash(DEMO_TEACHER_PIN, PASSWORD_DEFAULT),
        'department' => $row[3], 'designation' => $row[4], 'phone' => $row[5],
        'created_at' => $stamp('-' . (700 - $index * 9) . ' days'),
    ];
}

/* ==================================================================
 | Programmes
 * ================================================================== */
$courseRows = [
    ['BTECH-CSE', 'B.Tech — Computer Science & Engineering', 'B.Tech CSE', 'Computer Science', 'UG', 4, 8, 160, 180,
        'Systems, machine learning and the new AI & Data Lab opened this term.'],
    ['BTECH-ECE', 'B.Tech — Electronics & Communication', 'B.Tech ECE', 'Electronics & Comm.', 'UG', 4, 8, 156, 120,
        'VLSI, embedded systems and signal processing with a fully equipped hardware floor.'],
    ['BBA', 'BBA — Business Administration', 'BBA', 'Management Studies', 'UG', 3, 6, 120, 240,
        'Finance, marketing and family-business management with a live consultancy studio.'],
    ['MSC-DS', 'M.Sc — Data Science', 'M.Sc Data Science', 'Data Science', 'PG', 2, 4, 80, 60,
        'Statistics, modelling and a dissertation carried out with industry partners.'],
    ['MBA', 'MBA — Postgraduate Management', 'MBA', 'Management Studies', 'PG', 2, 4, 96, 120,
        'Dual specialisation with a mandatory eight-week industry residency.'],
    ['DIP-CA', 'Diploma — Computer Applications', 'Diploma CA', 'Computer Applications', 'Diploma', 1, 2, 40, 90,
        'Evening programme for working professionals, taught on a hybrid schedule.'],
];

$courses = [];
$courseId = [];
foreach ($courseRows as $index => $row) {
    $id = $index + 1;
    $courseId[$row[0]] = $id;
    $courses[] = [
        'id' => $id,
        'code' => $row[0], 'name' => $row[1], 'short_name' => $row[2], 'department' => $row[3], 'level' => $row[4],
        'duration_years' => $row[5], 'semesters' => $row[6], 'credits' => $row[7], 'intake' => $row[8],
        'description' => $row[9], 'created_at' => $stamp('-900 days'),
    ];
}

/* ==================================================================
 | Subjects
 * ================================================================== */
$subjectRows = [
    // code, title, programme, semester, department, type, credits, staff id, intake, status
    ['CS-301', 'Data Structures & Algorithms', 'BTECH-CSE', 5, 'Computer Science', 'Theory + tutorial', 4, 'MIT-T-042', 180, 'Running'],
    ['CS-303', 'Database Management Systems', 'BTECH-CSE', 5, 'Computer Science', 'Theory + laboratory', 4, 'MIT-T-042', 180, 'Running'],
    ['CS-305', 'Operating Systems', 'BTECH-CSE', 5, 'Computer Science', 'Theory', 4, 'MIT-T-017', 180, 'Running'],
    ['CS-307', 'Software Engineering', 'BTECH-CSE', 5, 'Computer Science', 'Theory', 3, 'MIT-T-088', 180, 'Running'],
    ['MA-201', 'Discrete Mathematics', 'BTECH-CSE', 5, 'Mathematics', 'Theory', 3, 'MIT-T-031', 180, 'Running'],
    ['CS-3L1', 'Laboratory & Practical', 'BTECH-CSE', 5, 'Computer Science', 'Practical', 2, 'MIT-T-103', 180, 'Running'],
    ['CS-401', 'Compiler Design', 'BTECH-CSE', 6, 'Computer Science', 'Theory', 4, 'MIT-T-017', 180, 'Running'],
    ['CS-409', 'Machine Learning Systems', 'BTECH-CSE', 7, 'Computer Science', 'Theory + project', 4, 'MIT-T-088', 180, 'Archived'],
    ['EC-305', 'Digital Signal Processing', 'BTECH-ECE', 5, 'Electronics & Comm.', 'Theory', 3, 'MIT-T-005', 120, 'Running'],
    ['EC-307', 'Microcontrollers & Embedded Systems', 'BTECH-ECE', 5, 'Electronics & Comm.', 'Theory', 4, 'MIT-T-005', 120, 'Running'],
    ['EC-309', 'Communication Systems', 'BTECH-ECE', 5, 'Electronics & Comm.', 'Theory', 3, 'MIT-T-072', 120, 'Running'],
    ['EC-3L1', 'Electronics Laboratory', 'BTECH-ECE', 5, 'Electronics & Comm.', 'Practical', 2, 'MIT-T-072', 120, 'Running'],
    ['EC-201', 'Electronic Devices & Circuits', 'BTECH-ECE', 3, 'Electronics & Comm.', 'Theory', 4, 'MIT-T-005', 120, 'Running'],
    ['EC-411', 'VLSI Design', 'BTECH-ECE', 7, 'Electronics & Comm.', 'Theory', 4, 'MIT-T-072', 120, 'Running'],
    ['BB-104', 'Principles of Marketing', 'BBA', 2, 'Management Studies', 'Theory', 3, 'MIT-T-061', 240, 'Running'],
    ['MB-104', 'Organisational Behaviour', 'MBA', 1, 'Management Studies', 'Theory', 3, 'MIT-T-061', 120, 'Running'],
    ['MB-212', 'Financial Reporting & Analysis', 'MBA', 2, 'Management Studies', 'Theory', 3, 'MIT-T-061', 120, 'Running'],
    ['DS-501', 'Statistical Learning', 'MSC-DS', 1, 'Data Science', 'Theory', 4, 'MIT-T-054', 60, 'Running'],
    ['CA-110', 'Applied Web Programming', 'DIP-CA', 2, 'Computer Applications', 'Practical', 6, 'MIT-T-103', 90, 'New'],
];

$subjects = [];
$subjectId = [];
foreach ($subjectRows as $index => $row) {
    $id = $index + 1;
    $subjectId[$row[0]] = $id;
    $subjects[] = [
        'id' => $id,
        'code' => $row[0], 'title' => $row[1], 'course_id' => $courseId[$row[2]], 'semester' => $row[3],
        'department' => $row[4], 'type' => $row[5], 'credits' => $row[6], 'teacher_id' => $teacherId[$row[7]],
        'max_theory' => 70, 'max_internal' => 30, 'intake' => $row[8], 'status' => $row[9],
        'created_at' => $stamp('-600 days'),
    ];
}

/* ==================================================================
 | Students
 * ================================================================== */
$studentRows = [
    // sequence, name, email, programme, semester, section, years before academic start, guardian, blood, hostel, library no.
    ['1187', 'Aarav Deshpande', 'aarav.d@meridian.edu', 'BTECH-CSE', 5, 'CSE-A', 2, 'Shilpa Deshpande', 'B+', 'Hostel Block D', 'LIB-04412'],
    ['1192', 'Ishita Rao', 'ishita.r@meridian.edu', 'BTECH-CSE', 5, 'CSE-A', 2, 'Manoj Rao', 'O+', 'Day scholar', 'LIB-04413'],
    ['1203', 'Kabir Menon', 'kabir.m@meridian.edu', 'BTECH-CSE', 5, 'CSE-A', 2, 'Anil Menon', 'A+', 'Hostel Block B', 'LIB-04414'],
    ['1211', 'Ananya Iyer', 'ananya.i@meridian.edu', 'BTECH-CSE', 5, 'CSE-A', 2, 'Suresh Iyer', 'B+', 'Day scholar', 'LIB-04415'],
    ['1224', 'Rohan Bhatt', 'rohan.b@meridian.edu', 'BTECH-CSE', 5, 'CSE-A', 2, 'Nisha Bhatt', 'AB+', 'Hostel Block D', 'LIB-04416'],
    ['1230', 'Meera Kulkarni', 'meera.k@meridian.edu', 'BTECH-CSE', 5, 'CSE-A', 2, 'Suresh Kulkarni', 'O-', 'Day scholar', 'LIB-04417'],
    ['1248', 'Vihaan Sharma', 'vihaan.s@meridian.edu', 'BTECH-CSE', 5, 'CSE-A', 2, 'Rekha Sharma', 'A+', 'Hostel Block A', 'LIB-04418'],
    ['1255', 'Sana Qureshi', 'sana.q@meridian.edu', 'BTECH-CSE', 5, 'CSE-A', 2, 'Farhan Qureshi', 'B-', 'Day scholar', 'LIB-04419'],
    ['1261', 'Aditya Nair', 'aditya.n@meridian.edu', 'BTECH-CSE', 5, 'CSE-A', 2, 'Lakshmi Nair', 'O+', 'Hostel Block B', 'LIB-04420'],
    ['1277', 'Tara Fernandes', 'tara.f@meridian.edu', 'BTECH-CSE', 5, 'CSE-A', 2, 'Joseph Fernandes', 'A-', 'Day scholar', 'LIB-04421'],
    ['1283', 'Nikhil Sawant', 'nikhil.s@meridian.edu', 'BTECH-CSE', 5, 'CSE-B', 2, 'Dinesh Sawant', 'B+', 'Day scholar', 'LIB-04422'],
    ['1290', 'Pooja Shinde', 'pooja.s@meridian.edu', 'BTECH-CSE', 5, 'CSE-B', 2, 'Asha Shinde', 'A+', 'Hostel Block C', 'LIB-04423'],
    ['1296', 'Karan More', 'karan.m@meridian.edu', 'BTECH-CSE', 5, 'CSE-B', 2, 'Vivek More', 'O+', 'Day scholar', 'LIB-04424'],
    ['1301', 'Riya Deshmukh', 'riya.d@meridian.edu', 'BTECH-ECE', 5, 'ECE-A', 2, 'Prakash Deshmukh', 'B+', 'Day scholar', 'LIB-04425'],
    ['1312', 'Siddharth Joshi', 'siddharth.j@meridian.edu', 'BTECH-ECE', 5, 'ECE-A', 2, 'Kavita Joshi', 'A+', 'Hostel Block A', 'LIB-04426'],
    ['1318', 'Neha Patil', 'neha.p@meridian.edu', 'BTECH-ECE', 5, 'ECE-A', 2, 'Rajendra Patil', 'O-', 'Day scholar', 'LIB-04427'],
    ['0914', 'Zoya Ansari', 'zoya.a@meridian.edu', 'MBA', 2, 'MBA-2', 1, 'Imran Ansari', 'AB+', 'Day scholar', 'LIB-04428'],
    ['0921', 'Anjali Menon', 'anjali.m@meridian.edu', 'MBA', 2, 'MBA-2', 1, 'George Menon', 'B+', 'Hostel Block C', 'LIB-04429'],
    ['0861', 'Kunal Verma', 'kunal.v@meridian.edu', 'BBA', 3, 'BBA-3', 2, 'Rekha Verma', 'A+', 'Day scholar', 'LIB-04430'],
    ['0875', 'Harshvardhan Patil', 'harsh.p@meridian.edu', 'BBA', 3, 'BBA-3', 2, 'Nitin Patil', 'O+', 'Day scholar', 'LIB-04431'],
    ['0447', 'Dev Nambiar', 'dev.n@meridian.edu', 'MSC-DS', 1, 'DS-1', 0, 'Lakshmi Nambiar', 'B+', 'Hostel Block A', 'LIB-04432'],
    ['0512', 'Sonal Jadhav', 'sonal.j@meridian.edu', 'DIP-CA', 2, 'DCA-2', 1, 'Mahesh Jadhav', 'A+', 'Day scholar', 'LIB-04433'],
];

$students = [];
$studentBySequence = [];
foreach ($studentRows as $index => $row) {
    $id = $index + 1;
    $batch = $academicStart - $row[6];
    $admitted = $batch . '-07-15 10:30:00';
    if ($admitted > $now->format('Y-m-d H:i:s')) {
        $admitted = $now->format('Y-m-d 09:00:00');
    }

    $students[] = [
        'id' => $id,
        'roll_no' => $roll($batch, $row[0]),
        'name' => $row[1],
        'email' => $row[2],
        'password_hash' => password_hash(DEMO_STUDENT_PIN, PASSWORD_DEFAULT),
        'course_id' => $courseId[$row[3]],
        'semester' => $row[4],
        'section' => $row[5],
        'batch_year' => $batch,
        'guardian_name' => $row[7],
        'guardian_phone' => '+91 98220 ' . sprintf('%05d', 11000 + $id * 137),
        'phone' => '+91 98230 ' . sprintf('%05d', 21000 + $id * 151),
        'blood_group' => $row[8],
        'hostel' => $row[9],
        'library_no' => $row[10],
        'photo' => null,
        'status' => 'Active',
        'created_at' => $admitted,
    ];
    $studentBySequence[$row[0]] = $id;
}

/* ==================================================================
 | Weekly routine
 * ================================================================== */
$routinePlan = [
    // programme, semester, section, day, period, subject, room
    ['BTECH-CSE', 5, 'CSE-A', 'Mon', 1, 'CS-301', 'C-204'],
    ['BTECH-CSE', 5, 'CSE-A', 'Mon', 3, 'CS-305', 'C-204'],
    ['BTECH-CSE', 5, 'CSE-A', 'Mon', 4, 'CS-3L1', 'C-Lab 2'],
    ['BTECH-CSE', 5, 'CSE-A', 'Mon', 6, 'CS-307', 'C-206'],
    ['BTECH-CSE', 5, 'CSE-A', 'Tue', 2, 'CS-303', 'C-206'],
    ['BTECH-CSE', 5, 'CSE-A', 'Tue', 4, 'CS-3L1', 'C-Lab 2'],
    ['BTECH-CSE', 5, 'CSE-A', 'Tue', 5, 'CS-301', 'C-204'],
    ['BTECH-CSE', 5, 'CSE-A', 'Wed', 1, 'CS-301', 'C-204'],
    ['BTECH-CSE', 5, 'CSE-A', 'Wed', 3, 'MA-201', 'C-110'],
    ['BTECH-CSE', 5, 'CSE-A', 'Wed', 6, 'CS-303', 'C-206'],
    ['BTECH-CSE', 5, 'CSE-A', 'Thu', 2, 'CS-303', 'C-206'],
    ['BTECH-CSE', 5, 'CSE-A', 'Thu', 4, 'CS-307', 'C-206'],
    ['BTECH-CSE', 5, 'CSE-A', 'Thu', 5, 'CS-301', 'C-204'],
    ['BTECH-CSE', 5, 'CSE-A', 'Fri', 1, 'CS-301', 'C-204'],
    ['BTECH-CSE', 5, 'CSE-A', 'Fri', 3, 'CS-305', 'C-204'],

    ['BTECH-CSE', 5, 'CSE-B', 'Mon', 1, 'CS-303', 'C-208'],
    ['BTECH-CSE', 5, 'CSE-B', 'Mon', 3, 'MA-201', 'C-110'],
    ['BTECH-CSE', 5, 'CSE-B', 'Mon', 5, 'CS-301', 'C-208'],
    ['BTECH-CSE', 5, 'CSE-B', 'Tue', 1, 'CS-301', 'C-208'],
    ['BTECH-CSE', 5, 'CSE-B', 'Tue', 3, 'CS-305', 'C-208'],
    ['BTECH-CSE', 5, 'CSE-B', 'Tue', 6, 'CS-3L1', 'C-Lab 1'],
    ['BTECH-CSE', 5, 'CSE-B', 'Wed', 2, 'CS-303', 'C-208'],
    ['BTECH-CSE', 5, 'CSE-B', 'Wed', 4, 'CS-307', 'C-206'],
    ['BTECH-CSE', 5, 'CSE-B', 'Wed', 5, 'CS-3L1', 'C-Lab 1'],
    ['BTECH-CSE', 5, 'CSE-B', 'Thu', 1, 'CS-301', 'C-208'],
    ['BTECH-CSE', 5, 'CSE-B', 'Thu', 3, 'CS-305', 'C-208'],
    ['BTECH-CSE', 5, 'CSE-B', 'Thu', 6, 'CS-307', 'C-206'],
    ['BTECH-CSE', 5, 'CSE-B', 'Fri', 2, 'CS-303', 'C-208'],
    ['BTECH-CSE', 5, 'CSE-B', 'Fri', 4, 'MA-201', 'C-110'],
    ['BTECH-CSE', 5, 'CSE-B', 'Fri', 5, 'CS-301', 'C-208'],

    ['BTECH-ECE', 5, 'ECE-A', 'Mon', 1, 'EC-305', 'E-101'],
    ['BTECH-ECE', 5, 'ECE-A', 'Mon', 3, 'EC-307', 'E-102'],
    ['BTECH-ECE', 5, 'ECE-A', 'Mon', 5, 'MA-201', 'C-110'],
    ['BTECH-ECE', 5, 'ECE-A', 'Tue', 2, 'EC-305', 'E-101'],
    ['BTECH-ECE', 5, 'ECE-A', 'Tue', 4, 'EC-309', 'E-102'],
    ['BTECH-ECE', 5, 'ECE-A', 'Tue', 6, 'EC-3L1', 'E-Lab'],
    ['BTECH-ECE', 5, 'ECE-A', 'Wed', 1, 'EC-305', 'E-101'],
    ['BTECH-ECE', 5, 'ECE-A', 'Wed', 3, 'EC-307', 'E-102'],
    ['BTECH-ECE', 5, 'ECE-A', 'Wed', 5, 'EC-309', 'E-102'],
    ['BTECH-ECE', 5, 'ECE-A', 'Thu', 2, 'EC-305', 'E-101'],
    ['BTECH-ECE', 5, 'ECE-A', 'Thu', 4, 'EC-3L1', 'E-Lab'],
    ['BTECH-ECE', 5, 'ECE-A', 'Thu', 6, 'MA-201', 'C-110'],
    ['BTECH-ECE', 5, 'ECE-A', 'Fri', 1, 'EC-307', 'E-102'],
    ['BTECH-ECE', 5, 'ECE-A', 'Fri', 3, 'EC-309', 'E-102'],
    ['BTECH-ECE', 5, 'ECE-A', 'Fri', 5, 'EC-3L1', 'E-Lab'],
];

$routines = [];
foreach ($routinePlan as $index => $row) {
    $subject = $subjects[$subjectId[$row[5]] - 1];
    $routines[] = [
        'id' => $index + 1,
        'course_id' => $courseId[$row[0]],
        'semester' => $row[1],
        'section' => $row[2],
        'day' => $row[3],
        'period' => $row[4],
        'subject_id' => $subject['id'],
        'teacher_id' => $subject['teacher_id'],
        'room' => $row[6],
        'created_at' => $stamp('-300 days'),
    ];
}

/* ==================================================================
 | Attendance — six months of sheets following the routine above
 * ================================================================== */
mt_srand(20260312); // deterministic demo data

$classRoster = [];
foreach ($students as $student) {
    $classRoster[$student['course_id'] . '|' . $student['semester'] . '|' . $student['section']][] = $student;
}

// Chance that a student is absent; a few students are deliberately short of attendance.
$absenceChance = [
    '1203' => 0.30, // Kabir Menon
    '1224' => 0.27, // Rohan Bhatt
    '1255' => 0.24, // Sana Qureshi
    '0861' => 0.15, // Kunal Verma
    '1283' => 0.10, // Nikhil Sawant
    '1312' => 0.09, // Siddharth Joshi
];
$absenceRemarks = ['Guardian informed', 'Medical leave', 'Prior intimation', 'Sports duty', 'On placement duty'];

$attendance = [];
for ($daysBack = 180; $daysBack >= 0; $daysBack--) {
    $date = $today->modify('-' . $daysBack . ' days');
    $weekday = (int) $date->format('N');
    if ($weekday > 5) {
        continue; // no classes on Saturday or Sunday
    }

    $dayName = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'][$weekday - 1];
    $dateString = $date->format('Y-m-d');

    foreach ($routines as $routine) {
        if ($routine['day'] !== $dayName) {
            continue;
        }
        // Today's periods are only marked once they have started.
        if ($daysBack === 0 && $slots[$routine['period']][0] > $now->format('H:i')) {
            continue;
        }

        $class = $classRoster[$routine['course_id'] . '|' . $routine['semester'] . '|' . $routine['section']] ?? [];
        foreach ($class as $student) {
            $sequence = substr($student['roll_no'], strrpos($student['roll_no'], '/') + 1);
            $chance = $absenceChance[$sequence] ?? 0.05;
            $roll = mt_rand(1, 10000) / 10000;

            if ($roll < $chance) {
                $status = 'A';
                $remark = mt_rand(1, 100) <= 35 ? $absenceRemarks[mt_rand(0, count($absenceRemarks) - 1)] : '';
            } elseif ($roll < $chance + 0.03) {
                $status = 'L';
                $remark = mt_rand(1, 100) <= 30 ? 'Arrived ten minutes late' : '';
            } else {
                $status = 'P';
                $remark = '';
            }

            $markedAt = $dateString . ' ' . $slots[$routine['period']][1] . ':00';
            $attendance[] = [
                'student_id' => $student['id'],
                'subject_id' => $routine['subject_id'],
                'teacher_id' => $routine['teacher_id'],
                'date' => $dateString,
                'period' => $routine['period'],
                'section' => $routine['section'],
                'status' => $status,
                'remark' => $remark,
                'created_at' => $markedAt,
                'updated_at' => $markedAt,
            ];
        }
    }
}

/* ==================================================================
 | Examination results
 * ================================================================== */
$examSubjects = [
    'BTECH-CSE' => ['CS-301', 'CS-303', 'CS-305', 'CS-307', 'MA-201', 'CS-3L1'],
    'BTECH-ECE' => ['EC-305', 'EC-307', 'EC-309', 'EC-3L1'],
    'MBA' => ['MB-104', 'MB-212'],
    'BBA' => ['BB-104'],
    'MSC-DS' => ['DS-501'],
    'DIP-CA' => ['CA-110'],
];

// CS-301 marks of the CSE-A class, straight from the portal design.
$cs301Marks = [
    '1187' => [62, 27], '1192' => [58, 26], '1203' => [44, 21], '1211' => [66, 29], '1224' => [31, 18],
    '1230' => [57, 25], '1248' => [49, 23], '1255' => [63, 28], '1261' => [52, 24], '1277' => [60, 27],
];
$specialMarks = [
    '1203' => ['MA-201' => [22, 12]], // Kabir Menon fails one paper
    '1224' => ['CS-305' => [26, 14]], // Rohan Bhatt scrapes through
    '1283' => ['CS-303' => [24, 15]], // Nikhil Sawant fails one paper
];

$results = [];
$publishedAt = $day('-9 days') . ' 16:20:00';
foreach ($students as $student) {
    $courseCode = $courseRows[$student['course_id'] - 1][0];
    $sequence = substr($student['roll_no'], strrpos($student['roll_no'], '/') + 1);

    foreach ($examSubjects[$courseCode] as $code) {
        if ($code === 'CS-301' && isset($cs301Marks[$sequence])) {
            [$theory, $internal] = $cs301Marks[$sequence];
        } elseif (isset($specialMarks[$sequence][$code])) {
            [$theory, $internal] = $specialMarks[$sequence][$code];
        } else {
            $theory = mt_rand(40, 68);
            $internal = mt_rand(17, 29);
        }

        $total = $theory + $internal;
        $grade = Result::grade($total);

        $results[] = [
            'student_id' => $student['id'],
            'subject_id' => $subjectId[$code],
            'exam' => $exam,
            'theory' => $theory,
            'internal' => $internal,
            'total' => $total,
            'grade' => $grade['letter'],
            'result' => $total >= Result::PASS_MARK ? 'Pass' : 'Fail',
            'published' => $code === 'MB-104' ? 0 : 1, // one paper is still under review
            'created_at' => $publishedAt,
            'updated_at' => $publishedAt,
        ];
    }
}

/* ==================================================================
 | Fees
 * ================================================================== */
$tuitionPlan = [
    'BTECH-CSE' => [42000, 42000, 24000],
    'BTECH-ECE' => [40000, 40000, 24000],
    'BBA' => [24000, 24000, 24000],
    'MBA' => [55000, 55000, 55000],
    'MSC-DS' => [48000, 48000],
    'DIP-CA' => [12000, 12000],
];

// What happened to each student's last instalment: [state, days ago it was paid].
$lastInstalment = [
    '1192' => ['paid', 0],  '1211' => ['paid', -6],  '1230' => ['paid', -14], '1248' => ['paid', -3],
    '1255' => ['paid', -9], '1261' => ['paid', -18], '1277' => ['paid', -11], '1290' => ['paid', -5],
    '1296' => ['paid', -2], '1301' => ['paid', -8],  '1318' => ['paid', -4],  '0447' => ['paid', -21],
    '0921' => ['paid', -7], '0875' => ['paid', -12], '0512' => ['paid', -16],
    '1203' => ['overdue', 0], '1224' => ['overdue', 0], '0861' => ['overdue', 0],
    '0914' => ['part', -12], '1312' => ['part', -10],
];

$fees = [];
$invoiceSequence = 0;
$receiptSequence = 0;

$addFee = static function (
    int $studentId,
    string $description,
    string $category,
    float $amount,
    float $paid,
    string $dueDate,
    ?string $paidDate,
    string $mode
) use (&$fees, &$invoiceSequence, &$receiptSequence): void {
    $invoiceSequence++;
    $receipt = null;
    if ($paid > 0) {
        $receiptSequence++;
        $receipt = sprintf('RC-%s-%04d', substr((string) $paidDate, 0, 4), $receiptSequence);
    }

    $fees[] = [
        'student_id' => $studentId,
        'invoice_no' => sprintf('INV-%s-%04d', substr($dueDate, 0, 4), $invoiceSequence),
        'description' => $description,
        'category' => $category,
        'amount' => $amount,
        'paid_amount' => $paid,
        'due_date' => $dueDate,
        'paid_date' => $paidDate,
        'mode' => $paid > 0 ? $mode : '',
        'receipt_no' => $receipt,
        'status' => Fee::statusFor($amount, $paid),
        'created_at' => $dueDate . ' 09:00:00',
        'updated_at' => $paidDate !== null ? $paidDate . ' 11:30:00' : $dueDate . ' 09:00:00',
    ];
};

foreach ($students as $student) {
    $id = (int) $student['id'];
    $sequence = substr($student['roll_no'], strrpos($student['roll_no'], '/') + 1);
    $courseCode = $courseRows[$student['course_id'] - 1][0];
    $instalments = $tuitionPlan[$courseCode];
    $dueDates = count($instalments) === 3
        ? [$day('-150 days'), $day('-60 days'), $day('+7 days')]
        : [$day('-150 days'), $day('+7 days')];
    $modes = ['UPI', 'Net banking', 'Card', 'UPI', 'Cheque'];

    foreach ($instalments as $index => $amount) {
        $number = $index + 1;
        $isLast = $number === count($instalments);

        if (!$isLast) {
            $addFee($id, 'Instalment ' . $number . ' · Tuition', 'Tuition', (float) $amount, (float) $amount,
                $dueDates[$index], $day('-' . (150 - $index * 90 + 3) . ' days'), $modes[($id + $index) % count($modes)]);
            continue;
        }

        [$state, $daysAgo] = $lastInstalment[$sequence] ?? ['due', 0];

        if ($state === 'paid') {
            $addFee($id, 'Instalment ' . $number . ' · Tuition', 'Tuition', (float) $amount, (float) $amount,
                $dueDates[$index], $day($daysAgo . ' days'), $modes[$id % count($modes)]);
        } elseif ($state === 'overdue') {
            $addFee($id, 'Instalment ' . $number . ' · Tuition', 'Tuition', (float) $amount, 0.0,
                $day('-40 days'), null, '');
        } elseif ($state === 'part') {
            $part = $amount > 30000 ? 30000.0 : (float) (int) ($amount / 2);
            $addFee($id, 'Instalment ' . $number . ' · Tuition', 'Tuition', (float) $amount, $part,
                $dueDates[$index], $day($daysAgo . ' days'), 'UPI');
        } else {
            $addFee($id, 'Instalment ' . $number . ' · Tuition', 'Tuition', (float) $amount, 0.0,
                $dueDates[$index], null, '');
        }
    }

    // Library and laboratory deposit — paid by everyone.
    $addFee($id, 'Library & laboratory deposit', 'Library & laboratory', 5000.0, 5000.0,
        $day('-140 days'), $day('-138 days'), 'UPI');

    // Hostel residents pay a term fee; two of them still owe it.
    if ($student['hostel'] !== 'Day scholar') {
        $unpaid = in_array($sequence, ['1248', '1261'], true);
        $addFee($id, $student['hostel'] . ' · Term fee', 'Hostel', 18500.0, $unpaid ? 0.0 : 18500.0,
            $unpaid ? $day('+14 days') : $day('-75 days'), $unpaid ? null : $day('-73 days'), 'Net banking');
    }

    // Transport is optional; some students pay it in part.
    $transport = [
        '1187' => 5000.0, '1192' => 5000.0, '1230' => 5000.0,
        '1255' => 9250.0, '1290' => 9250.0, '1318' => 9250.0,
    ];
    if (isset($transport[$sequence])) {
        $addFee($id, 'Transport · Route 4', 'Transport', 9250.0, $transport[$sequence],
            $day('-50 days'), $day('-48 days'), 'Card');
    }

    // Examination form for the B.Tech classes.
    if (in_array($courseCode, ['BTECH-CSE', 'BTECH-ECE'], true)) {
        $addFee($id, 'Examination form · 6 papers', 'Examination', 450.0, 0.0, $day('+12 days'), null, '');
    }
}

/* ==================================================================
 | Notices
 * ================================================================== */
$notices = [
    [
        'ref_no' => sprintf('NOT/%s/128', $year),
        'title' => 'End-semester examination form filling begins for Semester 5',
        'category' => 'Academic', 'office' => 'Examination Cell', 'audience' => 'Sem 3 & 5', 'status' => 'Live',
        'reads' => 3914, 'issued_on' => $day('-0 days'), 'created_at' => $day('-0 days') . ' 09:15:00',
        'body' => "Candidates of semesters 3 and 5 may now submit their end-semester examination forms through the student portal.\n\n"
            . "The form covers six papers and carries a fee of ₹450, payable from the fee ledger. The last date for submission is "
            . $today->modify('+12 days')->format('d F Y') . ". Forms received after the deadline attract a late fee of ₹500.",
    ],
    [
        'ref_no' => sprintf('NOT/%s/127', $year),
        'title' => 'Meridian Tech Fair ' . $year . ' — project abstracts close Friday',
        'category' => 'Event', 'office' => 'Innovation Cell', 'audience' => 'All students', 'status' => 'Live',
        'reads' => 4102, 'issued_on' => $day('-1 days'), 'created_at' => $day('-1 days') . ' 11:40:00',
        'body' => "Teams of up to four students may register their project abstracts for the Meridian Tech Fair.\n\n"
            . "Abstracts must be submitted in PDF (maximum 500 words) to the Innovation Cell before 17:00 on Friday. "
            . "Shortlisted teams present in the Main Auditorium from 10:00 on the day of the fair.",
    ],
    [
        'ref_no' => sprintf('NOT/%s/126', $year),
        'title' => 'Term fee window extended to ' . $today->modify('+7 days')->format('d F') . ', late fee waived',
        'category' => 'Urgent', 'office' => 'Accounts Office', 'audience' => 'All students', 'status' => 'Live',
        'reads' => 4655, 'issued_on' => $day('-2 days'), 'created_at' => $day('-2 days') . ' 10:05:00',
        'body' => "The last date for the current tuition instalment has been extended to "
            . $today->modify('+7 days')->format('d F Y') . ".\n\n"
            . "The late fee is waived for payments made inside this window. Students may pay online from the fee ledger "
            . "in the portal or at the Accounts Office, Block A, between 10:00 and 16:00.",
    ],
    [
        'ref_no' => sprintf('NOT/%s/125', $year),
        'title' => 'Library volumes due before the recess — renew online',
        'category' => 'Admin', 'office' => 'Central Library', 'audience' => 'All members', 'status' => 'Live',
        'reads' => 2780, 'issued_on' => $day('-4 days'), 'created_at' => $day('-4 days') . ' 15:20:00',
        'body' => "All books issued before the recess are due for return or renewal.\n\n"
            . "Members may renew up to two volumes online from the library desk. Unreturned volumes attract a charge of "
            . "₹5 per day per volume.",
    ],
    [
        'ref_no' => sprintf('NOT/%s/124', $year),
        'title' => 'Annual sports meet trials — registrations at the physical education office',
        'category' => 'Event', 'office' => 'Athletics Board', 'audience' => 'All students', 'status' => 'Live',
        'reads' => 3341, 'issued_on' => $day('-6 days'), 'created_at' => $day('-6 days') . ' 08:30:00',
        'body' => "Trials for the annual sports meet begin at 07:00 on the North Ground.\n\n"
            . "Students may enter up to two track or field events and one team event. Registration closes at the physical "
            . "education office two days before the trials.",
    ],
    [
        'ref_no' => sprintf('NOT/%s/123', $year),
        'title' => 'Mid-semester II timetable published',
        'category' => 'Academic', 'office' => 'Examination Cell', 'audience' => 'Sem 1 & 3', 'status' => 'Live',
        'reads' => 4820, 'issued_on' => $day('-8 days'), 'created_at' => $day('-8 days') . ' 09:15:00',
        'body' => "The mid-semester II timetable for semesters 1 and 3 is now on the notice board and in both portals.\n\n"
            . "Examinations are held in rooms 201–214 of Block C. Candidates must carry their identity card to every paper.",
    ],
    [
        'ref_no' => sprintf('NOT/%s/122', $year),
        'title' => 'Placements ' . $year . ': 42 recruiters confirmed for the spring drive',
        'category' => 'Academic', 'office' => 'Training & Placement Cell', 'audience' => 'Final year', 'status' => 'Scheduled',
        'reads' => 0, 'issued_on' => $day('+3 days'), 'created_at' => $day('-1 days') . ' 17:45:00',
        'body' => "Forty-two recruiters have confirmed participation in the spring placement drive.\n\n"
            . "Eligibility: 65% aggregate with no live backlogs. Registration opens on the date of this circular.",
    ],
    [
        'ref_no' => sprintf('NOT/%s/121', $year),
        'title' => 'Orientation programme for new postgraduates',
        'category' => 'Admin', 'office' => 'Registrar', 'audience' => 'Sem 1', 'status' => 'Archived',
        'reads' => 612, 'issued_on' => $day('-30 days'), 'created_at' => $day('-30 days') . ' 10:00:00',
        'body' => "The orientation programme for newly admitted postgraduate students was held in the Main Auditorium.\n\n"
            . "This circular is archived and kept for reference.",
    ],
];

/* ==================================================================
 | Institution settings
 * ================================================================== */
$settings = [
    ['setting_key' => 'academic_year', 'setting_value' => academic_year_for($today)],
    ['setting_key' => 'current_term', 'setting_value' => term_for($today)],
    ['setting_key' => 'placement_rate', 'setting_value' => '94'],
    ['setting_key' => 'recruiters', 'setting_value' => '42'],
    ['setting_key' => 'founded_year', 'setting_value' => '1962'],
    ['setting_key' => 'accreditation', 'setting_value' => 'A+'],
    ['setting_key' => 'accreditation_cycle', 'setting_value' => '4'],
    ['setting_key' => 'principal', 'setting_value' => 'Dr. R. K. Vaidya'],
    ['setting_key' => 'contact_phone', 'setting_value' => '+91 20 4455 1962'],
    ['setting_key' => 'contact_email', 'setting_value' => 'registrar@meridian.edu'],
    ['setting_key' => 'campus_address', 'setting_value' => 'Ashok Nagar Campus, Survey No. 44, Pune 411038, Maharashtra, India'],
];

return [
    'admins' => $admins,
    'teachers' => $teachers,
    'courses' => $courses,
    'subjects' => $subjects,
    'students' => $students,
    'routines' => $routines,
    'attendance' => $attendance,
    'results' => $results,
    'fees' => $fees,
    'notices' => $notices,
    'settings' => $settings,
];
