<?php
/**
 * SportRent - Student Equipment Rental Detail (Screen 8)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$student = require_student($pdo);

$loanID  = (int) ($_GET['id'] ?? $_POST['loanID'] ?? 0);
$created = isset($_GET['created']) && $_GET['created'] === '1';

$fetchLoan = function () use ($pdo, $loanID, $student) {
    $stmt = $pdo->prepare(
        'SELECT l.*, e.equipmentName, e.brandModel, e.category, e.equipmentImage,
                la.adminRemark, la.decisionDate, a.adminName,
                rr.returnDate, rr.returnQuantity, rr.equipmentCondition
         FROM loanequipment l
         INNER JOIN equipment e ON e.equipmentID = l.equipmentID
         LEFT JOIN loanapproval la ON la.LoanApprovalID = (
             SELECT MAX(LoanApprovalID) FROM loanapproval WHERE loanID = l.loanID
         )
         LEFT JOIN admin a ON a.adminID = la.adminID
         LEFT JOIN returnrecord rr ON rr.returnID = (
             SELECT MAX(returnID) FROM returnrecord WHERE loanID = l.loanID
         )
         WHERE l.loanID = ? AND l.studentID = ?
         LIMIT 1'
    );
    $stmt->execute([$loanID, (int) $student['studentID']]);
    return $stmt->fetch();
};

$loan = $fetchLoan();
if (!$loan) {
    set_flash('error', 'Equipment rental request not found.');
    header('Location: my_requests.php');
    exit;
}

$canCancel = ($loan['loanStatus'] === 'Pending') && (date('Y-m-d') < $loan['startDate']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Invalid security token.');
    } elseif (!$canCancel) {
        set_flash('error', 'This request can no longer be cancelled (must be Pending and before the pickup date).');
    } else {
        $upd = $pdo->prepare("UPDATE loanequipment SET loanStatus = 'Cancelled' WHERE loanID = ? AND studentID = ? AND loanStatus = 'Pending'");
        $upd->execute([$loanID, (int) $student['studentID']]);
        set_flash('info', "Rental request #E{$loanID} has been cancelled.");
        header('Location: rental_detail.php?id=' . $loanID);
        exit;
    }
}

$d1   = new DateTimeImmutable($loan['startDate']);
$d2   = new DateTimeImmutable($loan['endDate']);
$days = (int) $d1->diff($d2)->days + 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rental #E<?= (int) $loan['loanID'] ?> — SportRent</title>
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
        <span><strong>Request Submitted!</strong> Your equipment rental request <strong>#E<?= (int) $loan['loanID'] ?></strong> has been received and is awaiting Sports Centre admin approval.</span>
        <button type="button" class="alert-close" aria-label="Close">&times;</button>
      </div>
    <?php endif; ?>

    <div class="page-header">
      <div>
        <h1 class="page-title">Equipment Rental #E<?= (int) $loan['loanID'] ?></h1>
        <p class="page-subtitle">Submitted on <?= format_date_display($loan['createdAt']) ?></p>
      </div>
      <div class="btn-group">
        <a href="my_requests.php" class="btn btn-outline">&larr; My Requests</a>
        <a href="browse_equipment.php" class="btn btn-primary">Browse More</a>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h2>Reference #E<?= (int) $loan['loanID'] ?></h2>
        <?= render_status_badge($loan['loanStatus']) ?>
      </div>
      <div class="card-body">
        <div class="split-layout" style="grid-template-columns: 0.75fr 1.25fr;">
          <div>
            <img
              src="<?= e(resolve_image($loan['equipmentImage'])) ?>"
              alt="<?= e($loan['equipmentName']) ?>"
              style="border-radius: var(--radius-md); border:1px solid var(--border); width:100%;"
            >
          </div>

          <div class="detail-list">
            <div class="detail-row">
              <span class="detail-label">Equipment</span>
              <span class="detail-value"><?= e($loan['equipmentName']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Brand / Model</span>
              <span class="detail-value"><?= e($loan['brandModel']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Quantity</span>
              <span class="detail-value"><?= (int) $loan['loanQuantity'] ?> unit<?= (int) $loan['loanQuantity'] === 1 ? '' : 's' ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Pickup – Return Dates</span>
              <span class="detail-value"><?= format_date_display($loan['startDate']) ?> &ndash; <?= format_date_display($loan['endDate']) ?> (<?= $days ?> day<?= $days === 1 ? '' : 's' ?>)</span>
            </div>
            <?php if (!empty($loan['studentNote'])): ?>
              <div class="detail-row">
                <span class="detail-label">Your Note</span>
                <span class="detail-value" style="font-weight:500;"><?= e($loan['studentNote']) ?></span>
              </div>
            <?php endif; ?>
            <?php if (!empty($loan['adminRemark'])): ?>
              <div class="detail-row">
                <span class="detail-label">Admin Remark</span>
                <span class="detail-value" style="font-weight:600; color:<?= $loan['loanStatus'] === 'Rejected' ? 'var(--danger-text)' : 'var(--text)' ?>;">
                  <?= e($loan['adminRemark']) ?>
                </span>
              </div>
            <?php endif; ?>
            <?php if (!empty($loan['returnDate'])): ?>
              <div class="detail-row">
                <span class="detail-label">Return Record</span>
                <span class="detail-value">Returned <?= format_date_display($loan['returnDate']) ?> (<?= e($loan['equipmentCondition']) ?>)</span>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="mt-3" style="padding-top:1.25rem; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem;">
          <span class="text-small text-muted">
            <?php if ($canCancel): ?>
              You can cancel this request while it is Pending and before the pickup date.
            <?php elseif ($loan['loanStatus'] === 'Pending'): ?>
              Cancellation is disabled on or after the scheduled pickup date.
            <?php else: ?>
              Status is currently <strong><?= e($loan['loanStatus']) ?></strong>.
            <?php endif; ?>
          </span>

          <form method="POST" action="rental_detail.php?id=<?= $loanID ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="loanID" value="<?= $loanID ?>">
            <button
              type="submit"
              class="btn btn-danger"
              <?= $canCancel ? '' : 'disabled' ?>
              data-confirm="Cancel equipment rental request #E<?= $loanID ?>?"
            >Cancel Request</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
