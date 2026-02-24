<?php
/**
 * public/admin_user_create.php
 * Admin-only page to create a new user account.
 * PROTECTED: requireAdmin() blocks non-admin access.
 */
session_start();
require_once __DIR__ . '/../components/pdo.php';
require_once __DIR__ . '/../components/auth.php';

requireAdmin();

$errors = [];
// Default form values
$form = [
    'username'       => '',
    'email'          => '',
    'firstname'      => '',
    'lastname'       => '',
    'gender'         => '',
    'nationality'    => '',
    'contact_number' => '',
    'role'           => 'user',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize all inputs with trim() — h() is only for output
    $form['username']       = trim($_POST['username']       ?? '');
    $form['email']          = trim($_POST['email']          ?? '');
    $form['firstname']      = trim($_POST['firstname']      ?? '');
    $form['lastname']       = trim($_POST['lastname']       ?? '');
    $form['gender']         = $_POST['gender']              ?? '';
    $form['nationality']    = trim($_POST['nationality']    ?? '');
    $form['contact_number'] = trim($_POST['contact_number'] ?? '');
    $form['role']           = in_array($_POST['role'] ?? '', ['admin', 'user']) ? $_POST['role'] : 'user';
    $password               = $_POST['password']         ?? '';
    $confirm                = $_POST['confirm_password'] ?? '';

    // Validation
    if ($form['username'] === '')  $errors[] = 'Username is required.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if ($form['firstname'] === '') $errors[] = 'First name is required.';
    if ($form['lastname'] === '')  $errors[] = 'Last name is required.';
    if (strlen($password) < 8)    $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm)   $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $pdo = getPDO();

        // Check for duplicate username or email (prepared statement)
        $chk = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $chk->execute([$form['username'], $form['email']]);

        if ($chk->fetch()) {
            $errors[] = 'Username or email is already in use.';
        } else {
            // Hash password with bcrypt before storing — NEVER store plain text
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "INSERT INTO users
                    (username, email, password_hash, role, firstname, lastname, gender, nationality, contact_number)
                 VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $form['username'],
                $form['email'],
                $hash,
                $form['role'],
                $form['firstname'],
                $form['lastname'],
                $form['gender'],
                $form['nationality'],
                $form['contact_number'],
            ]);

            setFlash('success', 'User <strong>' . h($form['username']) . '</strong> was created successfully.');
            header('Location: admin_users.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Add User &mdash; Nepomuceno UMS</title>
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
      <div class="topbar-title">Add New User</div>
    </div>

    <div class="page-content">

      <div class="page-header">
        <div class="page-header-left">
          <h1>Create User Account</h1>
          <p>Fill in the details below to add a new user to the system</p>
        </div>
      </div>

      <?php if (!empty($errors)): ?>
      <div class="alert alert-danger mb-4">
        <strong><i class="bi bi-exclamation-triangle-fill me-2"></i>Please fix the following errors:</strong>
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
              <div class="col-md-6">
                <label class="form-label" for="username">Username <span class="text-danger">*</span></label>
                <input type="text" id="username" name="username" class="form-control"
                       value="<?= h($form['username']) ?>" placeholder="e.g. jdoe_2024" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="email">Email Address <span class="text-danger">*</span></label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= h($form['email']) ?>" placeholder="user@example.com" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="password">Password <span class="text-danger">*</span></label>
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="Minimum 8 characters" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="confirm_password">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                       placeholder="Re-enter password" required>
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
                       value="<?= h($form['nationality']) ?>" placeholder="e.g. Filipino">
              </div>
              <div class="col-md-4">
                <label class="form-label" for="contact_number">Contact Number</label>
                <input type="text" id="contact_number" name="contact_number" class="form-control"
                       value="<?= h($form['contact_number']) ?>" placeholder="e.g. 09171234567">
              </div>
            </div>

            <!-- Actions -->
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-check-lg me-2"></i>Create User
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
