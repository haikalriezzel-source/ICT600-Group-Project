<?php
/**
 * SportRent - Student Registration Page (Screen 2)
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_student()) {
    header('Location: student/browse_equipment.php');
    exit;
}

$errors = [];
$old = [
    'studentName'  => '',
    'studentEmail' => '',
    'studentDOB'   => '',
    'phoneNumber'  => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['studentName']  = trim((string) ($_POST['studentName'] ?? ''));
    $old['studentEmail'] = strtolower(trim((string) ($_POST['studentEmail'] ?? '')));
    $old['studentDOB']   = trim((string) ($_POST['studentDOB'] ?? ''));
    $old['phoneNumber']  = trim((string) ($_POST['phoneNumber'] ?? ''));
    $password            = (string) ($_POST['password'] ?? '');
    $confirmPassword     = (string) ($_POST['confirmPassword'] ?? '');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Invalid security token. Please try again.';
    }

    if ($old['studentName'] === '' || mb_strlen($old['studentName']) < 3) {
        $errors['studentName'] = 'Full name must be at least 3 characters.';
    }

    if ($old['studentEmail'] === '' || !filter_var($old['studentEmail'], FILTER_VALIDATE_EMAIL)) {
        $errors['studentEmail'] = 'Please enter a valid email address.';
    }

    if ($old['studentDOB'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['studentDOB'])) {
        $errors['studentDOB'] = 'Please provide a valid date of birth.';
    } elseif ($old['studentDOB'] >= date('Y-m-d')) {
        $errors['studentDOB'] = 'Date of birth must be in the past.';
    }

    if ($old['phoneNumber'] === '' || !preg_match('/^[0-9+\-\s()]{8,20}$/', $old['phoneNumber'])) {
        $errors['phoneNumber'] = 'Please enter a valid phone number (8-20 digits).';
    }

    if (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters long.';
    }

    if ($confirmPassword === '' || $password !== $confirmPassword) {
        $errors['confirmPassword'] = 'Passwords do not match.';
    }

    // Check unique email across student and admin
    if (empty($errors['studentEmail'])) {
        $stmtS = $pdo->prepare('SELECT studentID FROM student WHERE studentEmail = ? LIMIT 1');
        $stmtS->execute([$old['studentEmail']]);
        $stmtA = $pdo->prepare('SELECT adminID FROM admin WHERE adminEmail = ? LIMIT 1');
        $stmtA->execute([$old['studentEmail']]);

        if ($stmtS->fetch() || $stmtA->fetch()) {
            $errors['studentEmail'] = 'This email address is already registered.';
        }
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare(
            'INSERT INTO student (password, studentName, studentDOB, studentEmail, phoneNumber, accountStatus)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $hashed,
            $old['studentName'],
            $old['studentDOB'],
            $old['studentEmail'],
            $old['phoneNumber'],
            'Active',
        ]);

        set_flash('success', 'Registration successful! You can now sign in with your new account.');
        header('Location: index.php#login-card');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Registration — SportRent</title>
  <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/includes/navbar_public.php'; ?>

<main class="page-section">
  <div class="container" style="max-width: 680px;">
    <?php render_flash(); ?>

    <div class="card">
      <div class="card-header">
        <h2>Student Account Registration</h2>
        <span class="badge badge-info">Campus Students</span>
      </div>
      <div class="card-body">
        <p class="text-muted text-small mt-1 mb-2">
          Create your SportRent profile to start renting sports equipment and reserving campus courts.
        </p>

        <?php if (!empty($errors['form'])): ?>
          <div class="alert alert-error"><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>

        <form method="POST" action="register.php" data-validate novalidate>
          <?= csrf_field() ?>

          <div class="form-group">
            <label class="form-label" for="studentName">Full Name <span class="req">*</span></label>
            <input
              type="text"
              id="studentName"
              name="studentName"
              class="form-control <?= isset($errors['studentName']) ? 'is-invalid' : '' ?>"
              value="<?= e($old['studentName']) ?>"
              placeholder="e.g. Nur Aisyah Binti Ahmad"
              minlength="3"
              data-label="Full Name"
              required
            >
            <span class="field-error"><?= e($errors['studentName'] ?? '') ?></span>
          </div>

          <div class="form-group">
            <label class="form-label" for="studentEmail">University Email <span class="req">*</span></label>
            <input
              type="email"
              id="studentEmail"
              name="studentEmail"
              class="form-control <?= isset($errors['studentEmail']) ? 'is-invalid' : '' ?>"
              value="<?= e($old['studentEmail']) ?>"
              placeholder="yourname@student.edu.my"
              data-label="Email"
              required
            >
            <span class="field-error"><?= e($errors['studentEmail'] ?? '') ?></span>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="studentDOB">Date of Birth <span class="req">*</span></label>
              <input
                type="date"
                id="studentDOB"
                name="studentDOB"
                class="form-control <?= isset($errors['studentDOB']) ? 'is-invalid' : '' ?>"
                value="<?= e($old['studentDOB']) ?>"
                max="<?= date('Y-m-d', strtotime('-1 day')) ?>"
                data-label="Date of Birth"
                required
              >
              <span class="field-error"><?= e($errors['studentDOB'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="phoneNumber">Phone Number <span class="req">*</span></label>
              <input
                type="tel"
                id="phoneNumber"
                name="phoneNumber"
                class="form-control <?= isset($errors['phoneNumber']) ? 'is-invalid' : '' ?>"
                value="<?= e($old['phoneNumber']) ?>"
                placeholder="012-3456789"
                data-phone
                data-label="Phone Number"
                required
              >
              <span class="field-error"><?= e($errors['phoneNumber'] ?? '') ?></span>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="password">Password <span class="req">*</span></label>
              <input
                type="password"
                id="password"
                name="password"
                class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                placeholder="Minimum 6 characters"
                minlength="6"
                data-label="Password"
                required
              >
              <span class="field-error"><?= e($errors['password'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="confirmPassword">Confirm Password <span class="req">*</span></label>
              <input
                type="password"
                id="confirmPassword"
                name="confirmPassword"
                class="form-control <?= isset($errors['confirmPassword']) ? 'is-invalid' : '' ?>"
                placeholder="Re-enter password"
                data-match="#password"
                data-label="Confirm Password"
                required
              >
              <span class="field-error"><?= e($errors['confirmPassword'] ?? '') ?></span>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block btn-lg mt-1">Register Student Account</button>
        </form>

        <p class="text-center text-small text-muted mt-2 mb-0">
          Already registered? <a href="index.php#login-card"><strong>Sign in here</strong></a>
        </p>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
