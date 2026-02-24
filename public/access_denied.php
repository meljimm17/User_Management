<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>403 &mdash; Access Denied</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="css/style.css">
  <style>
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--body-bg);
    }
    .error-card {
      text-align: center;
      max-width: 420px;
      padding: 48px 40px;
      background: #fff;
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow);
      border: 1px solid var(--border);
    }
    .error-icon {
      width: 80px;
      height: 80px;
      background: #fef2f2;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 24px;
      font-size: 36px;
      color: #dc2626;
    }
  </style>
</head>
<body>
  <div class="error-card">
    <div class="error-icon"><i class="bi bi-shield-x-fill"></i></div>
    <h2 style="font-family:'DM Sans',sans-serif; font-weight:700; font-size:20px; margin-bottom:8px;">
      Access Denied
    </h2>
    <p style="color:var(--text-muted); font-size:14px; margin-bottom:24px;">
      You don&rsquo;t have permission to view this page.
      This incident may be logged.
    </p>
    <a href="profile.php" class="btn btn-primary">
      <i class="bi bi-arrow-left me-2"></i>Go to My Profile
    </a>
  </div>
</body>
</html>
