<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

moht_require_login();

$pdo = moht_db();
$today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
$tomorrow = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');
$weekEnd = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+7 days')->format('Y-m-d');

$countStmt = $pdo->prepare('
  SELECT
    SUM(CASE WHEN next_due_date < :today THEN 1 ELSE 0 END) AS overdueCount,
    SUM(CASE WHEN next_due_date = :today THEN 1 ELSE 0 END) AS dueTodayCount,
    SUM(CASE WHEN next_due_date = :tomorrow THEN 1 ELSE 0 END) AS dueTomorrowCount,
    SUM(CASE WHEN next_due_date > :today AND next_due_date <= :week_end THEN 1 ELSE 0 END) AS dueThisWeekCount
  FROM patients
  WHERE next_due_date IS NOT NULL
');
$countStmt->execute([':today' => $today, ':tomorrow' => $tomorrow, ':week_end' => $weekEnd]);
$counts = $countStmt->fetch() ?: ['overdueCount' => 0, 'dueTodayCount' => 0, 'dueTomorrowCount' => 0, 'dueThisWeekCount' => 0];

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<div class="row g-3">
  <div class="col-12 col-md-6 col-xl-3">
    <div class="card card-soft p-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="text-muted">Overdue</div>
          <div class="display-6 fw-bold"><?php echo (int)$counts['overdueCount']; ?></div>
        </div>
        <span class="badge badge-status-overdue text-white px-3 py-2">Overdue</span>
      </div>
      <a class="stretched-link" href="/mental-health-outreach-tracker/patients/index.php?status=overdue"></a>
    </div>
  </div>
  <div class="col-12 col-md-6 col-xl-3">
    <div class="card card-soft p-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="text-muted">Due Today</div>
          <div class="display-6 fw-bold"><?php echo (int)$counts['dueTodayCount']; ?></div>
        </div>
        <span class="badge badge-status-today text-white px-3 py-2">Today</span>
      </div>
      <a class="stretched-link" href="/mental-health-outreach-tracker/calendar/daily.php?date=<?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?>"></a>
    </div>
  </div>
  <div class="col-12 col-md-6 col-xl-3">
    <div class="card card-soft p-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="text-muted">Due Tomorrow</div>
          <div class="display-6 fw-bold"><?php echo (int)$counts['dueTomorrowCount']; ?></div>
        </div>
        <span class="badge badge-status-tomorrow text-dark px-3 py-2">Tomorrow</span>
      </div>
      <a class="stretched-link" href="/mental-health-outreach-tracker/calendar/daily.php?date=<?php echo htmlspecialchars($tomorrow, ENT_QUOTES, 'UTF-8'); ?>"></a>
    </div>
  </div>
  <div class="col-12 col-md-6 col-xl-3">
    <div class="card card-soft p-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="text-muted">Due This Week</div>
          <div class="display-6 fw-bold"><?php echo (int)$counts['dueThisWeekCount']; ?></div>
        </div>
        <span class="badge badge-status-upcoming text-white px-3 py-2">7 days</span>
      </div>
      <a class="stretched-link" href="/mental-health-outreach-tracker/patients/index.php?status=upcoming&upcoming_days=7"></a>
    </div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-12 col-xl-7">
    <div class="card card-soft p-3">
      <h2 class="h5 fw-bold mb-2">Quick Actions</h2>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-primary" href="/mental-health-outreach-tracker/visits/index.php">Log Visit</a>
        <a class="btn btn-outline-primary" href="/mental-health-outreach-tracker/patients/create.php">Add Patient</a>
        <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/calendar/index.php">Open Calendar</a>
        <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/notifications/index.php">View Notifications</a>
      </div>
    </div>
  </div>
  <div class="col-12 col-xl-5">
    <div class="card card-soft p-3">
      <h2 class="h5 fw-bold mb-2">Security</h2>
      <div class="text-muted">
        Sessions are secured with HTTP-only cookies and periodic ID rotation. All data access uses PDO prepared statements.
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

