<?php
/**
 * SportRent - Admin Court Request Detail & Conflict Detection (Screen 19)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$admin     = require_admin($pdo);
$adminID   = (int) $admin['adminID'];
$bookingID = (int) ($_GET['id'] ?? $_POST['bookingID'] ?? 0);

$loadBooking = function () use ($pdo, $bookingID) {
    $stmt = $pdo->prepare(
        'SELECT fb.*, s.studentName, s.studentEmail, s.phoneNumber,
                f.facilityName, f.category, f.location, f.capacity, f.facilityStatus, f.facilityImage,
                fa.approvalStatus, fa.adminRemark, fa.decisionDate, a.adminName
         FROM facilitybooking fb
         INNER JOIN student s ON s.studentID = fb.studentID
         INNER JOIN facility f ON f.facilityID = fb.facilityID
         LEFT JOIN facilityapproval fa ON fa.FacApprovalID = (
             SELECT MAX(FacApprovalID) FROM facilityapproval WHERE bookingID = fb.bookingID
         )
         LEFT JOIN admin a ON a.adminID = fa.adminID
         WHERE fb.bookingID = ?
         LIMIT 1'
    );
    $stmt->execute([$bookingID]);
    return $stmt->fetch();
};

$booking = $loadBooking();
if (!$booking) {
    set_flash('error', 'Court reservation record not found.');
    header('Location: dashboard.php');
    exit;
}

// Helper to detect overlapping approved/checked-in bookings
$findConflicts = function (array $b) use ($pdo): array {
    $stmt = $pdo->prepare(
        "SELECT fb.bookingID, fb.startTime, fb.endTime, s.studentName
         FROM facilitybooking fb
         INNER JOIN student s ON s.studentID = fb.studentID
         WHERE fb.facilityID = ?
           AND fb.bookingDate = ?
           AND fb.bookingID <> ?
           AND fb.bookingStatus IN ('Approved', 'Checked In')
           AND fb.startTime < ?
           AND fb.endTime > ?"
    );
    $stmt->execute([
        (int) $b['facilityID'],
        $b['bookingDate'],
        (int) $b['bookingID'],
        $b['endTime'],
        $b['startTime'],
    ]);
    return $stmt->fetchAll();
};

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Invalid security token.');
        header('Location: court_request_detail.php?id=' . $bookingID);
        exit;
    }

    $action = (string) ($_POST['decision_action'] ?? '');
    $remark = trim((string) ($_POST['adminRemark'] ?? ''));

    if ($action === 'approve') {
        if ($booking['bookingStatus'] !== 'Pending') {
            set_flash('warning', 'Only Pending court reservations can be approved.');
            header('Location: court_request_detail.php?id=' . $bookingID);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Re-verify conflict inside transaction
            $conflicts = $findConflicts($booking);
            if (!empty($conflicts)) {
                $pdo->rollBack();
                $errors['form'] = 'Cannot approve: time slot clashes with approved reservation #C' . $conflicts[0]['bookingID'] . '.';
            } else {
                $upd = $pdo->prepare("UPDATE facilitybooking SET bookingStatus = 'Approved' WHERE bookingID = ?");
                $upd->execute([$bookingID]);

                $ins = $pdo->prepare(
                    "INSERT INTO facilityapproval (bookingID, adminID, approvalStatus, adminRemark) VALUES (?, ?, 'Approved', ?)"
                );
                $ins->execute([$bookingID, $adminID, $remark !== '' ? $remark : 'Court slot confirmed by Sports Centre.']);

                $pdo->commit();
                set_flash('success', "Court reservation #C{$bookingID} has been approved.");
                header('Location: court_request_detail.php?id=' . $bookingID);
                exit;
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['form'] = 'Database error while approving reservation.';
        }
    } elseif ($action === 'reject') {
        if ($booking['bookingStatus'] !== 'Pending') {
            set_flash('warning', 'Only Pending court reservations can be rejected.');
            header('Location: court_request_detail.php?id=' . $bookingID);
            exit;
        }
        if ($remark === '') {
            $errors['adminRemark'] = 'Admin remark is required when rejecting a reservation.';
        } else {
            try {
                $pdo->beginTransaction();

                $upd = $pdo->prepare("UPDATE facilitybooking SET bookingStatus = 'Rejected' WHERE bookingID = ?");
                $upd->execute([$bookingID]);

                $ins = $pdo->prepare(
                    "INSERT INTO facilityapproval (bookingID, adminID, approvalStatus, adminRemark) VALUES (?, ?, 'Rejected', ?)"
                );
                $ins->execute([$bookingID, $adminID, $remark]);

                $pdo->commit();
                set_flash('info', "Court reservation #C{$bookingID} has been rejected.");
                header('Location: court_request_detail.php?id=' . $bookingID);
                exit;
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors['form'] = 'Failed to reject reservation.';
            }
        }
    } elseif ($action === 'checkin') {
        if ($booking['bookingStatus'] !== 'Approved') {
            set_flash('warning', 'Only Approved reservations can be marked Checked In.');
        } else {
            $upd = $pdo->prepare("UPDATE facilitybooking SET bookingStatus = 'Checked In' WHERE bookingID = ?");
            $upd->execute([$bookingID]);
            set_flash('success', "Court reservation #C{$bookingID} marked as Checked In.");
        }
        header('Location: court_request_detail.php?id=' . $bookingID);
        exit;
    } elseif ($action === 'complete') {
        if (!in_array($booking['bookingStatus'], ['Approved', 'Checked In'], true)) {
            set_flash('warning', 'Only Approved or Checked In reservations can be marked Completed.');
        } else {
            $upd = $pdo->prepare("UPDATE facilitybooking SET bookingStatus = 'Completed' WHERE bookingID = ?");
            $upd->execute([$bookingID]);
            set_flash('success', "Court reservation #C{$bookingID} marked as Completed.");
        }
        header('Location: court_request_detail.php?id=' . $bookingID);
        exit;
    }

    $booking = $loadBooking();
}

$conflicts   = $findConflicts($booking);
$hasConflict = !empty($conflicts);
$status      = $booking['bookingStatus'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Review Court Request #C<?= $bookingID ?> — SportRent Admin</title>
  <link rel="icon" type="image/png" href="../assets/images/favicon.png">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../includes/navbar_admin.php'; ?>

<main class="page-section">
  <div class="container">
    <?php render_flash(); ?>

    <div class="page-header">
      <div>
        <h1 class="page-title">Court Reservation #C<?= $bookingID ?></h1>
        <p class="page-subtitle">Verify slot availability and manage approval, check-in, and completion status.</p>
      </div>
      <a href="dashboard.php#all-requests" class="btn btn-outline">&larr; Back to All Requests</a>
    </div>

    <div class="split-layout">
      <!-- Left: Court Request Details + Real-Time Conflict Detector -->
      <div class="card">
        <div class="card-header">
          <h2>Request #C<?= $bookingID ?> Summary</h2>
          <?= render_status_badge($status) ?>
        </div>
        <div class="card-body">
          <div style="display:flex; gap:1rem; align-items:center; margin-bottom:1.25rem;">
            <img
              src="<?= e(resolve_image($booking['facilityImage'])) ?>"
              alt="<?= e($booking['facilityName']) ?>"
              style="width:110px; height:76px; object-fit:cover; border-radius:10px; border:1px solid var(--border);"
            >
            <div>
              <h3 style="margin:0; font-size:1.15rem;"><?= e($booking['facilityName']) ?></h3>
              <div class="text-small text-muted"><?= e($booking['category']) ?> &bull; <?= e($booking['location']) ?></div>
            </div>
          </div>

          <div class="detail-list">
            <div class="detail-row">
              <span class="detail-label">Student Name</span>
              <span class="detail-value"><?= e($booking['studentName']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Student Contact</span>
              <span class="detail-value"><?= e($booking['studentEmail']) ?> &bull; <?= e($booking['phoneNumber']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Booking Date</span>
              <span class="detail-value"><?= format_date_display($booking['bookingDate']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Time Slot</span>
              <span class="detail-value"><?= e(format_hour_slot_label($booking['startTime'], $booking['endTime'])) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Participants</span>
              <span class="detail-value"><?= (int) $booking['numberOfParticipants'] ?> / <?= (int) $booking['capacity'] ?> max</span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Purpose / Notes</span>
              <span class="detail-value" style="font-weight:500;"><?= e($booking['purpose']) ?></span>
            </div>
            <?php if (!empty($booking['adminRemark'])): ?>
              <div class="detail-row">
                <span class="detail-label">Latest Admin Remark</span>
                <span class="detail-value" style="font-weight:600;"><?= e($booking['adminRemark']) ?></span>
              </div>
            <?php endif; ?>
          </div>

          <!-- Real-Time Conflict Detector -->
          <?php if (!$hasConflict): ?>
            <div class="check-indicator check-ok">
              <span>Slot check: free (no conflict for <?= format_date_display($booking['bookingDate']) ?>, <?= e(format_hour_slot_label($booking['startTime'], $booking['endTime'])) ?>)</span>
            </div>
          <?php else: ?>
            <div class="check-indicator check-warn">
              <span>
                Slot conflict detected! Overlaps with approved booking
                <strong>#C<?= (int) $conflicts[0]['bookingID'] ?></strong>
                (<?= e($conflicts[0]['studentName']) ?>, <?= e(format_hour_slot_label($conflicts[0]['startTime'], $conflicts[0]['endTime'])) ?>).
              </span>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Right: Admin Decision Panel -->
      <div class="card">
        <div class="card-header">
          <h2>Decision &amp; Check-In Panel</h2>
        </div>
        <div class="card-body">
          <?php if (!empty($errors['form'])): ?>
            <div class="alert alert-error"><span><?= e($errors['form']) ?></span></div>
          <?php endif; ?>

          <?php if ($status === 'Pending'): ?>
            <form method="POST" action="court_request_detail.php?id=<?= $bookingID ?>" data-validate novalidate>
              <?= csrf_field() ?>
              <input type="hidden" name="bookingID" value="<?= $bookingID ?>">

              <div class="form-group">
                <label class="form-label" for="adminRemark">Admin Remark <span class="text-small text-muted">(Required if rejecting)</span></label>
                <textarea
                  id="adminRemark"
                  name="adminRemark"
                  rows="4"
                  class="form-control <?= isset($errors['adminRemark']) ? 'is-invalid' : '' ?>"
                  placeholder="Add court check-in notes or reason for rejection..."
                ><?= e($_POST['adminRemark'] ?? '') ?></textarea>
                <span class="field-error"><?= e($errors['adminRemark'] ?? '') ?></span>
              </div>

              <div class="btn-group mt-2">
                <button
                  type="submit"
                  name="decision_action"
                  value="approve"
                  class="btn btn-success btn-lg"
                  style="flex:1;"
                  <?= $hasConflict ? 'disabled' : '' ?>
                  data-confirm="Approve court reservation #C<?= $bookingID ?>?"
                >Approve</button>

                <button
                  type="submit"
                  name="decision_action"
                  value="reject"
                  class="btn btn-danger btn-lg"
                  style="flex:1;"
                  data-require-remark="true"
                >Reject</button>
              </div>
            </form>

          <?php elseif (in_array($status, ['Approved', 'Checked In'], true)): ?>
            <p class="text-muted text-small mt-1 mb-2">
              This court slot is confirmed. Update the attendance lifecycle when the student checks in or finishes playing.
            </p>

            <div class="detail-list" style="gap:0.85rem;">
              <?php if ($status === 'Approved'): ?>
                <form method="POST" action="court_request_detail.php?id=<?= $bookingID ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="bookingID" value="<?= $bookingID ?>">
                  <input type="hidden" name="decision_action" value="checkin">
                  <button type="submit" class="btn btn-info btn-block btn-lg" data-confirm="Mark #C<?= $bookingID ?> as Checked In?">
                    Mark checked in
                  </button>
                </form>
              <?php endif; ?>

              <form method="POST" action="court_request_detail.php?id=<?= $bookingID ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="bookingID" value="<?= $bookingID ?>">
                <input type="hidden" name="decision_action" value="complete">
                <button type="submit" class="btn btn-success btn-block btn-lg" data-confirm="Mark #C<?= $bookingID ?> as Completed?">
                  Mark completed
                </button>
              </form>
            </div>

          <?php else: ?>
            <div class="alert alert-info mb-0">
              <span>This reservation is finalized with status <strong><?= e($status) ?></strong>.</span>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
