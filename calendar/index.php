<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

moht_require_login();

$pdo = moht_db();

$ym = (string)($_GET['ym'] ?? '');
$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$month = DateTimeImmutable::createFromFormat('Y-m', $ym, new DateTimeZone('UTC')) ?: $now;

$first = $month->modify('first day of this month')->setTime(0, 0, 0);
$last = $month->modify('last day of this month')->setTime(0, 0, 0);

$from = $first->format('Y-m-d');
$to = $last->format('Y-m-d');

$stmt = $pdo->prepare('
  SELECT next_due_date AS date, COUNT(*) AS dueCount
  FROM patients
  WHERE next_due_date IS NOT NULL AND next_due_date BETWEEN :from AND :to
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
    <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/calendar/index.php?ym=<?php echo htmlspecialchars($prevYm, ENT_QUOTES, 'UTF-8'); ?>">Prev</a>
    <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/calendar/index.php?ym=<?php echo htmlspecialchars($nextYm, ENT_QUOTES, 'UTF-8'); ?>">Next</a>
  </div>
</div>

<div class="card card-soft p-3">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <div class="fw-semibold"><?php echo htmlspecialchars($first->format('F Y'), ENT_QUOTES, 'UTF-8'); ?></div>
    <div class="small text-muted">Tap a day to view due visits</div>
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
                <td style="width:14.28%; height:110px;">
                  <div class="d-flex justify-content-between align-items-start">
                    <div class="fw-semibold"><?php echo $day; ?></div>
                    <?php if ($count > 0): ?>
                      <span class="badge text-bg-danger"><?php echo $count; ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="mt-2">
                    <a class="stretched-link" href="/mental-health-outreach-tracker/calendar/daily.php?date=<?php echo htmlspecialchars($date, ENT_QUOTES, 'UTF-8'); ?>"></a>
                    <?php if ($count > 0): ?>
                      <div class="small text-muted"><?php echo $count; ?> due</div>
                    <?php else: ?>
                      <div class="small text-muted">No due</div>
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

<?php require __DIR__ . '/../includes/footer.php'; ?>

