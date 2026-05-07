<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$pdo = moht_db();
$basePath = moht_base_path();

$ym = (string)($_GET['ym'] ?? '');
$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$month = DateTimeImmutable::createFromFormat('Y-m', $ym, new DateTimeZone('UTC')) ?: $now;

$today = $now->format('Y-m-d');
$tomorrow = $now->modify('+1 day')->format('Y-m-d');
$weekEnd = $now->modify('+7 days')->format('Y-m-d');

$countStmt = $pdo->prepare('
  SELECT
    SUM(CASE WHEN next_due_date = :today1 THEN 1 ELSE 0 END) AS dueTodayCount,
    SUM(CASE WHEN next_due_date = :tomorrow THEN 1 ELSE 0 END) AS dueTomorrowCount,
    SUM(CASE WHEN next_due_date > :today2 AND next_due_date <= :week_end THEN 1 ELSE 0 END) AS dueThisWeekCount
  FROM patients
  WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL
');
$countStmt->execute([
    ':today1' => $today,
    ':today2' => $today,
    ':tomorrow' => $tomorrow,
    ':week_end' => $weekEnd,
]);
$counts = $countStmt->fetch() ?: ['dueTodayCount' => 0, 'dueTomorrowCount' => 0, 'dueThisWeekCount' => 0];

$first = $month->modify('first day of this month')->setTime(0, 0, 0);
$last = $month->modify('last day of this month')->setTime(0, 0, 0);

$from = $first->format('Y-m-d');
$to = $last->format('Y-m-d');

$stmt = $pdo->prepare('
  SELECT next_due_date AS date, COUNT(*) AS dueCount
  FROM patients
  WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL AND next_due_date BETWEEN :from AND :to
  GROUP BY next_due_date
');
$stmt->execute([':from' => $from, ':to' => $to]);
$rows = $stmt->fetchAll();

$countsByDate = [];
foreach ($rows as $r) {
    $countsByDate[(string)$r['date']] = (int)$r['dueCount'];
}

$startDow = (int)$first->format('w');
$daysInMonth = (int)$last->format('j');

$prevYm = $first->modify('-1 month')->format('Y-m');
$nextYm = $first->modify('+1 month')->format('Y-m');

$pageTitle = 'Calendar (Monthly)';
$activeNav = 'calendar';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 fw-bold mb-0">Calendar</h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_monthly.php">Actual Visits</a>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/monthly.php?ym=<?php echo htmlspecialchars($prevYm, ENT_QUOTES, 'UTF-8'); ?>">Prev</a>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/monthly.php?ym=<?php echo htmlspecialchars($nextYm, ENT_QUOTES, 'UTF-8'); ?>">Next</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-4">
    <div class="row g-3">
      <div class="col-12">
        <?php echo moht_dashboard_card_html('Due Today', (int)($counts['dueTodayCount'] ?? 0), 'due_today', $basePath . '/calendar/daily.php?date=' . urlencode($today), 'Due Today'); ?>
      </div>
      <div class="col-12">
        <?php echo moht_dashboard_card_html('Due Tomorrow', (int)($counts['dueTomorrowCount'] ?? 0), 'due_tomorrow', $basePath . '/calendar/daily.php?date=' . urlencode($tomorrow), 'Due Tomorrow'); ?>
      </div>
      <div class="col-12">
        <?php echo moht_dashboard_card_html('Upcoming This Week', (int)($counts['dueThisWeekCount'] ?? 0), 'upcoming', $basePath . '/calendar/weekly.php?date=' . urlencode($today), 'Upcoming'); ?>
      </div>
      <div class="col-12 d-lg-none">
        <div class="card card-soft p-3">
          <div class="fw-semibold mb-2">Summary</div>
          <div class="list-group list-group-flush">
            <a class="list-group-item list-group-item-action" href="<?php echo $basePath; ?>/calendar/daily.php?date=<?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?>">
              <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                  <span class="calendar-dot due_today"></span>
                  <span>Due Today</span>
                </div>
                <div class="fw-semibold"><?php echo (int)($counts['dueTodayCount'] ?? 0); ?></div>
              </div>
            </a>
            <a class="list-group-item list-group-item-action" href="<?php echo $basePath; ?>/calendar/daily.php?date=<?php echo htmlspecialchars($tomorrow, ENT_QUOTES, 'UTF-8'); ?>">
              <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                  <span class="calendar-dot due_tomorrow"></span>
                  <span>Due Tomorrow</span>
                </div>
                <div class="fw-semibold"><?php echo (int)($counts['dueTomorrowCount'] ?? 0); ?></div>
              </div>
            </a>
            <a class="list-group-item list-group-item-action" href="<?php echo $basePath; ?>/calendar/weekly.php?date=<?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?>">
              <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                  <span class="calendar-dot upcoming"></span>
                  <span>Upcoming This Week</span>
                </div>
                <div class="fw-semibold"><?php echo (int)($counts['dueThisWeekCount'] ?? 0); ?></div>
              </div>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-8">
    <div class="card card-soft p-3">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="fw-semibold"><?php echo htmlspecialchars($first->format('F Y'), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="small text-muted">Tap a date to open Daily View</div>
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
                    <td class="bg-body-secondary" style="width:14.28%; height:110px;"></td>
                  <?php else:
                    $date = $first->setDate((int)$first->format('Y'), (int)$first->format('m'), $day)->format('Y-m-d');
                    $count = $countsByDate[$date] ?? 0;
                  ?>
                    <td style="width:14.28%; height:110px; position:relative;">
                      <?php $status = $count > 0 ? moht_status_for_due_date($date) : 'none'; ?>
                      <div class="d-flex justify-content-between align-items-start">
                        <div class="fw-semibold"><?php echo $day; ?></div>
                        <?php if ($count > 0): ?>
                          <span class="badge rounded-pill text-bg-secondary"><?php echo $count; ?></span>
                        <?php endif; ?>
                      </div>
                      <div class="mt-2">
                        <a class="stretched-link" href="<?php echo $basePath; ?>/calendar/daily.php?date=<?php echo htmlspecialchars($date, ENT_QUOTES, 'UTF-8'); ?>"></a>
                        <?php if ($count > 0): ?>
                          <div class="d-flex align-items-center gap-2">
                            <span class="calendar-dot <?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>"></span>
                            <div class="small text-muted"><?php echo $count; ?> visits</div>
                          </div>
                        <?php else: ?>
                          <div class="small text-muted">No visits</div>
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
