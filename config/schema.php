<?php
declare(strict_types=1);

/**
 * Database schema.
 *
 * Returned as an ordered list of DDL statements. Every statement uses
 * "CREATE TABLE IF NOT EXISTS", so running the list against an existing
 * database is harmless and only fills in what is missing.
 *
 * Foreign keys are enforced (PRAGMA foreign_keys = ON is set by Database).
 */

return [

    /* ---------------- Administrators ---------------- */
    'CREATE TABLE IF NOT EXISTS admins (
        id            INTEGER PRIMARY KEY AUTOINCREMENT,
        name          TEXT NOT NULL,
        email         TEXT NOT NULL UNIQUE COLLATE NOCASE,
        password_hash TEXT NOT NULL,
        role          TEXT NOT NULL DEFAULT \'Registrar\',
        designation   TEXT NOT NULL DEFAULT \'\',
        created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )',

    /* ---------------- Teachers ---------------- */
    'CREATE TABLE IF NOT EXISTS teachers (
        id            INTEGER PRIMARY KEY AUTOINCREMENT,
        staff_id      TEXT NOT NULL UNIQUE COLLATE NOCASE,
        name          TEXT NOT NULL,
        email         TEXT NOT NULL UNIQUE COLLATE NOCASE,
        password_hash TEXT NOT NULL,
        department    TEXT NOT NULL,
        designation   TEXT NOT NULL DEFAULT \'\',
        phone         TEXT NOT NULL DEFAULT \'\',
        created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )',

    /* ---------------- Programmes (courses) ---------------- */
    'CREATE TABLE IF NOT EXISTS courses (
        id             INTEGER PRIMARY KEY AUTOINCREMENT,
        code           TEXT NOT NULL UNIQUE COLLATE NOCASE,
        name           TEXT NOT NULL,
        short_name     TEXT NOT NULL,
        department     TEXT NOT NULL,
        level          TEXT NOT NULL DEFAULT \'UG\',
        duration_years REAL NOT NULL DEFAULT 3,
        semesters      INTEGER NOT NULL DEFAULT 6,
        credits        INTEGER NOT NULL DEFAULT 120,
        intake         INTEGER NOT NULL DEFAULT 60,
        description    TEXT NOT NULL DEFAULT \'\',
        created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )',

    /* ---------------- Subjects ---------------- */
    'CREATE TABLE IF NOT EXISTS subjects (
        id           INTEGER PRIMARY KEY AUTOINCREMENT,
        code         TEXT NOT NULL UNIQUE COLLATE NOCASE,
        title        TEXT NOT NULL,
        course_id    INTEGER NOT NULL REFERENCES courses(id) ON DELETE CASCADE,
        semester     INTEGER NOT NULL DEFAULT 1,
        department   TEXT NOT NULL,
        type         TEXT NOT NULL DEFAULT \'Theory\',
        credits      INTEGER NOT NULL DEFAULT 3,
        teacher_id   INTEGER REFERENCES teachers(id) ON DELETE SET NULL,
        max_theory   INTEGER NOT NULL DEFAULT 70,
        max_internal INTEGER NOT NULL DEFAULT 30,
        intake       INTEGER NOT NULL DEFAULT 60,
        status       TEXT NOT NULL DEFAULT \'Running\',
        created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )',
    'CREATE INDEX IF NOT EXISTS idx_subjects_course ON subjects(course_id, semester)',
    'CREATE INDEX IF NOT EXISTS idx_subjects_teacher ON subjects(teacher_id)',

    /* ---------------- Students ---------------- */
    'CREATE TABLE IF NOT EXISTS students (
        id             INTEGER PRIMARY KEY AUTOINCREMENT,
        roll_no        TEXT NOT NULL UNIQUE COLLATE NOCASE,
        name           TEXT NOT NULL,
        email          TEXT NOT NULL UNIQUE COLLATE NOCASE,
        password_hash  TEXT NOT NULL,
        course_id      INTEGER NOT NULL REFERENCES courses(id) ON DELETE RESTRICT,
        semester       INTEGER NOT NULL DEFAULT 1,
        section        TEXT NOT NULL,
        batch_year     INTEGER NOT NULL,
        guardian_name  TEXT NOT NULL DEFAULT \'\',
        guardian_phone TEXT NOT NULL DEFAULT \'\',
        phone          TEXT NOT NULL DEFAULT \'\',
        blood_group    TEXT NOT NULL DEFAULT \'\',
        hostel         TEXT NOT NULL DEFAULT \'\',
        library_no     TEXT NOT NULL DEFAULT \'\',
        photo          TEXT DEFAULT NULL,
        status         TEXT NOT NULL DEFAULT \'Active\',
        created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )',
    'CREATE INDEX IF NOT EXISTS idx_students_class ON students(course_id, semester, section)',

    /* ---------------- Attendance (one row per student, subject, date, period) ---------------- */
    'CREATE TABLE IF NOT EXISTS attendance (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        student_id INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE,
        subject_id INTEGER NOT NULL REFERENCES subjects(id) ON DELETE CASCADE,
        teacher_id INTEGER REFERENCES teachers(id) ON DELETE SET NULL,
        date       TEXT NOT NULL,
        period     INTEGER NOT NULL DEFAULT 1,
        section    TEXT NOT NULL DEFAULT \'\',
        status     TEXT NOT NULL CHECK (status IN (\'P\', \'A\', \'L\')),
        remark     TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE (student_id, subject_id, date, period)
    )',
    'CREATE INDEX IF NOT EXISTS idx_attendance_date ON attendance(date, period)',
    'CREATE INDEX IF NOT EXISTS idx_attendance_student ON attendance(student_id)',
    'CREATE INDEX IF NOT EXISTS idx_attendance_subject ON attendance(subject_id)',

    /* ---------------- Examination results ---------------- */
    'CREATE TABLE IF NOT EXISTS results (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        student_id INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE,
        subject_id INTEGER NOT NULL REFERENCES subjects(id) ON DELETE CASCADE,
        exam       TEXT NOT NULL,
        theory     INTEGER NOT NULL DEFAULT 0,
        internal   INTEGER NOT NULL DEFAULT 0,
        total      INTEGER NOT NULL DEFAULT 0,
        grade      TEXT NOT NULL DEFAULT \'\',
        result     TEXT NOT NULL DEFAULT \'Pass\',
        published  INTEGER NOT NULL DEFAULT 1,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE (student_id, subject_id, exam)
    )',
    'CREATE INDEX IF NOT EXISTS idx_results_exam ON results(exam)',
    'CREATE INDEX IF NOT EXISTS idx_results_student ON results(student_id)',

    /* ---------------- Fees ---------------- */
    'CREATE TABLE IF NOT EXISTS fees (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        student_id  INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE,
        invoice_no  TEXT NOT NULL UNIQUE,
        description TEXT NOT NULL,
        category    TEXT NOT NULL DEFAULT \'Tuition\',
        amount      REAL NOT NULL DEFAULT 0,
        paid_amount REAL NOT NULL DEFAULT 0,
        due_date    TEXT NOT NULL,
        paid_date   TEXT DEFAULT NULL,
        mode        TEXT NOT NULL DEFAULT \'\',
        receipt_no  TEXT DEFAULT NULL,
        status      TEXT NOT NULL DEFAULT \'Due\',
        created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )',
    'CREATE INDEX IF NOT EXISTS idx_fees_student ON fees(student_id)',
    'CREATE INDEX IF NOT EXISTS idx_fees_status ON fees(status, due_date)',

    /* ---------------- Notices & circulars ---------------- */
    'CREATE TABLE IF NOT EXISTS notices (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        ref_no     TEXT NOT NULL UNIQUE,
        title      TEXT NOT NULL,
        category   TEXT NOT NULL DEFAULT \'Academic\',
        office     TEXT NOT NULL DEFAULT \'Registrar\',
        audience   TEXT NOT NULL DEFAULT \'All students\',
        body       TEXT NOT NULL DEFAULT \'\',
        status     TEXT NOT NULL DEFAULT \'Live\',
        reads      INTEGER NOT NULL DEFAULT 0,
        issued_on  TEXT NOT NULL,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )',
    'CREATE INDEX IF NOT EXISTS idx_notices_status ON notices(status, issued_on)',

    /* ---------------- Weekly class routine ---------------- */
    'CREATE TABLE IF NOT EXISTS routines (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        course_id  INTEGER NOT NULL REFERENCES courses(id) ON DELETE CASCADE,
        semester   INTEGER NOT NULL DEFAULT 1,
        section    TEXT NOT NULL,
        day        TEXT NOT NULL CHECK (day IN (\'Mon\', \'Tue\', \'Wed\', \'Thu\', \'Fri\')),
        period     INTEGER NOT NULL CHECK (period BETWEEN 1 AND 6),
        subject_id INTEGER NOT NULL REFERENCES subjects(id) ON DELETE CASCADE,
        teacher_id INTEGER REFERENCES teachers(id) ON DELETE SET NULL,
        room       TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE (course_id, semester, section, day, period)
    )',
    'CREATE INDEX IF NOT EXISTS idx_routines_teacher ON routines(teacher_id)',

    /* ---------------- Institution settings (key/value) ---------------- */
    'CREATE TABLE IF NOT EXISTS settings (
        setting_key   TEXT PRIMARY KEY,
        setting_value TEXT NOT NULL DEFAULT \'\'
    )',

    /* ---------------- Sign-in throttling ---------------- */
    'CREATE TABLE IF NOT EXISTS login_attempts (
        id           INTEGER PRIMARY KEY AUTOINCREMENT,
        ip           TEXT NOT NULL,
        identifier   TEXT NOT NULL DEFAULT \'\',
        success      INTEGER NOT NULL DEFAULT 0,
        attempted_at INTEGER NOT NULL
    )',
    'CREATE INDEX IF NOT EXISTS idx_login_attempts ON login_attempts(ip, attempted_at)',
];
