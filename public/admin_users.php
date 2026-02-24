<?php
/**
 * public/admin_users.php
 * Admin dashboard — lists all users with search, stats, and CRUD actions.
 * PROTECTED: Admin only. Regular users are blocked via requireAdmin().
 */
session_start();
require_once __DIR__ . '/../components/pdo.php';
require_once __DIR__ . '/../components/auth.php';

// Block non-admin users (redirect or 403)
requireAdmin();

$pdo    = getPDO();
$search = trim($_GET['search'] ?? '');

/**
 * Build query — use prepared statements to prevent SQL injection.
 * LIKE wildcards are safe here because they're bound as parameters.
 */
if ($search !== '') {
    $stmt = $pdo->prepare(
        "SELECT * FROM users
         WHERE username LIKE ? OR email LIKE ? OR firstname LIKE ? OR lastname LIKE ?
         ORDER BY id DESC"
    );
    $like = "%{$search}%";
    $stmt->execute([$like, $like, $like, $like]);
} else {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
}

$users = $stmt->fetchAll();

// Count stats for summary cards
$totalUsers  = count($users);
$totalAdmins = count(array_filter($users, fn($u) => $u['role'] === 'admin'));
$totalRegular = $totalUsers - $totalAdmins;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Users &mdash; UMS</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="app-shell">

  <!-- ── Sidebar ─────────────────────────────────────────── -->
  <?php include '_sidebar.php'; ?>

  <!-- ── Main Content ────────────────────────────────────── -->
  <div class="main-content">

    <!-- Top Bar -->
    <div class="topbar">
      <div class="topbar-title">
        <i class="bi bi-people-fill me-2" style="color:var(--primary)"></i>
        User Management
      </div>
      <span class="topbar-badge">
        <i class="bi bi-shield-fill-check"></i> Admin Panel
      </span>
      <span style="font-size:13px; color:var(--text-muted);">
        <?= h($_SESSION['firstname']) ?> <?= h($_SESSION['lastname']) ?>
      </span>
    </div>

    <!-- Page Content -->
    <div class="page-content">

      <!-- Flash Message -->
      <?php renderFlash(); ?>

      <!-- Page Header -->
      <div class="page-header">
        <div class="page-header-left">
          <h1>All Users</h1>
          <p>Manage accounts, roles, and access permissions</p>
        </div>
        <a href="admin_user_create.php" class="btn btn-primary">
          <i class="bi bi-person-plus-fill me-2"></i>Add New User
        </a>
      </div>

      <!-- Stats Row -->
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-people-fill"></i></div>
            <div>
              <div class="stat-value"><?= $totalUsers ?></div>
              <div class="stat-label">Total Users</div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="stat-card">
            <div class="stat-icon sky"><i class="bi bi-shield-fill"></i></div>
            <div>
              <div class="stat-value"><?= $totalAdmins ?></div>
              <div class="stat-label">Administrators</div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-person-fill"></i></div>
            <div>
              <div class="stat-value"><?= $totalRegular ?></div>
              <div class="stat-label">Regular Users</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Search Bar (with HTML special characters in placeholder) -->
      <form method="GET" id="searchForm">
        <div class="search-bar">
          <i class="bi bi-search search-icon"></i>
          <input
            type="text"
            name="search"
            id="searchInput"
            placeholder="Search by name, username or email&hellip;"
            value="<?= h($search) ?>"
            autocomplete="off">

          <?php if ($search): ?>
            <!-- Clear search — HTML entity for times symbol &times; -->
            <a href="admin_users.php" class="btn btn-sm btn-outline-secondary" title="Clear search &times;">
              Clear &times;
            </a>
          <?php else: ?>
            <button type="submit" class="btn btn-sm btn-primary">
              Search &rarr;
            </button>
          <?php endif; ?>
        </div>
      </form>

      <!-- Users Table -->
      <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
          <span><i class="bi bi-table me-2"></i>User List</span>
          <?php if ($search): ?>
            <small class="text-muted">
              Showing results for &ldquo;<?= h($search) ?>&rdquo; &mdash; <?= $totalUsers ?> found
            </small>
          <?php endif; ?>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>User</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Gender</th>
                  <th>Nationality</th>
                  <th>Contact</th>
                  <th>Created</th>
                  <th class="text-center">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($users)): ?>
                <tr>
                  <td colspan="9" class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                    No users found matching &ldquo;<?= h($search) ?>&rdquo;
                  </td>
                </tr>
                <?php else: foreach ($users as $u): ?>
                <tr>
                  <!-- ID -->
                  <td style="color:var(--text-muted); font-size:12px;"><?= h($u['id']) ?></td>

                  <!-- User Cell with avatar + name + username -->
                  <td>
                    <div class="user-cell">
                      <div class="table-avatar">
                        <?= strtoupper(substr($u['firstname'], 0, 1)) ?>
                      </div>
                      <div>
                        <!-- h() escapes all output — prevents XSS -->
                        <div class="user-name"><?= h($u['firstname'] . ' ' . $u['lastname']) ?></div>
                        <div class="user-username">@<?= h($u['username']) ?></div>
                      </div>
                    </div>
                  </td>

                  <td><?= h($u['email']) ?></td>

                  <!-- Role badge -->
                  <td>
                    <span class="badge-role <?= $u['role'] === 'admin' ? 'badge-admin' : 'badge-user' ?>">
                      <?= h($u['role']) ?>
                    </span>
                  </td>

                  <td><?= h(ucfirst($u['gender'] ?? '&mdash;')) ?></td>
                  <td><?= h($u['nationality'] ?? '&mdash;') ?></td>
                  <td><?= h($u['contact_number'] ?? '&mdash;') ?></td>
                  <td style="font-size:12px; color:var(--text-muted);">
                    <?= h(date('M d, Y', strtotime($u['created_at']))) ?>
                  </td>

                  <!-- Action Buttons -->
                  <td class="text-center">
                    <div class="d-flex gap-1 justify-content-center">

                      <!-- Edit button -->
                      <a href="admin_user_edit.php?id=<?= $u['id'] ?>"
                         class="btn-action edit"
                         title="Edit <?= h($u['username']) ?>">
                        <i class="bi bi-pencil-fill"></i>
                      </a>

                      <!-- Delete button — disabled for own account to prevent self-deletion -->
                      <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <a href="admin_user_delete.php?id=<?= $u['id'] ?>"
                           class="btn-action del"
                           title="Delete <?= h($u['username']) ?>"
                           onclick="return confirm('Delete user \u201C<?= h(addslashes($u['username'])) ?>\u201D?\nThis action cannot be undone.')">
                          <i class="bi bi-trash-fill"></i>
                        </a>
                      <?php else: ?>
                        <!-- Disabled trash — cannot delete yourself -->
                        <span class="btn-action disabled" title="Cannot delete your own account &mdash; you are logged in as this user">
                          <i class="bi bi-trash"></i>
                        </span>
                      <?php endif; ?>

                    </div>
                  </td>
                </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <!-- /card -->

    </div><!-- /page-content -->
  </div><!-- /main-content -->
</div><!-- /app-shell -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Live search on keyup — submit form after short debounce
  let debounceTimer;
  document.getElementById('searchInput').addEventListener('keyup', function () {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      document.getElementById('searchForm').submit();
    }, 500);
  });
</script>
</body>
</html>
