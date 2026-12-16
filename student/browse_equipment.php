<?php
/**
 * SportRent - Student Browse Equipment (Cute & Minimalist Hub)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$student   = require_student($pdo);
$studentID = (int) $student['studentID'];

$search   = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));

// Quick Student Overview Stats
$availEquipCnt = (int) $pdo->query('SELECT COUNT(*) FROM equipment WHERE quantityAvailable > 0')->fetchColumn();
$openCourtCnt  = (int) $pdo->query("SELECT COUNT(*) FROM facility WHERE facilityStatus = 'Open'")->fetchColumn();

$pStmt = $pdo->prepare(
    "SELECT
      (SELECT COUNT(*) FROM loanequipment WHERE studentID = ? AND loanStatus = 'Pending') +
      (SELECT COUNT(*) FROM facilitybooking WHERE studentID = ? AND bookingStatus = 'Pending')"
);
$pStmt->execute([$studentID, $studentID]);
$myPendingCnt = (int) $pStmt->fetchColumn();

$aStmt = $pdo->prepare(
    "SELECT
      (SELECT COUNT(*) FROM loanequipment WHERE studentID = ? AND loanStatus IN ('Approved','Picked Up')) +
      (SELECT COUNT(*) FROM facilitybooking WHERE studentID = ? AND bookingStatus IN ('Approved','Checked In'))"
);
$aStmt->execute([$studentID, $studentID]);
$myActiveCnt = (int) $aStmt->fetchColumn();

// Fetch distinct categories
$categories = $pdo->query('SELECT DISTINCT category FROM equipment ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

// Build filtered query
$sql    = 'SELECT * FROM equipment WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (equipmentName LIKE ? OR brandModel LIKE ? OR category LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($category !== '') {
    $sql .= ' AND category = ?';
    $params[] = $category;
}

$sql .= ' ORDER BY quantityAvailable > 0 DESC, equipmentName ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Browse Equipment — SportRent</title>
  <link rel="icon" type="image/png" href="../assets/images/favicon.png">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../includes/navbar_student.php'; ?>

<main class="page-section">
  <div class="container">
    <?php render_flash(); ?>

    <!-- Cute Pastel Overview Strip -->
    <div class="cute-stats-strip">
      <a href="browse_equipment.php" class="cute-stat-pill tone-mint">
        <span class="cute-stat-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M20 7h-4V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2zM10 5h4v2h-4V5z"/></svg>
        </span>
        <div>
          <div class="cute-stat-num"><?= $availEquipCnt ?></div>
          <div class="cute-stat-lbl">Gear Ready</div>
        </div>
      </a>

      <a href="browse_courts.php" class="cute-stat-pill tone-sky">
        <span class="cute-stat-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V10h14v10z"/></svg>
        </span>
        <div>
          <div class="cute-stat-num"><?= $openCourtCnt ?></div>
          <div class="cute-stat-lbl">Open Courts</div>
        </div>
      </a>

      <a href="my_requests.php" class="cute-stat-pill tone-butter">
        <span class="cute-stat-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm1 11h-4v-2h2V6h2z"/></svg>
        </span>
        <div>
          <div class="cute-stat-num"><?= $myPendingCnt ?></div>
          <div class="cute-stat-lbl">My Pending</div>
        </div>
      </a>

      <a href="my_requests.php" class="cute-stat-pill tone-rose">
        <span class="cute-stat-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg>
        </span>
        <div>
          <div class="cute-stat-num"><?= $myActiveCnt ?></div>
          <div class="cute-stat-lbl">Approved</div>
        </div>
      </a>
    </div>

    <div class="page-header" style="margin-bottom: 1rem;">
      <div>
        <h2 class="page-title">Sports Equipment</h2>
        <p class="page-subtitle">Borrow campus gear for free — tap a category or pick an item below.</p>
      </div>

      <!-- Top Tab Switcher -->
      <div class="tab-switcher mb-0" role="tablist">
        <a href="browse_equipment.php" class="tab-btn active" role="tab" aria-selected="true">Equipment</a>
        <a href="browse_courts.php" class="tab-btn" role="tab" aria-selected="false">Courts</a>
      </div>
    </div>

    <!-- One-Click Pastel Category Chips -->
    <div class="chip-bar" aria-label="Filter by category">
      <a href="browse_equipment.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>" class="filter-chip <?= $category === '' ? 'active' : '' ?>">All Gear</a>
      <?php foreach ($categories as $cat): ?>
        <?php
          $chipQuery = http_build_query(array_filter(['q' => $search, 'category' => $cat], fn($v) => $v !== ''));
        ?>
        <a href="browse_equipment.php?<?= e($chipQuery) ?>" class="filter-chip <?= $category === $cat ? 'active' : '' ?>">
          <?= e($cat) ?>
        </a>
      <?php endforeach; ?>
      <?php if ($search !== '' || $category !== ''): ?>
        <a href="browse_equipment.php" class="filter-chip" style="border-style:dashed;">Clear filters &times;</a>
      <?php endif; ?>
    </div>

    <!-- 3-Column Equipment Grid -->
    <?php if (empty($items)): ?>
      <div class="card empty-state">
        <h3>No equipment found</h3>
        <p>Try clearing your filters or searching with a different keyword.</p>
        <a href="browse_equipment.php" class="btn btn-primary">Show All Equipment</a>
      </div>
    <?php else: ?>
      <div class="cards-grid">
        <?php foreach ($items as $item): ?>
          <?php
            $stock = (int) $item['quantityAvailable'];
            $isAvailable = $stock > 0;
          ?>
          <article class="item-card">
            <div class="item-card-media">
              <img src="<?= e(resolve_image($item['equipmentImage'])) ?>" alt="<?= e($item['equipmentName']) ?>">
              <span class="category-tag"><?= e($item['category']) ?></span>
              <span class="media-badge">
                <?= render_status_badge($isAvailable ? 'Available' : 'Out of stock') ?>
              </span>
            </div>

            <div class="item-card-body">
              <h3 class="item-card-title"><?= e($item['equipmentName']) ?></h3>
              <div class="item-card-meta">
                <span><?= e($item['brandModel']) ?></span>
                <span><strong>Stock:</strong> <?= $stock ?> unit<?= $stock === 1 ? '' : 's' ?></span>
              </div>

              <div class="item-card-footer">
                <span class="badge badge-success">Free for Students</span>
                <?php if ($isAvailable): ?>
                  <a href="rent_equipment.php?id=<?= (int) $item['equipmentID'] ?>" class="btn btn-primary btn-sm">Rent Now</a>
                <?php else: ?>
                  <button type="button" class="btn btn-outline btn-sm" disabled>Out of Stock</button>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
