<?php
/**
 * SportRent - Admin Equipment CRUD Management (Screen 16)
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin($pdo);

$errors = [];
$editId = (int) ($_GET['edit'] ?? $_POST['equipmentID'] ?? 0);

// Handle POST: Save (Add/Edit) or Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Invalid security token.');
        header('Location: equipment.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $delId = (int) ($_POST['equipmentID'] ?? 0);
        if ($delId > 0) {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM loanequipment WHERE equipmentID = ?');
            $chk->execute([$delId]);
            if ((int) $chk->fetchColumn() > 0) {
                set_flash('warning', 'Cannot remove equipment that has existing rental records. Set its stock to 0 instead.');
            } else {
                $del = $pdo->prepare('DELETE FROM equipment WHERE equipmentID = ?');
                $del->execute([$delId]);
                set_flash('success', 'Equipment item removed from inventory.');
            }
        }
        header('Location: equipment.php');
        exit;
    }

    if ($action === 'save') {
        $name     = trim((string) ($_POST['equipmentName'] ?? ''));
        $brand    = trim((string) ($_POST['brandModel'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? ''));
        $stock    = filter_var($_POST['quantityAvailable'] ?? '', FILTER_VALIDATE_INT);

        if ($name === '' || mb_strlen($name) < 2) {
            $errors['equipmentName'] = 'Equipment name is required.';
        }
        if ($brand === '') {
            $errors['brandModel'] = 'Brand / Model is required.';
        }
        if ($category === '') {
            $errors['category'] = 'Category is required.';
        }
        if ($stock === false || $stock < 0) {
            $errors['quantityAvailable'] = 'Stock must be 0 or greater.';
        }

        $upload = handle_image_upload($_FILES['equipmentImage'] ?? [], 'equipment');
        if (!$upload['ok']) {
            $errors['equipmentImage'] = $upload['error'];
        }

        if (empty($errors)) {
            if ($editId > 0) {
                $curStmt = $pdo->prepare('SELECT equipmentImage FROM equipment WHERE equipmentID = ?');
                $curStmt->execute([$editId]);
                $currentImage = $curStmt->fetchColumn();
                $finalImage = $upload['path'] ?: $currentImage;

                $upd = $pdo->prepare(
                    'UPDATE equipment
                     SET equipmentName = ?, brandModel = ?, category = ?, quantityAvailable = ?, equipmentImage = ?
                     WHERE equipmentID = ?'
                );
                $upd->execute([$name, $brand, $category, $stock, $finalImage, $editId]);
                set_flash('success', 'Equipment "' . $name . '" updated successfully.');
            } else {
                $finalImage = $upload['path'] ?: 'uploads/equipment/badminton_racket.svg';
                $ins = $pdo->prepare(
                    'INSERT INTO equipment (equipmentName, brandModel, category, quantityAvailable, equipmentImage)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $ins->execute([$name, $brand, $category, $stock, $finalImage]);
                set_flash('success', 'Equipment "' . $name . '" added to inventory.');
            }
            header('Location: equipment.php');
            exit;
        }
    }
}

// Fetch record being edited
$formData = [
    'equipmentID'       => 0,
    'equipmentName'     => '',
    'brandModel'        => '',
    'category'          => '',
    'quantityAvailable' => '5',
    'equipmentImage'    => '',
];

if ($editId > 0) {
    $eStmt = $pdo->prepare('SELECT * FROM equipment WHERE equipmentID = ? LIMIT 1');
    $eStmt->execute([$editId]);
    $found = $eStmt->fetch();
    if ($found) {
        $formData = $found;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errors)) {
    $formData['equipmentName']     = (string) ($_POST['equipmentName'] ?? '');
    $formData['brandModel']        = (string) ($_POST['brandModel'] ?? '');
    $formData['category']          = (string) ($_POST['category'] ?? '');
    $formData['quantityAvailable'] = (string) ($_POST['quantityAvailable'] ?? '');
}

// Filter & Search Equipment List
$search   = trim((string) ($_GET['q'] ?? ''));
$catFilter = trim((string) ($_GET['category'] ?? ''));

$categories = $pdo->query('SELECT DISTINCT category FROM equipment ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

$sql = 'SELECT * FROM equipment WHERE 1=1';
$params = [];
if ($search !== '') {
    $sql .= ' AND (equipmentName LIKE ? OR brandModel LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($catFilter !== '') {
    $sql .= ' AND category = ?';
    $params[] = $catFilter;
}
$sql .= ' ORDER BY equipmentID DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Equipment — SportRent Admin</title>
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
        <h1 class="page-title">Equipment Inventory Management</h1>
        <p class="page-subtitle">Add, update, or remove sports equipment items available for student loans.</p>
      </div>
      <a href="dashboard.php" class="btn btn-outline">&larr; Dashboard</a>
    </div>

    <div class="split-layout-wide-left">
      <!-- Left: Searchable Equipment Table -->
      <div class="card">
        <div class="card-header">
          <h2>Equipment Catalog (<?= count($items) ?>)</h2>
        </div>
        <div class="card-body" style="padding-bottom:0.5rem;">
          <form method="GET" action="equipment.php" class="filter-bar" style="box-shadow:none; background:var(--surface-alt);">
            <div class="filter-field" style="flex:1.5 1 180px;">
              <label for="eqSearch">Search</label>
              <input type="text" id="eqSearch" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Name or brand...">
            </div>
            <div class="filter-field">
              <label for="eqCat">Category</label>
              <select id="eqCat" name="category" class="form-select">
                <option value="">All</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= e($c) ?>" <?= $catFilter === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="btn-group">
              <button type="submit" class="btn btn-primary btn-sm">Filter</button>
              <?php if ($search !== '' || $catFilter !== ''): ?>
                <a href="equipment.php" class="btn btn-outline btn-sm">Reset</a>
              <?php endif; ?>
            </div>
          </form>
        </div>

        <?php if (empty($items)): ?>
          <div class="empty-state">
            <h3>No equipment items found</h3>
            <p>Add your first item using the form on the right.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Image</th>
                  <th>Equipment</th>
                  <th>Category</th>
                  <th>Stock</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $item): ?>
                  <tr>
                    <td>
                      <img src="<?= e(resolve_image($item['equipmentImage'])) ?>" alt="<?= e($item['equipmentName']) ?>" class="table-thumb">
                    </td>
                    <td>
                      <strong><?= e($item['equipmentName']) ?></strong>
                      <div class="text-small text-muted"><?= e($item['brandModel']) ?></div>
                    </td>
                    <td><span class="badge badge-info"><?= e($item['category']) ?></span></td>
                    <td>
                      <?= render_status_badge((int) $item['quantityAvailable'] > 0 ? ((int) $item['quantityAvailable'] . ' left') : 'Out of stock') ?>
                    </td>
                    <td>
                      <div class="btn-group">
                        <a href="equipment.php?edit=<?= (int) $item['equipmentID'] ?>" class="btn btn-outline btn-sm">Edit</a>
                        <form method="POST" action="equipment.php" style="display:inline;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="equipmentID" value="<?= (int) $item['equipmentID'] ?>">
                          <button
                            type="submit"
                            class="btn btn-outline-danger btn-sm"
                            data-confirm="Remove <?= e($item['equipmentName']) ?> from inventory?"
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

      <!-- Right: Add / Edit Equipment Form -->
      <div class="card">
        <div class="card-header">
          <h2><?= $editId > 0 ? 'Edit Equipment #' . $editId : 'Add New Equipment' ?></h2>
          <?php if ($editId > 0): ?>
            <span class="badge badge-warning">Editing</span>
          <?php endif; ?>
        </div>
        <div class="card-body">
          <form method="POST" action="equipment.php<?= $editId > 0 ? '?edit=' . $editId : '' ?>" enctype="multipart/form-data" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="equipmentID" value="<?= (int) $editId ?>">

            <div class="form-group">
              <label class="form-label" for="equipmentName">Equipment Name <span class="req">*</span></label>
              <input
                type="text"
                id="equipmentName"
                name="equipmentName"
                class="form-control <?= isset($errors['equipmentName']) ? 'is-invalid' : '' ?>"
                value="<?= e($formData['equipmentName']) ?>"
                placeholder="e.g. Pro Badminton Racket Set"
                minlength="2"
                data-label="Equipment Name"
                required
              >
              <span class="field-error"><?= e($errors['equipmentName'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="brandModel">Brand / Model <span class="req">*</span></label>
              <input
                type="text"
                id="brandModel"
                name="brandModel"
                class="form-control <?= isset($errors['brandModel']) ? 'is-invalid' : '' ?>"
                value="<?= e($formData['brandModel']) ?>"
                placeholder="e.g. Yonex Astrox 88D Play"
                data-label="Brand / Model"
                required
              >
              <span class="field-error"><?= e($errors['brandModel'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="category">Category <span class="req">*</span></label>
              <input
                type="text"
                id="category"
                name="category"
                list="equipCategories"
                class="form-control <?= isset($errors['category']) ? 'is-invalid' : '' ?>"
                value="<?= e($formData['category']) ?>"
                placeholder="Badminton, Basketball, Futsal, Tennis..."
                data-label="Category"
                required
              >
              <datalist id="equipCategories">
                <option value="Badminton">
                <option value="Basketball">
                <option value="Futsal">
                <option value="Tennis">
                <option value="Volleyball">
                <option value="Table Tennis">
              </datalist>
              <span class="field-error"><?= e($errors['category'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="quantityAvailable">Stock Quantity <span class="req">*</span></label>
              <input
                type="number"
                id="quantityAvailable"
                name="quantityAvailable"
                class="form-control <?= isset($errors['quantityAvailable']) ? 'is-invalid' : '' ?>"
                value="<?= e($formData['quantityAvailable']) ?>"
                min="0"
                data-label="Stock Quantity"
                required
              >
              <span class="field-error"><?= e($errors['quantityAvailable'] ?? '') ?></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="equipmentImage">Equipment Image (uploads/equipment/)</label>
              <input
                type="file"
                id="equipmentImage"
                name="equipmentImage"
                accept=".jpg,.jpeg,.png,.webp,.gif,.svg"
                class="form-control <?= isset($errors['equipmentImage']) ? 'is-invalid' : '' ?>"
              >
              <span class="form-hint">Optional. JPG, PNG, WEBP, or SVG up to 4 MB.</span>
              <span class="field-error"><?= e($errors['equipmentImage'] ?? '') ?></span>
            </div>

            <div class="btn-group mt-2">
              <button type="submit" class="btn btn-primary" style="flex:1;">Save</button>
              <a href="equipment.php" class="btn btn-outline">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
