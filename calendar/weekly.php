<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

moht_require_login();

$pdo = moht_db();

$date = trim((string)($_GET['date'] ?? ''));
$dt = DateTimeImmutable::createFromFormat('Y-m-d', $date, new DateTimeZone('UTC')) ?: new DateTimeImmutable('now', new DateTimeZone('UTC'));

$dow = (int)$dt->format('N');
$start = $dt->modify('-' . ($dow - 1) . ' days')->setTime(0, 0, 0);
$end = $start->modify('+6 days')->setTime(0, 0, 0);

$from = $start->format('Y-m-d');
$to = $end->format('Y-m-d');

$stmt = $pdo->prepare('
  SELECT id, full_name, file_number, address, last_medication, next_due_date
  FROM patients
  WHERE next_due_date IS NOT NULL AND next_due_date BETWEEN :from AND :to
  ORDER BY next_due_date ASC, full_name ASC
  LIMIT 1000
');
$stmt->execute([':from' => $from, ':to' => $to]);
$rows = $stmt->fetchAll();

$byDate = [];
foreach ($rows as $r) {
    $byDate[(string)$r['next_due_date']][] = $r;
}

$prev = $start->modify('-7 days')->format('Y-m-d');
$next = $start->modify('+7 days')->format('Y-m-d');

$pageTitle = 'Weekly View';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 fw-bold mb-1">Weekly View</h1>
    <div class="text-muted"><?php echo htmlspecialchars($from, ENT_QUOTES, 'UTF-8'); ?> to <?php echo htmlspecialchars($to, ENT_QUOTES, 'UTF-8'); ?></div>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/calendar/weekly.php?date=<?php echo htmlspecialchars($prev, ENT_QUOTES, 'UTF-8'); ?>">Prev</a>
    <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/calendar/weekly.php?date=<?php echo htmlspecialchars($next, ENT_QUOTES, 'UTF-8'); ?>">Next</a>
  </div>
</div>

<div class="row g-3">
  <?php for ($i = 0; $i < 7; $i++): ?>
    <?php
      $dayDt = $start->modify('+' . $i . ' days');
      $dayKey = $dayDt->format('Y-m-d');
      $items = $byDate[$dayKey] ?? [];
    ?>
    <div class="col-12 col-lg-6">
      <div class="card card-soft p-3 h-100">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <div class="fw-semibold"><?php echo htmlspecialchars($dayDt->format('D, M j'), ENT_QUOTES, 'UTF-8'); ?></div>
          <span class="badge text-bg-secondary"><?php echo count($items); ?></span>
        </div>
        <?php if (!$items): ?>
          <div class="text-muted small">No due visits.</div>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($items as $p): ?>
              <a class="list-group-item list-group-item-action" href="/mental-health-outreach-tracker/patients/view.php?id=<?php echo (int)$p['id']; ?>">
                <div class="fw-semibold"><?php echo htmlspecialchars((string)$p['full_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="small text-muted">
                  <?php echo htmlspecialchars((string)$p['file_number'], ENT_QUOTES, 'UTF-8'); ?>
                  <?php if (!empty($p['last_medication'])): ?>
                    • <?php echo htmlspecialchars((string)$p['last_medication'], ENT_QUOTES, 'UTF-8'); ?>
                  <?php endif; ?>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="mt-2">
          <a class="btn btn-sm btn-outline-secondary" href="/mental-health-outreach-tracker/calendar/daily.php?date=<?php echo htmlspecialchars($dayKey, ENT_QUOTES, 'UTF-8'); ?>">Open Daily</a>
        </div>
      </div>
    </div>
  <?php endfor; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

