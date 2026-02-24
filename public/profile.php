<?php
/**
 * public/profile.php
 * User profile page — shows and edits the logged-in user's OWN data only.
 *
 * SECURITY: Query is ALWAYS bound to $_SESSION['user_id'].
 * URL ?id= parameters are completely ignored — cannot view/edit other users.
 */
session_start();
require_once __DIR__ . '/../components/pdo.php';
require_once __DIR__ . '/../components/auth.php';

requireLogin(); // Any authenticated user can access this page

$pdo = getPDO();

// ALWAYS use session user ID — never $_GET['id'] — prevents URL manipulation
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$errors  = [];
$success = false;
$form    = $user; // Initialize form with current DB values

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Only allow editing personal (non-sensitive) fields
    // username, email, role are NOT editable from this page
    $form['firstname']      = trim($_POST['firstname']      ?? '');
    $form['lastname']       = trim($_POST['lastname']       ?? '');
    $form['gender']         = $_POST['gender']              ?? '';
    $form['nationality']    = trim($_POST['nationality']    ?? '');
    $form['contact_number'] = trim($_POST['contact_number'] ?? '');

    // Validation
    if ($form['firstname'] === '') $errors[] = 'First name is required.';
    if ($form['lastname'] === '')  $errors[] = 'Last name is required.';

    if (empty($errors)) {
        // Update ONLY own record — WHERE id = session user ID prevents tampering
        $stmt = $pdo->prepare(
            "UPDATE users
             SET firstname=?, lastname=?, gender=?, nationality=?, contact_number=?
             WHERE id=?"
        );
        $stmt->execute([
            $form['firstname'],
            $form['lastname'],
            $form['gender'],
            $form['nationality'],
            $form['contact_number'],
            $_SESSION['user_id'], // Bound to session — not from URL/POST
        ]);

        // Sync session display name
        $_SESSION['firstname'] = $form['firstname'];
        $_SESSION['lastname']  = $form['lastname'];

        $success = true;
        $user = $form; // Refresh displayed data
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My Profile &mdash; Nepomuceno UMS</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="app-shell">

  <?php include '_sidebar.php'; ?>

  <div class="main-content">

    <div class="topbar">
      <div class="topbar-title">
        <i class="bi bi-person-circle me-2" style="color:var(--primary)"></i>My Profile
      </div>
      <span class="topbar-badge">
        <i class="bi bi-person-fill me-1"></i><?= h(ucfirst($user['role'])) ?>
      </span>
    </div>

    <div class="page-content">

      <!-- Profile Header Card -->
      <div class="card mb-4">
        <div class="card-body p-4">
          <div class="d-flex align-items-center gap-4">
            <div class="profile-avatar">
              <?= strtoupper(substr($user['firstname'], 0, 1)) ?>
            </div>
            <div>
              <h2 style="font-size:20px; margin:0 0 4px;">
                <?= h($user['firstname'] . ' ' . $user['lastname']) ?>
              </h2>
              <div style="font-size:13px; color:var(--text-muted);">
                <i class="bi bi-at me-1"></i><?= h($user['username']) ?>
                &nbsp;&bull;&nbsp;
                <i class="bi bi-envelope me-1"></i><?= h($user['email']) ?>
                &nbsp;&bull;&nbsp;
                Member since <?= h(date('F Y', strtotime($user['created_at']))) ?>
              </div>
            </div>
          </div>
        </div>
      </div>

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
        Your profile has been updated successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php endif; ?>

      <div class="row g-4">

        <!-- Profile Edit Form -->
        <div class="col-lg-8">
          <div class="card">
            <div class="card-header">
              <i class="bi bi-pencil me-2"></i>Edit My Details
            </div>
            <div class="card-body p-4">
              <form method="POST" novalidate>

                <!-- Read-only fields — these cannot be edited from this page -->
                <div class="form-section-title">
                  <i class="bi bi-lock me-2"></i>Account Details <span style="font-size:11px; font-weight:400;">(read&ndash;only)</span>
                </div>
                <div class="row g-3 mb-4">
                  <div class="col-md-6">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" value="<?= h($user['username']) ?>" disabled>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="text" class="form-control" value="<?= h($user['email']) ?>" disabled>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Role</label>
                    <input type="text" class="form-control" value="<?= h(ucfirst($user['role'])) ?>" disabled>
                  </div>
                </div>

                <!-- Editable personal fields -->
                <div class="form-section-title">
                  <i class="bi bi-person me-2"></i>Personal Information
                </div>
                <div class="row g-3 mb-4">
                  <div class="col-md-6">
                    <label class="form-label" for="firstname">
                      First Name <span class="text-danger">*</span>
                    </label>
                    <input type="text" id="firstname" name="firstname" class="form-control"
                           value="<?= h($form['firstname']) ?>" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="lastname">
                      Last Name <span class="text-danger">*</span>
                    </label>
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

                <div class="d-flex gap-2">
                  <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-2"></i>Save Changes
                  </button>
                </div>

              </form>
            </div>
          </div>
        </div>

        <!-- Quick Links Sidebar -->
        <div class="col-lg-4">
          <div class="card">
            <div class="card-header"><i class="bi bi-gear me-2"></i>Account Actions</div>
            <div class="card-body p-3">
              <a href="change_password.php"
                 class="d-flex align-items-center gap-3 p-3 rounded text-decoration-none mb-2"
                 style="border:1px solid var(--border); transition:background .2s;"
                 onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
                <div style="width:36px;height:36px;background:#eff6ff;border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--primary);font-size:16px;">
                  <i class="bi bi-key-fill"></i>
                </div>
                <div>
                  <div style="font-weight:600; font-size:14px; color:var(--text-main);">Change Password</div>
                  <div style="font-size:12px; color:var(--text-muted);">Update your login password</div>
                </div>
                <i class="bi bi-chevron-right ms-auto" style="color:var(--text-light);"></i>
              </a>
              <a href="logout.php"
                 class="d-flex align-items-center gap-3 p-3 rounded text-decoration-none"
                 style="border:1px solid var(--border); transition:background .2s;"
                 onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background=''">
                <div style="width:36px;height:36px;background:#fef2f2;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#dc2626;font-size:16px;">
                  <i class="bi bi-box-arrow-left"></i>
                </div>
                <div>
                  <div style="font-weight:600; font-size:14px; color:#dc2626;">Sign Out</div>
                  <div style="font-size:12px; color:var(--text-muted);">End your current session</div>
                </div>
                <i class="bi bi-chevron-right ms-auto" style="color:var(--text-light);"></i>
              </a>
            </div>
          </div>
        </div>

      </div><!-- /row -->
    </div><!-- /page-content -->
  </div><!-- /main-content -->
</div><!-- /app-shell -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
