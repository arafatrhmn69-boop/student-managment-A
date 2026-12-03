<?php
declare(strict_types=1);

/**
 * Field sets for the shared form modal of the admin console.
 *
 * Each <template data-form="…"> is cloned into #formFields by the page script
 * when a [data-modal="…"] button is clicked. Inputs are plain HTML controls
 * with name attributes, so the modal posts a normal form to admin.php.
 */

$formCourses = (new Course())->allWithCounts();
$formSubjects = (new Subject())->allWithDetails();
$formTeachers = (new Teacher())->allWithStats();
$formStudents = (new Student())->allWithStats();
$formExams = (new Result())->exams();
$formUnpaid = array_values(array_filter(
    (new Fee())->allWithStudent(),
    static fn (array $fee): bool => $fee['status'] !== 'Paid'
));

$departments = array_values(array_unique(array_merge(
    Teacher::DEPARTMENTS,
    (new Teacher())->departments(),
    (new Course())->departments()
)));
sort($departments);
?>

<!-- ================= STUDENT ================= -->
<template data-form="student" data-task="save_student" data-title="Add student" data-edit-title="Edit student"
          data-sub="People · enrolment record">
  <div class="grid-2">
    <div><label class="form-label" for="f_roll_no">Roll number</label>
      <input class="form-control tnum" id="f_roll_no" name="roll_no" type="text" placeholder="MIT/26/0001" required></div>
    <div><label class="form-label" for="f_name">Full name</label>
      <input class="form-control" id="f_name" name="name" type="text" placeholder="e.g. Aarav Deshpande" required></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_email">Institute email</label>
      <input class="form-control" id="f_email" name="email" type="email" placeholder="name@meridian.edu" required></div>
    <div><label class="form-label" for="f_course_id">Programme</label>
      <select class="form-select" id="f_course_id" name="course_id" required>
        <?php foreach ($formCourses as $course): ?>
          <option value="<?= (int) $course['id'] ?>"><?= e($course['short_name']) ?> — <?= e($course['name']) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <div class="grid-3">
    <div><label class="form-label" for="f_semester">Semester</label>
      <input class="form-control tnum" id="f_semester" name="semester" type="number" min="1" max="12" value="1" required></div>
    <div><label class="form-label" for="f_section">Section</label>
      <input class="form-control tnum" id="f_section" name="section" type="text" placeholder="CSE-A" required></div>
    <div><label class="form-label" for="f_batch_year">Batch year</label>
      <input class="form-control tnum" id="f_batch_year" name="batch_year" type="number" min="1990" max="<?= (int) date('Y') + 1 ?>" value="<?= (int) date('Y') ?>" required></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_guardian_name">Guardian name</label>
      <input class="form-control" id="f_guardian_name" name="guardian_name" type="text" placeholder="Contact person"></div>
    <div><label class="form-label" for="f_guardian_phone">Guardian phone</label>
      <input class="form-control tnum" id="f_guardian_phone" name="guardian_phone" type="text" placeholder="+91 98220 00000"></div>
  </div>
  <div class="grid-3">
    <div><label class="form-label" for="f_phone">Student phone</label>
      <input class="form-control tnum" id="f_phone" name="phone" type="text" placeholder="+91 98230 00000"></div>
    <div><label class="form-label" for="f_blood_group">Blood group</label>
      <select class="form-select" id="f_blood_group" name="blood_group">
        <?php foreach (Student::BLOOD_GROUPS as $group): ?>
          <option value="<?= e($group) ?>"><?= e($group) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_status">Status</label>
      <select class="form-select" id="f_status" name="status">
        <?php foreach (Student::STATUSES as $status): ?>
          <option value="<?= e($status) ?>"><?= e($status) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_hostel">Hostel / residence</label>
      <input class="form-control" id="f_hostel" name="hostel" type="text" placeholder="Day scholar or Hostel Block D"></div>
    <div><label class="form-label" for="f_library_no">Library no.</label>
      <input class="form-control tnum" id="f_library_no" name="library_no" type="text" placeholder="LIB-04412"></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_pin">Portal PIN</label>
      <input class="form-control" id="f_pin" name="pin" type="password" minlength="6" autocomplete="new-password"
             placeholder="At least 6 characters — blank keeps the current PIN"></div>
    <div><label class="form-label" for="f_photo">Photograph</label>
      <input class="form-control" id="f_photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
      <span class="small-cap d-block mt-1">JPG, PNG or WebP · maximum <?= (int) (UPLOAD_MAX_BYTES / 1048576) ?> MB</span></div>
  </div>
</template>

<!-- ================= TEACHER ================= -->
<template data-form="teacher" data-task="save_teacher" data-title="Add teacher" data-edit-title="Edit teacher"
          data-sub="People · faculty register entry">
  <div class="grid-2">
    <div><label class="form-label" for="f_staff_id">Staff ID</label>
      <input class="form-control tnum" id="f_staff_id" name="staff_id" type="text" placeholder="MIT-T-128" required></div>
    <div><label class="form-label" for="f_tname">Full name</label>
      <input class="form-control" id="f_tname" name="name" type="text" placeholder="e.g. Dr. Nandita Sen" required></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_temail">Institute email</label>
      <input class="form-control" id="f_temail" name="email" type="email" placeholder="name@meridian.edu" required></div>
    <div><label class="form-label" for="f_department">Department</label>
      <select class="form-select" id="f_department" name="department" required>
        <?php foreach ($departments as $department): ?>
          <option value="<?= e($department) ?>"><?= e($department) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_designation">Designation</label>
      <input class="form-control" id="f_designation" name="designation" type="text" placeholder="Assistant Professor"></div>
    <div><label class="form-label" for="f_tphone">Phone</label>
      <input class="form-control tnum" id="f_tphone" name="phone" type="text" placeholder="+91 20 4455 2100"></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_tpin">Portal PIN</label>
      <input class="form-control" id="f_tpin" name="pin" type="password" minlength="6" autocomplete="new-password"
             placeholder="At least 6 characters — blank keeps the current PIN"></div>
    <div><label class="form-label" for="f_subjects">Subjects assigned</label>
      <select class="form-select" id="f_subjects" name="subjects[]" multiple size="6">
        <?php foreach ($formSubjects as $subject): ?>
          <option value="<?= (int) $subject['id'] ?>"><?= e($subject['code']) ?> · <?= e($subject['title']) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="small-cap d-block mt-1">Hold Ctrl / ⌘ to select more than one paper</span></div>
  </div>
</template>

<!-- ================= PROGRAMME ================= -->
<template data-form="course" data-task="save_course" data-title="Add programme" data-edit-title="Edit programme"
          data-sub="Academics · programme entry">
  <div class="grid-2">
    <div><label class="form-label" for="f_code">Programme code</label>
      <input class="form-control tnum" id="f_code" name="code" type="text" placeholder="BTECH-CSE" required></div>
    <div><label class="form-label" for="f_short_name">Short name</label>
      <input class="form-control" id="f_short_name" name="short_name" type="text" placeholder="B.Tech CSE" required></div>
  </div>
  <div><label class="form-label" for="f_cname">Programme title</label>
    <input class="form-control" id="f_cname" name="name" type="text" placeholder="B.Tech — Computer Science & Engineering" required></div>
  <div class="grid-2">
    <div><label class="form-label" for="f_cdepartment">Department</label>
      <select class="form-select" id="f_cdepartment" name="department" required>
        <?php foreach ($departments as $department): ?>
          <option value="<?= e($department) ?>"><?= e($department) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_level">Level</label>
      <select class="form-select" id="f_level" name="level">
        <?php foreach (Course::LEVELS as $level): ?>
          <option value="<?= e($level) ?>"><?= e($level) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_duration_years">Duration (years)</label>
      <input class="form-control tnum" id="f_duration_years" name="duration_years" type="number" step="0.5" min="0.5" max="10" value="3" required></div>
    <div><label class="form-label" for="f_semesters">Semesters</label>
      <input class="form-control tnum" id="f_semesters" name="semesters" type="number" min="1" max="12" value="6" required></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_credits">Credits</label>
      <input class="form-control tnum" id="f_credits" name="credits" type="number" min="0" max="400" value="120" required></div>
    <div><label class="form-label" for="f_intake">Intake</label>
      <input class="form-control tnum" id="f_intake" name="intake" type="number" min="0" max="5000" value="60" required></div>
  </div>
  <div><label class="form-label" for="f_description">Description</label>
    <textarea class="form-control" id="f_description" name="description" rows="3" placeholder="Shown on the public home page"></textarea></div>
</template>

<!-- ================= SUBJECT ================= -->
<template data-form="subject" data-task="save_subject" data-title="Add subject" data-edit-title="Edit subject"
          data-sub="Academics · subject entry">
  <div class="grid-2">
    <div><label class="form-label" for="f_scode">Subject code</label>
      <input class="form-control tnum" id="f_scode" name="code" type="text" placeholder="CS-411" required></div>
    <div><label class="form-label" for="f_stitle">Subject title</label>
      <input class="form-control" id="f_stitle" name="title" type="text" placeholder="Advanced Algorithms" required></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_scourse_id">Programme</label>
      <select class="form-select" id="f_scourse_id" name="course_id" required>
        <?php foreach ($formCourses as $course): ?>
          <option value="<?= (int) $course['id'] ?>"><?= e($course['short_name']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_ssemester">Semester</label>
      <input class="form-control tnum" id="f_ssemester" name="semester" type="number" min="1" max="12" value="1" required></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_sdepartment">Department</label>
      <select class="form-select" id="f_sdepartment" name="department" required>
        <?php foreach ($departments as $department): ?>
          <option value="<?= e($department) ?>"><?= e($department) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_type">Type</label>
      <select class="form-select" id="f_type" name="type">
        <?php foreach (Subject::TYPES as $type): ?>
          <option value="<?= e($type) ?>"><?= e($type) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_scredits">Credits</label>
      <input class="form-control tnum" id="f_scredits" name="credits" type="number" min="0" max="30" value="3" required></div>
    <div><label class="form-label" for="f_teacher_id">Faculty member</label>
      <select class="form-select" id="f_teacher_id" name="teacher_id">
        <option value="0">— Unassigned —</option>
        <?php foreach ($formTeachers as $teacher): ?>
          <option value="<?= (int) $teacher['id'] ?>"><?= e($teacher['name']) ?> · <?= e($teacher['staff_id']) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <div class="grid-3">
    <div><label class="form-label" for="f_max_theory">Theory maximum</label>
      <input class="form-control tnum" id="f_max_theory" name="max_theory" type="number" min="1" max="100" value="70" required></div>
    <div><label class="form-label" for="f_max_internal">Internal maximum</label>
      <input class="form-control tnum" id="f_max_internal" name="max_internal" type="number" min="0" max="100" value="30" required></div>
    <div><label class="form-label" for="f_sintake">Intake</label>
      <input class="form-control tnum" id="f_sintake" name="intake" type="number" min="0" max="5000" value="60" required></div>
  </div>
  <div><label class="form-label" for="f_sstatus">Status</label>
    <select class="form-select" id="f_sstatus" name="status">
      <?php foreach (Subject::STATUSES as $status): ?>
        <option value="<?= e($status) ?>"><?= e($status) ?></option>
      <?php endforeach; ?>
    </select>
    <span class="small-cap d-block mt-1">Theory maximum plus internal maximum must add up to 100</span></div>
</template>

<!-- ================= ATTENDANCE EXCEPTION ================= -->
<template data-form="attendance" data-task="log_attendance" data-title="Log attendance exception"
          data-sub="Academics · single period entry">
  <div class="grid-2">
    <div><label class="form-label" for="f_student_id">Student</label>
      <select class="form-select" id="f_student_id" name="student_id" required>
        <option value="">— Select a student —</option>
        <?php foreach ($formStudents as $student): ?>
          <option value="<?= (int) $student['id'] ?>"><?= e($student['name']) ?> · <?= e($student['roll_no']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_subject_id">Subject</label>
      <select class="form-select" id="f_subject_id" name="subject_id" required>
        <option value="">— Select a subject —</option>
        <?php foreach ($formSubjects as $subject): ?>
          <option value="<?= (int) $subject['id'] ?>"><?= e($subject['code']) ?> · <?= e($subject['title']) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <div class="grid-3">
    <div><label class="form-label" for="f_adate">Date</label>
      <input class="form-control tnum" id="f_adate" name="date" type="date" value="<?= e(today()) ?>" max="<?= e(today()) ?>" required></div>
    <div><label class="form-label" for="f_period">Period</label>
      <select class="form-select tnum" id="f_period" name="period">
        <?php foreach (period_slots() as $number => $slot): ?>
          <option value="<?= $number ?>"><?= $number ?> · <?= e($slot[0]) ?>–<?= e($slot[1]) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_astatus">Status</label>
      <select class="form-select" id="f_astatus" name="status">
        <option value="P">Present</option>
        <option value="A">Absent</option>
        <option value="L">Late</option>
      </select></div>
  </div>
  <div><label class="form-label" for="f_remark">Remark</label>
    <input class="form-control" id="f_remark" name="remark" type="text" maxlength="160" placeholder="Optional remark"></div>
</template>

<!-- ================= ATTENDANCE SHEET ================= -->
<template data-form="sheet" data-task="save_sheet" data-title="Edit attendance session"
          data-sub="Academics · period sheet">
  <input type="hidden" name="subject_id" value="">
  <input type="hidden" name="date" value="">
  <input type="hidden" name="period" value="">
  <input type="hidden" name="section" value="">
  <div class="table-wrap">
    <table class="table-ledger">
      <thead><tr><th>Roll no.</th><th>Student</th><th style="width:150px">Status</th><th>Remark</th></tr></thead>
      <tbody data-sheet-rows></tbody>
    </table>
  </div>
</template>

<!-- ================= RESULT ================= -->
<template data-form="result" data-task="save_result" data-title="Publish result" data-edit-title="Edit result"
          data-sub="Academics · examination outcome">
  <div class="grid-2">
    <div><label class="form-label" for="f_rstudent_id">Student</label>
      <select class="form-select" id="f_rstudent_id" name="student_id" required>
        <option value="">— Select a student —</option>
        <?php foreach ($formStudents as $student): ?>
          <option value="<?= (int) $student['id'] ?>"><?= e($student['name']) ?> · <?= e($student['roll_no']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_rsubject_id">Subject</label>
      <select class="form-select" id="f_rsubject_id" name="subject_id" required>
        <option value="">— Select a subject —</option>
        <?php foreach ($formSubjects as $subject): ?>
          <option value="<?= (int) $subject['id'] ?>"><?= e($subject['code']) ?> · <?= e($subject['title']) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <div class="grid-3">
    <div><label class="form-label" for="f_exam">Examination</label>
      <input class="form-control" id="f_exam" name="exam" type="text" list="formExamList" placeholder="End-semester 2026" required>
      <datalist id="formExamList">
        <?php foreach ($formExams as $exam): ?>
          <option value="<?= e($exam['exam']) ?>"></option>
        <?php endforeach; ?>
      </datalist></div>
    <div><label class="form-label" for="f_theory">Theory marks</label>
      <input class="form-control tnum" id="f_theory" name="theory" type="number" min="0" max="100" required></div>
    <div><label class="form-label" for="f_internal">Internal marks</label>
      <input class="form-control tnum" id="f_internal" name="internal" type="number" min="0" max="100" required></div>
  </div>
  <label class="d-flex gap-2 align-items-center small" style="color:var(--muted)">
    <input type="checkbox" name="published" value="1" checked> Publish to the student's marksheet immediately</label>
</template>

<!-- ================= FEE INVOICE ================= -->
<template data-form="fee" data-task="save_fee" data-title="Raise invoice" data-edit-title="Edit invoice"
          data-sub="Office · accounts ledger entry">
  <div class="grid-2">
    <div><label class="form-label" for="f_fstudent_id">Student</label>
      <select class="form-select" id="f_fstudent_id" name="student_id" required>
        <option value="">— Select a student —</option>
        <?php foreach ($formStudents as $student): ?>
          <option value="<?= (int) $student['id'] ?>"><?= e($student['name']) ?> · <?= e($student['roll_no']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_category">Category</label>
      <select class="form-select" id="f_category" name="category">
        <?php foreach (Fee::CATEGORIES as $category): ?>
          <option value="<?= e($category) ?>"><?= e($category) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <div><label class="form-label" for="f_fdescription">Description</label>
    <input class="form-control" id="f_fdescription" name="description" type="text" placeholder="Instalment 3 · Tuition" required></div>
  <div class="grid-3">
    <div><label class="form-label" for="f_amount">Amount (INR)</label>
      <input class="form-control tnum" id="f_amount" name="amount" type="number" step="0.01" min="1" required></div>
    <div><label class="form-label" for="f_paid_amount">Received (INR)</label>
      <input class="form-control tnum" id="f_paid_amount" name="paid_amount" type="number" step="0.01" min="0" value="0"></div>
    <div><label class="form-label" for="f_due_date">Due date</label>
      <input class="form-control tnum" id="f_due_date" name="due_date" type="date" value="<?= e(today()) ?>" required></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_paid_date">Paid date</label>
      <input class="form-control tnum" id="f_paid_date" name="paid_date" type="date"></div>
    <div><label class="form-label" for="f_mode">Mode</label>
      <select class="form-select" id="f_mode" name="mode">
        <option value="">— Not received yet —</option>
        <?php foreach (Fee::MODES as $mode): ?>
          <option value="<?= e($mode) ?>"><?= e($mode) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
</template>

<!-- ================= FEE PAYMENT ================= -->
<template data-form="payment" data-task="record_payment" data-title="Record payment"
          data-sub="Office · accounts ledger entry">
  <div><label class="form-label" for="f_invoice_id">Invoice</label>
    <select class="form-select" id="f_invoice_id" name="invoice_id" required>
      <?php if ($formUnpaid === []): ?>
        <option value="">— Every invoice is settled —</option>
      <?php endif; ?>
      <?php foreach ($formUnpaid as $fee): ?>
        <option value="<?= (int) $fee['id'] ?>">
          <?= e($fee['invoice_no']) ?> · <?= e($fee['student_name']) ?> · <?= e($fee['description']) ?> · balance <?= e(inr((float) $fee['amount'] - (float) $fee['paid_amount'])) ?>
        </option>
      <?php endforeach; ?>
    </select></div>
  <div class="grid-3">
    <div><label class="form-label" for="f_pamount">Amount received (INR)</label>
      <input class="form-control tnum" id="f_pamount" name="amount" type="number" step="0.01" min="1" required></div>
    <div><label class="form-label" for="f_pmode">Mode</label>
      <select class="form-select" id="f_pmode" name="mode">
        <?php foreach (Fee::MODES as $mode): ?>
          <option value="<?= e($mode) ?>"><?= e($mode) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_ppaid_date">Paid date</label>
      <input class="form-control tnum" id="f_ppaid_date" name="paid_date" type="date" value="<?= e(today()) ?>" required></div>
  </div>
</template>

<!-- ================= NOTICE ================= -->
<template data-form="notice" data-task="save_notice" data-title="Publish notice" data-edit-title="Edit notice"
          data-sub="Office · circular to all portals">
  <div><label class="form-label" for="f_ntitle">Notice title</label>
    <input class="form-control" id="f_ntitle" name="title" type="text" placeholder="e.g. Examination time table published" required></div>
  <div class="grid-2">
    <div><label class="form-label" for="f_ncategory">Category</label>
      <select class="form-select" id="f_ncategory" name="category">
        <?php foreach (Notice::CATEGORIES as $category): ?>
          <option value="<?= e($category) ?>"><?= e($category) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_noffice">Issuing office</label>
      <input class="form-control" id="f_noffice" name="office" type="text" placeholder="Examination Cell" required></div>
  </div>
  <div class="grid-3">
    <div><label class="form-label" for="f_audience">Audience</label>
      <select class="form-select" id="f_audience" name="audience">
        <?php foreach (Notice::AUDIENCES as $audience): ?>
          <option value="<?= e($audience) ?>"><?= e($audience) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_nstatus">Status</label>
      <select class="form-select" id="f_nstatus" name="status">
        <?php foreach (Notice::STATUSES as $status): ?>
          <option value="<?= e($status) ?>"><?= e($status) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_issued_on">Issue date</label>
      <input class="form-control tnum" id="f_issued_on" name="issued_on" type="date" value="<?= e(today()) ?>" required></div>
  </div>
  <div><label class="form-label" for="f_nbody">Body</label>
    <textarea class="form-control" id="f_nbody" name="body" rows="5" placeholder="Circular text…" required></textarea></div>
</template>

<!-- ================= ROUTINE SLOT ================= -->
<template data-form="routine" data-task="save_routine" data-title="Add period" data-edit-title="Edit period"
          data-sub="Academics · timetable slot">
  <div class="grid-2">
    <div><label class="form-label" for="f_rcourse_id">Programme</label>
      <select class="form-select" id="f_rcourse_id" name="course_id" required>
        <?php foreach ($formCourses as $course): ?>
          <option value="<?= (int) $course['id'] ?>"><?= e($course['short_name']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_rsemester">Semester</label>
      <input class="form-control tnum" id="f_rsemester" name="semester" type="number" min="1" max="12" value="1" required></div>
  </div>
  <div class="grid-3">
    <div><label class="form-label" for="f_rsection">Section</label>
      <input class="form-control tnum" id="f_rsection" name="section" type="text" placeholder="CSE-A" required></div>
    <div><label class="form-label" for="f_day">Day</label>
      <select class="form-select" id="f_day" name="day">
        <?php foreach (Routine::DAYS as $day): ?>
          <option value="<?= e($day) ?>"><?= e($day) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_rperiod">Period</label>
      <select class="form-select tnum" id="f_rperiod" name="period">
        <?php foreach (period_slots() as $number => $slot): ?>
          <option value="<?= $number ?>"><?= $number ?> · <?= e($slot[0]) ?>–<?= e($slot[1]) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <div class="grid-2">
    <div><label class="form-label" for="f_rsubject_id">Subject</label>
      <select class="form-select" id="f_rsubject_id" name="subject_id" required>
        <?php foreach ($formSubjects as $subject): ?>
          <option value="<?= (int) $subject['id'] ?>"><?= e($subject['code']) ?> · <?= e($subject['title']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label class="form-label" for="f_rteacher_id">Faculty member</label>
      <select class="form-select" id="f_rteacher_id" name="teacher_id">
        <option value="0">— Subject's own teacher —</option>
        <?php foreach ($formTeachers as $teacher): ?>
          <option value="<?= (int) $teacher['id'] ?>"><?= e($teacher['name']) ?> · <?= e($teacher['staff_id']) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <div><label class="form-label" for="f_room">Room</label>
    <input class="form-control" id="f_room" name="room" type="text" placeholder="C-204"></div>
</template>
