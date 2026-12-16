<?php
/**
 * SportRent - Admin Equipment Request Detail & Approval / Return Workflow (Screen 18)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$admin   = require_admin($pdo);
$adminID = (int) $admin['adminID'];
$loanID  = (int) ($_GET['id'] ?? $_POST['loanID'] ?? 0);

$loadLoan = function () use ($pdo, $loanID) {
    $stmt = $pdo->prepare(
        'SELECT l.*, s.studentName, s.studentEmail, s.phoneNumber,
                e.equipmentName, e.brandModel, e.category, e.quantityAvailable, e.equipmentImage,
                la.approvalStatus, la.adminRemark, la.decisionDate, a.adminName,
                rr.returnDate, rr.returnQuantity, rr.equipmentCondition
         FROM loanequipment l
         INNER JOIN student s ON s.studentID = l.studentID
         INNER JOIN equipment e ON e.equipmentID = l.equipmentID
         LEFT JOIN loanapproval la ON la.LoanApprovalID = (
             SELECT MAX(LoanApprovalID) FROM loanapproval WHERE loanID = l.loanID
         )
         LEFT JOIN admin a ON a.adminID = la.adminID
         LEFT JOIN returnrecord rr ON rr.returnID = (
             SELECT MAX(returnID) FROM returnrecord WHERE loanID = l.loanID
         )
         WHERE l.loanID = ?
         LIMIT 1'
    );
    $stmt->execute([$loanID]);
    return $stmt->fetch();
};

$loan = $loadLoan();
if (!$loan) {
    set_flash('error', 'Equipment rental request not found.');
    header('Location: dashboard.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Invalid security token.');
        header('Location: equipment_request_detail.php?id=' . $loanID);
        exit;
    }

    $action = (string) ($_POST['decision_action'] ?? '');
    $remark = trim((string) ($_POST['adminRemark'] ?? ''));

    if ($action === 'approve') {
        if ($loan['loanStatus'] !== 'Pending') {
            set_flash('warning', 'Only Pending requests can be approved.');
            header('Location: equipment_request_detail.php?id=' . $loanID);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Lock equipment row for accurate stock check
            $eqStmt = $pdo->prepare('SELECT quantityAvailable FROM equipment WHERE equipmentID = ? FOR UPDATE');
            $eqStmt->execute([(int) $loan['equipmentID']]);
            $currentStock = (int) $eqStmt->fetchColumn();
            $reqQty       = (int) $loan['loanQuantity'];

            if ($currentStock < $reqQty) {
                $pdo->rollBack();
                $errors['form'] = "Cannot approve: only {$currentStock} unit(s) available, but student requested {$reqQty}.";
            } else {
                // Decrement stock
                $dec = $pdo->prepare('UPDATE equipment SET quantityAvailable = quantityAvailable - ? WHERE equipmentID = ?');
                $dec->execute([$reqQty, (int) $loan['equipmentID']]);

                // Update loan status
                $upd = $pdo->prepare("UPDATE loanequipment SET loanStatus = 'Approved' WHERE loanID = ?");
                $upd->execute([$loanID]);

                // Insert approval audit record
                $ins = $pdo->prepare(
                    "INSERT INTO loanapproval (loanID, adminID, approvalStatus, adminRemark) VALUES (?, ?, 'Approved', ?)"
                );
                $ins->execute([$loanID, $adminID, $remark !== '' ? $remark : 'Approved by Sports Centre.']);

                $pdo->commit();
                set_flash('success', "Request #E{$loanID} approved and stock decremented by {$reqQty}.");
                header('Location: equipment_request_detail.php?id=' . $loanID);
                exit;
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['form'] = 'Database error while approving request: ' . $ex->getMessage();
        }
    } elseif ($action === 'reject') {
        if ($loan['loanStatus'] !== 'Pending') {
            set_flash('warning', 'Only Pending requests can be rejected.');
            header('Location: equipment_request_detail.php?id=' . $loanID);
            exit;
        }
        if ($remark === '') {
            $errors['adminRemark'] = 'Admin remark is required when rejecting a request.';
        } else {
            $pdo->beginTransaction();
            try {
                $upd = $pdo->prepare("UPDATE loanequipment SET loanStatus = 'Rejected' WHERE loanID = ?");
                $upd->execute([$loanID]);

                $ins = $pdo->prepare(
                    "INSERT INTO loanapproval (loanID, adminID, approvalStatus, adminRemark) VALUES (?, ?, 'Rejected', ?)"
                );
                $ins->execute([$loanID, $adminID, $remark]);

                $pdo->commit();
                set_flash('info', "Request #E{$loanID} has been rejected.");
                header('Location: equipment_request_detail.php?id=' . $loanID);
                exit;
            } catch (Throwable $ex) {
                $pdo->rollBack();
                $errors['form'] = 'Failed to reject request.';
            }
        }
    } elseif ($action === 'pickup') {
        if ($loan['loanStatus'] !== 'Approved') {
            set_flash('warning', 'Only Approved requests can be marked as Picked Up.');
        } else {
            $upd = $pdo->prepare("UPDATE loanequipment SET loanStatus = 'Picked Up' WHERE loanID = ?");
            $upd->execute([$loanID]);
            set_flash('success', "Request #E{$loanID} marked as Picked Up.");
        }
        header('Location: equipment_request_detail.php?id=' . $loanID);
        exit;
    } elseif ($action === 'return') {
        if (!in_array($loan['loanStatus'], ['Approved', 'Picked Up'], true)) {
            set_flash('warning', 'Only Approved or Picked Up rentals can be marked as Returned.');
            header('Location: equipment_request_detail.php?id=' . $loanID);
            exit;
        }

        $condition = trim((string) ($_POST['equipmentCondition'] ?? ''));
        $retQty    = filter_var($_POST['returnQuantity'] ?? $loan['loanQuantity'], FILTER_VALIDATE_INT);

        if ($condition === '') {
            $errors['equipmentCondition'] = 'Please specify the returned equipment condition.';
        }
        if ($retQty === false || $retQty < 1 || $retQty > (int) $loan['loanQuantity']) {
            $errors['returnQuantity'] = 'Return quantity must be between 1 and ' . (int) $loan['loanQuantity'] . '.';
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $insRet = $pdo->prepare(
                    'INSERT INTO returnrecord (loanID, returnQuantity, returnDate, equipmentCondition)
                     VALUES (?, ?, CURDATE(), ?)'
                );
                $insRet->execute([$loanID, $retQty, $condition]);

                $upd = $pdo->prepare("UPDATE loanequipment SET loanStatus = 'Returned' WHERE loanID = ?");
                $upd->execute([$loanID]);

                // Restore available inventory
                $inc = $pdo->prepare('UPDATE equipment SET quantityAvailable = quantityAvailable + ? WHERE equipmentID = ?');
                $inc->execute([$retQty, (int) $loan['equipmentID']]);

                $pdo->commit();
                set_flash('success', "Request #E{$loanID} marked as Returned and {$retQty} unit(s) restored to stock.");
                header('Location: equipment_request_detail.php?id=' . $loanID);
                exit;
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors['form'] = 'Failed to record equipment return.';
            }
        }
    }

    // Refresh loan state if validation failed
    $loan = $loadLoan();
}

$stockAvailable = (int) $loan['quantityAvailable'];
$requestedQty   = (int) $loan['loanQuantity'];
$stockOk        = $stockAvailable >= $requestedQty;
$status         = $loan['loanStatus'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Review Equipment Request #E<?= $loanID ?> — SportRent Admin</title>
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
        <h1 class="page-title">Equipment Request #E<?= $loanID ?></h1>
        <p class="page-subtitle">Inspect live inventory availability and record approval, pickup, or return decisions.</p>
      </div>
      <a href="dashboard.php#all-requests" class="btn btn-outline">&larr; Back to All Requests</a>
    </div>

    <div class="split-layout">
      <!-- Left: Request Details & Live Stock Indicator -->
      <div class="card">
        <div class="card-header">
          <h2>Request #E<?= $loanID ?> Summary</h2>
          <?= render_status_badge($status) ?>
        </div>
        <div class="card-body">
          <div style="display:flex; gap:1rem; align-items:center; margin-bottom:1.25rem;">
            <img
              src="<?= e(resolve_image($loan['equipmentImage'])) ?>"
              alt="<?= e($loan['equipmentName']) ?>"
              style="width:110px; height:76px; object-fit:cover; border-radius:10px; border:1px solid var(--border);"
            >
            <div>
              <h3 style="margin:0; font-size:1.15rem;"><?= e($loan['equipmentName']) ?></h3>
              <div class="text-small text-muted"><?= e($loan['brandModel']) ?> &bull; <?= e($loan['category']) ?></div>
            </div>
          </div>

          <div class="detail-list">
            <div class="detail-row">
              <span class="detail-label">Student Name</span>
              <span class="detail-value"><?= e($loan['studentName']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Student Email / Phone</span>
              <span class="detail-value"><?= e($loan['studentEmail']) ?> &bull; <?= e($loan['phoneNumber']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Requested Quantity</span>
              <span class="detail-value"><?= $requestedQty ?> unit<?= $requestedQty === 1 ? '' : 's' ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Pickup – Return Dates</span>
              <span class="detail-value"><?= format_date_display($loan['startDate']) ?> &ndash; <?= format_date_display($loan['endDate']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Student Note</span>
              <span class="detail-value" style="font-weight:500;"><?= e($loan['studentNote'] ?: 'None provided') ?></span>
            </div>
            <?php if (!empty($loan['adminRemark'])): ?>
              <div class="detail-row">
                <span class="detail-label">Latest Admin Remark</span>
                <span class="detail-value" style="font-weight:600;"><?= e($loan['adminRemark']) ?></span>
              </div>
            <?php endif; ?>
            <?php if (!empty($loan['returnDate'])): ?>
              <div class="detail-row">
                <span class="detail-label">Return Record</span>
                <span class="detail-value">
                  <?= (int) $loan['returnQuantity'] ?> returned on <?= format_date_display($loan['returnDate']) ?>
                  (<?= e($loan['equipmentCondition']) ?>)
                </span>
              </div>
            <?php endif; ?>
          </div>

          <!-- Real-Time Stock Check Indicator -->
          <?php if ($status === 'Pending'): ?>
            <div class="check-indicator <?= $stockOk ? 'check-ok' : 'check-warn' ?>">
              <?php if ($stockOk): ?>
                <span>Stock check: <?= $stockAvailable ?> available (OK for <?= $requestedQty ?> requested)</span>
              <?php else: ?>
                <span>Stock warning: Only <?= $stockAvailable ?> available (insufficient for <?= $requestedQty ?> requested)</span>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <div class="check-indicator check-ok">
              <span>Current live inventory for this item: <?= $stockAvailable ?> unit(s) available</span>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Right: Admin Decision Panel -->
      <div class="card">
        <div class="card-header">
          <h2>Decision &amp; Lifecycle Panel</h2>
        </div>
        <div class="card-body">
          <?php if (!empty($errors['form'])): ?>
            <div class="alert alert-error"><span><?= e($errors['form']) ?></span></div>
          <?php endif; ?>

          <?php if ($status === 'Pending'): ?>
            <form method="POST" action="equipment_request_detail.php?id=<?= $loanID ?>" data-validate novalidate>
              <?= csrf_field() ?>
              <input type="hidden" name="loanID" value="<?= $loanID ?>">

              <div class="form-group">
                <label class="form-label" for="adminRemark">Admin Remark <span class="text-small text-muted">(Required if rejecting)</span></label>
                <textarea
                  id="adminRemark"
                  name="adminRemark"
                  rows="4"
                  class="form-control <?= isset($errors['adminRemark']) ? 'is-invalid' : '' ?>"
                  placeholder="Add pickup counter instructions or rejection reason..."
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
                  <?= $stockOk ? '' : 'disabled' ?>
                  data-confirm="Approve #E<?= $loanID ?> and deduct <?= $requestedQty ?> unit(s) from stock?"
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

          <?php elseif (in_array($status, ['Approved', 'Picked Up'], true)): ?>
            <p class="text-muted text-small mt-1 mb-2">
              This rental has been approved and inventory is allocated. Record student collection or return below.
            </p>

            <?php if ($status === 'Approved'): ?>
              <form method="POST" action="equipment_request_detail.php?id=<?= $loanID ?>" class="mb-2">
                <?= csrf_field() ?>
                <input type="hidden" name="loanID" value="<?= $loanID ?>">
                <input type="hidden" name="decision_action" value="pickup">
                <button type="submit" class="btn btn-info btn-block btn-lg" data-confirm="Mark #E<?= $loanID ?> as Picked Up?">
                  Mark picked up
                </button>
              </form>
            <?php endif; ?>

            <hr style="border:none; border-top:1px solid var(--border); margin:1.25rem 0;">

            <h3 style="margin:0 0 0.75rem; font-size:1rem;">Record Equipment Return</h3>
            <form method="POST" action="equipment_request_detail.php?id=<?= $loanID ?>" data-validate novalidate>
              <?= csrf_field() ?>
              <input type="hidden" name="loanID" value="<?= $loanID ?>">
              <input type="hidden" name="decision_action" value="return">

              <div class="form-group">
                <label class="form-label" for="returnQuantity">Return Quantity <span class="req">*</span></label>
                <input
                  type="number"
                  id="returnQuantity"
                  name="returnQuantity"
                  min="1"
                  max="<?= $requestedQty ?>"
                  class="form-control <?= isset($errors['returnQuantity']) ? 'is-invalid' : '' ?>"
                  value="<?= e($_POST['returnQuantity'] ?? $requestedQty) ?>"
                  data-label="Return Quantity"
                  required
                >
                <span class="field-error"><?= e($errors['returnQuantity'] ?? '') ?></span>
              </div>

              <div class="form-group">
                <label class="form-label" for="equipmentCondition">Returned Equipment Condition <span class="req">*</span></label>
                <input
                  type="text"
                  id="equipmentCondition"
                  name="equipmentCondition"
                  list="conditionPresets"
                  class="form-control <?= isset($errors['equipmentCondition']) ? 'is-invalid' : '' ?>"
                  value="<?= e($_POST['equipmentCondition'] ?? '') ?>"
                  placeholder="e.g. Good - Clean and intact"
                  data-label="Equipment Condition"
                  required
                >
                <datalist id="conditionPresets">
                  <option value="Good - Clean and intact">
                  <option value="Fair - Minor wear and tear">
                  <option value="Damaged - Needs inspection/repair">
                </datalist>
                <span class="field-error"><?= e($errors['equipmentCondition'] ?? '') ?></span>
              </div>

              <button
                type="submit"
                class="btn btn-success btn-block btn-lg"
                data-confirm="Confirm equipment return and restore stock?"
              >Mark returned</button>
            </form>

          <?php else: ?>
            <div class="alert alert-info mb-0">
              <span>This request is finalized with status <strong><?= e($status) ?></strong>. No further actions are required.</span>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
