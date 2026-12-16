<?php
/**
 * SportRent - Student Profile & Password Management (Screen 13)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$student = require_student($pdo);
$studentID = (int) $student['studentID'];

$profileErrors  = [];
$passwordErrors = [];

$form = [
    'studentName'  => $student['studentName'],
    'studentEmail' => $student['studentEmail'],
    'studentDOB'   => $student['studentDOB'],
    'phoneNumber'  => $student['phoneNumber'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Invalid security token. Please try again.');
        header('Location: profile.php');
        exit;
    }

    if ($action === 'update_profile') {
        $form['studentName']  = trim((string) ($_POST['studentName'] ?? ''));
        $form['studentEmail'] = strtolower(trim((string) ($_POST['studentEmail'] ?? '')));
        $form['studentDOB']   = trim((string) ($_POST['studentDOB'] ?? ''));
        $form['phoneNumber']  = trim((string) ($_POST['phoneNumber'] ?? ''));

        if ($form['studentName'] === '' || mb_strlen($form['studentName']) < 3) {
            $profileErrors['studentName'] = 'Full name must be at least 3 characters.';
        }
        if ($form['studentEmail'] === '' || !filter_var($form['studentEmail'], FILTER_VALIDATE_EMAIL)) {
            $profileErrors['studentEmail'] = 'Please enter a valid email address.';
        }
        if ($form['studentDOB'] === '' || $form['studentDOB'] >= date('Y-m-d')) {
            $profileErrors['studentDOB'] = 'Please enter a valid date of birth in the past.';
        }
        if ($form['phoneNumber'] === '' || !preg_match('/^[0-9+\-\s()]{8,20}$/', $form['phoneNumber'])) {
            $profileErrors['phoneNumber'] = 'Please enter a valid phone number (8-20 digits).';
        }

        if (empty($profileErrors['studentEmail'])) {
            $chkS = $pdo->prepare('SELECT studentID FROM student WHERE studentEmail = ? AND studentID <> ? LIMIT 1');
            $chkS->execute([$form['studentEmail'], $studentID]);
            $chkA = $pdo->prepare('SELECT adminID FROM admin WHERE adminEmail = ? LIMIT 1');
            $chkA->execute([$form['studentEmail']]);
            if ($chkS->fetch() || $chkA->fetch()) {
                $profileErrors['studentEmail'] = 'That email address is already in use.';
            }
        }

        if (empty($profileErrors)) {
            $upd = $pdo->prepare(
                'UPDATE student SET studentName = ?, studentEmail = ?, studentDOB = ?, phoneNumber = ?
                 WHERE studentID = ?'
            );
            $upd->execute([
                $form['studentName'],
                $form['studentEmail'],
                $form['studentDOB'],
                $form['phoneNumber'],
                $studentID,
            ]);
            $_SESSION['user_name']  = $form['studentName'];
            $_SESSION['user_email'] = $form['studentEmail'];
            set_flash('success', 'Your profile details have been updated.');
            header('Location: profile.php');
            exit;
        }
    } elseif ($action === 'change_password') {
        $currentPass = (string) ($_POST['currentPassword'] ?? '');
        $newPass     = (string) ($_POST['newPassword'] ?? '');
        $confirmPass = (string) ($_POST['confirmPassword'] ?? '');

        if ($currentPass === '' || !password_verify($currentPass, $student['password'])) {
            $passwordErrors['currentPassword'] = 'Current password is incorrect.';
        }
        if (strlen($newPass) < 6) {
            $passwordErrors['newPassword'] = 'New password must be at least 6 characters.';
        }
        if ($confirmPass === '' || $newPass !== $confirmPass) {
            $passwordErrors['confirmPassword'] = 'New passwords do not match.';
        }

        if (empty($passwordErrors)) {
            $hash = password_hash($newPass, PASSWORD_BCRYPT);
            $upd  = $pdo->prepare('UPDATE student SET password = ? WHERE studentID = ?');
            $upd->execute([$hash, $studentID]);
            set_flash('success', 'Your password has been changed successfully.');
            header('Location: profile.php');
            exit;
        }
    }
}

// Compute avatar initials
$parts    = preg_split('/\s+/', trim($student['studentName']));
$initials = strtoupper(substr($parts[0] ?? 'S', 0, 1) . substr($parts[1] ?? '', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile — SportRent</title>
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
        <h1 class="page-title">Student Profile</h1>
        <p class="page-subtitle">Manage your personal contact information and account security.</p>
      </div>
    </div>

    <div class="two-col-equal">
      <!-- Left: Edit Profile Card -->
      <div class="card">
        <div class="card-header">
          <h2>Personal Information</h2>
          <?= render_status_badge($student['accountStatus']) ?>
        </div>
        <div class="card-body">
          <div class="profile-header">
            <div class="avatar-circle" aria-hidden="true"><?= e($initials) ?></div>
            <div>
              <h3 style="margin:0; font-size:1.15rem;"><?= e($student['studentName']) ?></h3>
              <p class="text-small text-muted" style="margin:0.15rem 0 0;">
                Student ID: <strong>#STU-<?= str_pad((string) $studentID, 4, '0', STR_PAD_LEFT) ?></strong>
              </p>
            </div>
          </div>

          <form method="POST" action="profile.php" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="form-group">
              <label class="form-label" for="studentName">Full Name <span class="req">*</span></label>
              <input
                type="text"
                id="studentName"
                name="studentName"
                class="form-control <?= isset($profileErrors['studentName']) ? 'is-invalid' : '' ?>"
                value="<?= e($form['studentName']) ?>"
                minlength="3"
                data-label="Full Name"
                required
              >
              <span class="field-error"><?= e($profileErrors['studentName'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="studentEmail">Email Address <span class="req">*</span></label>
              <input
                type="email"
                id="studentEmail"
                name="studentEmail"
                class="form-control <?= isset($profileErrors['studentEmail']) ? 'is-invalid' : '' ?>"
                value="<?= e($form['studentEmail']) ?>"
                data-label="Email Address"
                required
              >
              <span class="field-error"><?= e($profileErrors['studentEmail'] ?? '') ?></span>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="phoneNumber">Phone Number <span class="req">*</span></label>
                <input
                  type="tel"
                  id="phoneNumber"
                  name="phoneNumber"
                  class="form-control <?= isset($profileErrors['phoneNumber']) ? 'is-invalid' : '' ?>"
                  value="<?= e($form['phoneNumber']) ?>"
                  data-phone
                  data-label="Phone Number"
                  required
                >
                <span class="field-error"><?= e($profileErrors['phoneNumber'] ?? '') ?></span>
              </div>

              <div class="form-group">
                <label class="form-label" for="studentDOB">Date of Birth <span class="req">*</span></label>
                <input
                  type="date"
                  id="studentDOB"
                  name="studentDOB"
                  class="form-control <?= isset($profileErrors['studentDOB']) ? 'is-invalid' : '' ?>"
                  value="<?= e($form['studentDOB']) ?>"
                  max="<?= date('Y-m-d', strtotime('-1 day')) ?>"
                  data-label="Date of Birth"
                  required
                >
                <span class="field-error"><?= e($profileErrors['studentDOB'] ?? '') ?></span>
              </div>
            </div>

            <button type="submit" class="btn btn-primary">Save changes</button>
          </form>
        </div>
      </div>

      <!-- Right: Change Password Card -->
      <div class="card">
        <div class="card-header">
          <h2>Change Password</h2>
          <span class="badge badge-info">BCrypt Protected</span>
        </div>
        <div class="card-body">
          <p class="text-small text-muted mt-1 mb-2">
            Use a strong password of at least 6 characters to keep your SportRent account secure.
          </p>

          <form method="POST" action="profile.php" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">

            <div class="form-group">
              <label class="form-label" for="currentPassword">Current Password <span class="req">*</span></label>
              <input
                type="password"
                id="currentPassword"
                name="currentPassword"
                class="form-control <?= isset($passwordErrors['currentPassword']) ? 'is-invalid' : '' ?>"
                placeholder="Enter current password"
                data-label="Current Password"
                required
              >
              <span class="field-error"><?= e($passwordErrors['currentPassword'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="newPassword">New Password <span class="req">*</span></label>
              <input
                type="password"
                id="newPassword"
                name="newPassword"
                class="form-control <?= isset($passwordErrors['newPassword']) ? 'is-invalid' : '' ?>"
                placeholder="Minimum 6 characters"
                minlength="6"
                data-label="New Password"
                required
              >
              <span class="field-error"><?= e($passwordErrors['newPassword'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="confirmPassword">Confirm New Password <span class="req">*</span></label>
              <input
                type="password"
                id="confirmPassword"
                name="confirmPassword"
                class="form-control <?= isset($passwordErrors['confirmPassword']) ? 'is-invalid' : '' ?>"
                placeholder="Re-enter new password"
                data-match="#newPassword"
                data-label="Confirm New Password"
                required
              >
              <span class="field-error"><?= e($passwordErrors['confirmPassword'] ?? '') ?></span>
            </div>

            <button type="submit" class="btn btn-accent">Change password</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
