<?php
/**
 * SportRent - Website Policy Page (Screen 5)
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Website Policy — SportRent</title>
  <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/includes/navbar_public.php'; ?>

<main class="page-section">
  <div class="container" style="max-width: 920px;">
    <div class="page-header">
      <div>
        <h1 class="page-title">Website Policy &amp; Terms of Use</h1>
        <p class="page-subtitle">Please review our privacy practices, equipment rental rules, and court reservation policies.</p>
      </div>
    </div>

    <div class="card policy-section">
      <div class="card-body">
        <h2>1. Privacy Policy (Student Data Usage)</h2>
        <p class="text-muted">
          SportRent collects only the information required to verify campus membership and manage equipment loans and court bookings:
        </p>
        <ul class="policy-list">
          <li><strong>Collected Data:</strong> Full name, university email, date of birth, contact phone number, and reservation history.</li>
          <li><strong>Purpose:</strong> Used exclusively for verifying eligibility, approving requests, sending booking remarks, and maintaining facility safety records.</li>
          <li><strong>Security:</strong> Account passwords are encrypted using strong one-way BCrypt hashing and are never stored in plain text.</li>
          <li><strong>Access Control:</strong> Only authorized University Sports Centre administrators can view student booking records. Data is never shared with external third parties.</li>
        </ul>
      </div>
    </div>

    <div class="card policy-section">
      <div class="card-body">
        <h2>2. Equipment Loan Terms</h2>
        <ul class="policy-list">
          <li><strong>Free Campus Service:</strong> All sports equipment loans and campus court reservations are provided free of charge to active university students.</li>
          <li><strong>Student ID Verification:</strong> Students must present a valid University Student ID card at Counter B upon equipment pickup and return.</li>
          <li><strong>On-Time Return Policy:</strong> Equipment must be returned on or before the approved return date. Repeated overdue returns may result in temporary suspension of borrowing privileges.</li>
          <li><strong>Care &amp; Responsibility:</strong> Borrowers are responsible for returning equipment in clean, working condition and reporting any accidental wear or damage to the Sports Centre officer immediately.</li>
          <li><strong>Cancellation:</strong> Pending loan requests may be cancelled online prior to the scheduled pickup date.</li>
        </ul>
      </div>
    </div>

    <div class="card policy-section">
      <div class="card-body">
        <h2>3. Court Booking Terms</h2>
        <ul class="policy-list">
          <li><strong>Hourly Reservations:</strong> Courts are booked in 1-hour blocks between 8:00 AM and 10:00 PM subject to court status and admin approval.</li>
          <li><strong>Capacity Compliance:</strong> The number of participants must not exceed the stated maximum capacity for the booked facility.</li>
          <li><strong>Cancellation Policy:</strong> Pending bookings may be cancelled online at any time before the scheduled start time. For approved bookings, please notify the Sports Centre counter at least 2 hours before play.</li>
          <li><strong>No-Show Rule:</strong> Bookings not checked in within <strong>15 minutes</strong> of the slot start time may be released to walk-in students. Repeated no-shows (3 times in a semester) may result in temporary account deactivation.</li>
          <li><strong>Facility Etiquette:</strong> Appropriate sports attire and non-marking footwear are mandatory. Food and sugary drinks are prohibited on playing surfaces.</li>
        </ul>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
