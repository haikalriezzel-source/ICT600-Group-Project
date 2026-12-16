<?php
/**
 * SportRent - Shared Footer Partial (Adapts to App Shell vs Public Shell)
 */
$inAppShell    = !empty($GLOBALS['in_app_shell']);
$inPublicShell = !empty($GLOBALS['in_public_shell']);
?>
<?php if ($inAppShell): ?>
    <footer class="app-shell-footer">
      <div>&copy; <?= date('Y') ?> SportRent University Sports Centre</div>
      <div class="btn-group" style="gap: 1rem;">
        <a href="<?= e(url('about.php')) ?>">About</a>
        <a href="<?= e(url('contact.php')) ?>">Contact</a>
        <a href="<?= e(url('policy.php')) ?>">Website Policy</a>
      </div>
    </footer>
  </div><!-- /.app-content -->
</div><!-- /.app-shell -->
<?php else: ?>
<footer class="site-footer">
  <div class="container footer-inner">
    <div class="footer-brand">
      <div class="brand-logo">
        <span class="footer-logo-badge"><img src="<?= e(url('assets/images/logo-icon.png')) ?>" alt="SportRent Logo"></span>
        <span class="brand-text">Sport<span>Rent</span></span>
      </div>
      <p class="footer-tagline">University Campus Sports Equipment &amp; Court Reservation System.</p>
    </div>

    <div class="footer-links">
      <a href="<?= e(url('about.php')) ?>">About</a>
      <a href="<?= e(url('contact.php')) ?>">Contact</a>
      <a href="<?= e(url('policy.php')) ?>">Website Policy</a>
    </div>

    <div class="footer-copy">
      &copy; <?= date('Y') ?> SportRent University Sports Centre. All rights reserved.
    </div>
  </div>
</footer>
<?php if ($inPublicShell): ?>
</div><!-- /.public-shell -->
<?php endif; ?>
<?php endif; ?>
<script src="<?= e(url('assets/js/validation.js')) ?>"></script>
</body>
</html>
