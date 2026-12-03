<?php
declare(strict_types=1);

/**
 * Admin console — Fee collection.
 *
 * @var array  $modules
 * @var string $view
 */

$feeModel = new Fee();
$fees = $feeModel->allWithStudent();
$totals = $feeModel->totals();

$receiptId = get_int('receipt');
$receipt = $receiptId > 0 ? $feeModel->findWithStudent($receiptId) : null;
if ($receipt !== null && (float) $receipt['paid_amount'] <= 0) {
    $receipt = null;
}

$overdueAmount = 0.0;
foreach ($fees as $fee) {
    if ((bool) $fee['is_overdue']) {
        $overdueAmount += (float) $fee['amount'] - (float) $fee['paid_amount'];
    }
}
?>
<section class="view<?= $view === 'fees' ? ' active' : '' ?>" id="view-fees">
  <div class="view-head">
    <div><p class="kicker mb-2">Office</p><h2>Fee collection</h2>
      <p>Outstanding <?= e(inr((float) $totals['outstanding'], true)) ?> across <?= (int) $totals['unpaid_count'] ?> invoices · <b data-result-count>0</b> invoices listed.</p></div>
    <div class="d-flex gap-2 no-print">
      <button class="btn btn-line btn-sm" data-modal="payment"><i class="bi bi-cash"></i> Record payment</button>
      <button class="btn btn-ink btn-sm" data-modal="fee"><i class="bi bi-plus-lg"></i> Raise invoice</button>
    </div>
  </div>

  <?php if ($receipt !== null): ?>
    <div class="panel print-area mb-3" id="feeReceipt">
      <div class="panel-head">
        <div class="d-flex gap-3 align-items-center">
          <span class="brand-mark" style="width:44px;height:44px">M</span>
          <div><h3 class="mb-0">Fee receipt · <?= e($receipt['receipt_no']) ?></h3>
            <span class="small-cap">Meridian Institute of Technology &amp; Management · Accounts Office</span></div>
        </div>
        <div class="d-flex gap-2 no-print">
          <a class="btn btn-line btn-sm" href="admin.php?view=fees">Close</a>
          <button class="btn btn-ink btn-sm" data-print="#feeReceipt"><i class="bi bi-printer"></i> Print</button>
        </div>
      </div>
      <div class="panel-body">
        <div class="grid-3 mb-3 pb-3" style="border-bottom:1px solid var(--rule)">
          <div class="id-field"><span>Receipt no.</span><b class="tnum"><?= e($receipt['receipt_no']) ?></b></div>
          <div class="id-field"><span>Invoice no.</span><b class="tnum"><?= e($receipt['invoice_no']) ?></b></div>
          <div class="id-field"><span>Paid on</span><b class="tnum"><?= e(fmt_date((string) $receipt['paid_date'], 'd F Y')) ?></b></div>
          <div class="id-field"><span>Student</span><b><?= e($receipt['student_name']) ?></b></div>
          <div class="id-field"><span>Roll number</span><b class="tnum"><?= e($receipt['roll_no']) ?></b></div>
          <div class="id-field"><span>Programme</span><b><?= e($receipt['course_short']) ?> · <?= e($receipt['section']) ?></b></div>
        </div>
        <div class="table-wrap">
          <table class="table-ledger">
            <thead><tr><th>Description</th><th>Category</th><th>Due date</th><th>Invoice amount</th><th>Received</th></tr></thead>
            <tbody>
              <tr>
                <td><?= e($receipt['description']) ?></td>
                <td><?= e($receipt['category']) ?></td>
                <td class="tnum"><?= e(fmt_date((string) $receipt['due_date'])) ?></td>
                <td class="num tnum"><?= e(inr((float) $receipt['amount'])) ?></td>
                <td class="num tnum"><?= e(inr((float) $receipt['paid_amount'])) ?></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="grid-3 mt-3 pt-3" style="border-top:1px solid var(--rule)">
          <div class="id-field"><span>Amount received</span><b class="tnum"><?= e(inr((float) $receipt['paid_amount'])) ?></b></div>
          <div class="id-field"><span>Mode</span><b><?= e($receipt['mode'] !== '' ? $receipt['mode'] : '—') ?></b></div>
          <div class="id-field"><span>Balance</span><b class="tnum"><?= e(inr((float) $receipt['amount'] - (float) $receipt['paid_amount'])) ?></b></div>
        </div>
        <p class="small mt-3 mb-0" style="color:var(--muted)">This is a computer-generated receipt drawn from the institute's SQLite ledger and is valid without a signature.</p>
      </div>
    </div>
  <?php endif; ?>

  <div class="kpi-grid">
    <div class="kpi"><div class="kpi-label">Collected <i class="bi bi-wallet2"></i></div>
      <div class="kpi-value">₹<span data-count="<?= e(number_format($totals['collected'] / 10000000, 2, '.', '')) ?>" data-decimals="2">0</span> Cr</div>
      <div class="kpi-delta up"><?= e(number_format((float) $totals['collected_pct'], 0)) ?>% of billed</div></div>
    <div class="kpi"><div class="kpi-label">Outstanding <i class="bi bi-hourglass-split"></i></div>
      <div class="kpi-value">₹<span data-count="<?= e(number_format($totals['outstanding'] / 10000000, 2, '.', '')) ?>" data-decimals="2">0</span> Cr</div>
      <div class="kpi-delta down"><?= (int) $totals['unpaid_count'] ?> invoices</div></div>
    <div class="kpi"><div class="kpi-label">Overdue <i class="bi bi-exclamation-diamond"></i></div>
      <div class="kpi-value" data-count="<?= (int) $totals['overdue_count'] ?>">0</div>
      <div class="kpi-delta down"><?= e(inr($overdueAmount, true)) ?> exposed</div></div>
    <div class="kpi"><div class="kpi-label">Receipts today <i class="bi bi-receipt"></i></div>
      <div class="kpi-value" data-count="<?= (int) $totals['receipts_today'] ?>">0</div>
      <div class="kpi-delta up"><?= e(inr((float) $totals['receipts_today_amount'], true)) ?> recorded</div></div>
  </div>

  <div class="panel" data-search-scope>
    <div class="panel-head">
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <div class="search-bar"><i class="bi bi-search"></i>
          <input class="form-control" data-search placeholder="Search student, invoice, description…"></div>
        <button class="filter-chip active" data-chip="all" type="button">All</button>
        <button class="filter-chip" data-chip="paid" type="button">Paid</button>
        <button class="filter-chip" data-chip="due" type="button">Due</button>
        <button class="filter-chip" data-chip="part" type="button">Part paid</button>
        <button class="filter-chip" data-chip="overdue" type="button">Overdue</button>
      </div>
      <span class="small-cap">Accounts ledger · INR</span>
    </div>
    <div class="table-wrap">
      <table class="table-ledger">
        <thead><tr><th>Invoice</th><th>Student</th><th>Description</th><th>Due date</th><th>Amount</th><th>Received</th><th>Status</th><th class="no-print" style="width:250px">Action</th></tr></thead>
        <tbody id="feesBody">
          <?php foreach ($fees as $fee): ?>
            <?php
              $tags = match ((string) $fee['status']) {
                  'Paid' => 'paid',
                  'Part paid' => 'part',
                  default => 'due',
              };
              if ((bool) $fee['is_overdue']) {
                  $tags .= ' overdue';
              }
              $balance = (float) $fee['amount'] - (float) $fee['paid_amount'];
              $record = [
                  'id'          => (int) $fee['id'],
                  'student_id'  => (int) $fee['student_id'],
                  'description' => $fee['description'],
                  'category'    => $fee['category'],
                  'amount'      => (float) $fee['amount'],
                  'paid_amount' => (float) $fee['paid_amount'],
                  'due_date'    => $fee['due_date'],
                  'paid_date'   => $fee['paid_date'],
                  'mode'        => $fee['mode'],
              ];
              $payment = ['id' => (int) $fee['id'], 'amount' => $balance];
            ?>
            <tr data-row data-tag="<?= e($tags) ?>">
              <td class="tnum"><?= e($fee['invoice_no']) ?></td>
              <td><b><?= e($fee['student_name']) ?></b> · <?= e($fee['roll_no']) ?></td>
              <td><?= e($fee['description']) ?><div class="small-cap"><?= e($fee['category']) ?><?= $fee['receipt_no'] !== null ? ' · ' . e($fee['receipt_no']) : '' ?></div></td>
              <td class="tnum"><?= e(fmt_date((string) $fee['due_date'])) ?></td>
              <td class="num tnum"><?= e(inr((float) $fee['amount'])) ?></td>
              <td class="num tnum"><?= e(inr((float) $fee['paid_amount'])) ?></td>
              <td><?= fee_status_chip((string) $fee['status'], (bool) $fee['is_overdue']) ?></td>
              <td class="no-print">
                <?php if ((float) $fee['paid_amount'] > 0): ?>
                  <a class="btn btn-line btn-xs" href="admin.php?view=fees&amp;receipt=<?= (int) $fee['id'] ?>">Receipt</a>
                <?php endif; ?>
                <?php if ($fee['status'] !== 'Paid'): ?>
                  <button class="btn btn-line btn-xs" data-modal="payment" data-record="<?= json_attr($payment) ?>">Record</button>
                <?php endif; ?>
                <button class="btn btn-line btn-xs" data-modal="fee" data-record="<?= json_attr($record) ?>">Edit</button>
                <form method="post" action="admin.php" class="d-inline"
                      data-confirm="Delete invoice <?= e($fee['invoice_no']) ?> of <?= e($fee['student_name']) ?>?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="task" value="delete_fee">
                  <input type="hidden" name="id" value="<?= (int) $fee['id'] ?>">
                  <button class="btn btn-line btn-xs" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if ($fees === []): ?>
            <tr><td colspan="8" class="text-center py-4">No invoice has been raised yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="panel-body border-top d-flex justify-content-between align-items-center no-print" data-empty style="display:none">
      <span class="small-cap">No invoices match this filter.</span>
    </div>
    <div class="panel-head border-top" style="border-bottom:0">
      <span class="small-cap tnum"><b data-result-count>0</b> invoices listed</span>
      <span class="small-cap tnum">Billed <?= e(inr((float) $totals['billed'])) ?> · received <?= e(inr((float) $totals['collected'])) ?></span>
    </div>
  </div>
</section>
