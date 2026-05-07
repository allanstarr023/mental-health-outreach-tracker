<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$basePath = moht_base_path();

$error = '';
$success = '';

$defaults = [
    'patients_per_page' => 25,
    'default_upcoming_days' => 7,
];

$settings = isset($_SESSION['settings']) && is_array($_SESSION['settings']) ? array_merge($defaults, $_SESSION['settings']) : $defaults;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    moht_require_csrf();

    $patientsPerPage = (int)($_POST['patients_per_page'] ?? $settings['patients_per_page']);
    $upcomingDays = (int)($_POST['default_upcoming_days'] ?? $settings['default_upcoming_days']);

    if ($patientsPerPage < 10 || $patientsPerPage > 200) {
        $error = 'Patients per page must be between 10 and 200.';
    } elseif ($upcomingDays < 1 || $upcomingDays > 60) {
        $error = 'Default upcoming days must be between 1 and 60.';
    } else {
        $_SESSION['settings'] = [
            'patients_per_page' => $patientsPerPage,
            'default_upcoming_days' => $upcomingDays,
        ];
        $settings = array_merge($defaults, $_SESSION['settings']);
        $success = 'Settings saved.';
    }
}

$pageTitle = 'Settings';
$activeNav = 'settings';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 fw-bold mb-0">Settings</h1>
</div>

<?php if ($success !== ''): ?>
  <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-12 col-lg-7">
    <form class="card card-soft p-3" method="post">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

      <div class="mb-3">
        <label class="form-label">Patients per page</label>
        <input class="form-control" type="number" min="10" max="200" name="patients_per_page" value="<?php echo (int)$settings['patients_per_page']; ?>">
        <div class="form-text">Used by the Patients list page.</div>
      </div>

      <div class="mb-3">
        <label class="form-label">Default upcoming days</label>
        <input class="form-control" type="number" min="1" max="60" name="default_upcoming_days" value="<?php echo (int)$settings['default_upcoming_days']; ?>">
        <div class="form-text">Used when filtering Upcoming patients.</div>
      </div>

      <button class="btn btn-primary" type="submit">Save Settings</button>
    </form>
  </div>

  <div class="col-12 col-lg-5">
    <div class="card card-soft p-3">
      <div class="fw-semibold mb-1">Account</div>
      <?php $user = moht_current_user(); ?>
      <div class="text-muted small"><?php echo htmlspecialchars((string)($user['full_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="text-muted small"><?php echo htmlspecialchars((string)($user['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="text-muted small">Role: <?php echo htmlspecialchars((string)($user['role'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
