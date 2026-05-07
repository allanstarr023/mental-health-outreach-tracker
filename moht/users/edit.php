<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

moht_require_role(['admin']);

$pdo = moht_db();
$actor = moht_current_user();
$basePath = moht_base_path();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid user.');
}

$stmt = $pdo->prepare('SELECT id, email, full_name, role, active_status, deleted_at FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$userRow = $stmt->fetch();
if (!$userRow) {
    http_response_code(404);
    exit('User not found.');
}

$error = '';
$success = moht_flash_get('success') ?? '';

$role = (string)$userRow['role'];
$active = (int)$userRow['active_status'] === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    moht_require_csrf();

    $role = (string)($_POST['role'] ?? $role);
    $active = (string)($_POST['active'] ?? '') === '1';
    $newPassword = (string)($_POST['new_password'] ?? '');

    if (!in_array($role, ['admin', 'officer', 'supervisor'], true)) {
        $error = 'Invalid role.';
    } elseif ($newPassword !== '' && strlen($newPassword) < 8) {
        $error = 'New password must be at least 8 characters.';
    } else {
        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare('UPDATE users SET role = :role, active_status = :active_status WHERE id = :id');
            $upd->execute([':role' => $role, ':active_status' => $active ? 1 : 0, ':id' => $id]);

            if ($newPassword !== '') {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $pwd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
                $pwd->execute([':hash' => $hash, ':id' => $id]);
            }

            $pdo->commit();

            moht_audit(
                $pdo,
                $actor ? (int)$actor['id'] : null,
                'update',
                'user',
                $id,
                ['role' => $role, 'active_status' => $active ? 1 : 0, 'password_reset' => $newPassword !== '' ? 1 : 0]
            );

            moht_flash_set('success', 'User updated.');
            moht_redirect($basePath . '/users/edit.php?id=' . $id);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Failed to update user.';
        }
    }
}

$pageTitle = 'Edit User';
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
  <h1 class="h4 fw-bold mb-0">Edit User</h1>
  <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/users/index.php">Back</a>
</div>

<div class="card card-soft p-3">
  <div class="mb-2"><span class="text-muted">Email:</span> <span class="fw-semibold"><?php echo htmlspecialchars((string)$userRow['email'], ENT_QUOTES, 'UTF-8'); ?></span></div>
  <div class="mb-3"><span class="text-muted">Name:</span> <?php echo htmlspecialchars((string)($userRow['full_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>

  <form method="post" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
    <div class="row g-2">
      <div class="col-12 col-lg-4">
        <label class="form-label">Role</label>
        <select class="form-select" name="role" required>
          <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
          <option value="officer" <?php echo $role === 'officer' ? 'selected' : ''; ?>>Officer</option>
          <option value="supervisor" <?php echo $role === 'supervisor' ? 'selected' : ''; ?>>Supervisor</option>
        </select>
        <div class="invalid-feedback">Role is required.</div>
      </div>
      <div class="col-12 col-lg-4">
        <label class="form-label">Active</label>
        <select class="form-select" name="active" required>
          <option value="1" <?php echo $active ? 'selected' : ''; ?>>Active</option>
          <option value="0" <?php echo !$active ? 'selected' : ''; ?>>Disabled</option>
        </select>
        <div class="invalid-feedback">Status is required.</div>
      </div>
      <div class="col-12 col-lg-4">
        <label class="form-label">Reset Password (optional)</label>
        <input class="form-control" type="password" name="new_password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep">
        <div class="form-text">Minimum 8 characters if provided.</div>
      </div>
      <div class="col-12 mt-2">
        <button class="btn btn-primary" type="submit">Save</button>
      </div>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
