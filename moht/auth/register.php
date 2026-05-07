<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';

moht_require_role(['admin']);

$pdo = moht_db();
$actor = moht_current_user();
$basePath = moht_base_path();

$error = '';
$success = moht_flash_get('success') ?? '';

$email = '';
$fullName = '';
$role = 'officer';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    moht_require_csrf();

    $email = trim((string)($_POST['email'] ?? ''));
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $role = (string)($_POST['role'] ?? 'officer');

    if ($email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Valid email and password are required.';
    } elseif (!in_array($role, ['admin', 'officer', 'supervisor'], true)) {
        $error = 'Invalid role.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('
              INSERT INTO users (email, password_hash, full_name, role, active_status)
              VALUES (:email, :password_hash, :full_name, :role, 1)
            ');
            $stmt->execute([
                ':email' => $email,
                ':password_hash' => $hash,
                ':full_name' => $fullName !== '' ? $fullName : null,
                ':role' => $role,
            ]);

            $newId = (int)$pdo->lastInsertId();
            moht_audit($pdo, $actor ? (int)$actor['id'] : null, 'create', 'user', $newId, ['email' => $email, 'role' => $role]);

            moht_flash_set('success', 'User created.');
            moht_redirect($basePath . '/users/index.php');
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $error = 'Email already exists.';
            } else {
                $error = 'Failed to create user.';
            }
        }
    }
}

$pageTitle = 'Register User';
$activeNav = 'users';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<?php if ($success !== ''): ?>
  <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 fw-bold mb-0">Register User</h1>
  <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/users/index.php">Back</a>
</div>

<form class="card card-soft p-3 needs-validation" method="post" novalidate>
  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

  <div class="row g-2">
    <div class="col-12 col-lg-5">
      <label class="form-label">Email</label>
      <input class="form-control" type="email" name="email" required value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
      <div class="invalid-feedback">Enter a valid email.</div>
    </div>
    <div class="col-12 col-lg-4">
      <label class="form-label">Full Name (optional)</label>
      <input class="form-control" name="full_name" value="<?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-lg-3">
      <label class="form-label">Role</label>
      <select class="form-select" name="role" required>
        <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
        <option value="officer" <?php echo $role === 'officer' ? 'selected' : ''; ?>>Officer</option>
        <option value="supervisor" <?php echo $role === 'supervisor' ? 'selected' : ''; ?>>Supervisor</option>
      </select>
      <div class="invalid-feedback">Role is required.</div>
    </div>
    <div class="col-12 col-lg-4">
      <label class="form-label">Password</label>
      <input class="form-control" type="password" name="password" required minlength="8" autocomplete="new-password">
      <div class="invalid-feedback">Password must be at least 8 characters.</div>
    </div>
    <div class="col-12 mt-2">
      <button class="btn btn-primary" type="submit">Create User</button>
    </div>
  </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
