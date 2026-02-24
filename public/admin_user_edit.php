<?php
/**
 * public/admin_user_edit.php
 * Admin-only page to edit any user's details.
 * Also allows optional password reset for the target user.
 * PROTECTED: requireAdmin() enforced.
 */
session_start();
require_once __DIR__ . '/../components/pdo.php';
require_once __DIR__ . '/../components/auth.php';

requireAdmin();

$pdo = getPDO();

// Validate the ?id= parameter — must be a positive integer
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    setFlash('danger', 'Invalid user ID.');
    header('Location: admin_users.php');
    exit;
}

// Fetch the target user record
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('danger', 'User not found.');
    header('Location: admin_users.php');
    exit;
}

$errors = [];
$form   = $user; // Pre-fill form fields with current DB values

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['email']          = trim($_POST['email']          ?? '');
    $form['firstname']      = trim($_POST['firstname']      ?? '');
    $form['lastname']       = trim($_POST['lastname']       ?? '');
    $form['gender']         = $_POST['gender']              ?? '';
    $form['nationality']    = trim($_POST['nationality']    ?? '');
    $form['contact_number'] = trim($_POST['contact_number'] ?? '');
    $form['role']           = in_array($_POST['role'] ?? '', ['admin', 'user']) ? $_POST['role'] : 'user';

    // Validate required fields
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if ($form['firstname'] === '') $errors[] = 'First name is required.';
    if ($form['lastname'] === '')  $errors[] = 'Last name is required.';

    // Check email uniqueness — exclude the current user's own record
    if (empty($errors)) {
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $chk->execute([$form['email'], $id]);
        if ($chk->fetch()) {
            $errors[] = 'That email address is already in use by another account.';
        }
    }

    // Optional password reset field
    $newPassword = trim($_POST['new_password'] ?? '');
    if ($newPassword !== '' && strlen($newPassword) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    }

    if (empty($errors)) {
        if ($newPassword !== '') {
            // Include password_hash update if a new password was provided
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "UPDATE users
                 SET email=?, firstname=?, lastname=?, gender=?, nationality=?, contact_number=?, role=?, password_hash=?
                 WHERE id=?"
            );
            $stmt->execute([
                $form['email'], $form['firstname'], $form['lastname'],
                $form['gender'], $form['nationality'], $form['contact_number'],
                $form['role'], $hash, $id,
            ]);
        } else {
            // Update without changing password
            $stmt = $pdo->prepare(
                "UPDATE users
                 SET email=?, firstname=?, lastname=?, gender=?, nationality=?, contact_number=?, role=?
                 WHERE id=?"
            );
            $stmt->execute([
                $form['email'], $form['firstname'], $form['lastname'],
                $form['gender'], $form['nationality'], $form['contact_number'],
                $form['role'], $id,
            ]);
        }

        setFlash('success', 'User <strong>' . h($user['username']) . '</strong> was updated successfully.');
        header('Location: admin_users.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit User &mdash; Nepomuceno UMS</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="app-shell">

  <?php include '_sidebar.php'; ?>

  <div class="main-content">

    <div class="topbar">
      <a href="admin_users.php" class="btn btn-sm btn-outline-secondary me-3">
        <i class="bi bi-arrow-left"></i>
      </a>
      <div class="topbar-title">Edit User &mdash; <?= h($user['username']) ?></div>
    </div>

    <div class="page-content">

      <div class="page-header">
        <div class="page-header-left">
          <h1>Edit User Account</h1>
          <p>Modify details for <strong><?= h($user['firstname'] . ' ' . $user['lastname']) ?></strong></p>
        </div>
      </div>

      <?php if (!empty($errors)): ?>
      <div class="alert alert-danger mb-4">
        <strong><i class="bi bi-exclamation-triangle-fill me-2"></i>Please fix the following:</strong>
        <ul class="mb-0 mt-2">
          <?php foreach ($errors as $e): ?>
            <li><?= h($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <div class="card">
        <div class="card-body p-4">
          <form method="POST" novalidate>

            <!-- Section: Account Info -->
            <div class="form-section-title">
              <i class="bi bi-person-badge me-2"></i>Account Information
            </div>
            <div class="row g-3 mb-4">
              <!-- Username is read-only — cannot be changed -->
              <div class="col-md-6">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" value="<?= h($user['username']) ?>" disabled>
                <div class="form-text text-muted">Username cannot be changed.</div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="email">Email Address <span class="text-danger">*</span></label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= h($form['email']) ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="role">Role</label>
                <select id="role" name="role" class="form-select">
                  <option value="user"  <?= $form['role'] === 'user'  ? 'selected' : '' ?>>User</option>
                  <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
              </div>
            </div>

            <!-- Section: Personal Info -->
            <div class="form-section-title">
              <i class="bi bi-person me-2"></i>Personal Information
            </div>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label" for="firstname">First Name <span class="text-danger">*</span></label>
                <input type="text" id="firstname" name="firstname" class="form-control"
                       value="<?= h($form['firstname']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="lastname">Last Name <span class="text-danger">*</span></label>
                <input type="text" id="lastname" name="lastname" class="form-control"
                       value="<?= h($form['lastname']) ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="gender">Gender</label>
                <select id="gender" name="gender" class="form-select">
                  <option value="">&#8212; Select &#8212;</option>
                  <option value="male"   <?= $form['gender'] === 'male'   ? 'selected' : '' ?>>Male</option>
                  <option value="female" <?= $form['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
                  <option value="other"  <?= $form['gender'] === 'other'  ? 'selected' : '' ?>>Other</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="nationality">Nationality</label>
                <input type="text" id="nationality" name="nationality" class="form-control"
                       value="<?= h($form['nationality']) ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label" for="contact_number">Contact Number</label>
                <input type="text" id="contact_number" name="contact_number" class="form-control"
                       value="<?= h($form['contact_number']) ?>">
              </div>
            </div>

            <!-- Section: Optional Password Reset -->
            <div class="form-section-title">
              <i class="bi bi-key me-2"></i>Reset Password
              <span style="font-size:11px; font-weight:400; text-transform:none; letter-spacing:0;">
                &mdash; leave blank to keep current password
              </span>
            </div>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label" for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" class="form-control"
                       placeholder="Min. 8 characters">
              </div>
            </div>

            <!-- Actions -->
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-check-lg me-2"></i>Save Changes
              </button>
              <a href="admin_users.php" class="btn btn-outline-secondary">Cancel</a>
            </div>

          </form>
        </div>
      </div>

    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
