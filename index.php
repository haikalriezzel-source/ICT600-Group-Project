<?php
/**
 * SportRent - Home & Unified Login Page (Screen 1)
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Invalid security token. Please refresh and try again.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    if (empty($errors)) {
        // 1. Check student table first
        $stmt = $pdo->prepare('SELECT * FROM student WHERE studentEmail = ? LIMIT 1');
        $stmt->execute([$email]);
        $student = $stmt->fetch();

        if ($student) {
            if (!password_verify($password, $student['password'])) {
                $errors['form'] = 'Invalid email or password.';
            } elseif ($student['accountStatus'] !== 'Active') {
                $errors['form'] = 'Your student account is currently Inactive. Please contact the University Sports Centre.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_role']  = 'student';
                $_SESSION['user_id']    = (int) $student['studentID'];
                $_SESSION['user_name']  = $student['studentName'];
                $_SESSION['user_email'] = $student['studentEmail'];
                set_flash('success', 'Welcome back, ' . $student['studentName'] . '!');
                header('Location: student/browse_equipment.php');
                exit;
            }
        } else {
            // 2. Check admin table
            $stmt = $pdo->prepare('SELECT * FROM admin WHERE adminEmail = ? LIMIT 1');
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_role']  = 'admin';
                $_SESSION['user_id']    = (int) $admin['adminID'];
                $_SESSION['user_name']  = $admin['adminName'];
                $_SESSION['user_email'] = $admin['adminEmail'];
                set_flash('success', 'Signed in to Admin Portal as ' . $admin['adminName'] . '.');
                header('Location: admin/dashboard.php');
                exit;
            } else {
                $errors['form'] = 'Invalid email or password.';
            }
        }
    }
}

// Live campus snapshot counts
$equipCount = (int) $pdo->query('SELECT COUNT(*) FROM equipment WHERE quantityAvailable > 0')->fetchColumn();
$courtCount = (int) $pdo->query("SELECT COUNT(*) FROM facility WHERE facilityStatus = 'Open'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SportRent — University Sports Equipment &amp; Court Reservation</title>
  <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/includes/navbar_public.php'; ?>

<main>
  <section class="hero-section">
    <div class="container">
      <?php render_flash(); ?>

      <div class="hero-grid">
        <!-- Left Hero Column -->
        <div>
          <span class="hero-eyebrow">Campus Sports Centre Portal</span>
          <h1 class="hero-title">Rent equipments.<br><span>Book courts.</span></h1>
          <p class="hero-desc">
            Reserve university sports gear and indoor or outdoor courts in seconds. Check live equipment stock, pick hourly time slots, and track admin approvals all in one campus platform.
          </p>

          <div class="hero-cta">
            <a href="<?= is_student() ? 'student/browse_equipment.php' : '#login-card' ?>" class="btn btn-primary btn-lg">
              Browse Equipments (<?= $equipCount ?> Available)
            </a>
            <a href="<?= is_student() ? 'student/browse_courts.php' : '#login-card' ?>" class="btn btn-accent btn-lg">
              Check Courts (<?= $courtCount ?> Open)
            </a>
          </div>

          <div class="hero-media">
            <img src="assets/images/hero-sports.svg" alt="SportRent university sports courts and equipment showcase">
          </div>
        </div>

        <!-- Right Login Card -->
        <div id="login-card" class="login-card">
          <?php if (is_logged_in()): ?>
            <h2>You are signed in</h2>
            <p class="muted">Logged in as <strong><?= e(current_user_name()) ?></strong> (<?= e(ucfirst($_SESSION['user_role'])) ?>).</p>
            <div class="btn-group">
              <?php if (is_student()): ?>
                <a href="student/browse_equipment.php" class="btn btn-primary btn-block">Go to Student Portal</a>
              <?php else: ?>
                <a href="admin/dashboard.php" class="btn btn-primary btn-block">Go to Admin Dashboard</a>
              <?php endif; ?>
              <a href="logout.php" class="btn btn-outline-danger btn-block" data-logout-confirm>Logout</a>
            </div>
          <?php else: ?>
            <div style="text-align:center; margin-bottom:1.1rem;">
              <img src="assets/images/logo.png" alt="SportRent — Court &amp; Equipment Rental" style="width:155px; margin:0 auto;">
            </div>
            <h2>Sign in to SportRent</h2>
            <p class="muted">Use your campus student or administrator credentials.</p>

            <?php if (!empty($errors['form'])): ?>
              <div class="alert alert-error" role="alert">
                <span><?= e($errors['form']) ?></span>
                <button type="button" class="alert-close" aria-label="Close">&times;</button>
              </div>
            <?php endif; ?>

            <form method="POST" action="index.php" data-validate novalidate>
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="login">

              <div class="form-group">
                <label class="form-label" for="loginEmail">Email Address <span class="req">*</span></label>
                <input
                  type="email"
                  id="loginEmail"
                  name="email"
                  class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                  value="<?= e($email) ?>"
                  placeholder="name@student.edu.my"
                  data-label="Email Address"
                  required
                >
                <span class="field-error"><?= e($errors['email'] ?? '') ?></span>
              </div>

              <div class="form-group">
                <label class="form-label" for="loginPassword">Password <span class="req">*</span></label>
                <input
                  type="password"
                  id="loginPassword"
                  name="password"
                  class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                  placeholder="Enter your password"
                  data-label="Password"
                  required
                >
                <span class="field-error"><?= e($errors['password'] ?? '') ?></span>
              </div>

              <button type="submit" class="btn btn-primary btn-block btn-lg">Login</button>
            </form>

            <p class="text-center text-small text-muted mt-2 mb-0">
              New student on campus? <a href="register.php"><strong>Create an account</strong></a>
            </p>

            <div class="demo-credentials">
              <strong>Demo Accounts:</strong><br>
              Student: <code>aisyah@student.edu.my</code> / <code>student123</code><br>
              Admin: <code>admin@sportrent.edu.my</code> / <code>admin123</code>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Highlight Features -->
      <div class="features-grid">
        <div class="feature-box">
          <div class="feature-icon">01</div>
          <h3>Real-Time Gear Inventory</h3>
          <p>See live stock levels and borrow campus sports gear completely free of charge.</p>
        </div>
        <div class="feature-box">
          <div class="feature-icon">02</div>
          <h3>Clash-Free Court Slots</h3>
          <p>Browse hourly court availability from 8 am to 10 pm with automatic booking conflict prevention.</p>
        </div>
        <div class="feature-box">
          <div class="feature-icon">03</div>
          <h3>Transparent Approvals</h3>
          <p>Track pending, approved, picked-up, and returned statuses with instant admin remarks.</p>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
