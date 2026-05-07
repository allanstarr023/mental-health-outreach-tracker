<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$pdo = moht_db();
$basePath = moht_base_path();

$today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
$tomorrow = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');
$weekEnd = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+7 days')->format('Y-m-d');

$countStmt = $pdo->prepare('
  SELECT
    SUM(CASE WHEN next_due_date < :today1 THEN 1 ELSE 0 END) AS overdueCount,
    SUM(CASE WHEN next_due_date = :today2 THEN 1 ELSE 0 END) AS dueTodayCount,
    SUM(CASE WHEN next_due_date = :tomorrow THEN 1 ELSE 0 END) AS dueTomorrowCount,
    SUM(CASE WHEN next_due_date > :today3 AND next_due_date <= :week_end THEN 1 ELSE 0 END) AS dueThisWeekCount
  FROM patients
  WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL
');
$countStmt->execute([
    ':today1' => $today,
    ':today2' => $today,
    ':today3' => $today,
    ':tomorrow' => $tomorrow,
    ':week_end' => $weekEnd,
]);
$counts = $countStmt->fetch() ?: ['overdueCount' => 0, 'dueTodayCount' => 0, 'dueTomorrowCount' => 0, 'dueThisWeekCount' => 0];

$ym = (string)($_GET['ym'] ?? '');
$month = DateTimeImmutable::createFromFormat('Y-m', $ym, new DateTimeZone('UTC')) ?: new DateTimeImmutable('now', new DateTimeZone('UTC'));
$first = $month->modify('first day of this month')->setTime(0, 0, 0);
$last = $month->modify('last day of this month')->setTime(0, 0, 0);
$from = $first->format('Y-m-d');
$to = $last->format('Y-m-d');

$monthStmt = $pdo->prepare('
  SELECT next_due_date AS date, COUNT(*) AS dueCount
  FROM patients
  WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL AND next_due_date BETWEEN :from AND :to
  GROUP BY next_due_date
');
$monthStmt->execute([':from' => $from, ':to' => $to]);
$rows = $monthStmt->fetchAll();
$countsByDate = [];
foreach ($rows as $r) {
    $countsByDate[(string)$r['date']] = (int)$r['dueCount'];
}

$startDow = (int)$first->format('w');
$daysInMonth = (int)$last->format('j');
$prevYm = $first->modify('-1 month')->format('Y-m');
$nextYm = $first->modify('+1 month')->format('Y-m');

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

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
      <a class="stretched-link" href="<?php echo $basePath; ?>/patients/index.php?status=overdue"></a>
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
      <a class="stretched-link" href="<?php echo $basePath; ?>/calendar/daily.php?date=<?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?>"></a>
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
      <a class="stretched-link" href="<?php echo $basePath; ?>/calendar/daily.php?date=<?php echo htmlspecialchars($tomorrow, ENT_QUOTES, 'UTF-8'); ?>"></a>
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
      <a class="stretched-link" href="<?php echo $basePath; ?>/patients/index.php?status=upcoming&upcoming_days=7"></a>
    </div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-12 col-xl-7">
    <div class="card card-soft p-3">
      <h2 class="h5 fw-bold mb-2">Quick Actions</h2>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-primary" href="<?php echo $basePath; ?>/visits/add.php">Log Visit</a>
        <a class="btn btn-outline-primary" href="<?php echo $basePath; ?>/patients/add.php">Add Patient</a>
        <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/monthly.php">Open Calendar</a>
        <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/notifications/index.php">View Notifications</a>
      </div>
    </div>
  </div>
  <div class="col-12 col-xl-5">
    <div class="card card-soft p-3">
      <h2 class="h5 fw-bold mb-2">Team Access</h2>
      <div class="text-muted">
        All authorized users share the same patient and visit records in MySQL.
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-12">
    <div class="card card-soft p-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div class="fw-semibold">Calendar • <?php echo htmlspecialchars($first->format('F Y'), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="d-flex gap-2">
          <a class="btn btn-sm btn-outline-secondary" href="<?php echo $basePath; ?>/dashboard/index.php?ym=<?php echo htmlspecialchars($prevYm, ENT_QUOTES, 'UTF-8'); ?>">Prev</a>
          <a class="btn btn-sm btn-outline-secondary" href="<?php echo $basePath; ?>/dashboard/index.php?ym=<?php echo htmlspecialchars($nextYm, ENT_QUOTES, 'UTF-8'); ?>">Next</a>
          <a class="btn btn-sm btn-outline-primary" href="<?php echo $basePath; ?>/calendar/monthly.php?ym=<?php echo htmlspecialchars($first->format('Y-m'), ENT_QUOTES, 'UTF-8'); ?>">Full Monthly View</a>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="text-center">Sun</th>
              <th class="text-center">Mon</th>
              <th class="text-center">Tue</th>
              <th class="text-center">Wed</th>
              <th class="text-center">Thu</th>
              <th class="text-center">Fri</th>
              <th class="text-center">Sat</th>
            </tr>
          </thead>
          <tbody>
            <?php
              $day = 1;
              $cell = 0;
              while ($day <= $daysInMonth):
            ?>
              <tr>
                <?php for ($i = 0; $i < 7; $i++): ?>
                  <?php
                    $cellIndex = $cell++;
                    if ($cellIndex < $startDow || $day > $daysInMonth):
                  ?>
                    <td class="bg-body-secondary" style="width:14.28%; height:90px;"></td>
                  <?php else:
                    $date = $first->setDate((int)$first->format('Y'), (int)$first->format('m'), $day)->format('Y-m-d');
                    $count = $countsByDate[$date] ?? 0;
                    $status = $count > 0 ? moht_status_for_due_date($date) : 'none';
                  ?>
                    <td style="width:14.28%; height:90px; position:relative;">
                      <a class="stretched-link" href="<?php echo $basePath; ?>/calendar/daily.php?date=<?php echo htmlspecialchars($date, ENT_QUOTES, 'UTF-8'); ?>"></a>
                      <div class="d-flex justify-content-between align-items-start">
                        <div class="fw-semibold"><?php echo $day; ?></div>
                        <?php if ($count > 0): ?>
                          <span class="badge rounded-pill text-bg-secondary"><?php echo $count; ?></span>
                        <?php endif; ?>
                      </div>
                      <div class="mt-2 d-flex align-items-center gap-2">
                        <?php if ($count > 0): ?>
                          <span class="calendar-dot <?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>"></span>
                          <span class="small text-muted"><?php echo $count; ?> scheduled</span>
                        <?php else: ?>
                          <span class="small text-muted">No scheduled</span>
                        <?php endif; ?>
                      </div>
                    </td>
                    <?php $day++; ?>
                  <?php endif; ?>
                <?php endfor; ?>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
