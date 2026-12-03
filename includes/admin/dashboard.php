<?php
declare(strict_types=1);

/**
 * Admin console — Dashboard.
 * Figures, charts and the activity feed are computed from SQLite on every load.
 *
 * @var array  $kpi
 * @var array  $modules
 * @var string $view
 * @var string $academicYear
 */

$charts = (new Stats())->charts();
$activity = (new Stats())->activity(6);
$recentFees = (new Fee())->recentTransactions(6);
$fees = $kpi['fees'];

$delta = $kpi['attendance_delta'];
$deltaClass = $delta === null ? '' : ($delta >= 0 ? ' up' : ' down');
$deltaIcon = $delta === null ? 'bi-dash' : ($delta >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right');
$deltaText = $delta === null
    ? 'latest session on record'
    : abs($delta) . ' pts vs ' . fmt_date((string) $kpi['attendance_date'], 'd M');
?>
<section class="view<?= $view === 'dashboard' ? ' active' : '' ?>" id="view-dashboard">
  <div class="view-head">
    <div>
      <p class="kicker mb-2">Registrar's overview</p>
      <h2>Institute at a glance</h2>
      <p>Academic year <?= e($academicYear) ?> · figures refresh as teachers submit their daily sheets.</p>
    </div>
    <div class="d-flex gap-2 no-print">
      <?php if (in_array('notices', $modules, true)): ?>
        <button class="btn btn-line btn-sm" data-view-jump="notices"><i class="bi bi-megaphone"></i> Issue notice</button>
      <?php endif; ?>
      <?php if (in_array('students', $modules, true)): ?>
        <button class="btn btn-ink btn-sm" data-modal="student"><i class="bi bi-plus-lg"></i> Add student</button>
      <?php endif; ?>
    </div>
  </div>

  <div class="kpi-grid">
    <div class="kpi">
      <div class="kpi-label">Total students <i class="bi bi-people"></i></div>
      <div class="kpi-value" data-count="<?= (int) $kpi['students'] ?>">0</div>
      <div class="kpi-delta up"><i class="bi bi-arrow-up-right"></i> <?= (int) $kpi['new_this_year'] ?> admitted this academic year</div>
    </div>
    <div class="kpi">
      <div class="kpi-label">Attendance · <?= e(fmt_date((string) $kpi['attendance_date'], 'd M')) ?> <i class="bi bi-clipboard-check"></i></div>
      <div class="kpi-value" data-count="<?= e($kpi['attendance_pct']) ?>" data-decimals="1" data-suffix="%">0</div>
      <div class="kpi-delta<?= $deltaClass ?>"><i class="bi <?= $deltaIcon ?>"></i> <?= e($deltaText) ?></div>
    </div>
    <div class="kpi">
      <div class="kpi-label">Fees collected <i class="bi bi-cash-coin"></i></div>
      <div class="kpi-value">₹<span data-count="<?= e(number_format($fees['collected'] / 10000000, 2, '.', '')) ?>" data-decimals="2">0</span> Cr</div>
      <div class="kpi-delta<?= $fees['collected_pct'] >= 75 ? ' up' : ' down' ?>">
        <i class="bi <?= $fees['collected_pct'] >= 75 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' ?>"></i>
        <?= e(number_format((float) $fees['collected_pct'], 0)) ?>% of <?= e(inr((float) $fees['billed'], true)) ?> billed
      </div>
    </div>
    <div class="kpi">
      <div class="kpi-label">Faculty on roll <i class="bi bi-person-workspace"></i></div>
      <div class="kpi-value" data-count="<?= (int) $kpi['faculty'] ?>">0</div>
      <div class="kpi-delta up"><i class="bi bi-arrow-up-right"></i> <?= (int) $kpi['departments'] ?> departments · <?= (int) $kpi['subjects'] ?> papers</div>
    </div>
  </div>

  <div class="chart-grid">
    <div class="panel">
      <div class="panel-head">
        <div><h3>Enrolment trend</h3><span class="small-cap">Students on roll · cumulative by admission year</span></div>
        <span class="chip chip-p"><?= (int) $kpi['new_this_year'] ?> admitted this year</span>
      </div>
      <div class="panel-body"><div class="chart-box"><canvas id="chartEnrolment"></canvas></div></div>
    </div>
    <div class="panel">
      <div class="panel-head"><div><h3>Attendance</h3><span class="small-cap">All periods · <?= e(fmt_date((string) $kpi['attendance_date'], 'd F Y')) ?></span></div></div>
      <div class="panel-body"><div class="chart-box"><canvas id="chartAttendance"></canvas></div></div>
    </div>
  </div>

  <div class="chart-grid-3">
    <div class="panel">
      <div class="panel-head"><div><h3>Fee collection</h3><span class="small-cap">₹ lakh by month</span></div></div>
      <div class="panel-body"><div class="chart-box sm"><canvas id="chartFees"></canvas></div></div>
    </div>
    <div class="panel">
      <div class="panel-head"><div><h3>Enrolment by programme</h3><span class="small-cap">Head count</span></div></div>
      <div class="panel-body"><div class="chart-box sm"><canvas id="chartDepartments"></canvas></div></div>
    </div>
    <div class="panel">
      <div class="panel-head"><div><h3>Office activity</h3><span class="small-cap">Latest entries</span></div></div>
      <div class="panel-body py-2">
        <?php foreach ($activity as $item): ?>
          <div class="activity"><span class="dot" style="background:<?= e($item['color']) ?>"></span>
            <div><time><?= e(fmt_date($item['time'], 'd M · H:i')) ?> · <?= e($item['label']) ?></time><?= e($item['text']) ?></div></div>
        <?php endforeach; ?>
        <?php if ($activity === []): ?>
          <p class="small mb-0 py-3" style="color:var(--muted)">Nothing has been recorded yet.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <div><h3>Recent fee transactions</h3><span class="small-cap">Last entries in the accounts ledger</span></div>
      <?php if (in_array('fees', $modules, true)): ?>
        <button class="btn btn-line btn-sm" data-view-jump="fees">Open fees module <i class="bi bi-arrow-right"></i></button>
      <?php endif; ?>
    </div>
    <div class="table-wrap">
      <table class="table-ledger">
        <thead><tr><th>Receipt</th><th>Student</th><th>Description</th><th>Mode</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($recentFees as $fee): ?>
            <tr>
              <td class="tnum"><?= e($fee['receipt_no'] ?? '—') ?></td>
              <td><b><?= e($fee['student_name']) ?></b> · <?= e($fee['roll_no']) ?></td>
              <td><?= e($fee['description']) ?></td>
              <td><?= e($fee['mode'] !== '' ? $fee['mode'] : '—') ?></td>
              <td class="num tnum"><?= e(inr((float) $fee['paid_amount'])) ?></td>
              <td>
                <?php if ($fee['status'] === 'Paid'): ?>
                  <span class="chip chip-paid">Cleared</span>
                <?php elseif ($fee['status'] === 'Part paid'): ?>
                  <span class="chip chip-part">In clearing</span>
                <?php else: ?>
                  <span class="chip chip-due">Pending</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if ($recentFees === []): ?>
            <tr><td colspan="6" class="text-center py-4">No payment has been recorded yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<script>
window.MITM_CHARTS = <?= json_encode($charts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
</script>
