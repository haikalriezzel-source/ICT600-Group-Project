<?php
/**
 * SportRent - Student Rent Equipment Form (Screen 7)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$student = require_student($pdo);

$equipmentID = (int) ($_GET['id'] ?? $_POST['equipmentID'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM equipment WHERE equipmentID = ? LIMIT 1');
$stmt->execute([$equipmentID]);
$equipment = $stmt->fetch();

if (!$equipment) {
    set_flash('error', 'Selected equipment item could not be found.');
    header('Location: browse_equipment.php');
    exit;
}

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

$errors = [];
$old = [
    'loanQuantity' => '1',
    'startDate'    => $tomorrow,
    'endDate'      => $tomorrow,
    'studentNote'  => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['loanQuantity'] = trim((string) ($_POST['loanQuantity'] ?? '1'));
    $old['startDate']    = trim((string) ($_POST['startDate'] ?? ''));
    $old['endDate']      = trim((string) ($_POST['endDate'] ?? ''));
    $old['studentNote']  = trim((string) ($_POST['studentNote'] ?? ''));

    $qty   = filter_var($old['loanQuantity'], FILTER_VALIDATE_INT);
    $stock = (int) $equipment['quantityAvailable'];

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Invalid security token. Please try again.';
    }
    if ($stock <= 0) {
        $errors['form'] = 'This equipment is currently out of stock.';
    }
    if ($qty === false || $qty < 1 || $qty > $stock) {
        $errors['loanQuantity'] = "Quantity must be between 1 and {$stock}.";
    }
    if ($old['startDate'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['startDate'])) {
        $errors['startDate'] = 'Please select a valid pickup date.';
    } elseif ($old['startDate'] < $today) {
        $errors['startDate'] = 'Pickup date cannot be in the past.';
    }
    if ($old['endDate'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['endDate'])) {
        $errors['endDate'] = 'Please select a valid return date.';
    } elseif ($old['startDate'] !== '' && $old['endDate'] < $old['startDate']) {
        $errors['endDate'] = 'Return date must be on or after the pickup date.';
    }

    if (empty($errors)) {
        $insert = $pdo->prepare(
            'INSERT INTO loanequipment (studentID, equipmentID, startDate, endDate, loanQuantity, studentNote, loanStatus)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            (int) $student['studentID'],
            $equipmentID,
            $old['startDate'],
            $old['endDate'],
            $qty,
            $old['studentNote'] !== '' ? $old['studentNote'] : null,
            'Pending',
        ]);

        $newLoanId = (int) $pdo->lastInsertId();
        header('Location: rental_detail.php?id=' . $newLoanId . '&created=1');
        exit;
    }
}

$stock = (int) $equipment['quantityAvailable'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rent <?= e($equipment['equipmentName']) ?> — SportRent</title>
  <link rel="icon" type="image/png" href="../assets/images/favicon.png">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../includes/navbar_student.php'; ?>

<main class="page-section">
  <div class="container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Rent Sports Equipment</h1>
        <p class="page-subtitle">Review equipment specifications and choose your pickup and return dates.</p>
      </div>
      <a href="browse_equipment.php" class="btn btn-outline">&larr; Back to Equipment</a>
    </div>

    <div class="split-layout">
      <!-- Left: Equipment Image & Specs -->
      <div class="card">
        <div class="item-card-media" style="aspect-ratio: 16/10;">
          <img src="<?= e(resolve_image($equipment['equipmentImage'])) ?>" alt="<?= e($equipment['equipmentName']) ?>">
          <span class="category-tag"><?= e($equipment['category']) ?></span>
          <span class="media-badge"><?= render_status_badge($stock > 0 ? 'Available' : 'Out of stock') ?></span>
        </div>
        <div class="card-body">
          <h2 style="margin:0 0 1rem;"><?= e($equipment['equipmentName']) ?></h2>
          <div class="detail-list">
            <div class="detail-row">
              <span class="detail-label">Brand / Model</span>
              <span class="detail-value"><?= e($equipment['brandModel']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Category</span>
              <span class="detail-value"><?= e($equipment['category']) ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Available Stock</span>
              <span class="detail-value"><?= $stock ?> unit<?= $stock === 1 ? '' : 's' ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Student Access</span>
              <span class="detail-value"><span class="badge badge-success">Free for Students</span></span>
            </div>
          </div>
        </div>
      </div>

      <!-- Right: Rental Form -->
      <div class="card">
        <div class="card-header">
          <h2>Rental Request Details</h2>
          <span class="badge badge-success">Free</span>
        </div>
        <div class="card-body">
          <?php if (!empty($errors['form'])): ?>
            <div class="alert alert-error"><span><?= e($errors['form']) ?></span></div>
          <?php endif; ?>

          <?php if ($stock <= 0): ?>
            <div class="alert alert-warning">
              <span>This item is currently out of stock and cannot be rented right now.</span>
            </div>
            <a href="browse_equipment.php" class="btn btn-outline btn-block">Choose Another Item</a>
          <?php else: ?>
            <form
              method="POST"
              action="rent_equipment.php?id=<?= $equipmentID ?>"
              data-validate
              data-rental-calculator
              novalidate
            >
              <?= csrf_field() ?>
              <input type="hidden" name="equipmentID" value="<?= $equipmentID ?>">

              <div class="form-group">
                <label class="form-label">Equipment Item</label>
                <input type="text" class="form-control" value="<?= e($equipment['equipmentName']) ?>" readonly>
              </div>

              <div class="form-group">
                <label class="form-label" for="loanQuantity">
                  Quantity <span class="req">*</span>
                  <span class="text-muted text-small">(Max: <?= $stock ?>)</span>
                </label>
                <input
                  type="number"
                  id="loanQuantity"
                  name="loanQuantity"
                  class="form-control <?= isset($errors['loanQuantity']) ? 'is-invalid' : '' ?>"
                  value="<?= e($old['loanQuantity']) ?>"
                  min="1"
                  max="<?= $stock ?>"
                  data-label="Quantity"
                  required
                >
                <span class="field-error"><?= e($errors['loanQuantity'] ?? '') ?></span>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label" for="startDate">Pickup Date <span class="req">*</span></label>
                  <input
                    type="date"
                    id="startDate"
                    name="startDate"
                    class="form-control <?= isset($errors['startDate']) ? 'is-invalid' : '' ?>"
                    value="<?= e($old['startDate']) ?>"
                    min="<?= $today ?>"
                    data-label="Pickup Date"
                    required
                  >
                  <span class="field-error"><?= e($errors['startDate'] ?? '') ?></span>
                </div>

                <div class="form-group">
                  <label class="form-label" for="endDate">Return Date <span class="req">*</span></label>
                  <input
                    type="date"
                    id="endDate"
                    name="endDate"
                    class="form-control <?= isset($errors['endDate']) ? 'is-invalid' : '' ?>"
                    value="<?= e($old['endDate']) ?>"
                    min="<?= $today ?>"
                    data-date-after="#startDate"
                    data-label="Return Date"
                    required
                  >
                  <span class="field-error"><?= e($errors['endDate'] ?? '') ?></span>
                </div>
              </div>

              <div class="form-group">
                <label class="form-label" for="studentNote">Note / Purpose (Optional)</label>
                <textarea
                  id="studentNote"
                  name="studentNote"
                  rows="3"
                  class="form-control"
                  placeholder="e.g. Faculty friendly match, evening training session..."
                ><?= e($old['studentNote']) ?></textarea>
              </div>

              <div class="estimate-box">
                <div>
                  <div class="label">Loan Summary</div>
                  <div class="text-small text-muted" id="estimatedDays">1 day &bull; 1 unit (Free for campus students)</div>
                </div>
                <div class="amount" id="rentalSummary" style="color:var(--success);">Free</div>
              </div>

              <div class="btn-group">
                <button type="submit" class="btn btn-primary btn-lg" style="flex:1;">Submit Request</button>
                <a href="browse_equipment.php" class="btn btn-outline btn-lg">Cancel</a>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
