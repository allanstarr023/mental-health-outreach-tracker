<?php

declare(strict_types=1);

$basePath = moht_base_path();
$user = moht_current_user();

$notif = [
    'overdue' => 0,
    'due_today' => 0,
    'due_tomorrow' => 0,
];

if ($user) {
    $pdo = moht_db();
    $today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
    $tomorrow = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');

    $stmt = $pdo->prepare('
      SELECT
        SUM(CASE WHEN next_due_date < :today1 THEN 1 ELSE 0 END) AS overdueCount,
        SUM(CASE WHEN next_due_date = :today2 THEN 1 ELSE 0 END) AS dueTodayCount,
        SUM(CASE WHEN next_due_date = :tomorrow THEN 1 ELSE 0 END) AS dueTomorrowCount
      FROM patients
      WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL
    ');
    $stmt->execute([':today1' => $today, ':today2' => $today, ':tomorrow' => $tomorrow]);
    $row = $stmt->fetch() ?: [];
    $notif = [
        'overdue' => (int)($row['overdueCount'] ?? 0),
        'due_today' => (int)($row['dueTodayCount'] ?? 0),
        'due_tomorrow' => (int)($row['dueTomorrowCount'] ?? 0),
    ];
}

$notifTotal = (int)$notif['overdue'] + (int)$notif['due_today'] + (int)$notif['due_tomorrow'];

?>
<nav class="navbar navbar-expand-lg navbar-dark bg-teal fixed-top moht-top-nav">
  <div class="container-fluid">
    <?php if ($user): ?>
      <button class="btn btn-outline-light me-2" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle menu">
        Menu
      </button>
    <?php endif; ?>
    <a class="navbar-brand fw-semibold" href="<?php echo $basePath; ?>/dashboard/index.php">Mental Health Outreach Tracker</a>
    <?php if ($user): ?>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarMain">
        <ul class="navbar-nav me-auto">
          <li class="nav-item d-lg-none">
            <a class="nav-link" href="<?php echo $basePath; ?>/dashboard/index.php">Dashboard</a>
          </li>
          <li class="nav-item d-lg-none">
            <a class="nav-link" href="<?php echo $basePath; ?>/patients/index.php">Patients</a>
          </li>
          <li class="nav-item d-lg-none">
            <a class="nav-link" href="<?php echo $basePath; ?>/visits/add.php">Log Visit</a>
          </li>
          <li class="nav-item d-lg-none">
            <a class="nav-link" href="<?php echo $basePath; ?>/calendar/monthly.php">Calendar</a>
          </li>
          <li class="nav-item d-lg-none">
            <a class="nav-link" href="<?php echo $basePath; ?>/search/index.php">Search</a>
          </li>
        </ul>
        <ul class="navbar-nav ms-auto">
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle position-relative" href="#" id="notifDropdown" data-endpoint="<?php echo $basePath; ?>/ajax/notification_handler.php" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              Notifications
              <?php if ($notifTotal > 0): ?>
                <span class="badge rounded-pill text-bg-danger ms-1" data-moht-notif-total><?php echo $notifTotal; ?></span>
              <?php else: ?>
                <span class="badge rounded-pill text-bg-danger ms-1" data-moht-notif-total style="display:none;">0</span>
              <?php endif; ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notifDropdown" style="min-width: 260px;">
              <li class="px-3 py-2">
                <div class="d-flex justify-content-between">
                  <span class="text-muted">Due Today</span>
                  <span class="fw-semibold" data-moht-notif-due-today><?php echo (int)$notif['due_today']; ?></span>
                </div>
                <div class="d-flex justify-content-between">
                  <span class="text-muted">Due Tomorrow</span>
                  <span class="fw-semibold" data-moht-notif-due-tomorrow><?php echo (int)$notif['due_tomorrow']; ?></span>
                </div>
                <div class="d-flex justify-content-between">
                  <span class="text-muted">Overdue</span>
                  <span class="fw-semibold" data-moht-notif-overdue><?php echo (int)$notif['overdue']; ?></span>
                </div>
              </li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?php echo $basePath; ?>/notifications/index.php">Open Notifications</a></li>
            </ul>
          </li>
          <li class="nav-item">
            <span class="nav-link">
              <?php echo htmlspecialchars($user['full_name'] ?: $user['email'], ENT_QUOTES, 'UTF-8'); ?>
              (<?php echo htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8'); ?>)
            </span>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="<?php echo $basePath; ?>/auth/logout.php">Logout</a>
          </li>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</nav>
