<?php
/**
 * SportRent - Admin Registered Users Management (Screen 15)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin($pdo);

$errors = [];
$editStudentId = (int) ($_GET['edit'] ?? 0);

// Handle POST Actions: Toggle Status or Update Student
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Invalid security token.');
        header('Location: users.php');
        exit;
    }

    $action    = (string) ($_POST['action'] ?? '');
    $studentID = (int) ($_POST['studentID'] ?? 0);

    if ($action === 'toggle_status' && $studentID > 0) {
        $stmt = $pdo->prepare('SELECT studentName, accountStatus FROM student WHERE studentID = ? LIMIT 1');
        $stmt->execute([$studentID]);
        $target = $stmt->fetch();

        if ($target) {
            $newStatus = $target['accountStatus'] === 'Active' ? 'Inactive' : 'Active';
            $upd = $pdo->prepare('UPDATE student SET accountStatus = ? WHERE studentID = ?');
            $upd->execute([$newStatus, $studentID]);
            set_flash('success', $target['studentName'] . ' is now ' . $newStatus . '.');
        }
        header('Location: users.php');
        exit;
    }

    if ($action === 'edit_student' && $studentID > 0) {
        $editStudentId = $studentID;
        $name   = trim((string) ($_POST['studentName'] ?? ''));
        $email  = strtolower(trim((string) ($_POST['studentEmail'] ?? '')));
        $dob    = trim((string) ($_POST['studentDOB'] ?? ''));
        $phone  = trim((string) ($_POST['phoneNumber'] ?? ''));
        $status = (string) ($_POST['accountStatus'] ?? 'Active');

        if ($name === '' || mb_strlen($name) < 3) {
            $errors['studentName'] = 'Full name must be at least 3 characters.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['studentEmail'] = 'Please enter a valid email address.';
        }
        if ($dob === '' || $dob >= date('Y-m-d')) {
            $errors['studentDOB'] = 'Please enter a valid date of birth.';
        }
        if ($phone === '' || !preg_match('/^[0-9+\-\s()]{8,20}$/', $phone)) {
            $errors['phoneNumber'] = 'Please enter a valid phone number.';
        }
        if (!in_array($status, ['Active', 'Inactive'], true)) {
            $status = 'Active';
        }

        if (empty($errors['studentEmail'])) {
            $chk = $pdo->prepare('SELECT studentID FROM student WHERE studentEmail = ? AND studentID <> ? LIMIT 1');
            $chk->execute([$email, $studentID]);
            $chkA = $pdo->prepare('SELECT adminID FROM admin WHERE adminEmail = ? LIMIT 1');
            $chkA->execute([$email]);
            if ($chk->fetch() || $chkA->fetch()) {
                $errors['studentEmail'] = 'Email address is already used by another account.';
            }
        }

        if (empty($errors)) {
            $upd = $pdo->prepare(
                'UPDATE student SET studentName = ?, studentEmail = ?, studentDOB = ?, phoneNumber = ?, accountStatus = ?
                 WHERE studentID = ?'
            );
            $upd->execute([$name, $email, $dob, $phone, $status, $studentID]);
            set_flash('success', 'Student account updated successfully.');
            header('Location: users.php');
            exit;
        }
    }
}

// Search & Status Filter
$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? 'All'));

$sql = 'SELECT s.*,
               (SELECT COUNT(*) FROM loanequipment l WHERE l.studentID = s.studentID) AS loanCount,
               (SELECT COUNT(*) FROM facilitybooking fb WHERE fb.studentID = s.studentID) AS bookingCount
        FROM student s WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (s.studentName LIKE ? OR s.studentEmail LIKE ? OR s.phoneNumber LIKE ?)';
    $like = '%' . $search . '%';
    $params = array_merge($params, [$like, $like, $like]);
}
if (in_array($statusFilter, ['Active', 'Inactive'], true)) {
    $sql .= ' AND s.accountStatus = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY s.studentID DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Load edit target if requested
$editRecord = null;
if ($editStudentId > 0) {
    $eStmt = $pdo->prepare('SELECT * FROM student WHERE studentID = ? LIMIT 1');
    $eStmt->execute([$editStudentId]);
    $editRecord = $eStmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Users — SportRent Admin</title>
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
        <h1 class="page-title">Registered Students</h1>
        <p class="page-subtitle">Search student accounts, inspect details, update profiles, or toggle account access.</p>
      </div>
      <a href="dashboard.php" class="btn btn-outline">&larr; Dashboard</a>
    </div>

    <!-- Search & Status Filter -->
    <form method="GET" action="users.php" class="filter-bar">
      <div class="filter-field" style="flex: 2 1 260px;">
        <label for="userSearch">Search Name or Email</label>
        <input
          type="text"
          id="userSearch"
          name="q"
          class="form-control"
          value="<?= e($search) ?>"
          placeholder="Search student name, email, or phone..."
        >
      </div>

      <div class="filter-field">
        <label for="statusSelect">Account Status</label>
        <select id="statusSelect" name="status" class="form-select">
          <option value="All" <?= $statusFilter === 'All' ? 'selected' : '' ?>>All Statuses</option>
          <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>Active</option>
          <option value="Inactive" <?= $statusFilter === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
      </div>

      <div class="btn-group">
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($search !== '' || $statusFilter !== 'All'): ?>
          <a href="users.php" class="btn btn-outline">Reset</a>
        <?php endif; ?>
      </div>
    </form>

    <!-- Users Table -->
    <div class="card">
      <?php if (empty($students)): ?>
        <div class="empty-state">
          <h3>No students found</h3>
          <p>Try adjusting your search query or status filter.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>User ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($students as $stu): ?>
                <?php $sid = (int) $stu['studentID']; ?>
                <tr>
                  <td><strong>#STU-<?= str_pad((string) $sid, 4, '0', STR_PAD_LEFT) ?></strong></td>
                  <td><strong><?= e($stu['studentName']) ?></strong></td>
                  <td><?= e($stu['studentEmail']) ?></td>
                  <td><?= e($stu['phoneNumber']) ?></td>
                  <td><?= render_status_badge($stu['accountStatus']) ?></td>
                  <td>
                    <div class="btn-group">
                      <button type="button" class="btn btn-outline btn-sm" data-modal-open="viewModal-<?= $sid ?>">View</button>
                      <a href="users.php?edit=<?= $sid ?>" class="btn btn-outline btn-sm">Edit</a>
                      <form method="POST" action="users.php" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="studentID" value="<?= $sid ?>">
                        <?php if ($stu['accountStatus'] === 'Active'): ?>
                          <button
                            type="submit"
                            class="btn btn-outline-danger btn-sm"
                            data-confirm="Deactivate <?= e($stu['studentName']) ?>? They will be blocked from logging in."
                          >Deactivate</button>
                        <?php else: ?>
                          <button type="submit" class="btn btn-success btn-sm">Activate</button>
                        <?php endif; ?>
                      </form>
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

<!-- View Student Detail Modals -->
<?php foreach ($students as $stu): ?>
  <?php $sid = (int) $stu['studentID']; ?>
  <div id="viewModal-<?= $sid ?>" class="modal-backdrop" role="dialog" aria-modal="true">
    <div class="modal-box">
      <div class="modal-header">
        <h3>Student Profile #STU-<?= str_pad((string) $sid, 4, '0', STR_PAD_LEFT) ?></h3>
        <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
      </div>
      <div class="modal-body">
        <div class="detail-list">
          <div class="detail-row">
            <span class="detail-label">Full Name</span>
            <span class="detail-value"><?= e($stu['studentName']) ?></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Email</span>
            <span class="detail-value"><?= e($stu['studentEmail']) ?></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Date of Birth</span>
            <span class="detail-value"><?= format_date_display($stu['studentDOB']) ?></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Phone Number</span>
            <span class="detail-value"><?= e($stu['phoneNumber']) ?></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Account Status</span>
            <span class="detail-value"><?= render_status_badge($stu['accountStatus']) ?></span>
          </div>
          <div class="detail-row">
            <span class="detail-label">Total Requests</span>
            <span class="detail-value"><?= (int) $stu['loanCount'] ?> Equipment Loans &bull; <?= (int) $stu['bookingCount'] ?> Court Bookings</span>
          </div>
        </div>
        <div class="btn-group mt-3" style="justify-content:flex-end;">
          <a href="users.php?edit=<?= $sid ?>" class="btn btn-primary btn-sm">Edit Student</a>
          <button type="button" class="btn btn-outline btn-sm" data-modal-close>Close</button>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<!-- Edit Student Modal (Auto-opened when ?edit=ID) -->
<?php if ($editRecord): ?>
  <div id="editStudentModal" class="modal-backdrop open" role="dialog" aria-modal="true">
    <div class="modal-box">
      <div class="modal-header">
        <h3>Edit Student #STU-<?= str_pad((string) $editRecord['studentID'], 4, '0', STR_PAD_LEFT) ?></h3>
        <a href="users.php" class="modal-close" aria-label="Close">&times;</a>
      </div>
      <div class="modal-body">
        <form method="POST" action="users.php?edit=<?= (int) $editRecord['studentID'] ?>" data-validate novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="edit_student">
          <input type="hidden" name="studentID" value="<?= (int) $editRecord['studentID'] ?>">

          <div class="form-group">
            <label class="form-label" for="editName">Full Name <span class="req">*</span></label>
            <input
              type="text"
              id="editName"
              name="studentName"
              class="form-control <?= isset($errors['studentName']) ? 'is-invalid' : '' ?>"
              value="<?= e($_POST['studentName'] ?? $editRecord['studentName']) ?>"
              minlength="3"
              data-label="Full Name"
              required
            >
            <span class="field-error"><?= e($errors['studentName'] ?? '') ?></span>
          </div>

          <div class="form-group">
            <label class="form-label" for="editEmail">Email Address <span class="req">*</span></label>
            <input
              type="email"
              id="editEmail"
              name="studentEmail"
              class="form-control <?= isset($errors['studentEmail']) ? 'is-invalid' : '' ?>"
              value="<?= e($_POST['studentEmail'] ?? $editRecord['studentEmail']) ?>"
              data-label="Email Address"
              required
            >
            <span class="field-error"><?= e($errors['studentEmail'] ?? '') ?></span>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="editDOB">Date of Birth <span class="req">*</span></label>
              <input
                type="date"
                id="editDOB"
                name="studentDOB"
                class="form-control <?= isset($errors['studentDOB']) ? 'is-invalid' : '' ?>"
                value="<?= e($_POST['studentDOB'] ?? $editRecord['studentDOB']) ?>"
                data-label="Date of Birth"
                required
              >
              <span class="field-error"><?= e($errors['studentDOB'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="editPhone">Phone Number <span class="req">*</span></label>
              <input
                type="tel"
                id="editPhone"
                name="phoneNumber"
                class="form-control <?= isset($errors['phoneNumber']) ? 'is-invalid' : '' ?>"
                value="<?= e($_POST['phoneNumber'] ?? $editRecord['phoneNumber']) ?>"
                data-phone
                data-label="Phone Number"
                required
              >
              <span class="field-error"><?= e($errors['phoneNumber'] ?? '') ?></span>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="editStatus">Account Status</label>
            <select id="editStatus" name="accountStatus" class="form-select">
              <?php $curSt = $_POST['accountStatus'] ?? $editRecord['accountStatus']; ?>
              <option value="Active" <?= $curSt === 'Active' ? 'selected' : '' ?>>Active</option>
              <option value="Inactive" <?= $curSt === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
          </div>

          <div class="btn-group mt-2" style="justify-content:flex-end;">
            <a href="users.php" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
