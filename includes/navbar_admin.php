<?php
/**
 * SportRent - Admin Sidebar App Shell & Top Bar
 */
$GLOBALS['in_app_shell']    = true;
$GLOBALS['in_public_shell'] = false;

$currentFile = basename($_SERVER['PHP_SELF'] ?? '');
$reqActive   = in_array($currentFile, ['equipment_request_detail.php', 'court_request_detail.php'], true) ? 'active' : '';

$fullName  = trim(current_user_name()) ?: 'Admin';
$nameParts = preg_split('/\s+/', $fullName);
$firstName = strtoupper($nameParts[count($nameParts) > 1 && strtolower($nameParts[0]) === 'encik' ? 1 : 0] ?? 'ADMIN');
$initials  = strtoupper(substr($nameParts[0] ?? 'A', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
?>
<script>document.body.classList.add('has-app-shell');</script>
<div class="sidebar-backdrop"></div>
<div class="app-shell">
  <aside class="app-sidebar" aria-label="Admin sidebar">
    <a href="<?= e(url('admin/dashboard.php')) ?>" class="sidebar-brand" title="SportRent Admin">
      <img src="<?= e(url('assets/images/logo.png')) ?>" alt="SportRent — Court &amp; Equipment Rental" class="sidebar-logo-img">
    </a>

    <div class="sidebar-profile">
      <div class="sidebar-avatar" aria-hidden="true"><?= e($initials) ?></div>
      <div>
        <div class="sidebar-user-name"><?= e($fullName) ?></div>
        <div class="sidebar-user-role">Sports Centre Admin</div>
      </div>
    </div>

    <nav class="sidebar-nav" aria-label="Admin navigation">
      <a href="<?= e(url('admin/dashboard.php')) ?>" class="sidebar-link <?= nav_active('dashboard.php') ?>">
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4 4h7v7H4V4zm9 0h7v7h-7V4zM4 13h7v7H4v-7zm9 0h7v7h-7v-7z"/></svg>
        <span>Dashboard</span>
      </a>
      <a href="<?= e(url('admin/users.php')) ?>" class="sidebar-link <?= nav_active('users.php') ?>">
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 11a4 4 0 1 0-4-4 4 4 0 0 0 4 4zm-8 0a3 3 0 1 0-3-3 3 3 0 0 0 3 3zm0 2c-2.67 0-8 1.34-8 4v2h10v-2c0-1.5.75-2.75 1.94-3.62A10.2 10.2 0 0 0 8 13zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2c0-2.66-5.33-4-7-4z"/></svg>
        <span>Users</span>
      </a>
      <a href="<?= e(url('admin/equipment.php')) ?>" class="sidebar-link <?= nav_active('equipment.php') ?>">
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 7h-4V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2zM10 5h4v2h-4V5z"/></svg>
        <span>Equipment</span>
      </a>
      <a href="<?= e(url('admin/courts.php')) ?>" class="sidebar-link <?= nav_active('courts.php') ?>">
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V10h14v10z"/></svg>
        <span>Courts</span>
      </a>
      <a href="<?= e(url('admin/dashboard.php#all-requests')) ?>" class="sidebar-link <?= $reqActive ?>">
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2zm-2 10H7v-2h10v2zm-4 4H7v-2h6v2zm4-8H7V7h10v2z"/></svg>
        <span>Requests</span>
      </a>
    </nav>

    <div class="sidebar-footer">
      <a href="<?= e(url('logout.php')) ?>" class="sidebar-logout" data-logout-confirm>
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 17v-3H9v-4h7V7l5 5-5 5M14 2a2 2 0 0 1 2 2v2h-2V4H5v16h9v-2h2v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9z"/></svg>
        <span>Log out</span>
      </a>
    </div>
  </aside>

  <div class="app-content">
    <header class="app-topbar">
      <div class="topbar-left">
        <button type="button" class="sidebar-mobile-toggle" data-sidebar-toggle aria-label="Toggle menu">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <h1 class="topbar-greeting">HELLO, <?= e($firstName) ?>!</h1>
      </div>

      <div class="topbar-right">
        <form method="GET" action="<?= e(url('admin/dashboard.php')) ?>#all-requests" class="topbar-search">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" name="user" placeholder="search requests..." value="<?= e($_GET['user'] ?? '') ?>" aria-label="Search requests">
        </form>

        <a href="<?= e(url('admin/dashboard.php?status=Pending#all-requests')) ?>" class="topbar-icon-btn" title="Pending Requests">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 22a2 2 0 0 0 2-2h-4a2 2 0 0 0 2 2zm6-6V11a6 6 0 0 0-5-5.91V4a1 1 0 0 0-2 0v1.09A6 6 0 0 0 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
          <span class="notif-dot" aria-hidden="true"></span>
        </a>

        <div class="topbar-dropdown" data-topbar-dropdown>
          <button type="button" class="topbar-icon-btn" data-dropdown-toggle aria-haspopup="true" aria-expanded="false" title="Account Menu">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
          </button>
          <div class="topbar-dropdown-menu" role="menu">
            <a href="<?= e(url('admin/profile.php')) ?>" class="topbar-dropdown-item" role="menuitem">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5zm0 2c-4.4 0-8 2.2-8 5v1h16v-1c0-2.8-3.6-5-8-5z"/></svg>
              <span>Profile</span>
            </a>
            <a href="<?= e(url('logout.php')) ?>" class="topbar-dropdown-item is-danger" role="menuitem" data-logout-confirm>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 17v-3H9v-4h7V7l5 5-5 5M14 2a2 2 0 0 1 2 2v2h-2V4H5v16h9v-2h2v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9z"/></svg>
              <span>Log out</span>
            </a>
          </div>
        </div>
      </div>
    </header>
