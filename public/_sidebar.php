<?php
/**
 * public/_sidebar.php
 * Shared sidebar navigation — included on all authenticated pages.
 * Requires session to be started and user to be logged in before including.
 *
 * Determines active link by comparing current filename with basename(__FILE__).
 */

// Get current page filename for active state highlighting
$currentPage = basename($_SERVER['PHP_SELF']);

// Get user display info from session (already validated by requireLogin/requireAdmin)
$firstName = h($_SESSION['firstname'] ?? '');
$lastName  = h($_SESSION['lastname']  ?? '');
$role      = h($_SESSION['role']      ?? '');

// First letter of first name for avatar
$avatarLetter = strtoupper(substr($_SESSION['firstname'] ?? 'U', 0, 1));
?>

<aside class="sidebar" id="sidebar">

  <!-- ── Brand ───────────────────────────────────────────── -->
  <div class="sidebar-brand">
    <div class="brand-icon">
      <i class="bi bi-shield-lock-fill"></i>
    </div>
    <div>
      <div class="brand-text">User Management System</div>
    </div>
  </div>

  <!-- ── Admin Navigation ─────────────────────────────────── -->
  <?php if ($_SESSION['role'] === 'admin'): ?>

    <div class="sidebar-section">Main Menu</div>
    <ul class="sidebar-nav">
      <li>
        <a href="admin_users.php" class="<?= in_array($currentPage, ['admin_users.php']) ? 'active' : '' ?>">
          <i class="bi bi-speedometer2"></i> Dashboard
        </a>
      </li>
      <li>
        <a href="admin_users.php" class="<?= in_array($currentPage, ['admin_users.php', 'admin_user_edit.php']) ? 'active' : '' ?>">
          <i class="bi bi-people-fill"></i> Users
        </a>
      </li>
    </ul>

    <div class="sidebar-section">Actions</div>
    <ul class="sidebar-nav">
      <li>
        <a href="admin_user_create.php" class="<?= $currentPage === 'admin_user_create.php' ? 'active' : '' ?>">
          <i class="bi bi-person-plus-fill"></i> Add User
        </a>
      </li>
    </ul>

    <div class="sidebar-section">Account</div>
    <ul class="sidebar-nav">
      <li>
        <a href="profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">
          <i class="bi bi-person-circle"></i> Profile
        </a>
      </li>
    </ul>

  <?php else: ?>
  <!-- ── User Navigation ──────────────────────────────────── -->

    <div class="sidebar-section">My Account</div>
    <ul class="sidebar-nav">
      <li>
        <a href="profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">
          <i class="bi bi-person-circle"></i> My Profile
        </a>
      </li>
      <li>
        <a href="change_password.php" class="<?= $currentPage === 'change_password.php' ? 'active' : '' ?>">
          <i class="bi bi-key-fill"></i> Change Password
        </a>
      </li>
    </ul>

  <?php endif; ?>

  <!-- ── Sidebar User Card ────────────────────────────────── -->
  <div class="sidebar-user">
    <div class="sidebar-user-card">
      <div class="sidebar-avatar"><?= $avatarLetter ?></div>
      <div class="sidebar-user-info">
        <div class="user-name"><?= $firstName ?> <?= $lastName ?></div>
        <div class="user-role"><?= ucfirst($role) ?></div>
      </div>
    </div>
    <!-- Logout button -->
    <a href="logout.php" class="sidebar-logout">
      <i class="bi bi-box-arrow-left"></i> Logout
    </a>
  </div>

</aside>
