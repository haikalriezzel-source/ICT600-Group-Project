<?php
/**
 * SportRent - Admin Courts CRUD Management (Screen 17)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin($pdo);

$errors = [];
$editId = (int) ($_GET['edit'] ?? $_POST['facilityID'] ?? 0);

// Handle POST: Save (Add/Edit) or Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Invalid security token.');
        header('Location: courts.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $delId = (int) ($_POST['facilityID'] ?? 0);
        if ($delId > 0) {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM facilitybooking WHERE facilityID = ?');
            $chk->execute([$delId]);
            if ((int) $chk->fetchColumn() > 0) {
                set_flash('warning', 'Cannot remove a court that has existing booking records. Set its status to Maintenance instead.');
            } else {
                $del = $pdo->prepare('DELETE FROM facility WHERE facilityID = ?');
                $del->execute([$delId]);
                set_flash('success', 'Court removed successfully.');
            }
        }
        header('Location: courts.php');
        exit;
    }

    if ($action === 'save') {
        $name        = trim((string) ($_POST['facilityName'] ?? ''));
        $category    = trim((string) ($_POST['category'] ?? ''));
        $location    = trim((string) ($_POST['location'] ?? ''));
        $capacity    = filter_var($_POST['capacity'] ?? '', FILTER_VALIDATE_INT);
        $openTime    = trim((string) ($_POST['openingTime'] ?? '08:00'));
        $closeTime   = trim((string) ($_POST['closingTime'] ?? '22:00'));
        $status      = (string) ($_POST['facilityStatus'] ?? 'Open');

        if ($name === '' || mb_strlen($name) < 2) {
            $errors['facilityName'] = 'Court name is required.';
        }
        if ($category === '') {
            $errors['category'] = 'Category is required.';
        }
        if ($location === '') {
            $errors['location'] = 'Location is required.';
        }
        if ($capacity === false || $capacity < 1) {
            $errors['capacity'] = 'Capacity must be at least 1 player.';
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $openTime)) {
            $errors['openingTime'] = 'Please enter a valid opening time.';
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $closeTime) || $closeTime <= $openTime) {
            $errors['closingTime'] = 'Closing time must be later than opening time.';
        }
        if (!in_array($status, ['Open', 'Maintenance'], true)) {
            $status = 'Open';
        }

        $upload = handle_image_upload($_FILES['facilityImage'] ?? [], 'courts');
        if (!$upload['ok']) {
            $errors['facilityImage'] = $upload['error'];
        }

        if (empty($errors)) {
            $opHours = $openTime . ' - ' . $closeTime;

            if ($editId > 0) {
                $curStmt = $pdo->prepare('SELECT facilityImage FROM facility WHERE facilityID = ?');
                $curStmt->execute([$editId]);
                $currentImage = $curStmt->fetchColumn();
                $finalImage   = $upload['path'] ?: $currentImage;

                $upd = $pdo->prepare(
                    'UPDATE facility
                     SET facilityName = ?, category = ?, location = ?, capacity = ?, operationHours = ?,
                         facilityStatus = ?, facilityImage = ?
                     WHERE facilityID = ?'
                );
                $upd->execute([
                    $name, $category, $location, $capacity, $opHours,
                    $status, $finalImage, $editId
                ]);
                set_flash('success', 'Court "' . $name . '" updated successfully.');
            } else {
                $finalImage = $upload['path'] ?: 'uploads/courts/badminton_court.svg';
                $ins = $pdo->prepare(
                    'INSERT INTO facility (facilityName, category, location, capacity, operationHours, facilityStatus, facilityImage)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $name, $category, $location, $capacity, $opHours,
                    $status, $finalImage
                ]);
                set_flash('success', 'Court "' . $name . '" added successfully.');
            }
            header('Location: courts.php');
            exit;
        }
    }
}

// Form defaults / edit target
$formData = [
    'facilityID'     => 0,
    'facilityName'   => '',
    'category'       => '',
    'location'       => '',
    'capacity'       => '4',
    'openingTime'    => '08:00',
    'closingTime'    => '22:00',
    'facilityStatus' => 'Open',
];

if ($editId > 0) {
    $eStmt = $pdo->prepare('SELECT * FROM facility WHERE facilityID = ? LIMIT 1');
    $eStmt->execute([$editId]);
    $found = $eStmt->fetch();
    if ($found) {
        [$openT, $closeT] = parse_operation_hours($found['operationHours']);
        $formData = [
            'facilityID'     => $found['facilityID'],
            'facilityName'   => $found['facilityName'],
            'category'       => $found['category'],
            'location'       => $found['location'],
            'capacity'       => $found['capacity'],
            'openingTime'    => $openT,
            'closingTime'    => $closeT,
            'facilityStatus' => $found['facilityStatus'],
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errors)) {
    foreach (['facilityName', 'category', 'location', 'capacity', 'openingTime', 'closingTime', 'facilityStatus'] as $k) {
        $formData[$k] = (string) ($_POST[$k] ?? $formData[$k]);
    }
}

// Filter & Search Courts
$search       = trim((string) ($_GET['q'] ?? ''));
$catFilter    = trim((string) ($_GET['category'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? 'All'));

$categories = $pdo->query('SELECT DISTINCT category FROM facility ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

$sql = 'SELECT * FROM facility WHERE 1=1';
$params = [];
if ($search !== '') {
    $sql .= ' AND (facilityName LIKE ? OR location LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($catFilter !== '') {
    $sql .= ' AND category = ?';
    $params[] = $catFilter;
}
if (in_array($statusFilter, ['Open', 'Maintenance'], true)) {
    $sql .= ' AND facilityStatus = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY facilityID DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Courts — SportRent Admin</title>
  <link rel="icon" type="image/png" href="../assets/images/favicon.png">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/../includes/navbar_admin.php'; ?>

<main class="page-section">
  <div class="container">
    <?php render_flash(); ?>

    <div class="page-header">
      <div>
        <h1 class="page-title">Sports Courts Management</h1>
        <p class="page-subtitle">Configure campus sports facilities, operating hours, capacities, and maintenance schedules.</p>
      </div>
      <a href="dashboard.php" class="btn btn-outline">&larr; Dashboard</a>
    </div>

    <div class="split-layout-wide-left">
      <!-- Left: Searchable Courts Table -->
      <div class="card">
        <div class="card-header">
          <h2>Campus Courts (<?= count($courts) ?>)</h2>
        </div>

        <div class="card-body" style="padding-bottom:0.5rem;">
          <form method="GET" action="courts.php" class="filter-bar" style="box-shadow:none; background:var(--surface-alt);">
            <div class="filter-field" style="flex:1.4 1 160px;">
              <label for="ctSearch">Search</label>
              <input type="text" id="ctSearch" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Court name or location...">
            </div>
            <div class="filter-field">
              <label for="ctCat">Category</label>
              <select id="ctCat" name="category" class="form-select">
                <option value="">All</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= e($c) ?>" <?= $catFilter === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="filter-field">
              <label for="ctSt">Status</label>
              <select id="ctSt" name="status" class="form-select">
                <option value="All" <?= $statusFilter === 'All' ? 'selected' : '' ?>>All</option>
                <option value="Open" <?= $statusFilter === 'Open' ? 'selected' : '' ?>>Open</option>
                <option value="Maintenance" <?= $statusFilter === 'Maintenance' ? 'selected' : '' ?>>Maintenance</option>
              </select>
            </div>
            <div class="btn-group">
              <button type="submit" class="btn btn-primary btn-sm">Filter</button>
              <?php if ($search !== '' || $catFilter !== '' || $statusFilter !== 'All'): ?>
                <a href="courts.php" class="btn btn-outline btn-sm">Reset</a>
              <?php endif; ?>
            </div>
          </form>
        </div>

        <?php if (empty($courts)): ?>
          <div class="empty-state">
            <h3>No courts found</h3>
            <p>Add a sports court using the form on the right.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Court</th>
                  <th>Category</th>
                  <th>Operating Hours</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($courts as $court): ?>
                  <tr>
                    <td>
                      <div style="display:flex; align-items:center; gap:0.7rem;">
                        <img src="<?= e(resolve_image($court['facilityImage'])) ?>" alt="<?= e($court['facilityName']) ?>" class="table-thumb">
                        <div>
                          <strong><?= e($court['facilityName']) ?></strong>
                          <div class="text-small text-muted">
                            <?= e($court['location']) ?>
                          </div>
                        </div>
                      </div>
                    </td>
                    <td><span class="badge badge-info"><?= e($court['category']) ?></span></td>
                    <td>
                      <?= e($court['operationHours']) ?>
                      <div class="text-small text-muted">Max <?= (int) $court['capacity'] ?> players</div>
                    </td>
                    <td><?= render_status_badge($court['facilityStatus']) ?></td>
                    <td>
                      <div class="btn-group">
                        <a href="courts.php?edit=<?= (int) $court['facilityID'] ?>" class="btn btn-outline btn-sm">Edit</a>
                        <form method="POST" action="courts.php" style="display:inline;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="facilityID" value="<?= (int) $court['facilityID'] ?>">
                          <button
                            type="submit"
                            class="btn btn-outline-danger btn-sm"
                            data-confirm="Remove <?= e($court['facilityName']) ?>?"
                          >Remove</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <!-- Right: Add / Edit Court Form -->
      <div class="card">
        <div class="card-header">
          <h2><?= $editId > 0 ? 'Edit Court #' . $editId : 'Add New Court' ?></h2>
          <?php if ($editId > 0): ?>
            <span class="badge badge-warning">Editing</span>
          <?php endif; ?>
        </div>
        <div class="card-body">
          <form method="POST" action="courts.php<?= $editId > 0 ? '?edit=' . $editId : '' ?>" enctype="multipart/form-data" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="facilityID" value="<?= (int) $editId ?>">

            <div class="form-group">
              <label class="form-label" for="facilityName">Court Name <span class="req">*</span></label>
              <input
                type="text"
                id="facilityName"
                name="facilityName"
                class="form-control <?= isset($errors['facilityName']) ? 'is-invalid' : '' ?>"
                value="<?= e($formData['facilityName']) ?>"
                placeholder="e.g. Indoor Badminton Court B"
                minlength="2"
                data-label="Court Name"
                required
              >
              <span class="field-error"><?= e($errors['facilityName'] ?? '') ?></span>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="category">Category <span class="req">*</span></label>
                <input
                  type="text"
                  id="category"
                  name="category"
                  list="courtCategories"
                  class="form-control <?= isset($errors['category']) ? 'is-invalid' : '' ?>"
                  value="<?= e($formData['category']) ?>"
                  placeholder="Badminton, Basketball..."
                  data-label="Category"
                  required
                >
                <datalist id="courtCategories">
                  <option value="Badminton">
                  <option value="Basketball">
                  <option value="Futsal">
                  <option value="Tennis">
                  <option value="Volleyball">
                  <option value="Squash">
                </datalist>
                <span class="field-error"><?= e($errors['category'] ?? '') ?></span>
              </div>

              <div class="form-group">
                <label class="form-label" for="capacity">Capacity (Players) <span class="req">*</span></label>
                <input
                  type="number"
                  id="capacity"
                  name="capacity"
                  min="1"
                  class="form-control <?= isset($errors['capacity']) ? 'is-invalid' : '' ?>"
                  value="<?= e($formData['capacity']) ?>"
                  data-label="Capacity"
                  required
                >
                <span class="field-error"><?= e($errors['capacity'] ?? '') ?></span>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="location">Location <span class="req">*</span></label>
              <input
                type="text"
                id="location"
                name="location"
                class="form-control <?= isset($errors['location']) ? 'is-invalid' : '' ?>"
                value="<?= e($formData['location']) ?>"
                placeholder="e.g. Sports Complex Hall 1, Level 1"
                data-label="Location"
                required
              >
              <span class="field-error"><?= e($errors['location'] ?? '') ?></span>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label" for="openingTime">Opening Time <span class="req">*</span></label>
                <input
                  type="time"
                  id="openingTime"
                  name="openingTime"
                  class="form-control <?= isset($errors['openingTime']) ? 'is-invalid' : '' ?>"
                  value="<?= e($formData['openingTime']) ?>"
                  data-label="Opening Time"
                  required
                >
                <span class="field-error"><?= e($errors['openingTime'] ?? '') ?></span>
              </div>

              <div class="form-group">
                <label class="form-label" for="closingTime">Closing Time <span class="req">*</span></label>
                <input
                  type="time"
                  id="closingTime"
                  name="closingTime"
                  class="form-control <?= isset($errors['closingTime']) ? 'is-invalid' : '' ?>"
                  value="<?= e($formData['closingTime']) ?>"
                  data-time-after="#openingTime"
                  data-label="Closing Time"
                  required
                >
                <span class="field-error"><?= e($errors['closingTime'] ?? '') ?></span>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="facilityStatus">Status</label>
              <select id="facilityStatus" name="facilityStatus" class="form-select">
                <option value="Open" <?= $formData['facilityStatus'] === 'Open' ? 'selected' : '' ?>>Open</option>
                <option value="Maintenance" <?= $formData['facilityStatus'] === 'Maintenance' ? 'selected' : '' ?>>Maintenance</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="facilityImage">Court Image (uploads/courts/)</label>
              <input
                type="file"
                id="facilityImage"
                name="facilityImage"
                accept=".jpg,.jpeg,.png,.webp,.gif,.svg"
                class="form-control <?= isset($errors['facilityImage']) ? 'is-invalid' : '' ?>"
              >
              <span class="form-hint">Optional. JPG, PNG, WEBP, or SVG up to 4 MB.</span>
              <span class="field-error"><?= e($errors['facilityImage'] ?? '') ?></span>
            </div>

            <div class="btn-group mt-2">
              <button type="submit" class="btn btn-primary" style="flex:1;">Save</button>
              <a href="courts.php" class="btn btn-outline">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
