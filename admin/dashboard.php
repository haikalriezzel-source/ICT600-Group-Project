<?php
/**
 * SportRent - Admin Dashboard (Bento Layout with Circular Progress Rings + All Requests)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin($pdo);

// Live Database Statistics
$pendingEquip  = (int) $pdo->query("SELECT COUNT(*) FROM loanequipment WHERE loanStatus = 'Pending'")->fetchColumn();
$pendingCourt  = (int) $pdo->query("SELECT COUNT(*) FROM facilitybooking WHERE bookingStatus = 'Pending'")->fetchColumn();
$pendingTotal  = $pendingEquip + $pendingCourt;

$approvedEquip = (int) $pdo->query("SELECT COUNT(*) FROM loanequipment WHERE loanStatus IN ('Approved', 'Picked Up', 'Returned')")->fetchColumn();
$approvedCourt = (int) $pdo->query("SELECT COUNT(*) FROM facilitybooking WHERE bookingStatus IN ('Approved', 'Checked In', 'Completed')")->fetchColumn();
$approvedTotal = $approvedEquip + $approvedCourt;

$totalLoans    = (int) $pdo->query('SELECT COUNT(*) FROM loanequipment')->fetchColumn();
$totalBookings = (int) $pdo->query('SELECT COUNT(*) FROM facilitybooking')->fetchColumn();
$totalReqs     = max(1, $totalLoans + $totalBookings);

$totalUsers    = (int) $pdo->query('SELECT COUNT(*) FROM student')->fetchColumn();
$activeUsers   = (int) $pdo->query("SELECT COUNT(*) FROM student WHERE accountStatus = 'Active'")->fetchColumn();

$totalEquip    = (int) $pdo->query('SELECT COUNT(*) FROM equipment')->fetchColumn();
$inStockEquip  = (int) $pdo->query('SELECT COUNT(*) FROM equipment WHERE quantityAvailable > 0')->fetchColumn();
$totalCourts   = (int) $pdo->query('SELECT COUNT(*) FROM facility')->fetchColumn();
$openCourts    = (int) $pdo->query("SELECT COUNT(*) FROM facility WHERE facilityStatus = 'Open'")->fetchColumn();

// Percentages for Right-Rail Circular Progress Rings
$pendingPct   = (int) round(($pendingTotal / $totalReqs) * 100);
$approvedPct  = (int) round(($approvedTotal / $totalReqs) * 100);
$readyDenom   = max(1, $totalEquip + $totalCourts);
$readyPct     = (int) round((($inStockEquip + $openCourts) / $readyDenom) * 100);

// Top Bento Widget 1: Recent Registered Students
$recentStudents = $pdo->query(
    'SELECT studentID, studentName, studentEmail, accountStatus FROM student ORDER BY studentID DESC LIMIT 3'
)->fetchAll();

// Top Bento Widget 2: Latest Pending Requests (Equipment + Court)
$pendingItems = [];
foreach ($pdo->query(
    "SELECT l.loanID, l.startDate, l.loanQuantity, e.equipmentName, e.equipmentImage, s.studentName
     FROM loanequipment l
     INNER JOIN equipment e ON e.equipmentID = l.equipmentID
     INNER JOIN student s ON s.studentID = l.studentID
     WHERE l.loanStatus = 'Pending'
     ORDER BY l.createdAt DESC LIMIT 3"
)->fetchAll() as $p) {
    $pendingItems[] = [
        'title' => $p['equipmentName'] . ' (x' . (int) $p['loanQuantity'] . ')',
        'sub'   => $p['studentName'] . ' • ' . format_date_display($p['startDate']),
        'img'   => $p['equipmentImage'],
        'url'   => 'equipment_request_detail.php?id=' . (int) $p['loanID'],
    ];
}
foreach ($pdo->query(
    "SELECT fb.bookingID, fb.bookingDate, fb.startTime, fb.endTime, f.facilityName, f.facilityImage, s.studentName
     FROM facilitybooking fb
     INNER JOIN facility f ON f.facilityID = fb.facilityID
     INNER JOIN student s ON s.studentID = fb.studentID
     WHERE fb.bookingStatus = 'Pending'
     ORDER BY fb.createdAt DESC LIMIT 3"
)->fetchAll() as $p) {
    $pendingItems[] = [
        'title' => $p['facilityName'],
        'sub'   => format_date_display($p['bookingDate']) . ' • ' . format_hour_slot_label($p['startTime'], $p['endTime']),
        'img'   => $p['facilityImage'],
        'url'   => 'court_request_detail.php?id=' . (int) $p['bookingID'],
    ];
}
$pendingItems = array_slice($pendingItems, 0, 3);

// Bottom Showcase Images
$featuredFacilities = $pdo->query('SELECT facilityID, facilityName, facilityStatus, facilityImage FROM facility ORDER BY facilityID ASC LIMIT 2')->fetchAll();
$featuredEquip      = $pdo->query('SELECT equipmentID, equipmentName, quantityAvailable, equipmentImage FROM equipment ORDER BY quantityAvailable DESC LIMIT 1')->fetch();

// Mini Campus Calendar & Upcoming Schedule Widget
$calYear     = (int) date('Y');
$calMonth    = (int) date('n');
$calToday    = (int) date('j');
$calLabel    = date('F Y');
$daysInMonth = (int) date('t');
$firstDow    = (int) date('N', strtotime(sprintf('%04d-%02d-01', $calYear, $calMonth))); // 1=Mon..7=Sun

$bookedDays = [];
$calMonthStart = sprintf('%04d-%02d-01', $calYear, $calMonth);
$calMonthEnd   = sprintf('%04d-%02d-%02d', $calYear, $calMonth, $daysInMonth);
$calStmt = $pdo->prepare(
    "SELECT DISTINCT DAY(bookingDate) AS d FROM facilitybooking WHERE bookingDate BETWEEN ? AND ? AND bookingStatus IN ('Pending','Approved','Checked In')
     UNION
     SELECT DISTINCT DAY(startDate) AS d FROM loanequipment WHERE startDate BETWEEN ? AND ? AND loanStatus IN ('Pending','Approved','Picked Up')"
);
$calStmt->execute([$calMonthStart, $calMonthEnd, $calMonthStart, $calMonthEnd]);
foreach ($calStmt->fetchAll(PDO::FETCH_COLUMN) as $d) {
    $bookedDays[(int) $d] = true;
}

$upcomingSchedule = $pdo->query(
    "SELECT fb.bookingID, fb.bookingDate, fb.startTime, fb.endTime, fb.bookingStatus, f.facilityName, s.studentName
     FROM facilitybooking fb
     INNER JOIN facility f ON f.facilityID = fb.facilityID
     INNER JOIN student s ON s.studentID = fb.studentID
     WHERE fb.bookingDate >= CURDATE() AND fb.bookingStatus IN ('Pending','Approved','Checked In')
     ORDER BY fb.bookingDate ASC, fb.startTime ASC
     LIMIT 3"
)->fetchAll();

// Multi-criteria Filters for All Requests Table
$searchUser = trim((string) ($_GET['user'] ?? ''));
$category   = trim((string) ($_GET['category'] ?? 'All'));
$dateFrom   = trim((string) ($_GET['from'] ?? ''));
$dateTo     = trim((string) ($_GET['to'] ?? ''));
$status     = trim((string) ($_GET['status'] ?? 'All'));

if (!in_array($category, ['All', 'Equipment', 'Court'], true)) {
    $category = 'All';
}

$allRequests = [];

if ($category === 'All' || $category === 'Equipment') {
    $sql = 'SELECT l.loanID, l.startDate, l.endDate, l.loanQuantity, l.loanStatus, l.createdAt,
                   s.studentName, s.studentEmail, e.equipmentName
            FROM loanequipment l
            INNER JOIN student s ON s.studentID = l.studentID
            INNER JOIN equipment e ON e.equipmentID = l.equipmentID
            WHERE 1=1';
    $params = [];

    if ($searchUser !== '') {
        $sql .= ' AND (s.studentName LIKE ? OR s.studentEmail LIKE ? OR e.equipmentName LIKE ? OR CONCAT("#E", l.loanID) LIKE ?)';
        $like = '%' . $searchUser . '%';
        $params = array_merge($params, [$like, $like, $like, $like]);
    }
    if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $sql .= ' AND l.startDate >= ?';
        $params[] = $dateFrom;
    }
    if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $sql .= ' AND l.startDate <= ?';
        $params[] = $dateTo;
    }
    if ($status !== '' && $status !== 'All') {
        $sql .= ' AND l.loanStatus = ?';
        $params[] = $status;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    foreach ($stmt->fetchAll() as $row) {
        $allRequests[] = [
            'ref'        => '#E' . $row['loanID'],
            'category'   => 'Equipment',
            'student'    => $row['studentName'],
            'email'      => $row['studentEmail'],
            'item'       => $row['equipmentName'] . ' (x' . (int) $row['loanQuantity'] . ')',
            'dateLabel'  => format_date_display($row['startDate']) . ' – ' . format_date_display($row['endDate']),
            'sortDate'   => $row['createdAt'],
            'status'     => $row['loanStatus'],
            'detailUrl'  => 'equipment_request_detail.php?id=' . (int) $row['loanID'],
        ];
    }
}

if ($category === 'All' || $category === 'Court') {
    $sql = 'SELECT fb.bookingID, fb.bookingDate, fb.startTime, fb.endTime, fb.numberOfParticipants,
                   fb.bookingStatus, fb.createdAt, s.studentName, s.studentEmail, f.facilityName
            FROM facilitybooking fb
            INNER JOIN student s ON s.studentID = fb.studentID
            INNER JOIN facility f ON f.facilityID = fb.facilityID
            WHERE 1=1';
    $params = [];

    if ($searchUser !== '') {
        $sql .= ' AND (s.studentName LIKE ? OR s.studentEmail LIKE ? OR f.facilityName LIKE ? OR CONCAT("#C", fb.bookingID) LIKE ?)';
        $like = '%' . $searchUser . '%';
        $params = array_merge($params, [$like, $like, $like, $like]);
    }
    if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $sql .= ' AND fb.bookingDate >= ?';
        $params[] = $dateFrom;
    }
    if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $sql .= ' AND fb.bookingDate <= ?';
        $params[] = $dateTo;
    }
    if ($status !== '' && $status !== 'All') {
        $sql .= ' AND fb.bookingStatus = ?';
        $params[] = $status;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    foreach ($stmt->fetchAll() as $row) {
        $allRequests[] = [
            'ref'        => '#C' . $row['bookingID'],
            'category'   => 'Court',
            'student'    => $row['studentName'],
            'email'      => $row['studentEmail'],
            'item'       => $row['facilityName'] . ' (' . (int) $row['numberOfParticipants'] . ' players)',
            'dateLabel'  => format_date_display($row['bookingDate']) . ', ' . format_hour_slot_label($row['startTime'], $row['endTime']),
            'sortDate'   => $row['createdAt'],
            'status'     => $row['bookingStatus'],
            'detailUrl'  => 'court_request_detail.php?id=' . (int) $row['bookingID'],
        ];
    }
}

usort($allRequests, function ($a, $b) {
    $aPend = $a['status'] === 'Pending' ? 0 : 1;
    $bPend = $b['status'] === 'Pending' ? 0 : 1;
    if ($aPend !== $bPend) {
        return $aPend <=> $bPend;
    }
    return strcmp($b['sortDate'], $a['sortDate']);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard — SportRent</title>
  <link rel="icon" type="image/png" href="../assets/images/favicon.png">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../includes/navbar_admin.php'; ?>

<main class="page-section">
  <div class="container">
    <?php render_flash(); ?>

    <div class="bento-dashboard">
      <!-- Left Main Bento Column -->
      <div class="bento-main">
        <!-- Top Row: Registered Students + Pending Approvals -->
        <div class="bento-top-row">
          <!-- Widget 1: Registered Students -->
          <div class="bento-widget">
            <h2 class="bento-widget-title">
              <span>Campus Students</span>
              <span class="badge badge-neutral"><?= $activeUsers ?>/<?= $totalUsers ?> Active</span>
            </h2>
            <div class="bento-pill-list">
              <?php foreach ($recentStudents as $stu): ?>
                <?php
                  $sp = preg_split('/\s+/', trim($stu['studentName']));
                  $si = strtoupper(substr($sp[0] ?? 'S', 0, 1) . substr($sp[1] ?? '', 0, 1));
                ?>
                <a href="users.php?edit=<?= (int) $stu['studentID'] ?>" class="bento-pill-item">
                  <div class="bento-pill-left">
                    <span class="bento-pill-avatar"><?= e($si) ?></span>
                    <div style="min-width:0;">
                      <div class="bento-pill-title"><?= e($stu['studentName']) ?></div>
                      <div class="bento-pill-sub"><?= e($stu['studentEmail']) ?></div>
                    </div>
                  </div>
                  <span class="bento-pill-action" aria-hidden="true">&rsaquo;</span>
                </a>
              <?php endforeach; ?>
            </div>
            <a href="users.php" class="bento-see-more">See more &rsaquo;</a>
          </div>

          <!-- Widget 2: Pending Approvals -->
          <div class="bento-widget">
            <h2 class="bento-widget-title">
              <span>Pending Requests</span>
              <span class="badge badge-warning"><?= $pendingTotal ?> Waiting</span>
            </h2>
            <?php if (empty($pendingItems)): ?>
              <p class="text-small text-muted mt-2 mb-0">All caught up! No pending requests awaiting review.</p>
            <?php else: ?>
              <div class="bento-pill-list">
                <?php foreach ($pendingItems as $item): ?>
                  <a href="<?= e($item['url']) ?>" class="bento-pill-item">
                    <div class="bento-pill-left">
                      <span class="bento-pill-avatar">
                        <img src="<?= e(resolve_image($item['img'])) ?>" alt="">
                      </span>
                      <div style="min-width:0;">
                        <div class="bento-pill-title"><?= e($item['title']) ?></div>
                        <div class="bento-pill-sub"><?= e($item['sub']) ?></div>
                      </div>
                    </div>
                    <span class="bento-pill-action" aria-hidden="true">&rarr;</span>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <a href="#all-requests" class="bento-see-more">See more &rsaquo;</a>
          </div>
        </div>

        <!-- Cute Mini-Calendar & Upcoming Campus Schedule Widget -->
        <div class="bento-widget">
          <h2 class="bento-widget-title">
            <span>Campus Schedule</span>
            <span class="badge badge-info"><?= e($calLabel) ?></span>
          </h2>
          <div class="schedule-bento-grid">
            <div class="mini-calendar" aria-label="Monthly calendar">
              <div class="mini-cal-header">
                <span>&lsaquo;</span>
                <span><?= e($calLabel) ?></span>
                <span>&rsaquo;</span>
              </div>
              <div class="mini-cal-grid">
                <?php foreach (['Mo','Tu','We','Th','Fr','Sa','Su'] as $dow): ?>
                  <span class="mini-cal-dow"><?= $dow ?></span>
                <?php endforeach; ?>
                <?php for ($blank = 1; $blank < $firstDow; $blank++): ?>
                  <span></span>
                <?php endfor; ?>
                <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
                  <?php
                    $cls = 'mini-cal-day';
                    if ($day === $calToday) $cls .= ' is-today';
                    if (isset($bookedDays[$day])) $cls .= ' has-event';
                  ?>
                  <span class="<?= $cls ?>"><?= $day ?></span>
                <?php endfor; ?>
              </div>
            </div>

            <div class="bento-pill-list">
              <?php if (empty($upcomingSchedule)): ?>
                <p class="text-small text-muted mb-0">No upcoming court sessions scheduled yet.</p>
              <?php else: ?>
                <?php foreach ($upcomingSchedule as $sc): ?>
                  <a href="court_request_detail.php?id=<?= (int) $sc['bookingID'] ?>" class="schedule-pill-row">
                    <span class="schedule-day-bubble"><?= (int) date('j', strtotime($sc['bookingDate'])) ?></span>
                    <div style="min-width:0; flex:1;">
                      <div class="bento-pill-title"><?= e($sc['facilityName']) ?></div>
                      <div class="bento-pill-sub">
                        <?= e(format_hour_slot_label($sc['startTime'], $sc['endTime'])) ?> &bull; <?= e($sc['studentName']) ?>
                      </div>
                    </div>
                    <?= render_status_badge($sc['bookingStatus']) ?>
                  </a>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Middle Full-Width Widget: Combined All Requests Table -->
        <section id="all-requests" class="card">
          <div class="card-header">
            <h2>All Requests (<?= count($allRequests) ?>)</h2>
            <span class="text-small text-muted">Search &amp; filter by student, category, date range, or status</span>
          </div>

          <div class="card-body" style="padding-bottom:0.5rem;">
            <form method="GET" action="dashboard.php#all-requests" class="filter-bar" style="background:var(--cream); margin-bottom:0.85rem;">
              <div class="filter-field" style="flex: 1.5 1 180px;">
                <label for="filterUser">Search User Name</label>
                <input
                  type="text"
                  id="filterUser"
                  name="user"
                  class="form-control"
                  value="<?= e($searchUser) ?>"
                  placeholder="Student, item, or #ref..."
                >
              </div>

              <div class="filter-field">
                <label for="filterCategory">Category</label>
                <select id="filterCategory" name="category" class="form-select">
                  <option value="All" <?= $category === 'All' ? 'selected' : '' ?>>All</option>
                  <option value="Equipment" <?= $category === 'Equipment' ? 'selected' : '' ?>>Equipment</option>
                  <option value="Court" <?= $category === 'Court' ? 'selected' : '' ?>>Court</option>
                </select>
              </div>

              <div class="filter-field">
                <label for="filterFrom">Date From</label>
                <input type="date" id="filterFrom" name="from" class="form-control" value="<?= e($dateFrom) ?>">
              </div>

              <div class="filter-field">
                <label for="filterTo">Date To</label>
                <input type="date" id="filterTo" name="to" class="form-control" value="<?= e($dateTo) ?>">
              </div>

              <div class="filter-field">
                <label for="filterStatus">Status</label>
                <select id="filterStatus" name="status" class="form-select">
                  <?php
                    $statuses = ['All', 'Pending', 'Approved', 'Rejected', 'Picked Up', 'Returned', 'Checked In', 'Completed', 'Cancelled'];
                    foreach ($statuses as $st):
                  ?>
                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="btn-group">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="dashboard.php#all-requests" class="btn btn-outline btn-sm">Reset</a>
              </div>
            </form>
          </div>

          <?php if (empty($allRequests)): ?>
            <div class="empty-state">
              <h3>No matching requests</h3>
              <p>Try adjusting your search or filter criteria.</p>
            </div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Ref</th>
                    <th>Student</th>
                    <th>Category</th>
                    <th>Item / Court</th>
                    <th>Date / Slot</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($allRequests as $req): ?>
                    <tr>
                      <td><strong><?= e($req['ref']) ?></strong></td>
                      <td>
                        <strong><?= e($req['student']) ?></strong>
                        <div class="text-small text-muted"><?= e($req['email']) ?></div>
                      </td>
                      <td>
                        <span class="badge <?= $req['category'] === 'Equipment' ? 'badge-info' : 'badge-neutral' ?>">
                          <?= e($req['category']) ?>
                        </span>
                      </td>
                      <td><?= e($req['item']) ?></td>
                      <td><?= e($req['dateLabel']) ?></td>
                      <td><?= render_status_badge($req['status']) ?></td>
                      <td>
                        <a href="<?= e($req['detailUrl']) ?>" class="btn <?= $req['status'] === 'Pending' ? 'btn-primary' : 'btn-outline' ?> btn-sm">
                          <?= $req['status'] === 'Pending' ? 'Review' : 'Manage' ?>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>

        <!-- Bottom Showcase Strip (Quick Management Cards) -->
        <div class="bento-widget">
          <h2 class="bento-widget-title">
            <span>Campus Inventory &amp; Courts</span>
            <div class="btn-group">
              <a href="equipment.php" class="btn btn-outline btn-sm">Equipment (<?= $totalEquip ?>)</a>
              <a href="courts.php" class="btn btn-primary btn-sm">Courts (<?= $totalCourts ?>)</a>
            </div>
          </h2>

          <div class="showcase-grid">
            <?php if ($featuredEquip): ?>
              <a href="equipment.php" class="showcase-card">
                <img src="<?= e(resolve_image($featuredEquip['equipmentImage'])) ?>" alt="<?= e($featuredEquip['equipmentName']) ?>">
                <div class="showcase-card-caption">
                  <span><?= e($featuredEquip['equipmentName']) ?></span>
                  <span class="badge badge-success"><?= (int) $featuredEquip['quantityAvailable'] ?> stock</span>
                </div>
              </a>
            <?php endif; ?>

            <?php foreach ($featuredFacilities as $fac): ?>
              <a href="courts.php" class="showcase-card">
                <img src="<?= e(resolve_image($fac['facilityImage'])) ?>" alt="<?= e($fac['facilityName']) ?>">
                <div class="showcase-card-caption">
                  <span><?= e($fac['facilityName']) ?></span>
                  <?= render_status_badge($fac['facilityStatus']) ?>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Right Vertical Metric Rail (Signature Stacked Plum Circular Rings) -->
      <aside class="bento-right-rail" aria-label="Campus metrics">
        <div class="plum-ring-card">
          <div class="plum-ring-label">Pending Queue</div>
          <div class="progress-ring" style="--pct: <?= $pendingPct ?>; --ring-color: var(--ring-rose);">
            <span class="progress-ring-value"><?= $pendingTotal ?></span>
          </div>
          <div class="plum-ring-sub"><?= $pendingEquip ?> Equipment &bull; <?= $pendingCourt ?> Court</div>
        </div>

        <div class="plum-ring-card">
          <div class="plum-ring-label">Approval Rate</div>
          <div class="progress-ring" style="--pct: <?= $approvedPct ?>; --ring-color: var(--ring-mint);">
            <span class="progress-ring-value"><?= $approvedPct ?>%</span>
          </div>
          <div class="plum-ring-sub"><?= $approvedTotal ?> Approved / Completed</div>
        </div>

        <div class="plum-ring-card">
          <div class="plum-ring-label">Ready Inventory</div>
          <div class="progress-ring" style="--pct: <?= $readyPct ?>; --ring-color: var(--ring-gold);">
            <span class="progress-ring-value"><?= $readyPct ?>%</span>
          </div>
          <div class="plum-ring-sub"><?= $inStockEquip ?>/<?= $totalEquip ?> Gear &bull; <?= $openCourts ?>/<?= $totalCourts ?> Courts</div>
        </div>

        <a href="users.php" class="rail-footer-link">Manage Users (<?= $totalUsers ?>) &rarr;</a>
      </aside>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
