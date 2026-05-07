<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (moht_is_logged_in()) {
    moht_redirect(moht_base_path() . '/dashboard/index.php');
}

$basePath = moht_base_path();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    moht_require_csrf();

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } else {
        $pdo = moht_db();
        $stmt = $pdo->prepare('
          SELECT id, email, password_hash, full_name, role, active_status, deleted_at
          FROM users
          WHERE email = :email
          LIMIT 1
        ');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (
            !$user
            || $user['deleted_at'] !== null
            || !(int)$user['active_status']
            || !password_verify($password, (string)$user['password_hash'])
        ) {
            $error = 'Invalid credentials.';
            moht_audit($pdo, null, 'login_failed', 'user', null, ['email' => $email]);
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['email'] = (string)$user['email'];
            $_SESSION['full_name'] = (string)($user['full_name'] ?? '');
            $_SESSION['role'] = (string)$user['role'];
            $_SESSION['__regen_at'] = time();

            moht_audit($pdo, (int)$user['id'], 'login', 'user', (int)$user['id']);
            moht_redirect($basePath . '/dashboard/index.php');
        }
    }
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
  <meta name="base-path" content="<?php echo htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8'); ?>">
  <title>Login - Mental Health Outreach Tracker</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?php echo $basePath; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-7 col-lg-5">
      <div class="card card-soft p-4">
        <h1 class="h4 fw-bold mb-3">Mental Health Outreach Tracker</h1>
        <p class="text-muted mb-4">Sign in to continue.</p>

        <?php if ($error !== ''): ?>
          <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <form method="post" class="needs-validation" novalidate data-moht="ajax-login-form" data-endpoint="<?php echo $basePath; ?>/ajax/login_handler.php">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

          <div class="mb-3">
            <label class="form-label">Email</label>
            <input class="form-control" type="email" name="email" required autocomplete="username" value="<?php echo htmlspecialchars((string)($_POST['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            <div class="invalid-feedback">Email is required.</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Password</label>
            <input class="form-control" type="password" name="password" required autocomplete="current-password">
            <div class="invalid-feedback">Password is required.</div>
          </div>

          <button class="btn btn-primary w-100" type="submit">Login</button>
        </form>

        <div class="mt-3 small text-muted">
          Ask an administrator to create your account.
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo $basePath; ?>/assets/js/app.js"></script>
</body>
</html>
