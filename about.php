<?php
/**
 * SportRent - About Page (Screen 3)
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>About SportRent — University Sports Centre</title>
  <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/includes/navbar_public.php'; ?>

<main class="page-section">
  <div class="container">
    <div class="page-header">
      <div>
        <h1 class="page-title">About SportRent</h1>
        <p class="page-subtitle">Making campus athletics accessible, transparent, and hassle-free for every student.</p>
      </div>
      <a href="register.php" class="btn btn-primary">Get Started</a>
    </div>

    <!-- Facility Banner -->
    <div class="card mb-2">
      <img src="assets/images/facility-banner.svg" alt="University Sports and Recreation Centre Banner" style="width:100%;">
    </div>

    <div class="two-col-equal mt-3">
      <div class="card">
        <div class="card-header"><h2>Our Purpose</h2></div>
        <div class="card-body">
          <p class="mt-1">
            <strong>SportRent</strong> is the official digital equipment loan and court reservation platform of the University Sports &amp; Recreation Centre. Instead of paper logbooks and manual counter queues, students can check live inventory, reserve courts by hourly slots, and track approval decisions online.
          </p>
          <p class="mb-0 text-muted">
            Our mission is to promote active campus lifestyles while keeping shared sports equipment well-maintained and courts fairly allocated across faculties, clubs, and casual student groups.
          </p>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h2>Sports Centre Opening Hours</h2></div>
        <div class="card-body">
          <div class="detail-list">
            <div class="detail-row">
              <span class="detail-label">Monday – Friday</span>
              <span class="detail-value">8:00 AM – 10:00 PM</span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Saturday – Sunday</span>
              <span class="detail-value">8:00 AM – 10:00 PM</span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Equipment Counter</span>
              <span class="detail-value">8:30 AM – 9:30 PM</span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Public Holidays</span>
              <span class="detail-value">Closed (Unless Scheduled)</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Step-by-Step Process -->
    <div class="two-col-equal mt-3">
      <div class="card">
        <div class="card-header"><h2>How Equipment Rental Works</h2></div>
        <div class="card-body">
          <ol class="policy-list">
            <li><strong>Browse Live Stock:</strong> Log in and view available campus sports gear along with remaining stock — completely free for students.</li>
            <li><strong>Submit Rental Request:</strong> Select quantity, pickup date, and return date, then submit your booking online.</li>
            <li><strong>Admin Approval:</strong> Sports officers review your request and reserve the inventory.</li>
            <li><strong>Pickup &amp; Return:</strong> Present your Student ID at Counter B to collect gear and return it on time in good condition.</li>
          </ol>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h2>How Court Booking Works</h2></div>
        <div class="card-body">
          <ol class="policy-list">
            <li><strong>Filter Courts:</strong> Search by court type (Badminton, Basketball, Futsal) and select your preferred date.</li>
            <li><strong>Pick an Hourly Slot:</strong> Choose any green available slot from 8:00 am to 10:00 pm.</li>
            <li><strong>Confirm Players &amp; Purpose:</strong> Enter player count (within court capacity) and session notes.</li>
            <li><strong>Check In &amp; Play:</strong> Once approved, check in with your reference code (e.g. <code>#C101</code>) at the court counter.</li>
          </ol>
        </div>
      </div>
    </div>

    <!-- General Rental Rules -->
    <div class="card mt-3">
      <div class="card-header"><h2>General Campus Rental Rules</h2></div>
      <div class="card-body">
        <ul class="policy-list">
          <li>A valid active University Student ID must be presented during equipment pickup and court check-in.</li>
          <li>Non-marking indoor sports shoes are mandatory for all indoor badminton and hardwood basketball courts.</li>
          <li>Equipment must be inspected together with the counter officer upon pickup and return.</li>
          <li>Pending requests can be cancelled by the student prior to the scheduled pickup date or slot start time.</li>
        </ul>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
