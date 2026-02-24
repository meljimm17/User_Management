<?php
/**
 * public/change_password.php
 * Allows a logged-in user to change their OWN password.
 * Verifies current password before allowing the update.
 * PROTECTED: requireLogin() — any authenticated user can access this.
 */
session_start();
require_once __DIR__ . '/../components/pdo.php';
require_once __DIR__ . '/../components/auth.php';

requireLogin();

$pdo     = getPDO();
$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Basic presence validation
    if ($current === '' || $new === '' || $confirm === '') {
        $errors[] = 'All fields are required.';
    } elseif (strlen($new) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    } elseif ($new !== $confirm) {
        $errors[] = 'New passwords do not match.';
    } else {
        // Fetch only the hash column — minimum data exposure
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]); // Always from session — not URL
        $row = $stmt->fetch();

        // Verify current password against stored bcrypt hash
        if (!$row || !password_verify($current, $row['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        } else {
            // Hash new password with bcrypt before storing
            $hash = password_hash($new, PASSWORD_DEFAULT);

            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([$hash, $_SESSION['user_id']]); // Bound to session user only

            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Change Password &mdash; Nepomuceno UMS</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="app-shell">

  <?php include '_sidebar.php'; ?>

  <div class="main-content">

    <div class="topbar">
      <a href="profile.php" class="btn btn-sm btn-outline-secondary me-3">
        <i class="bi bi-arrow-left"></i>
      </a>
      <div class="topbar-title">
        <i class="bi bi-key-fill me-2" style="color:var(--primary)"></i>Change Password
      </div>
    </div>

    <div class="page-content">

      <div class="page-header">
        <div class="page-header-left">
          <h1>Change Password</h1>
          <p>Update your account password &mdash; you must know your current password to proceed</p>
        </div>
      </div>

      <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">

          <?php if (!empty($errors)): ?>
          <div class="alert alert-danger mb-4">
            <ul class="mb-0">
              <?php foreach ($errors as $e): ?>
                <li><?= h($e) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <?php endif; ?>

          <?php if ($success): ?>
          <div class="alert alert-success alert-dismissible fade show mb-4">
            <i class="bi bi-check-circle-fill me-2"></i>
            Password changed successfully. Your new password is now active.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
          <?php endif; ?>

          <div class="card">
            <div class="card-header">
              <i class="bi bi-shield-lock me-2"></i>Update Password
            </div>
            <div class="card-body p-4">
              <form method="POST" novalidate>

                <div class="mb-3">
                  <label class="form-label" for="current_password">
                    Current Password <span class="text-danger">*</span>
                  </label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password"
                           id="current_password"
                           name="current_password"
                           class="form-control"
                           placeholder="Enter your current password&hellip;"
                           required>
                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label" for="new_password">
                    New Password <span class="text-danger">*</span>
                  </label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input type="password"
                           id="new_password"
                           name="new_password"
                           class="form-control"
                           placeholder="Minimum 8 characters&hellip;"
                           required>
                  </div>
                  <div class="form-text">Use at least 8 characters with a mix of letters and numbers.</div>
                </div>

                <div class="mb-4">
                  <label class="form-label" for="confirm_password">
                    Confirm New Password <span class="text-danger">*</span>
                  </label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input type="password"
                           id="confirm_password"
                           name="confirm_password"
                           class="form-control"
                           placeholder="Re-enter your new password&hellip;"
                           required>
                  </div>
                </div>

                <div class="d-grid">
                  <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-shield-check me-2"></i>Update Password
                  </button>
                </div>

              </form>
            </div>
          </div>

        </div>
      </div>

    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
