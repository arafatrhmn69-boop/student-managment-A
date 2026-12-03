<?php
declare(strict_types=1);

/**
 * index.php — public home page.
 *
 * Notices, programmes and institution statistics are read from SQLite on
 * every request, so anything the registrar changes in admin.php appears here
 * immediately. A small poller refreshes the notice board without a reload.
 */

require_once __DIR__ . '/config/bootstrap.php';

$noticeModel = new Notice();

/* ------------------------------------------------------------------
 | JSON feed for the live notice poller
 * ------------------------------------------------------------------ */
if (get('feed') === 'notices') {
    $items = [];
    foreach ($noticeModel->latest(6) as $notice) {
        $items[] = [
            'id'        => (int) $notice['id'],
            'day'       => date('d', strtotime((string) $notice['issued_on'])),
            'month'     => date('M', strtotime((string) $notice['issued_on'])),
            'category'  => (string) $notice['category'],
            'tag_class' => notice_tag_class((string) $notice['category']),
            'title'     => (string) $notice['title'],
            'sub'       => $notice['office'] . ' · ' . $notice['audience'],
            'body'      => (string) $notice['body'],
            'ref'       => (string) $notice['ref_no'],
            'issued'    => fmt_date((string) $notice['issued_on']),
        ];
    }

    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode(
        ['notices' => $items, 'stamp' => date('H:i:s')],
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
    );
    exit;
}

/* ------------------------------------------------------------------
 | Page data
 * ------------------------------------------------------------------ */
$notices = $noticeModel->latest(6);
$courses = (new Course())->allWithCounts();
$stats = (new Stats())->institution();
$settings = $stats['settings'];

$academicYear = $settings['academic_year'] ?? academic_year_for(new DateTimeImmutable('today'));
$currentTerm = $settings['current_term'] ?? term_for(new DateTimeImmutable('today'));
$placementRate = (float) ($settings['placement_rate'] ?? 0);
$placementDecimals = floor($placementRate) === $placementRate ? 0 : 1;
$heroNotice = $notices[0] ?? null;

/** Payload for the "Open" button of a notice row. */
$noticePayload = static fn (array $notice): array => [
    'title'  => (string) $notice['title'],
    'meta'   => $notice['ref_no'] . ' · ' . $notice['office'] . ' · ' . fmt_date((string) $notice['issued_on']),
    'body'   => (string) $notice['body'],
    'tag'    => (string) $notice['category'],
];
?>
<!DOCTYPE html>
<html lang="en" data-theme-default="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Meridian Institute of Technology &amp; Management — Registrar's Office</title>
<meta name="description" content="Meridian Institute of Technology & Management, Pune. Admissions, notices, programmes and the student & teacher portal.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700;1,9..144,500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body data-theme-default="light">

<!-- ================= NAV ================= -->
<header class="site-nav">
  <div class="container-fluid px-3 px-lg-4 d-flex align-items-center" style="height:100%">
    <div class="nav-inner w-100">
      <a class="brand" href="index.php">
        <span class="brand-mark">M</span>
        <span class="brand-name">Meridian Institute
          <span class="brand-sub d-block">Technology &amp; Management · Est. <?= e($settings['founded_year'] ?? '1962') ?></span>
        </span>
      </a>

      <nav class="nav-links" aria-label="Primary">
        <a href="#notices">Notices</a>
        <a href="#courses">Programmes</a>
        <a href="#campus">Campus</a>
        <a href="#portals">Portals</a>
      </nav>

      <div class="nav-tools">
        <button class="icon-btn" data-theme-toggle type="button" aria-label="Switch theme"><i class="bi bi-moon-stars"></i></button>
        <a class="btn btn-line btn-sm d-none d-md-inline-flex" href="admin.php"><i class="bi bi-shield-lock"></i> Admin</a>
        <a class="btn btn-ochre btn-sm" href="portal.php" aria-label="Student and Teacher Portal" title="Student and Teacher Portal">
          <i class="bi bi-box-arrow-in-right"></i><span class="d-none d-sm-inline">Student &amp; Teacher Portal</span>
        </a>
        <button class="icon-btn nav-burger" type="button" data-bs-toggle="collapse" data-bs-target="#mobileNav" aria-label="Menu"><i class="bi bi-list"></i></button>
      </div>
    </div>
  </div>
  <div class="collapse border-top" id="mobileNav" style="background:var(--panel)">
    <div class="container-fluid px-4 py-3 d-grid gap-2">
      <a class="btn btn-line btn-sm justify-content-start" href="#notices">Notices</a>
      <a class="btn btn-line btn-sm justify-content-start" href="#courses">Programmes</a>
      <a class="btn btn-line btn-sm justify-content-start" href="#campus">Campus</a>
      <a class="btn btn-line btn-sm justify-content-start" href="#portals">Portals</a>
      <a class="btn btn-line btn-sm justify-content-start" href="admin.php">Admin Console</a>
    </div>
  </div>
</header>

<!-- ================= HERO ================= -->
<section class="hero">
  <div class="container-fluid px-3 px-lg-4">
    <div class="hero-grid">
      <div class="hero-copy">
        <p class="kicker reveal">Admissions open · <?= e($currentTerm) ?> <?= e($academicYear) ?></p>
        <h1 class="display-xl reveal" data-d="1">Every learner,<br>on the <em>record</em>.</h1>
        <p class="lead-copy mt-4 reveal" data-d="2">
          Meridian Institute of Technology &amp; Management has kept a disciplined ledger of its
          students since <?= e($settings['founded_year'] ?? '1962') ?> — attendance, marks, fees and notices, now running live across a
          single connected system for students, teachers and the registrar's office.
        </p>
        <div class="hero-actions reveal" data-d="3">
          <a class="btn btn-ink" href="portal.php">Enter the portal <i class="bi bi-arrow-right"></i></a>
          <a class="btn btn-line" href="#courses">Browse programmes</a>
        </div>
        <div class="hero-meta reveal" data-d="4">
          <div><strong class="tnum"><?= e($settings['founded_year'] ?? '1962') ?></strong><span class="small-cap">Founded · Ashok Nagar, Pune</span></div>
          <div><strong><?= e($settings['accreditation'] ?? 'A+') ?></strong><span class="small-cap">NAAC accreditation cycle <?= e($settings['accreditation_cycle'] ?? '4') ?></span></div>
          <div><strong class="tnum"><?= e($settings['recruiters'] ?? '0') ?></strong><span class="small-cap">Recruiters this season</span></div>
        </div>
      </div>

      <figure class="hero-figure reveal" data-d="2" style="margin:0">
        <img src="https://images.pexels.com/photos/33591766/pexels-photo-33591766.jpeg?auto=compress&cs=tinysrgb&dpr=2&h=650&w=1400"
             alt="Meridian Institute courtyard and academic block">
        <figcaption>Ashok Nagar Campus · Block C</figcaption>

        <div class="hero-bulletin no-print">
          <div class="tagline"><span class="live-dot"></span><span class="small-cap" style="letter-spacing:.16em">Live from the registrar</span></div>
          <?php if ($heroNotice !== null): ?>
            <h4><?= e($heroNotice['title']) ?></h4>
            <p><?= e($heroNotice['office']) ?> · <?= e($heroNotice['audience']) ?></p>
            <hr class="rule-h my-2">
            <div class="d-flex justify-content-between align-items-center">
              <span class="small-cap">Posted <?= e(date('H:i', strtotime((string) $heroNotice['created_at']))) ?> IST</span>
              <a href="#notices" class="small-cap" style="color:var(--accent)">All notices →</a>
            </div>
          <?php else: ?>
            <h4>No circulars issued yet</h4>
            <p>Notices published in the admin console appear here automatically.</p>
          <?php endif; ?>
        </div>
      </figure>
    </div>
  </div>

  <!-- stats band -->
  <div class="stat-band">
    <div class="container-fluid px-0">
      <div class="stat-row">
        <div class="stat-cell reveal"><div class="stat-num tnum" data-count="<?= (int) $stats['students'] ?>">0</div><div class="stat-label">Students on roll</div></div>
        <div class="stat-cell reveal" data-d="1"><div class="stat-num tnum" data-count="<?= e($stats['attendance']) ?>" data-decimals="1" data-suffix="%">0</div><div class="stat-label">Average attendance</div></div>
        <div class="stat-cell reveal" data-d="2"><div class="stat-num tnum" data-count="<?= (int) $stats['faculty'] ?>">0</div><div class="stat-label">Faculty members</div></div>
        <div class="stat-cell reveal" data-d="3"><div class="stat-num tnum" data-count="<?= e($placementRate) ?>" data-decimals="<?= $placementDecimals ?>" data-suffix="%">0</div><div class="stat-label">Placement rate</div></div>
      </div>
    </div>
  </div>
</section>

<!-- ================= NOTICE BOARD ================= -->
<section class="section" id="notices">
  <div class="container-fluid px-3 px-lg-4">
    <div class="section-head">
      <div class="reveal">
        <p class="kicker">Notice board</p>
        <h2 class="h-sec mb-2">Posted at the registrar's desk</h2>
        <p>Circulars are stamped, dated and pushed to every portal the moment they are issued. This column updates itself.</p>
      </div>
      <div class="d-flex align-items-center gap-3 reveal" data-d="1">
        <span class="d-inline-flex align-items-center gap-2 small-cap"><span class="live-dot"></span> Live</span>
        <span class="small-cap tnum">Updated <span data-notice-stamp><?= e(date('H:i:s')) ?></span> IST</span>
        <a class="btn btn-line btn-sm no-print" href="portal.php">View in portal</a>
      </div>
    </div>

    <div class="bulletin reveal" data-d="1">
      <div class="bulletin-row" style="grid-template-columns:88px 132px minmax(0,1fr) auto;background:var(--paper-2)">
        <span class="small-cap">Date</span><span class="small-cap">Category</span>
        <span class="small-cap">Circular</span><span class="small-cap no-print">Link</span>
      </div>

      <div id="noticeFeed" data-last-id="<?= $notices === [] ? 0 : (int) $notices[0]['id'] ?>">
        <?php if ($notices === []): ?>
          <div class="bulletin-row">
            <div class="bulletin-date"><b class="tnum">—</b><span>&nbsp;</span></div>
            <div><span class="tag tag-admin">Office</span></div>
            <div>
              <div class="bulletin-title">No circulars have been issued yet</div>
              <div class="bulletin-sub">Publish the first notice from the admin console.</div>
            </div>
            <div class="b-action no-print"></div>
          </div>
        <?php endif; ?>

        <?php foreach ($notices as $notice): ?>
          <div class="bulletin-row">
            <div class="bulletin-date"><b class="tnum"><?= e(date('d', strtotime((string) $notice['issued_on']))) ?></b><span><?= e(date('M', strtotime((string) $notice['issued_on']))) ?></span></div>
            <div><span class="tag <?= e(notice_tag_class((string) $notice['category'])) ?>"><?= e($notice['category']) ?></span></div>
            <div>
              <div class="bulletin-title"><?= e($notice['title']) ?></div>
              <div class="bulletin-sub"><?= e($notice['office']) ?> · <?= e($notice['audience']) ?></div>
            </div>
            <div class="b-action no-print">
              <button class="btn btn-line btn-xs" type="button" data-notice="<?= json_attr($noticePayload($notice)) ?>">Open</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="bulletin-foot">
        <span class="tnum">Showing <?= count($notices) ?> of <?= (int) $stats['notices'] ?> circulars · Academic year <?= e($academicYear) ?></span>
        <a href="admin.php" class="small-cap no-print">Manage notices in Admin →</a>
      </div>
    </div>
  </div>
</section>

<!-- ================= PROGRAMMES ================= -->
<section class="section pt-0" id="courses">
  <div class="container-fluid px-3 px-lg-4">
    <div class="section-head">
      <div class="reveal">
        <p class="kicker">Programmes of study</p>
        <h2 class="h-sec mb-2"><?= count($courses) ?> departments, one index</h2>
        <p>Every programme carries its own credit structure, attendance rule and examination schedule — all tracked in the same ledger.</p>
      </div>
      <a class="btn btn-line btn-sm no-print reveal" data-d="1" href="admin.php">Manage in Admin <i class="bi bi-arrow-right"></i></a>
    </div>

    <div class="index-list reveal" data-d="1">
      <?php foreach ($courses as $index => $course): ?>
        <a class="index-row" href="portal.php">
          <span class="index-num"><?= sprintf('%02d', $index + 1) ?></span>
          <div><h3 class="index-title"><?= e($course['name']) ?></h3>
            <div class="index-meta"><span><?= e($course['duration_years']) ?> years · <?= (int) $course['semesters'] ?> semesters</span><span><?= (int) $course['credits'] ?> credits</span><span>Intake <?= (int) $course['intake'] ?></span></div></div>
          <p class="index-desc"><?= e($course['description']) ?></p>
          <i class="bi bi-arrow-right index-arrow"></i>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="course-feature reveal" data-d="2">
      <img src="https://images.pexels.com/photos/8199165/pexels-photo-8199165.jpeg?auto=compress&cs=tinysrgb&dpr=2&h=650&w=1400"
           alt="Students working in a Meridian classroom">
      <div class="overlay">
        <p class="kicker" style="color:#F0A24A">Featured · Department of Computer Science</p>
        <h3 class="display-lg" style="font-size:clamp(1.5rem,3vw,2.4rem)">The AI &amp; Data Lab, inaugurated this term</h3>
        <p>Forty-two GPU workstations, a seminar room and an open project bay — booked by the hour through the teacher portal, with attendance recorded at the door.</p>
      </div>
    </div>
  </div>
</section>

<!-- ================= CAMPUS ================= -->
<section class="section pt-0" id="campus">
  <div class="container-fluid px-3 px-lg-4">
    <div class="grid-2 align-items-stretch">
      <figure class="reveal" style="margin:0;border:1px solid var(--ink);position:relative;overflow:hidden">
        <img src="https://images.pexels.com/photos/9489906/pexels-photo-9489906.jpeg?auto=compress&cs=tinysrgb&dpr=2&h=650&w=1400"
             alt="Students studying in the central library" style="width:100%;height:clamp(240px,32vw,380px);object-fit:cover">
        <figcaption class="position-absolute bottom-0 start-0 bg-dark text-light px-3 py-2" style="font-size:.66rem;letter-spacing:.16em;text-transform:uppercase">Central Library · 61,000 volumes</figcaption>
      </figure>
      <div class="reveal" data-d="1">
        <div class="panel h-100 p-4 d-flex flex-column justify-content-between">
          <div>
            <p class="kicker kicker--ink">Campus &amp; student life</p>
            <h2 class="h-sec">A working institution, not a brochure</h2>
            <p class="lead-copy">Four academic blocks, a 900-seat auditorium, hostel residency for 1,400 students and a
              placement cell that logged <?= e($settings['recruiters'] ?? '0') ?> recruiters last season. Everything a student needs —
              attendance, marks, fees, ID card — is one login away.</p>
          </div>
          <ul class="list-unstyled mt-3 mb-0 d-grid gap-2">
            <li class="d-flex gap-3 align-items-start"><i class="bi bi-check2-circle" style="color:var(--accent)"></i><span><b>Attendance below 75%</b> triggers an automatic caution notice to the guardian.</span></li>
            <li class="d-flex gap-3 align-items-start"><i class="bi bi-check2-circle" style="color:var(--accent)"></i><span><b>Results published within 12 days</b> of the last paper, printable as a signed marksheet.</span></li>
            <li class="d-flex gap-3 align-items-start"><i class="bi bi-check2-circle" style="color:var(--accent)"></i><span><b>Fees visible live</b> — instalments, dues and receipts on the student dashboard.</span></li>
          </ul>
          <div class="d-flex gap-2 mt-4 no-print">
            <a class="btn btn-ink btn-sm" href="portal.php">Student portal</a>
            <a class="btn btn-line btn-sm" href="admin.php">Registrar console</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= PORTALS ================= -->
<section class="section pt-0" id="portals">
  <div class="container-fluid px-3 px-lg-4">
    <div class="section-head">
      <div class="reveal">
        <p class="kicker">Three doors, one record</p>
        <h2 class="h-sec mb-2">Choose your entrance</h2>
        <p>The same data, viewed from three sides. Every screen below is wired to the next file in this template.</p>
      </div>
    </div>

    <div class="gateway-grid">
      <a class="gateway reveal" href="portal.php#student">
        <i class="bi bi-person-badge g-icon"></i>
        <h3>Student Portal</h3>
        <p>ID card, attendance history, exam marksheet, fee ledger and notices — all printable.</p>
        <span class="g-link">Sign in as student <i class="bi bi-arrow-right"></i></span>
      </a>
      <a class="gateway reveal" data-d="1" href="portal.php#teacher">
        <i class="bi bi-journal-bookmark g-icon"></i>
        <h3>Teacher Portal</h3>
        <p>Daily attendance sheet, marks entry with auto-grading, and the weekly class routine.</p>
        <span class="g-link">Sign in as teacher <i class="bi bi-arrow-right"></i></span>
      </a>
      <a class="gateway reveal" data-d="2" href="admin.php">
        <i class="bi bi-graph-up-arrow g-icon"></i>
        <h3>Admin Console</h3>
        <p>Charts, records and forms for students, teachers, courses, attendance, results and fees.</p>
        <span class="g-link">Open admin <i class="bi bi-arrow-right"></i></span>
      </a>
    </div>
  </div>
</section>

<!-- ================= FOOTER ================= -->
<footer class="site-footer">
  <div class="container-fluid px-3 px-lg-4">
    <div class="footer-grid">
      <div class="footer-brand">
        <div class="d-flex align-items-center gap-2 mb-3">
          <span class="brand-mark">M</span>
          <span class="brand-name text-white">Meridian Institute<span class="brand-sub d-block" style="color:#8E887C">Technology &amp; Management</span></span>
        </div>
        <p class="footer-note"><?= e($settings['campus_address'] ?? 'Ashok Nagar Campus, Pune, Maharashtra, India') ?><br>Registrar's office · <?= e($settings['contact_phone'] ?? '') ?></p>
      </div>
      <div>
        <h5>Institute</h5>
        <a href="#campus">Campus &amp; facilities</a>
        <a href="#courses">Programmes</a>
        <a href="#notices">Notice board</a>
        <a href="#portals">Accreditation</a>
      </div>
      <div>
        <h5>Portals</h5>
        <a href="portal.php">Student login</a>
        <a href="portal.php#teacher">Teacher login</a>
        <a href="admin.php">Admin console</a>
        <a href="portal.php#student">Hostel &amp; transport</a>
      </div>
      <div>
        <h5>Records</h5>
        <a href="admin.php">Attendance register</a>
        <a href="admin.php">Examination results</a>
        <a href="admin.php">Fee collection</a>
        <a href="admin.php">Circulars archive</a>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> Meridian Institute of Technology &amp; Management · Affiliated to the State Technical University</span>
      <span>Live application — Core PHP · PDO · SQLite3 · Bootstrap 5 · Vanilla JS · Chart.js</span>
    </div>
  </div>
</footer>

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
        <a class="btn btn-line btn-sm" href="portal.php">Open in portal</a>
        <button type="button" class="btn btn-ink btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
<script>
/* Live notice board: reads new circulars from index.php?feed=notices every 30 seconds. */
(function () {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const feed = $('#noticeFeed');
  if (!feed) return;

  const stamp = $('[data-notice-stamp]');
  let lastId = parseInt(feed.dataset.lastId || '0', 10);

  const modalEl = $('#noticeModal');
  const modal = modalEl && window.bootstrap ? new bootstrap.Modal(modalEl) : null;
  const TAG_CLASSES = { Academic: 'tag-acad', Event: 'tag-event', Admin: 'tag-admin', Urgent: 'tag-urgent' };

  function rowHtml(n) {
    const tag = document.createElement('span');
    tag.className = 'tag ' + (n.tag_class || 'tag-acad');
    tag.textContent = n.category;

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-line btn-xs';
    button.textContent = 'Open';
    button.dataset.notice = JSON.stringify({ title: n.title, meta: n.ref + ' · ' + n.sub + ' · ' + n.issued, body: n.body, tag: n.category });

    const date = document.createElement('div');
    date.className = 'bulletin-date';
    const day = document.createElement('b');
    day.className = 'tnum';
    day.textContent = n.day;
    const month = document.createElement('span');
    month.textContent = n.month;
    date.append(day, month);

    const cat = document.createElement('div');
    cat.appendChild(tag);

    const text = document.createElement('div');
    const title = document.createElement('div');
    title.className = 'bulletin-title';
    title.textContent = n.title;
    const sub = document.createElement('div');
    sub.className = 'bulletin-sub';
    sub.textContent = n.sub;
    text.append(title, sub);

    const action = document.createElement('div');
    action.className = 'b-action no-print';
    action.appendChild(button);

    const row = document.createElement('div');
    row.className = 'bulletin-row is-new';
    row.append(date, cat, text, action);
    return row;
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-notice]');
    if (!btn || !modal) return;
    let n;
    try { n = JSON.parse(btn.dataset.notice); } catch (err) { return; }
    $('#noticeModalTitle').textContent = n.title;
    $('#noticeModalMeta').textContent = n.meta;
    $('#noticeModalBody').textContent = n.body;
    const tag = $('#noticeModalTag');
    tag.textContent = n.tag;
    tag.className = 'tag ' + (TAG_CLASSES[n.tag] || 'tag-acad');
    modal.show();
  });

  async function poll() {
    try {
      const response = await fetch('index.php?feed=notices', { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
      if (!response.ok) return;
      const data = await response.json();
      if (stamp && data.stamp) stamp.textContent = data.stamp;

      const fresh = (data.notices || []).filter(n => n.id > lastId).sort((a, b) => a.id - b.id);
      fresh.forEach(n => feed.prepend(rowHtml(n)));
      if (fresh.length) {
        lastId = Math.max(lastId, ...fresh.map(n => n.id));
        feed.dataset.lastId = String(lastId);
        const rows = feed.querySelectorAll('.bulletin-row');
        for (let i = 6; i < rows.length; i++) rows[i].remove();
        if (window.MITM) window.MITM.toast(fresh.length === 1 ? 'New circular: ' + fresh[0].title : fresh.length + ' new circulars posted.');
      }
    } catch (err) {
      /* offline or interrupted — try again on the next tick */
    }
  }

  setInterval(poll, 30000);
})();
</script>
</body>
</html>
