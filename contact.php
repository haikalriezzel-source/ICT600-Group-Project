<?php
/**
 * SportRent - Contact Page (Screen 4)
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$errors  = [];
$success = '';
$old = [
    'name'    => current_user_name(),
    'email'   => current_user_email(),
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name']    = trim((string) ($_POST['name'] ?? ''));
    $old['email']   = trim((string) ($_POST['email'] ?? ''));
    $old['message'] = trim((string) ($_POST['message'] ?? ''));

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Invalid security token. Please try again.';
    }
    if ($old['name'] === '' || mb_strlen($old['name']) < 2) {
        $errors['name'] = 'Please enter your name.';
    }
    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($old['message'] === '' || mb_strlen($old['message']) < 10) {
        $errors['message'] = 'Please enter a message of at least 10 characters.';
    }

    if (empty($errors)) {
        $success = 'Thank you, ' . $old['name'] . '! Your message has been received by the University Sports Centre. We will respond within 1 working day.';
        $old['message'] = '';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contact Us — SportRent</title>
  <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/includes/navbar_public.php'; ?>

<main class="page-section">
  <div class="container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Contact Sports Centre</h1>
        <p class="page-subtitle">Have a question about equipment availability, tournament bookings, or your account? Reach out below.</p>
      </div>
    </div>

    <div class="split-layout">
      <!-- Left: Contact Form -->
      <div class="card">
        <div class="card-header"><h2>Send Us a Message</h2></div>
        <div class="card-body">
          <?php if ($success !== ''): ?>
            <div class="alert alert-success" role="alert">
              <span><?= e($success) ?></span>
              <button type="button" class="alert-close" aria-label="Close">&times;</button>
            </div>
          <?php endif; ?>

          <?php if (!empty($errors['form'])): ?>
            <div class="alert alert-error"><span><?= e($errors['form']) ?></span></div>
          <?php endif; ?>

          <form method="POST" action="contact.php" data-validate novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
              <label class="form-label" for="contactName">Your Name <span class="req">*</span></label>
              <input
                type="text"
                id="contactName"
                name="name"
                class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                value="<?= e($old['name']) ?>"
                placeholder="Full Name"
                minlength="2"
                data-label="Name"
                required
              >
              <span class="field-error"><?= e($errors['name'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="contactEmail">Email Address <span class="req">*</span></label>
              <input
                type="email"
                id="contactEmail"
                name="email"
                class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                value="<?= e($old['email']) ?>"
                placeholder="you@student.edu.my"
                data-label="Email Address"
                required
              >
              <span class="field-error"><?= e($errors['email'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="contactMessage">Message <span class="req">*</span></label>
              <textarea
                id="contactMessage"
                name="message"
                rows="5"
                class="form-control <?= isset($errors['message']) ? 'is-invalid' : '' ?>"
                placeholder="Tell us how our Sports Centre team can assist you..."
                minlength="10"
                data-label="Message"
                required
              ><?= e($old['message']) ?></textarea>
              <span class="field-error"><?= e($errors['message'] ?? '') ?></span>
            </div>

            <button type="submit" class="btn btn-primary btn-lg">Send Message</button>
          </form>
        </div>
      </div>

      <!-- Right: Sports Centre Info + Map Card -->
      <div class="detail-list" style="gap: 1.25rem;">
        <div class="card">
          <div class="card-header"><h2>Sports Centre Office</h2></div>
          <div class="card-body">
            <div class="detail-list">
              <div class="detail-row">
                <span class="detail-label">Address</span>
                <span class="detail-value">Complex Sukan Universiti, Jalan Ilmu 1, 40450 Shah Alam, Selangor</span>
              </div>
              <div class="detail-row">
                <span class="detail-label">Phone</span>
                <span class="detail-value">+603-5544 8200</span>
              </div>
              <div class="detail-row">
                <span class="detail-label">Email</span>
                <span class="detail-value">sports.centre@sportrent.edu.my</span>
              </div>
              <div class="detail-row">
                <span class="detail-label">Counter Hours</span>
                <span class="detail-value">Daily, 8:00 AM – 10:00 PM</span>
              </div>
            </div>
          </div>
        </div>

        <div class="map-card">
          <span class="map-pin">Campus Zone B • Main Sports Complex</span>
          <h3 style="margin:0 0 0.35rem; font-size:1.15rem;">Find Us on Campus</h3>
          <p style="margin:0; opacity:0.88; font-size:0.9rem;">
            Located beside the Student Union Pavilion and opposite Residential College C. Free shuttle stops directly at Sports Gate 2.
          </p>
          <div class="map-grid-lines">
            <strong>Hall 1 (Level 1):</strong> Indoor Badminton Courts A–D &amp; Equipment Counter B<br>
            <strong>Main Arena:</strong> Hardwood Basketball &amp; Volleyball Court<br>
            <strong>Outdoor Zone B:</strong> Covered Futsal Pitch 1 &amp; Tennis Courts
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
