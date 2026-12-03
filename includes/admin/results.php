<?php
declare(strict_types=1);

/**
 * Admin console — Examination results.
 *
 * @var array  $modules
 * @var string $view
 */

$resultModel = new Result();
$exams = $resultModel->exams();
$exam = get('exam');
if ($exam === '') {
    $exam = $resultModel->latestExam() ?? '';
}

$outcomes = $exam !== '' ? $resultModel->outcomes($exam) : [];

$appeared = 0;
$passed = 0;
foreach ($outcomes as $outcome) {
    $appeared += (int) $outcome['appeared'];
    $passed += (int) $outcome['passed'];
}
?>
<section class="view<?= $view === 'results' ? ' active' : '' ?>" id="view-results">
  <div class="view-head">
    <div><p class="kicker mb-2">Academics</p><h2>Examination results</h2>
      <p><?= e($exam !== '' ? $exam : 'No examination on record') ?> · <b data-result-count>0</b> subject outcomes.</p></div>
    <div class="d-flex gap-2 no-print align-items-end">
      <?php if (count($exams) > 1): ?>
        <form method="get" action="admin.php" class="d-flex gap-2 align-items-end">
          <input type="hidden" name="view" value="results">
          <div><span class="small-cap d-block">Examination</span>
            <select class="form-select form-select-sm" name="exam" data-autosubmit>
              <?php foreach ($exams as $option): ?>
                <option value="<?= e($option['exam']) ?>"<?= selected($exam, $option['exam']) ?>><?= e($option['exam']) ?></option>
              <?php endforeach; ?>
            </select></div>
          <noscript><button class="btn btn-line btn-sm" type="submit">Show</button></noscript>
        </form>
      <?php endif; ?>
      <button class="btn btn-line btn-sm" data-print="#resultSummary"><i class="bi bi-printer"></i> Print summary</button>
      <?php if ($exam !== ''): ?>
        <form method="post" action="admin.php" class="d-inline"
              data-confirm="Publish every pending result of <?= e($exam) ?> to the students?">
          <?= csrf_field() ?>
          <input type="hidden" name="task" value="publish_all">
          <input type="hidden" name="exam" value="<?= e($exam) ?>">
          <input type="hidden" name="return_exam" value="<?= e($exam) ?>">
          <button class="btn btn-line btn-sm" type="submit"><i class="bi bi-send"></i> Publish all</button>
        </form>
      <?php endif; ?>
      <button class="btn btn-ink btn-sm" data-modal="result"><i class="bi bi-plus-lg"></i> Publish result</button>
    </div>
  </div>

  <div class="panel print-area" id="resultSummary" data-search-scope>
    <div class="panel-head">
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <div class="search-bar"><i class="bi bi-search"></i>
          <input class="form-control" data-search placeholder="Search subject or department…"></div>
        <button class="filter-chip active" data-chip="all" type="button">All</button>
        <button class="filter-chip" data-chip="cse" type="button">CSE</button>
        <button class="filter-chip" data-chip="ece" type="button">ECE</button>
        <button class="filter-chip" data-chip="mba" type="button">Management</button>
        <button class="filter-chip" data-chip="math" type="button">Mathematics</button>
        <button class="filter-chip" data-chip="ds" type="button">Data Science</button>
      </div>
      <span class="small-cap">Controller of examinations</span>
    </div>
    <div class="table-wrap">
      <table class="table-ledger">
        <thead><tr><th>Subject</th><th>Department</th><th>Appeared</th><th>Passed</th><th>Pass %</th><th>Average</th><th>Topper</th><th>Result</th><th class="no-print" style="width:190px">Action</th></tr></thead>
        <tbody id="resultsBody">
          <?php foreach ($outcomes as $outcome): ?>
            <?php $declared = $outcome['state'] === 'Declared'; ?>
            <tr data-row data-tag="<?= e(dept_tag((string) $outcome['department'])) ?>">
              <td><b><?= e($outcome['code']) ?> <?= e(str_limit((string) $outcome['title'], 26)) ?></b></td>
              <td><?= e($outcome['department']) ?></td>
              <td class="num tnum"><?= (int) $outcome['appeared'] ?></td>
              <td class="num tnum"><?= (int) $outcome['passed'] ?></td>
              <td class="num tnum"<?= $outcome['pass_pct'] < 75 ? ' style="color:var(--accent)"' : '' ?>><?= e(number_format((float) $outcome['pass_pct'], 1)) ?></td>
              <td class="num tnum"><?= e(number_format((float) $outcome['average'], 1)) ?></td>
              <td><?= e($outcome['topper'] ?? '—') ?></td>
              <td>
                <?php if ($declared): ?>
                  <span class="chip chip-p">Declared</span>
                <?php elseif ($outcome['state'] === 'Partly published'): ?>
                  <span class="chip chip-l">Partly published</span>
                <?php else: ?>
                  <span class="chip chip-l">Under review</span>
                <?php endif; ?>
              </td>
              <td class="no-print">
                <form method="post" action="admin.php" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="task" value="publish_subject">
                  <input type="hidden" name="subject_id" value="<?= (int) $outcome['subject_id'] ?>">
                  <input type="hidden" name="exam" value="<?= e($exam) ?>">
                  <input type="hidden" name="state" value="<?= $declared ? '0' : '1' ?>">
                  <input type="hidden" name="return_exam" value="<?= e($exam) ?>">
                  <button class="btn btn-line btn-xs" type="submit"><?= $declared ? 'Withdraw' : 'Publish' ?></button>
                </form>
                <form method="post" action="admin.php" class="d-inline"
                      data-confirm="Delete every <?= e($outcome['code']) ?> result of <?= e($exam) ?>?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="task" value="delete_results">
                  <input type="hidden" name="subject_id" value="<?= (int) $outcome['subject_id'] ?>">
                  <input type="hidden" name="exam" value="<?= e($exam) ?>">
                  <input type="hidden" name="return_exam" value="<?= e($exam) ?>">
                  <button class="btn btn-line btn-xs" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if ($outcomes === []): ?>
            <tr><td colspan="9" class="text-center py-4">No result has been entered for this examination.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="panel-body border-top d-flex justify-content-between align-items-center no-print" data-empty style="display:none">
      <span class="small-cap">No outcomes match this filter.</span>
    </div>
    <div class="panel-head border-top" style="border-bottom:0">
      <span class="small-cap tnum"><b data-result-count>0</b> outcomes listed · institute pass rate <?= $appeared > 0 ? e(number_format($passed / $appeared * 100, 1)) : '0.0' ?>%</span>
      <span class="small-cap">Signed · Controller of Examinations</span>
    </div>
  </div>
</section>
