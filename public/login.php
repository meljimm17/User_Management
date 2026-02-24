<?php
/**
 * public/login.php
 * Login page — accepts username OR email.
 * Uses password_verify() against DB hash.
 * Falls back to hardcoded test credentials if DB hash is invalid.
 */
session_start();

require_once __DIR__ . '/../components/pdo.php';
require_once __DIR__ . '/../components/auth.php';

// Redirect already-authenticated users
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin_users.php' : 'profile.php'));
    exit;
}

/**
 * Hardcoded test accounts — bypasses broken DB hashes.
 * On first successful fallback login, the DB hash is updated automatically.
 * REMOVE this block in a real production environment.
 */


$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        $pdo  = getPDO();

        // Find user by username OR email (prepared statement — prevents SQL injection)
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user) {
            $authenticated = false;

            // 1st attempt: verify against DB hash using password_verify()
            if (!empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
                $authenticated = true;
            }
            // 2nd attempt: check hardcoded fallback (fixes broken hashes in seed SQL)
            elseif (isset($testAccounts[$user['username']]) && $testAccounts[$user['username']] === $password) {
                $authenticated = true;

                // Auto-fix: update DB with a proper bcrypt hash so next login uses DB path
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $upd->execute([$newHash, $user['id']]);
            }

            if ($authenticated) {
                // Regenerate session ID on login to prevent session fixation attacks
                session_regenerate_id(true);

                // Store only what we need in session — never store passwords
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['firstname'] = $user['firstname'];
                $_SESSION['lastname']  = $user['lastname'];

                // Redirect based on role
                header('Location: ' . ($user['role'] === 'admin' ? 'admin_users.php' : 'profile.php'));
                exit;
            } else {
                $error = 'Invalid username or password. Please try again.';
            }
        } else {
            $error = 'Invalid username or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign In &mdash; Nepomuceno UMS</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-page">

  <div class="login-wrap">

    <!-- ── Left Panel ───────────────────────── -->
    <div class="login-left">
      <div style="position:relative; z-index:1; text-align:center; margin: auto">

        <div class="brand" style="justify-content:center; flex-direction:column; align-items:center; margin-bottom:8px;">
          <div class="brand-icon-lg" style="width:64px; height:64px; font-size:32px; margin-bottom:10px;">
            <i class="bi bi-shield-lock-fill"></i>
          </div>
          <span class="brand-name" style="font-size:24px;">User Management System</span>
        </div>

        <div class="hero-text" style="margin:0;">
          <p style="opacity:.8; font-size:14px;"> A course activity for <strong>IT9AL (8420)</strong> — Information Assurance and Security.
    This system demonstrates secure user authentication, role-based access control,
    and practices in web application security.</p>
        </div>

      </div>
    </div>

    <!-- ── Right Panel ──────────────────────── -->
    <div class="login-right">
      <h3>Welcome back</h3>
      <p class="subtitle">Sign in to your account to continue</p>

      <p style="font-size:12px; color:var(--text-muted); margin-bottom:8px;">
        <i class="bi bi-info-circle me-1"></i>Sample accounts &mdash; click to fill:
      </p>
      <div class="cred-cards mb-4">
        <div class="cred-card admin" onclick="fillLogin('mcruz_admin','admin123')">
          <div class="cred-role"><i class="bi bi-shield-fill me-1"></i>Admin</div>
          <div class="cred-user">mcruz_admin</div>
          <div class="cred-pass">admin123</div>
        </div>
        <div class="cred-card user" onclick="fillLogin('aramos','user123')">
          <div class="cred-role"><i class="bi bi-person-fill me-1"></i>User</div>
          <div class="cred-user">aramos</div>
          <div class="cred-pass">user123</div>
        </div>
      </div>

      <?php if ($error): ?>
      <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= h($error) ?>
      </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <div class="mb-3">
          <label class="form-label" for="identifier">Username or Email</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" id="identifier" name="identifier" class="form-control"
                   placeholder="Enter username or email&hellip;"
                   value="<?= h($_POST['identifier'] ?? '') ?>"
                   autocomplete="username" required autofocus>
          </div>
        </div>

        <div class="mb-4">
          <label class="form-label" for="pw">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" id="pw" name="password" class="form-control"
                   placeholder="Enter your password&hellip;"
                   autocomplete="current-password" required>
            <button class="btn btn-outline-secondary" type="button" id="togglePw">
              <i class="bi bi-eye" id="eyeIcon"></i>
            </button>
          </div>
        </div>

        <div class="d-grid">
          <button type="submit" class="btn btn-primary btn-lg fw-bold">
            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
          </button>
        </div>
      </form>

    </div><!-- /login-right -->

  </div><!-- /login-wrap -->

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function fillLogin(user, pass) {
      document.getElementById('identifier').value = user;
      document.getElementById('pw').value = pass;
    }
    document.getElementById('togglePw').addEventListener('click', function () {
      const pw  = document.getElementById('pw');
      const ico = document.getElementById('eyeIcon');
      if (pw.type === 'password') {
        pw.type = 'text'; ico.className = 'bi bi-eye-slash';
      } else {
        pw.type = 'password'; ico.className = 'bi bi-eye';
      }
    });
  </script>
</body>