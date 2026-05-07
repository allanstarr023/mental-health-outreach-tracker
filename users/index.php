<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

moht_require_login();
moht_require_role(['admin']);

$pdo = moht_db();
$user = moht_current_user();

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
              INSERT INTO users (email, password_hash, full_name, role, active)
              VALUES (:email, :password_hash, :full_name, :role, 1)
            ');
            $stmt->execute([
                ':email' => $email,
                ':password_hash' => $hash,
                ':full_name' => $fullName !== '' ? $fullName : null,
                ':role' => $role,
            ]);

            $newId = (int)$pdo->lastInsertId();
            moht_audit($pdo, $user ? (int)$user['id'] : null, 'create', 'user', $newId, ['email' => $email, 'role' => $role]);
            moht_flash_set('success', 'User created.');
            moht_redirect('/mental-health-outreach-tracker/users/index.php');
        } catch (PDOException $e) {
            if ((int)$e->errorInfo[1] === 1062) {
                $error = 'Email already exists.';
            } else {
                $error = 'Failed to create user.';
            }
        }
    }
}

$listStmt = $pdo->prepare('SELECT id, email, full_name, role, active, created_at FROM users ORDER BY created_at DESC LIMIT 500');
$listStmt->execute();
$users = $listStmt->fetchAll();

$pageTitle = 'Users';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<?php if ($success !== ''): ?>
  <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-12 col-xl-5">
    <div class="card card-soft p-3">
      <h1 class="h5 fw-bold mb-2">Create User</h1>
      <form method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

        <div class="mb-2">
          <label class="form-label">Email</label>
          <input class="form-control" type="email" name="email" required value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="mb-2">
          <label class="form-label">Full Name (optional)</label>
          <input class="form-control" name="full_name" value="<?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="mb-2">
          <label class="form-label">Role</label>
          <select class="form-select" name="role" required>
            <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
            <option value="officer" <?php echo $role === 'officer' ? 'selected' : ''; ?>>Officer</option>
            <option value="supervisor" <?php echo $role === 'supervisor' ? 'selected' : ''; ?>>Supervisor</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input class="form-control" type="password" name="password" required autocomplete="new-password">
        </div>
        <button class="btn btn-primary" type="submit">Create</button>
      </form>
    </div>
  </div>
  <div class="col-12 col-xl-7">
    <div class="card card-soft p-3">
      <h2 class="h5 fw-bold mb-2">Users</h2>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead>
            <tr>
              <th>Email</th>
              <th class="d-none d-md-table-cell">Name</th>
              <th>Role</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td class="fw-semibold"><?php echo htmlspecialchars((string)$u['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td class="d-none d-md-table-cell"><?php echo htmlspecialchars((string)($u['full_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars((string)$u['role'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo (int)$u['active'] ? 'Active' : 'Disabled'; ?></td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-primary" href="/mental-health-outreach-tracker/users/edit.php?id=<?php echo (int)$u['id']; ?>">Edit</a>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?>
              <tr>
                <td colspan="5" class="text-muted">No users found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

