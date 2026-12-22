<?php
/**
 * SportRent - Admin Profile & Password Management
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$admin   = require_admin($pdo);
$adminID = (int) $admin['adminID'];

$profileErrors  = [];
$passwordErrors = [];

$form = [
    'adminName'       => $admin['adminName'],
    'adminEmail'      => $admin['adminEmail'],
    'adminPhone'      => $admin['adminPhone'],
    'adminRole'       => $admin['adminRole'],
    'adminDepartment' => $admin['adminDepartment'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Invalid security token. Please try again.');
        header('Location: profile.php');
        exit;
    }

    if ($action === 'update_profile') {
        $form['adminName']       = trim((string) ($_POST['adminName'] ?? ''));
        $form['adminEmail']      = strtolower(trim((string) ($_POST['adminEmail'] ?? '')));
        $form['adminPhone']      = trim((string) ($_POST['adminPhone'] ?? ''));
        $form['adminRole']       = trim((string) ($_POST['adminRole'] ?? ''));
        $form['adminDepartment'] = trim((string) ($_POST['adminDepartment'] ?? ''));

        if ($form['adminName'] === '' || mb_strlen($form['adminName']) < 3) {
            $profileErrors['adminName'] = 'Full name must be at least 3 characters.';
        }
        if ($form['adminEmail'] === '' || !filter_var($form['adminEmail'], FILTER_VALIDATE_EMAIL)) {
            $profileErrors['adminEmail'] = 'Please enter a valid email address.';
        }
        if ($form['adminPhone'] === '' || !preg_match('/^[0-9+\-\s()]{8,20}$/', $form['adminPhone'])) {
            $profileErrors['adminPhone'] = 'Please enter a valid phone number (8-20 digits).';
        }
        if ($form['adminRole'] === '') {
            $profileErrors['adminRole'] = 'Role is required.';
        }
        if ($form['adminDepartment'] === '') {
            $profileErrors['adminDepartment'] = 'Department is required.';
        }

        if (empty($profileErrors['adminEmail'])) {
            $chkA = $pdo->prepare('SELECT adminID FROM admin WHERE adminEmail = ? AND adminID <> ? LIMIT 1');
            $chkA->execute([$form['adminEmail'], $adminID]);
            $chkS = $pdo->prepare('SELECT studentID FROM student WHERE studentEmail = ? LIMIT 1');
            $chkS->execute([$form['adminEmail']]);
            if ($chkA->fetch() || $chkS->fetch()) {
                $profileErrors['adminEmail'] = 'That email address is already in use.';
            }
        }

        if (empty($profileErrors)) {
            $upd = $pdo->prepare(
                'UPDATE admin SET adminName = ?, adminEmail = ?, adminPhone = ?, adminRole = ?, adminDepartment = ?
                 WHERE adminID = ?'
            );
            $upd->execute([
                $form['adminName'],
                $form['adminEmail'],
                $form['adminPhone'],
                $form['adminRole'],
                $form['adminDepartment'],
                $adminID,
            ]);
            $_SESSION['user_name']  = $form['adminName'];
            $_SESSION['user_email'] = $form['adminEmail'];
            set_flash('success', 'Your administrator profile has been updated.');
            header('Location: profile.php');
            exit;
        }
    } elseif ($action === 'change_password') {
        $currentPass = (string) ($_POST['currentPassword'] ?? '');
        $newPass     = (string) ($_POST['newPassword'] ?? '');
        $confirmPass = (string) ($_POST['confirmPassword'] ?? '');

        if ($currentPass === '' || !password_verify($currentPass, $admin['password'])) {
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
            $upd  = $pdo->prepare('UPDATE admin SET password = ? WHERE adminID = ?');
            $upd->execute([$hash, $adminID]);
            set_flash('success', 'Your password has been changed successfully.');
            header('Location: profile.php');
            exit;
        }
    }
}

$parts    = preg_split('/\s+/', trim($admin['adminName']));
$initials = strtoupper(substr($parts[0] ?? 'A', 0, 1) . substr($parts[1] ?? '', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Profile — SportRent</title>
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
        <h2 class="page-title">Administrator Profile</h2>
        <p class="page-subtitle">Manage your Sports Centre staff information and account password.</p>
      </div>
      <a href="dashboard.php" class="btn btn-outline">&larr; Dashboard</a>
    </div>

    <div class="two-col-equal">
      <!-- Left: Edit Profile Card -->
      <div class="card">
        <div class="card-header">
          <h2>Staff Information</h2>
          <span class="badge badge-info">Admin</span>
        </div>
        <div class="card-body">
          <div class="profile-header">
            <div class="avatar-circle" aria-hidden="true"><?= e($initials) ?></div>
            <div>
              <h3 style="margin:0; font-size:1.15rem;"><?= e($admin['adminName']) ?></h3>
              <p class="text-small text-muted" style="margin:0.15rem 0 0;">
                Admin ID: <strong>#ADM-<?= str_pad((string) $adminID, 4, '0', STR_PAD_LEFT) ?></strong>
              </p>
            </div>
          </div>

          <form method="POST" action="profile.php" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="form-group">
              <label class="form-label" for="adminName">Full Name <span class="req">*</span></label>
              <input
                type="text"
                id="adminName"
                name="adminName"
                class="form-control <?= isset($profileErrors['adminName']) ? 'is-invalid' : '' ?>"
                value="<?= e($form['adminName']) ?>"
                minlength="3"
                data-label="Full Name"
                required
              >
              <span class="field-error"><?= e($profileErrors['adminName'] ?? '') ?></span>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="adminEmail">Email Address <span class="req">*</span></label>
                <input
                  type="email"
                  id="adminEmail"
                  name="adminEmail"
                  class="form-control <?= isset($profileErrors['adminEmail']) ? 'is-invalid' : '' ?>"
                  value="<?= e($form['adminEmail']) ?>"
                  data-label="Email Address"
                  required
                >
                <span class="field-error"><?= e($profileErrors['adminEmail'] ?? '') ?></span>
              </div>

              <div class="form-group">
                <label class="form-label" for="adminPhone">Phone Number <span class="req">*</span></label>
                <input
                  type="tel"
                  id="adminPhone"
                  name="adminPhone"
                  class="form-control <?= isset($profileErrors['adminPhone']) ? 'is-invalid' : '' ?>"
                  value="<?= e($form['adminPhone']) ?>"
                  data-phone
                  data-label="Phone Number"
                  required
                >
                <span class="field-error"><?= e($profileErrors['adminPhone'] ?? '') ?></span>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="adminRole">Role <span class="req">*</span></label>
                <input
                  type="text"
                  id="adminRole"
                  name="adminRole"
                  class="form-control <?= isset($profileErrors['adminRole']) ? 'is-invalid' : '' ?>"
                  value="<?= e($form['adminRole']) ?>"
                  data-label="Role"
                  required
                >
                <span class="field-error"><?= e($profileErrors['adminRole'] ?? '') ?></span>
              </div>

              <div class="form-group">
                <label class="form-label" for="adminDepartment">Department <span class="req">*</span></label>
                <input
                  type="text"
                  id="adminDepartment"
                  name="adminDepartment"
                  class="form-control <?= isset($profileErrors['adminDepartment']) ? 'is-invalid' : '' ?>"
                  value="<?= e($form['adminDepartment']) ?>"
                  data-label="Department"
                  required
                >
                <span class="field-error"><?= e($profileErrors['adminDepartment'] ?? '') ?></span>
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
            Use a strong password of at least 6 characters to keep your administrator account secure.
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
