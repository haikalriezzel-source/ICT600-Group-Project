<?php
/**
 * SportRent - Student Browse Courts & Live Hourly Time Slots (Screen 9)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$student = require_student($pdo);

$today        = date('Y-m-d');
$courtType    = trim((string) ($_GET['type'] ?? ''));
$selectedDate = trim((string) ($_GET['date'] ?? $today));
$selectedTime = trim((string) ($_GET['time'] ?? ''));
$selectedCourtId = (int) ($_GET['court_id'] ?? 0);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate) || $selectedDate < $today) {
    $selectedDate = $today;
}

// Fetch distinct court categories
$categories = $pdo->query('SELECT DISTINCT category FROM facility ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

// Fetch filtered courts
$sql    = 'SELECT * FROM facility WHERE 1=1';
$params = [];
if ($courtType !== '') {
    $sql .= ' AND category = ?';
    $params[] = $courtType;
}
$sql .= " ORDER BY facilityStatus = 'Open' DESC, facilityName ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courts = $stmt->fetchAll();

// Determine which court's hourly availability panel is displayed
$activeCourt = null;
foreach ($courts as $c) {
    if ($selectedCourtId > 0 && (int) $c['facilityID'] === $selectedCourtId) {
        $activeCourt = $c;
        break;
    }
}
if (!$activeCourt && !empty($courts)) {
    foreach ($courts as $c) {
        if ($c['facilityStatus'] === 'Open') {
            $activeCourt = $c;
            break;
        }
    }
    if (!$activeCourt) {
        $activeCourt = $courts[0];
    }
}

$hourlySlots = get_hourly_slots();
$bookedStarts = [];
if ($activeCourt) {
    $bStmt = $pdo->prepare(
        "SELECT startTime, endTime FROM facilitybooking
         WHERE facilityID = ? AND bookingDate = ? AND bookingStatus IN ('Approved', 'Checked In')"
    );
    $bStmt->execute([(int) $activeCourt['facilityID'], $selectedDate]);
    $bookings = $bStmt->fetchAll();

    foreach ($hourlySlots as $slot) {
        foreach ($bookings as $b) {
            if ($slot['start'] < $b['endTime'] && $slot['end'] > $b['startTime']) {
                $bookedStarts[$slot['start']] = true;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Browse Courts — SportRent</title>
  <link rel="icon" type="image/png" href="../assets/images/favicon.png">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../includes/navbar_student.php'; ?>

<main class="page-section">
  <div class="container">
    <?php render_flash(); ?>

    <div class="page-header" style="margin-bottom: 1rem;">
      <div>
        <h2 class="page-title">Campus Sports Courts</h2>
        <p class="page-subtitle">Pick a court type &amp; date, then tap any mint-green slot to reserve for free.</p>
      </div>
      <!-- Top Tab Switcher -->
      <div class="tab-switcher mb-0" role="tablist">
        <a href="browse_equipment.php" class="tab-btn" role="tab" aria-selected="false">Equipment</a>
        <a href="browse_courts.php" class="tab-btn active" role="tab" aria-selected="true">Courts</a>
      </div>
    </div>

    <!-- One-Click Court Category Chips -->
    <div class="chip-bar" aria-label="Filter by court type">
      <a href="browse_courts.php?date=<?= e($selectedDate) ?>" class="filter-chip <?= $courtType === '' ? 'active' : '' ?>">All Courts</a>
      <?php foreach ($categories as $cat): ?>
        <a href="browse_courts.php?<?= e(http_build_query(['type' => $cat, 'date' => $selectedDate])) ?>" class="filter-chip <?= $courtType === $cat ? 'active' : '' ?>">
          <?= e($cat) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <!-- Filter Bar (Court Type, Date, Time + Search) -->
    <form method="GET" action="browse_courts.php" class="filter-bar">
      <div class="filter-field">
        <label for="typeFilter">Court Type</label>
        <select id="typeFilter" name="type" class="form-select">
          <option value="">All Court Types</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat) ?>" <?= $courtType === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-field">
        <label for="dateFilter">Date</label>
        <input
          type="date"
          id="dateFilter"
          name="date"
          class="form-control"
          value="<?= e($selectedDate) ?>"
          min="<?= $today ?>"
        >
      </div>

      <div class="filter-field">
        <label for="timeFilter">Preferred Time</label>
        <select id="timeFilter" name="time" class="form-select">
          <option value="">Any Time (8 am – 10 pm)</option>
          <?php foreach ($hourlySlots as $slot): ?>
            <option value="<?= e($slot['start']) ?>" <?= $selectedTime === $slot['start'] ? 'selected' : '' ?>>
              <?= e($slot['label']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if ($selectedCourtId > 0): ?>
        <input type="hidden" name="court_id" value="<?= $selectedCourtId ?>">
      <?php endif; ?>

      <div class="btn-group">
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($courtType !== '' || $selectedTime !== '' || $selectedDate !== $today): ?>
          <a href="browse_courts.php" class="btn btn-outline">Reset</a>
        <?php endif; ?>
      </div>
    </form>

    <!-- 3-Column Court Cards -->
    <?php if (empty($courts)): ?>
      <div class="card empty-state">
        <h3>No courts match your filter</h3>
        <p>Try choosing another court category.</p>
        <a href="browse_courts.php" class="btn btn-primary">Show All Courts</a>
      </div>
    <?php else: ?>
      <div class="cards-grid">
        <?php foreach ($courts as $court): ?>
          <?php
            $isOpen     = $court['facilityStatus'] === 'Open';
            $isSelected = $activeCourt && (int) $activeCourt['facilityID'] === (int) $court['facilityID'];
            $availUrl   = 'browse_courts.php?' . http_build_query([
                'type'     => $courtType,
                'date'     => $selectedDate,
                'time'     => $selectedTime,
                'court_id' => $court['facilityID'],
            ]) . '#slot-panel';
          ?>
          <article class="item-card" style="<?= $isSelected ? 'border-color: var(--primary); box-shadow: 0 0 0 3px var(--primary-ring);' : '' ?>">
            <div class="item-card-media">
              <img src="<?= e(resolve_image($court['facilityImage'])) ?>" alt="<?= e($court['facilityName']) ?>">
              <span class="category-tag"><?= e($court['category']) ?></span>
              <span class="media-badge"><?= render_status_badge($court['facilityStatus']) ?></span>
            </div>

            <div class="item-card-body">
              <h2 class="item-card-title"><?= e($court['facilityName']) ?></h2>
              <div class="item-card-meta">
                <span><strong>Location:</strong> <?= e($court['location']) ?></span>
                <span><strong>Hours:</strong> <?= e($court['operationHours']) ?> &bull; <strong>Max:</strong> <?= (int) $court['capacity'] ?> players</span>
              </div>

              <div class="item-card-footer">
                <span class="badge badge-success">Free for Students</span>
                <?php if ($isOpen): ?>
                  <a href="<?= e($availUrl) ?>" class="btn <?= $isSelected ? 'btn-accent' : 'btn-primary' ?> btn-sm">
                    <?= $isSelected ? 'Viewing Slots' : 'Check Availability' ?>
                  </a>
                <?php else: ?>
                  <button type="button" class="btn btn-outline btn-sm" disabled>Maintenance</button>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <!-- Interactive Hourly Time-Slot Panel -->
      <?php if ($activeCourt): ?>
        <?php
          [$openTime, $closeTime] = parse_operation_hours($activeCourt['operationHours']);
          $openSec  = strtotime($openTime . ':00');
          $closeSec = strtotime($closeTime . ':00');
        ?>
        <section id="slot-panel" class="card slot-panel">
          <div class="card-header">
            <div>
              <h2>Hourly Time Slots — <?= e($activeCourt['facilityName']) ?></h2>
              <div class="text-small text-muted">
                Date: <strong><?= format_date_display($selectedDate) ?></strong> &bull;
                Operating Hours: <strong><?= e($activeCourt['operationHours']) ?></strong> &bull;
                <strong>Free for Students</strong>
              </div>
            </div>

            <div class="slot-legend">
              <span class="legend-item"><span class="legend-dot available"></span> Available</span>
              <span class="legend-item"><span class="legend-dot selected"></span> Selected</span>
              <span class="legend-item"><span class="legend-dot booked"></span> Booked</span>
            </div>
          </div>

          <div class="card-body">
            <?php if ($activeCourt['facilityStatus'] !== 'Open'): ?>
              <div class="alert alert-warning mb-0">
                <span>This court is currently under <strong>Maintenance</strong> and cannot be booked.</span>
              </div>
            <?php else: ?>
              <p class="text-small text-muted mt-1 mb-2">
                Click any green <strong>Available</strong> slot below to proceed directly to reservation.
              </p>
              <div class="slot-grid">
                <?php foreach ($hourlySlots as $slot): ?>
                  <?php
                    $slotStartSec = strtotime($slot['start']);
                    $slotEndSec   = strtotime($slot['end']);
                    $withinHours  = ($slotStartSec >= $openSec && $slotEndSec <= $closeSec);
                    $isPastToday  = ($selectedDate === $today && $slotStartSec <= time());
                    $isBooked     = isset($bookedStarts[$slot['start']]);
                    $isPreSelected = ($selectedTime !== '' && $selectedTime === $slot['start'] && !$isBooked && $withinHours && !$isPastToday);

                    $reserveUrl = 'reserve_court.php?' . http_build_query([
                        'facility_id' => $activeCourt['facilityID'],
                        'date'        => $selectedDate,
                        'start'       => $slot['start'],
                        'end'         => $slot['end'],
                    ]);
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
                    <a
                      href="<?= e($reserveUrl) ?>"
                      class="slot-btn <?= $isPreSelected ? 'slot-selected' : 'slot-available' ?>"
                    >
                      <span><?= e($slot['label']) ?></span>
                      <small><?= $isPreSelected ? 'Selected — Book Now' : 'Available' ?></small>
                    </a>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </section>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
