<?php
/**
 * SportRent - Student Unified Request History (Screen 12)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$student = require_student($pdo);
$studentID = (int) $student['studentID'];

// Handle inline cancel action from history table
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $type = (string) ($_POST['req_type'] ?? '');
    $id   = (int) ($_POST['req_id'] ?? 0);

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Invalid security token.');
    } elseif ($type === 'equipment' && $id > 0) {
        $stmt = $pdo->prepare(
            "UPDATE loanequipment SET loanStatus = 'Cancelled'
             WHERE loanID = ? AND studentID = ? AND loanStatus = 'Pending' AND startDate > ?"
        );
        $stmt->execute([$id, $studentID, date('Y-m-d')]);
        if ($stmt->rowCount() > 0) {
            set_flash('info', "Equipment rental request #E{$id} was cancelled.");
        } else {
            set_flash('warning', 'Unable to cancel this equipment request.');
        }
    } elseif ($type === 'court' && $id > 0) {
        $stmt = $pdo->prepare(
            "UPDATE facilitybooking SET bookingStatus = 'Cancelled'
             WHERE bookingID = ? AND studentID = ? AND bookingStatus = 'Pending'
               AND CONCAT(bookingDate, ' ', startTime) > ?"
        );
        $stmt->execute([$id, $studentID, date('Y-m-d H:i:s')]);
        if ($stmt->rowCount() > 0) {
            set_flash('info', "Court reservation #C{$id} was cancelled.");
        } else {
            set_flash('warning', 'Unable to cancel this court reservation.');
        }
    }

    $tabBack = in_array($_GET['tab'] ?? 'all', ['all', 'equipment', 'court'], true) ? $_GET['tab'] : 'all';
    header('Location: my_requests.php?tab=' . $tabBack);
    exit;
}

$tab = $_GET['tab'] ?? 'all';
if (!in_array($tab, ['all', 'equipment', 'court'], true)) {
    $tab = 'all';
}

$requests = [];

if ($tab === 'all' || $tab === 'equipment') {
    $eqStmt = $pdo->prepare(
        'SELECT l.loanID, l.startDate, l.endDate, l.loanQuantity, l.loanStatus, l.createdAt,
                e.equipmentName,
                la.adminRemark
         FROM loanequipment l
         INNER JOIN equipment e ON e.equipmentID = l.equipmentID
         LEFT JOIN loanapproval la ON la.LoanApprovalID = (
             SELECT MAX(LoanApprovalID) FROM loanapproval WHERE loanID = l.loanID
         )
         WHERE l.studentID = ?'
    );
    $eqStmt->execute([$studentID]);
    foreach ($eqStmt->fetchAll() as $row) {
        $canCancel = ($row['loanStatus'] === 'Pending') && (date('Y-m-d') < $row['startDate']);
        $requests[] = [
            'ref'         => '#E' . $row['loanID'],
            'id'          => (int) $row['loanID'],
            'type'        => 'equipment',
            'typeLabel'   => 'Equipment',
            'title'       => $row['equipmentName'] . ' (x' . (int) $row['loanQuantity'] . ')',
            'schedule'    => format_date_display($row['startDate']) . ' – ' . format_date_display($row['endDate']),
            'status'      => $row['loanStatus'],
            'remark'      => $row['adminRemark'] ?? '',
            'canCancel'   => $canCancel,
            'viewUrl'     => 'rental_detail.php?id=' . (int) $row['loanID'],
            'createdAt'   => $row['createdAt'],
        ];
    }
}

if ($tab === 'all' || $tab === 'court') {
    $ctStmt = $pdo->prepare(
        'SELECT fb.bookingID, fb.bookingDate, fb.startTime, fb.endTime, fb.numberOfParticipants,
                fb.bookingStatus, fb.createdAt, f.facilityName,
                fa.adminRemark
         FROM facilitybooking fb
         INNER JOIN facility f ON f.facilityID = fb.facilityID
         LEFT JOIN facilityapproval fa ON fa.FacApprovalID = (
             SELECT MAX(FacApprovalID) FROM facilityapproval WHERE bookingID = fb.bookingID
         )
         WHERE fb.studentID = ?'
    );
    $ctStmt->execute([$studentID]);
    foreach ($ctStmt->fetchAll() as $row) {
        $startTs   = strtotime($row['bookingDate'] . ' ' . $row['startTime']);
        $canCancel = ($row['bookingStatus'] === 'Pending') && ($startTs > time());
        $requests[] = [
            'ref'         => '#C' . $row['bookingID'],
            'id'          => (int) $row['bookingID'],
            'type'        => 'court',
            'typeLabel'   => 'Court',
            'title'       => $row['facilityName'] . ' (' . (int) $row['numberOfParticipants'] . ' players)',
            'schedule'    => format_date_display($row['bookingDate']) . ', ' . format_hour_slot_label($row['startTime'], $row['endTime']),
            'status'      => $row['bookingStatus'],
            'remark'      => $row['adminRemark'] ?? '',
            'canCancel'   => $canCancel,
            'viewUrl'     => 'reservation_detail.php?id=' . (int) $row['bookingID'],
            'createdAt'   => $row['createdAt'],
        ];
    }
}

usort($requests, fn($a, $b) => strcmp($b['createdAt'], $a['createdAt']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Requests — SportRent</title>
  <link rel="icon" type="image/png" href="../assets/images/favicon.png">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../includes/navbar_student.php'; ?>

<main class="page-section">
  <div class="container">
    <?php render_flash(); ?>

    <div class="page-header">
      <div>
        <h1 class="page-title">My Requests &amp; History</h1>
        <p class="page-subtitle">Track the status of your equipment rentals and court reservations in one place.</p>
      </div>
      <div class="btn-group">
        <a href="browse_equipment.php" class="btn btn-primary">+ Rent Equipment</a>
        <a href="browse_courts.php" class="btn btn-accent">+ Book Court</a>
      </div>
    </div>

    <!-- Filter Tabs -->
    <div class="tab-switcher" role="tablist">
      <a href="my_requests.php?tab=all" class="tab-btn <?= $tab === 'all' ? 'active' : '' ?>">All</a>
      <a href="my_requests.php?tab=equipment" class="tab-btn <?= $tab === 'equipment' ? 'active' : '' ?>">Equipments</a>
      <a href="my_requests.php?tab=court" class="tab-btn <?= $tab === 'court' ? 'active' : '' ?>">Courts</a>
    </div>

    <div class="card">
      <?php if (empty($requests)): ?>
        <div class="empty-state">
          <h3>No requests yet</h3>
          <p>Start by browsing campus sports equipment or booking a court time slot.</p>
          <div class="btn-group" style="justify-content:center;">
            <a href="browse_equipment.php" class="btn btn-primary">Browse Equipment</a>
            <a href="browse_courts.php" class="btn btn-outline">Check Courts</a>
          </div>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Ref</th>
                <th>Type</th>
                <th>Item / Court</th>
                <th>Date / Time</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($requests as $req): ?>
                <tr>
                  <td><strong><?= e($req['ref']) ?></strong></td>
                  <td>
                    <span class="badge <?= $req['type'] === 'equipment' ? 'badge-info' : 'badge-neutral' ?>">
                      <?= e($req['typeLabel']) ?>
                    </span>
                  </td>
                  <td><?= e($req['title']) ?></td>
                  <td><?= e($req['schedule']) ?></td>
                  <td>
                    <?= render_status_badge($req['status']) ?>
                    <?php if ($req['status'] === 'Rejected' && $req['remark'] !== ''): ?>
                      <span class="remark-preview">Remark: <?= e($req['remark']) ?></span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="btn-group">
                      <a href="<?= e($req['viewUrl']) ?>" class="btn btn-outline btn-sm">View</a>
                      <?php if ($req['canCancel']): ?>
                        <form method="POST" action="my_requests.php?tab=<?= e($tab) ?>" style="display:inline;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="cancel">
                          <input type="hidden" name="req_type" value="<?= e($req['type']) ?>">
                          <input type="hidden" name="req_id" value="<?= (int) $req['id'] ?>">
                          <button
                            type="submit"
                            class="btn btn-outline-danger btn-sm"
                            data-confirm="Cancel request <?= e($req['ref']) ?>?"
                          >Cancel</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
