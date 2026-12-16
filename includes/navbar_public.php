<?php
/**
 * SportRent - Public Navigation Bar (Soft Mauve & Warm Cream Shell)
 */
$GLOBALS['in_app_shell']    = false;
$GLOBALS['in_public_shell'] = true;
?>
<script>document.body.classList.add('is-public-page');</script>
<div class="public-shell">
<header class="site-header">
  <div class="container nav-inner">
    <a href="<?= e(url('index.php')) ?>" class="brand-logo">
      <img src="<?= e(url('assets/images/logo-icon.png')) ?>" alt="SportRent Logo" class="brand-logo-img">
      <span class="brand-text">Sport<span>Rent</span></span>
    </a>

    <button type="button" class="nav-toggle" aria-label="Toggle navigation" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>

    <nav class="nav-links" aria-label="Public navigation">
      <a href="<?= e(url('index.php')) ?>" class="nav-link <?= nav_active('index.php') ?>">Home</a>
      <a href="<?= e(url('about.php')) ?>" class="nav-link <?= nav_active('about.php') ?>">About</a>
      <a href="<?= e(url('contact.php')) ?>" class="nav-link <?= nav_active('contact.php') ?>">Contact</a>
      <a href="<?= e(url('policy.php')) ?>" class="nav-link <?= nav_active('policy.php') ?>">Policy</a>

      <?php if (is_student()): ?>
        <a href="<?= e(url('student/browse_equipment.php')) ?>" class="btn btn-primary btn-sm">Student Portal</a>
      <?php elseif (is_admin()): ?>
        <a href="<?= e(url('admin/dashboard.php')) ?>" class="btn btn-primary btn-sm">Admin Dashboard</a>
      <?php else: ?>
        <a href="<?= e(url('index.php#login-card')) ?>" class="nav-link">Login</a>
        <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm <?= nav_active('register.php') ?>">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
