<?php
/**
 * SportRent - Student Court Reservation Detail (Screen 11)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$student = require_student($pdo);

$bookingID = (int) ($_GET['id'] ?? $_POST['bookingID'] ?? 0);
$created   = isset($_GET['created']) && $_GET['created'] === '1';

$stmt = $pdo->prepare(
    'SELECT fb.*, f.facilityName, f.category, f.location, f.capacity, f.facilityImage,
            fa.adminRemark, fa.decisionDate, a.adminName
     FROM facilitybooking fb
     INNER JOIN facility f ON f.facilityID = fb.facilityID
     LEFT JOIN facilityapproval fa ON fa.FacApprovalID = (
         SELECT MAX(FacApprovalID) FROM facilityapproval WHERE bookingID = fb.bookingID
     )
     LEFT JOIN admin a ON a.adminID = fa.adminID
     WHERE fb.bookingID = ? AND fb.studentID = ?
     LIMIT 1'
);
$stmt->execute([$bookingID, (int) $student['studentID']]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('error', 'Court reservation record not found.');
    header('Location: my_requests.php');
    exit;
}

$slotStartTs = strtotime($booking['bookingDate'] . ' ' . $booking['startTime']);
$canCancel   = ($booking['bookingStatus'] === 'Pending') && ($slotStartTs > time());

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Invalid security token.');
    } elseif (!$canCancel) {
        set_flash('error', 'This reservation can no longer be cancelled.');
    } else {
        $upd = $pdo->prepare(
            "UPDATE facilitybooking SET bookingStatus = 'Cancelled'
             WHERE bookingID = ? AND studentID = ? AND bookingStatus = 'Pending'"
        );
        $upd->execute([$bookingID, (int) $student['studentID']]);
        set_flash('info', "Court reservation #C{$bookingID} has been cancelled.");
        header('Location: reservation_detail.php?id=' . $bookingID);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reservation #C<?= (int) $booking['bookingID'] ?> — SportRent</title>
  <link rel="icon" type="image/png" href="../assets/images/favicon.png">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../includes/navbar_student.php'; ?>

<main class="page-section">
  <div class="container" style="max-width: 860px;">
    <?php render_flash(); ?>

    <?php if ($created): ?>
      <div class="alert alert-success" role="alert">
        <span><strong>Reservation Submitted!</strong> Your court booking <strong>#C<?= (int) $booking['bookingID'] ?></strong> is now Pending Sports Centre approval.</span>
        <button type="button" class="alert-close" aria-label="Close">&times;</button>
      </div>
    <?php endif; ?>

    <div class="page-header">
      <div>
        <h1 class="page-title">Court Reservation #C<?= (int) $booking['bookingID'] ?></h1>
        <p class="page-subtitle">Submitted on <?= format_date_display($booking['createdAt']) ?></p>
      </div>
      <div class="btn-group">
        <a href="my_requests.php" class="btn btn-outline">&larr; My Requests</a>
        <a href="browse_courts.php" class="btn btn-primary">Book Another Court</a>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h2>Reference #C<?= (int) $booking['bookingID'] ?></h2>
        <?= render_status_badge($booking['bookingStatus']) ?>
      </div>
      <div class="card-body">
        <div class="split-layout" style="grid-template-columns: 0.75fr 1.25fr;">
          <div>
            <img
              src="<?= e(resolve_image($booking['facilityImage'])) ?>"
              alt="<?= e($booking['facilityName']) ?>"
              style="border-radius: var(--radius-md); border:1px solid var(--border); width:100%;"
            >
          </div>

          <div class="detail-list">
            <div class="detail-row">
              <span class="detail-label">Court Name</span>
              <span class="detail-value"><?= e($booking['facilityName']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Category &amp; Location</span>
              <span class="detail-value"><?= e($booking['category']) ?> &bull; <?= e($booking['location']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Date &amp; Time Slot</span>
              <span class="detail-value">
                <?= format_date_display($booking['bookingDate']) ?>,
                <?= e(format_hour_slot_label($booking['startTime'], $booking['endTime'])) ?>
              </span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Number of Players</span>
              <span class="detail-value"><?= (int) $booking['numberOfParticipants'] ?> players</span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Purpose / Notes</span>
              <span class="detail-value" style="font-weight:500;"><?= e($booking['purpose']) ?></span>
            </div>
            <?php if (!empty($booking['adminRemark'])): ?>
              <div class="detail-row">
                <span class="detail-label">Admin Remark</span>
                <span class="detail-value" style="font-weight:600; color:<?= $booking['bookingStatus'] === 'Rejected' ? 'var(--danger-text)' : 'var(--text)' ?>;">
                  <?= e($booking['adminRemark']) ?>
                </span>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="mt-3" style="padding-top:1.25rem; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem;">
          <span class="text-small text-muted">
            <?php if ($canCancel): ?>
              You can cancel this reservation while it is Pending and before the start time.
            <?php elseif ($booking['bookingStatus'] === 'Pending'): ?>
              Cancellation is unavailable after the scheduled start time.
            <?php else: ?>
              Reservation status: <strong><?= e($booking['bookingStatus']) ?></strong>.
            <?php endif; ?>
          </span>

          <form method="POST" action="reservation_detail.php?id=<?= $bookingID ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="bookingID" value="<?= $bookingID ?>">
            <button
              type="submit"
              class="btn btn-danger"
              <?= $canCancel ? '' : 'disabled' ?>
              data-confirm="Cancel court reservation #C<?= $bookingID ?>?"
            >Cancel Reservation</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
