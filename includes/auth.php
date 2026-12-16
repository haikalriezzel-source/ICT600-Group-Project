<?php
/**
 * SportRent - Session, Authentication, CSRF, Validation & UI Helpers
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('Asia/Kuala_Lumpur');

/**
 * Compute relative path prefix to project root from current script.
 */
function base_prefix(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (preg_match('#/(student|admin)/[^/]+$#', $script)) {
        return '../';
    }
    return '';
}

/**
 * Build a relative URL from project root.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return base_prefix() . $clean;
}

/**
 * Escape output safely for HTML contexts.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * CSRF Token Helpers
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Flash Notification Helpers
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function render_flash(): void
{
    $flash = get_flash();
    if (!$flash) {
        return;
    }
    $type = in_array($flash['type'], ['success', 'error', 'warning', 'info'], true) ? $flash['type'] : 'info';
    echo '<div class="alert alert-' . e($type) . '" role="alert">';
    echo '<span>' . e($flash['message']) . '</span>';
    echo '<button type="button" class="alert-close" aria-label="Close">&times;</button>';
    echo '</div>';
}

/**
 * Authentication Helpers
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_role']) && !empty($_SESSION['user_id']);
}

function is_student(): bool
{
    return is_logged_in() && $_SESSION['user_role'] === 'student';
}

function is_admin(): bool
{
    return is_logged_in() && $_SESSION['user_role'] === 'admin';
}

function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function current_user_name(): string
{
    return (string) ($_SESSION['user_name'] ?? '');
}

function current_user_email(): string
{
    return (string) ($_SESSION['user_email'] ?? '');
}

/**
 * Enforce student role on student/ pages.
 */
function require_student(PDO $pdo): array
{
    if (!is_student()) {
        set_flash('warning', 'Please log in with your student account to access that page.');
        header('Location: ' . url('index.php'));
        exit;
    }

    $stmt = $pdo->prepare('SELECT * FROM student WHERE studentID = ? LIMIT 1');
    $stmt->execute([current_user_id()]);
    $student = $stmt->fetch();

    if (!$student || $student['accountStatus'] !== 'Active') {
        session_unset();
        session_destroy();
        session_start();
        set_flash('error', 'Your student account is inactive or unavailable. Please contact the Sports Centre.');
        header('Location: ' . url('index.php'));
        exit;
    }

    $_SESSION['user_name']  = $student['studentName'];
    $_SESSION['user_email'] = $student['studentEmail'];

    return $student;
}

/**
 * Enforce admin role on admin/ pages.
 */
function require_admin(PDO $pdo): array
{
    if (!is_admin()) {
        set_flash('warning', 'Administrator access is required for that page.');
        header('Location: ' . url('index.php'));
        exit;
    }

    $stmt = $pdo->prepare('SELECT * FROM admin WHERE adminID = ? LIMIT 1');
    $stmt->execute([current_user_id()]);
    $admin = $stmt->fetch();

    if (!$admin) {
        session_unset();
        session_destroy();
        session_start();
        set_flash('error', 'Administrator session expired. Please log in again.');
        header('Location: ' . url('index.php'));
        exit;
    }

    $_SESSION['user_name']  = $admin['adminName'];
    $_SESSION['user_email'] = $admin['adminEmail'];

    return $admin;
}

/**
 * Active navigation helper
 */
function nav_active(string $filename): string
{
    $current = basename($_SERVER['PHP_SELF'] ?? '');
    return $current === $filename ? 'active' : '';
}

/**
 * Date/Time Formatters
 */
function format_date_display(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : $date;
}

function format_time_12h(?string $time): string
{
    if (!$time) {
        return '-';
    }
    $ts = strtotime($time);
    return $ts ? strtolower(date('g:i a', $ts)) : $time;
}

function format_hour_slot_label(string $startTime, string $endTime): string
{
    $s = strtotime($startTime);
    $e = strtotime($endTime);
    if (!$s || !$e) {
        return $startTime . ' - ' . $endTime;
    }
    $sFmt = date('i', $s) === '00' ? strtolower(date('g a', $s)) : strtolower(date('g:i a', $s));
    $eFmt = date('i', $e) === '00' ? strtolower(date('g a', $e)) : strtolower(date('g:i a', $e));
    return $sFmt . ' - ' . $eFmt;
}

/**
 * Standard Hourly Court Slots: 8 am - 9 am through 9 pm - 10 pm
 */
function get_hourly_slots(): array
{
    $slots = [];
    for ($hour = 8; $hour <= 21; $hour++) {
        $start = sprintf('%02d:00:00', $hour);
        $end   = sprintf('%02d:00:00', $hour + 1);
        $slots[] = [
            'start' => $start,
            'end'   => $end,
            'label' => format_hour_slot_label($start, $end),
        ];
    }
    return $slots;
}

/**
 * Parse operationHours string like "08:00 - 22:00" into [open, close]
 */
function parse_operation_hours(?string $hours): array
{
    if ($hours && preg_match('/(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})/', $hours, $m)) {
        return [$m[1], $m[2]];
    }
    return ['08:00', '22:00'];
}

/**
 * Status badge renderer
 */
function status_badge_class(string $status): string
{
    return match (strtolower(trim($status))) {
        'available', 'open', 'active', 'approved', 'returned', 'completed' => 'badge-success',
        'pending'                                                           => 'badge-warning',
        'picked up', 'checked in'                                           => 'badge-info',
        'rejected', 'out of stock', 'inactive', 'maintenance'               => 'badge-danger',
        'cancelled'                                                         => 'badge-neutral',
        default                                                             => 'badge-neutral',
    };
}

function render_status_badge(string $status): string
{
    return '<span class="badge ' . status_badge_class($status) . '">' . e($status) . '</span>';
}

/**
 * Resolve stored image path cleanly for root, student/, or admin/ pages
 */
function resolve_image(?string $storedPath, string $fallback = 'assets/images/hero-sports.svg'): string
{
    $path = trim((string) $storedPath);
    if ($path === '') {
        return url($fallback);
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return url($path);
}

/**
 * Handle image file upload safely to uploads/equipment/ or uploads/courts/
 * Returns ['ok' => bool, 'path' => ?string, 'error' => ?string]
 */
function handle_image_upload(array $file, string $subFolder): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Image upload failed (error code ' . $file['error'] . ').'];
    }

    if ($file['size'] > 4 * 1024 * 1024) {
        return ['ok' => false, 'path' => null, 'error' => 'Image file must be smaller than 4 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'path' => null, 'error' => 'Allowed image formats: JPG, PNG, WEBP, GIF, or SVG.'];
    }

    $safeFolder = in_array($subFolder, ['equipment', 'courts'], true) ? $subFolder : 'equipment';
    $targetDir  = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $safeFolder;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $fileName   = $safeFolder . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetFile = $targetDir . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $targetFile)) {
        return ['ok' => false, 'path' => null, 'error' => 'Could not save uploaded image to server.'];
    }

    return [
        'ok'    => true,
        'path'  => 'uploads/' . $safeFolder . '/' . $fileName,
        'error' => null,
    ];
}
