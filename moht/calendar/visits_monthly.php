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

$visitCountStmt = $pdo->prepare('
  SELECT
    SUM(CASE WHEN visit_date = :today1 THEN 1 ELSE 0 END) AS visitsTodayCount,
    SUM(CASE WHEN visit_date = :tomorrow THEN 1 ELSE 0 END) AS visitsTomorrowCount,
    SUM(CASE WHEN visit_date > :today2 AND visit_date <= :week_end THEN 1 ELSE 0 END) AS visitsThisWeekCount
  FROM visits
  WHERE deleted_at IS NULL
');
$visitCountStmt->execute([
    ':today1' => $today,
    ':today2' => $today,
    ':tomorrow' => $tomorrow,
    ':week_end' => $weekEnd,
]);
$counts = $visitCountStmt->fetch() ?: ['visitsTodayCount' => 0, 'visitsTomorrowCount' => 0, 'visitsThisWeekCount' => 0];

$first = $month->modify('first day of this month')->setTime(0, 0, 0);
$last = $month->modify('last day of this month')->setTime(0, 0, 0);

$from = $first->format('Y-m-d');
$to = $last->format('Y-m-d');

$stmt = $pdo->prepare('
  SELECT visit_date AS date, COUNT(*) AS visitCount
  FROM visits
  WHERE deleted_at IS NULL AND visit_date BETWEEN :from AND :to
  GROUP BY visit_date
');
$stmt->execute([':from' => $from, ':to' => $to]);
$rows = $stmt->fetchAll();

$countsByDate = [];
foreach ($rows as $r) {
    $countsByDate[(string)$r['date']] = (int)$r['visitCount'];
}

$startDow = (int)$first->format('w');
$daysInMonth = (int)$last->format('j');
$prevYm = $first->modify('-1 month')->format('Y-m');
$nextYm = $first->modify('+1 month')->format('Y-m');

$pageTitle = 'Calendar (Visits)';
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
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/monthly.php">Due Schedule</a>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_weekly.php?date=<?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?>">Weekly</a>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_monthly.php?ym=<?php echo htmlspecialchars($prevYm, ENT_QUOTES, 'UTF-8'); ?>">Prev</a>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_monthly.php?ym=<?php echo htmlspecialchars($nextYm, ENT_QUOTES, 'UTF-8'); ?>">Next</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-4">
    <div class="row g-3">
      <div class="col-12">
        <?php echo moht_dashboard_card_html('Visits Today', (int)($counts['visitsTodayCount'] ?? 0), 'due_today', $basePath . '/calendar/visits_daily.php?date=' . urlencode($today), 'Visits Today'); ?>
      </div>
      <div class="col-12">
        <?php echo moht_dashboard_card_html('Visits Tomorrow', (int)($counts['visitsTomorrowCount'] ?? 0), 'due_tomorrow', $basePath . '/calendar/visits_daily.php?date=' . urlencode($tomorrow), 'Visits Tomorrow'); ?>
      </div>
      <div class="col-12">
        <?php echo moht_dashboard_card_html('Visits This Week', (int)($counts['visitsThisWeekCount'] ?? 0), 'upcoming', $basePath . '/calendar/visits_weekly.php?date=' . urlencode($today), 'This Week'); ?>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-8">
    <div class="card card-soft p-3">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="fw-semibold"><?php echo htmlspecialchars($first->format('F Y'), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="small text-muted">Tap a date to view logged visits</div>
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
                    $status = 'none';
                    if ($count > 0) {
                        $status = $date < $today ? 'overdue' : ($date === $today ? 'due_today' : ($date === $tomorrow ? 'due_tomorrow' : 'upcoming'));
                    }
                  ?>
                    <td style="width:14.28%; height:110px; position:relative;">
                      <div class="d-flex justify-content-between align-items-start">
                        <div class="fw-semibold"><?php echo $day; ?></div>
                        <?php if ($count > 0): ?>
                          <span class="badge rounded-pill text-bg-secondary"><?php echo $count; ?></span>
                        <?php endif; ?>
                      </div>
                      <div class="mt-2">
                        <a class="stretched-link" href="<?php echo $basePath; ?>/calendar/visits_daily.php?date=<?php echo htmlspecialchars($date, ENT_QUOTES, 'UTF-8'); ?>"></a>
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
