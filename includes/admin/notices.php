<?php
declare(strict_types=1);

/**
 * Admin console — Notices and circulars.
 *
 * @var array  $modules
 * @var string $view
 */

$notices = (new Notice())->allOrdered();

$totalReads = 0;
$liveCount = 0;
foreach ($notices as $notice) {
    $totalReads += (int) $notice['reads'];
    if ($notice['status'] === 'Live') {
        $liveCount++;
    }
}
?>
<section class="view<?= $view === 'notices' ? ' active' : '' ?>" id="view-notices">
  <div class="view-head">
    <div><p class="kicker mb-2">Office</p><h2>Notices &amp; circulars</h2>
      <p><?= count($notices) ?> issued · <?= $liveCount ?> live on the notice board · <b data-result-count>0</b> listed.</p></div>
    <button class="btn btn-ink btn-sm" data-modal="notice"><i class="bi bi-plus-lg"></i> New notice</button>
  </div>

  <div class="panel" data-search-scope>
    <div class="panel-head">
      <div class="d-flex gap-2 align-items-center flex-wrap">
        <div class="search-bar"><i class="bi bi-search"></i>
          <input class="form-control" data-search placeholder="Search title or issuing office…"></div>
        <button class="filter-chip active" data-chip="all" type="button">All</button>
        <button class="filter-chip" data-chip="academic" type="button">Academic</button>
        <button class="filter-chip" data-chip="event" type="button">Event</button>
        <button class="filter-chip" data-chip="admin" type="button">Admin</button>
        <button class="filter-chip" data-chip="urgent" type="button">Urgent</button>
      </div>
      <span class="small-cap">Issued by the registrar</span>
    </div>
    <div class="table-wrap">
      <table class="table-ledger">
        <thead><tr><th>Ref</th><th>Title</th><th>Category</th><th>Issued</th><th>Audience</th><th>Reads</th><th>Status</th><th class="no-print" style="width:260px">Action</th></tr></thead>
        <tbody id="noticesBody">
          <?php foreach ($notices as $notice): ?>
            <?php
              $record = [
                  'id'        => (int) $notice['id'],
                  'title'     => $notice['title'],
                  'category'  => $notice['category'],
                  'office'    => $notice['office'],
                  'audience'  => $notice['audience'],
                  'status'    => $notice['status'],
                  'issued_on' => $notice['issued_on'],
                  'body'      => $notice['body'],
              ];
              $reader = [
                  'title' => $notice['title'],
                  'meta'  => $notice['ref_no'] . ' · ' . $notice['office'] . ' · ' . $notice['audience'] . ' · ' . fmt_date((string) $notice['issued_on']),
                  'body'  => $notice['body'],
              ];
              $archived = $notice['status'] === 'Archived';
            ?>
            <tr data-row data-tag="<?= e(strtolower((string) $notice['category'])) ?>">
              <td class="tnum"><?= e($notice['ref_no']) ?></td>
              <td><b><?= e($notice['title']) ?></b><div class="small-cap"><?= e($notice['office']) ?></div></td>
              <td><span class="tag <?= e(notice_tag_class((string) $notice['category'])) ?>"><?= e($notice['category']) ?></span></td>
              <td class="tnum"><?= e(fmt_date((string) $notice['issued_on'])) ?></td>
              <td><?= e($notice['audience']) ?></td>
              <td class="num tnum"><?= number_format((int) $notice['reads']) ?></td>
              <td><?= notice_status_chip((string) $notice['status']) ?></td>
              <td class="no-print">
                <button class="btn btn-line btn-xs" data-view-record="<?= json_attr($reader) ?>">View</button>
                <button class="btn btn-line btn-xs" data-modal="notice" data-record="<?= json_attr($record) ?>">Edit</button>
                <form method="post" action="admin.php" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="task" value="notice_status">
                  <input type="hidden" name="id" value="<?= (int) $notice['id'] ?>">
                  <input type="hidden" name="status" value="<?= $archived ? 'Live' : 'Archived' ?>">
                  <button class="btn btn-line btn-xs" type="submit"><?= $archived ? 'Restore' : 'Archive' ?></button>
                </form>
                <form method="post" action="admin.php" class="d-inline"
                      data-confirm="Delete circular <?= e($notice['ref_no']) ?> permanently?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="task" value="delete_notice">
                  <input type="hidden" name="id" value="<?= (int) $notice['id'] ?>">
                  <button class="btn btn-line btn-xs" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if ($notices === []): ?>
            <tr><td colspan="8" class="text-center py-4">No circular has been issued yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="panel-body border-top d-flex justify-content-between align-items-center no-print" data-empty style="display:none">
      <span class="small-cap">No circulars match this filter.</span>
    </div>
    <div class="panel-head border-top" style="border-bottom:0">
      <span class="small-cap tnum"><b data-result-count>0</b> notices listed</span>
      <span class="small-cap tnum"><?= number_format($totalReads) ?> reads recorded</span>
    </div>
  </div>
</section>
