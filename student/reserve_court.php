<?php
/**
 * SportRent - Student Reserve Court Form (Screen 10)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$student = require_student($pdo);

$today      = date('Y-m-d');
$facilityID = (int) ($_GET['facility_id'] ?? $_POST['facilityID'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM facility WHERE facilityID = ? LIMIT 1');
$stmt->execute([$facilityID]);
$court = $stmt->fetch();

if (!$court) {
    set_flash('error', 'Selected court could not be found.');
    header('Location: browse_courts.php');
    exit;
}

if ($court['facilityStatus'] !== 'Open') {
    set_flash('warning', $court['facilityName'] . ' is currently under maintenance.');
    header('Location: browse_courts.php');
    exit;
}

$bookingDate = trim((string) ($_POST['bookingDate'] ?? $_GET['date'] ?? $today));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate) || $bookingDate < $today) {
    $bookingDate = $today;
}

$hourlySlots = get_hourly_slots();
[$openTime, $closeTime] = parse_operation_hours($court['operationHours']);
$openSec  = strtotime($openTime . ':00');
$closeSec = strtotime($closeTime . ':00');

// Fetch confirmed booked slots for this court & date
$bStmt = $pdo->prepare(
    "SELECT startTime, endTime FROM facilitybooking
     WHERE facilityID = ? AND bookingDate = ? AND bookingStatus IN ('Approved', 'Checked In')"
);
$bStmt->execute([$facilityID, $bookingDate]);
$existingBookings = $bStmt->fetchAll();

$bookedStarts = [];
foreach ($hourlySlots as $slot) {
    foreach ($existingBookings as $b) {
        if ($slot['start'] < $b['endTime'] && $slot['end'] > $b['startTime']) {
            $bookedStarts[$slot['start']] = true;
        }
    }
}

$selectedStart = trim((string) ($_POST['startTime'] ?? $_GET['start'] ?? ''));
$selectedEnd   = trim((string) ($_POST['endTime'] ?? $_GET['end'] ?? ''));

// Auto-pick first available slot if none chosen
$validSlotStarts = [];
foreach ($hourlySlots as $slot) {
    $sSec = strtotime($slot['start']);
    $eSec = strtotime($slot['end']);
    $ok = ($sSec >= $openSec && $eSec <= $closeSec)
        && !isset($bookedStarts[$slot['start']])
        && !($bookingDate === $today && $sSec <= time());
    if ($ok) {
        $validSlotStarts[$slot['start']] = $slot;
    }
}

if ($selectedStart === '' || !isset($validSlotStarts[$selectedStart])) {
    if (!empty($validSlotStarts)) {
        $first = reset($validSlotStarts);
        $selectedStart = $first['start'];
        $selectedEnd   = $first['end'];
    } else {
        $selectedStart = '';
        $selectedEnd   = '';
    }
} else {
    $selectedEnd = $validSlotStarts[$selectedStart]['end'];
}

$errors = [];
$old = [
    'numberOfParticipants' => (string) ($_POST['numberOfParticipants'] ?? '2'),
    'purpose'              => trim((string) ($_POST['purpose'] ?? '')),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm') {
    $participants = filter_var($old['numberOfParticipants'], FILTER_VALIDATE_INT);
    $capacity     = (int) $court['capacity'];

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Invalid security token. Please try again.';
    }
    if ($bookingDate < $today) {
        $errors['bookingDate'] = 'Booking date cannot be in the past.';
    }
    if ($selectedStart === '' || !isset($validSlotStarts[$selectedStart])) {
        $errors['slot'] = 'Please select an available hourly time slot.';
    }
    if ($participants === false || $participants < 1 || $participants > $capacity) {
        $errors['numberOfParticipants'] = "Number of players must be between 1 and {$capacity}.";
    }
    if ($old['purpose'] === '' || mb_strlen($old['purpose']) < 3) {
        $errors['purpose'] = 'Please enter a brief purpose or session note (at least 3 characters).';
    }

    if (empty($errors)) {
        // Double-check live conflict in DB
        $cStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM facilitybooking
             WHERE facilityID = ? AND bookingDate = ? AND bookingStatus IN ('Approved', 'Checked In')
               AND startTime < ? AND endTime > ?"
        );
        $cStmt->execute([$facilityID, $bookingDate, $selectedEnd, $selectedStart]);
        if ((int) $cStmt->fetchColumn() > 0) {
            $errors['slot'] = 'Sorry, that time slot was just booked. Please select another slot.';
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO facilitybooking
                 (studentID, facilityID, bookingDate, startTime, endTime, purpose, numberOfParticipants, bookingStatus)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                (int) $student['studentID'],
                $facilityID,
                $bookingDate,
                $selectedStart,
                $selectedEnd,
                $old['purpose'],
                $participants,
                'Pending',
            ]);

            $newBookingId = (int) $pdo->lastInsertId();
            header('Location: reservation_detail.php?id=' . $newBookingId . '&created=1');
            exit;
        }
    }
}

$selectedSlotLabel = ($selectedStart && $selectedEnd)
    ? format_hour_slot_label($selectedStart, $selectedEnd)
    : 'No available slot';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reserve <?= e($court['facilityName']) ?> — SportRent</title>
  <link rel="icon" type="image/png" href="../assets/images/favicon.png">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../includes/navbar_student.php'; ?>

<main class="page-section">
  <div class="container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Reserve Court</h1>
        <p class="page-subtitle">Pick your date and hourly time slot on the left, then confirm your booking details.</p>
      </div>
      <a href="browse_courts.php?date=<?= e($bookingDate) ?>&court_id=<?= $facilityID ?>" class="btn btn-outline">&larr; Back to Courts</a>
    </div>

    <div class="split-layout">
      <!-- Left: Court Details, Date Selector & Interactive Time-Slot Picker -->
      <div class="card">
        <div class="item-card-media" style="aspect-ratio: 16/9;">
          <img src="<?= e(resolve_image($court['facilityImage'])) ?>" alt="<?= e($court['facilityName']) ?>">
          <span class="category-tag"><?= e($court['category']) ?></span>
          <span class="media-badge"><?= render_status_badge($court['facilityStatus']) ?></span>
        </div>
        <div class="card-body">
          <h2 style="margin:0 0 0.4rem;"><?= e($court['facilityName']) ?></h2>
          <p class="text-small text-muted mt-1 mb-2">
            <?= e($court['location']) ?> &bull; Max Capacity: <strong><?= (int) $court['capacity'] ?> players</strong> &bull;
            <span class="badge badge-success">Free for Students</span>
          </p>

          <!-- Date Switcher -->
          <form method="GET" action="reserve_court.php" class="filter-bar" style="padding:0.75rem; margin-bottom:1.1rem;">
            <input type="hidden" name="facility_id" value="<?= $facilityID ?>">
            <div class="filter-field">
              <label for="changeDate">Booking Date</label>
              <input
                type="date"
                id="changeDate"
                name="date"
                class="form-control"
                value="<?= e($bookingDate) ?>"
                min="<?= $today ?>"
                onchange="this.form.submit()"
              >
            </div>
            <button type="submit" class="btn btn-outline btn-sm">Check Date</button>
          </form>

          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
            <strong style="font-size:0.92rem;">Select 1-Hour Time Slot:</strong>
            <div class="slot-legend" style="font-size:0.76rem;">
              <span class="legend-item"><span class="legend-dot available"></span> Available</span>
              <span class="legend-item"><span class="legend-dot selected"></span> Selected</span>
              <span class="legend-item"><span class="legend-dot booked"></span> Booked</span>
            </div>
          </div>

          <?php if (!empty($errors['slot'])): ?>
            <div class="alert alert-error mt-2 mb-0"><span><?= e($errors['slot']) ?></span></div>
          <?php endif; ?>

          <div class="slot-grid" data-slot-picker>
            <?php foreach ($hourlySlots as $slot): ?>
              <?php
                $sSec = strtotime($slot['start']);
                $eSec = strtotime($slot['end']);
                $withinHours = ($sSec >= $openSec && $eSec <= $closeSec);
                $isPastToday = ($bookingDate === $today && $sSec <= time());
                $isBooked    = isset($bookedStarts[$slot['start']]);
                $isSelected  = ($selectedStart === $slot['start']);
              ?>
              <?php if ($isBooked): ?>
                <button type="button" class="slot-btn slot-booked" disabled>
                  <span><?= e($slot['label']) ?></span>
                  <small>Booked</small>
                </button>
              <?php elseif (!$withinHours || $isPastToday): ?>
                <button type="button" class="slot-btn slot-closed" disabled>
                  <span><?= e($slot['label']) ?></span>
                  <small><?= $isPastToday ? 'Passed' : 'Closed' ?></small>
                </button>
              <?php else: ?>
                <button
                  type="button"
                  class="slot-btn <?= $isSelected ? 'slot-selected' : 'slot-available' ?>"
                  data-start="<?= e($slot['start']) ?>"
                  data-end="<?= e($slot['end']) ?>"
                  data-label="<?= e($slot['label']) ?>"
                >
                  <span><?= e($slot['label']) ?></span>
                  <small><?= $isSelected ? 'Selected' : 'Available' ?></small>
                </button>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Right: Confirm Reservation Form -->
      <div class="card">
        <div class="card-header">
          <h2>Confirm Reservation</h2>
          <span class="badge badge-success">Free</span>
        </div>
        <div class="card-body">
          <?php if (!empty($errors['form'])): ?>
            <div class="alert alert-error"><span><?= e($errors['form']) ?></span></div>
          <?php endif; ?>

          <?php if (empty($validSlotStarts)): ?>
            <div class="alert alert-warning">
              <span>All slots for <strong><?= format_date_display($bookingDate) ?></strong> are booked or have already passed. Please choose another date.</span>
            </div>
          <?php endif; ?>

          <form method="POST" action="reserve_court.php" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="confirm">
            <input type="hidden" name="facilityID" value="<?= $facilityID ?>">
            <input type="hidden" name="bookingDate" value="<?= e($bookingDate) ?>">
            <input type="hidden" id="selectedStartTime" name="startTime" value="<?= e($selectedStart) ?>">
            <input type="hidden" id="selectedEndTime" name="endTime" value="<?= e($selectedEnd) ?>">

            <div class="detail-list mb-2" style="background:var(--surface-alt); padding:1rem; border-radius:var(--radius-md); border:1px solid var(--border);">
              <div class="detail-row">
                <span class="detail-label">Court</span>
                <span class="detail-value"><?= e($court['facilityName']) ?></span>
              </div>
              <div class="detail-row">
                <span class="detail-label">Date</span>
                <span class="detail-value"><?= format_date_display($bookingDate) ?></span>
              </div>
              <div class="detail-row">
                <span class="detail-label">Selected Time Slot</span>
                <span class="detail-value" id="selectedSlotLabel" style="color:var(--primary);"><?= e($selectedSlotLabel) ?></span>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="studentName">Student Name</label>
              <input
                type="text"
                id="studentName"
                class="form-control"
                value="<?= e($student['studentName']) ?>"
                readonly
              >
            </div>

            <div class="form-group">
              <label class="form-label" for="numberOfParticipants">
                Number of Players <span class="req">*</span>
                <span class="text-muted text-small">(Max: <?= (int) $court['capacity'] ?>)</span>
              </label>
              <input
                type="number"
                id="numberOfParticipants"
                name="numberOfParticipants"
                class="form-control <?= isset($errors['numberOfParticipants']) ? 'is-invalid' : '' ?>"
                value="<?= e($old['numberOfParticipants']) ?>"
                min="1"
                max="<?= (int) $court['capacity'] ?>"
                data-label="Number of Players"
                required
              >
              <span class="field-error"><?= e($errors['numberOfParticipants'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="purpose">Purpose / Notes <span class="req">*</span></label>
              <textarea
                id="purpose"
                name="purpose"
                rows="3"
                class="form-control <?= isset($errors['purpose']) ? 'is-invalid' : '' ?>"
                placeholder="e.g. Badminton doubles training, faculty friendly match..."
                minlength="3"
                data-label="Purpose / Notes"
                required
              ><?= e($old['purpose']) ?></textarea>
              <span class="field-error"><?= e($errors['purpose'] ?? '') ?></span>
            </div>

            <div class="estimate-box">
              <div>
                <div class="label">Booking Summary</div>
                <div class="text-small text-muted">1-hour campus court reservation</div>
              </div>
              <div class="amount" style="color:var(--success);">Free</div>
            </div>

            <div class="btn-group">
              <button
                type="submit"
                class="btn btn-primary btn-lg"
                style="flex:1;"
                <?= empty($validSlotStarts) ? 'disabled' : '' ?>
              >Confirm</button>
              <a href="browse_courts.php?date=<?= e($bookingDate) ?>&court_id=<?= $facilityID ?>" class="btn btn-outline btn-lg">Back</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
