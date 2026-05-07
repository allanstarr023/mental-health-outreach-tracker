<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$pdo = moht_db();
$basePath = moht_base_path();

$date = trim((string)($_GET['date'] ?? ''));
$dt = DateTimeImmutable::createFromFormat('Y-m-d', $date, new DateTimeZone('UTC')) ?: new DateTimeImmutable('now', new DateTimeZone('UTC'));

$dow = (int)$dt->format('N');
$start = $dt->modify('-' . ($dow - 1) . ' days')->setTime(0, 0, 0);
$end = $start->modify('+6 days')->setTime(0, 0, 0);

$from = $start->format('Y-m-d');
$to = $end->format('Y-m-d');

$stmt = $pdo->prepare('
  SELECT
    v.*,
    p.full_name AS patient_name,
    p.file_number
  FROM visits v
  JOIN patients p ON p.id = v.patient_id
  WHERE v.deleted_at IS NULL AND p.deleted_at IS NULL AND v.visit_date BETWEEN :from AND :to
  ORDER BY v.visit_date ASC, v.created_at DESC
  LIMIT 2000
');
$stmt->execute([':from' => $from, ':to' => $to]);
$rows = $stmt->fetchAll();

$byDate = [];
foreach ($rows as $r) {
    $byDate[(string)$r['visit_date']][] = $r;
}

$prev = $start->modify('-7 days')->format('Y-m-d');
$next = $start->modify('+7 days')->format('Y-m-d');

$pageTitle = 'Weekly Visits';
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
  <div>
    <h1 class="h4 fw-bold mb-1">Weekly Visits</h1>
    <div class="text-muted"><?php echo htmlspecialchars($from, ENT_QUOTES, 'UTF-8'); ?> to <?php echo htmlspecialchars($to, ENT_QUOTES, 'UTF-8'); ?></div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_weekly.php?date=<?php echo htmlspecialchars($prev, ENT_QUOTES, 'UTF-8'); ?>">Prev</a>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_weekly.php?date=<?php echo htmlspecialchars($next, ENT_QUOTES, 'UTF-8'); ?>">Next</a>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_monthly.php?ym=<?php echo htmlspecialchars($start->format('Y-m'), ENT_QUOTES, 'UTF-8'); ?>">Month</a>
  </div>
</div>

<?php $activeIndex = max(0, min(6, (int)$dt->format('N') - 1)); ?>

<div class="d-lg-none">
  <ul class="nav nav-pills flex-nowrap moht-week-tabs mb-3" role="tablist">
    <?php for ($i = 0; $i < 7; $i++): ?>
      <?php $dayDt = $start->modify('+' . $i . ' days'); ?>
      <li class="nav-item" role="presentation">
        <button class="nav-link <?php echo $i === $activeIndex ? 'active' : ''; ?>" data-bs-toggle="tab" data-bs-target="#visits-pane-<?php echo $i; ?>" type="button" role="tab">
          <?php echo htmlspecialchars($dayDt->format('D'), ENT_QUOTES, 'UTF-8'); ?>
          <span class="ms-1"><?php echo htmlspecialchars($dayDt->format('j'), ENT_QUOTES, 'UTF-8'); ?></span>
        </button>
      </li>
    <?php endfor; ?>
  </ul>

  <div class="tab-content">
    <?php for ($i = 0; $i < 7; $i++): ?>
      <?php
        $dayDt = $start->modify('+' . $i . ' days');
        $dayKey = $dayDt->format('Y-m-d');
        $items = $byDate[$dayKey] ?? [];
      ?>
      <div class="tab-pane fade <?php echo $i === $activeIndex ? 'show active' : ''; ?>" id="visits-pane-<?php echo $i; ?>" role="tabpanel">
        <div class="card card-soft p-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-semibold"><?php echo htmlspecialchars($dayDt->format('l, F j'), ENT_QUOTES, 'UTF-8'); ?></div>
            <span class="badge text-bg-secondary"><?php echo count($items); ?></span>
          </div>
          <?php if (!$items): ?>
            <div class="text-muted">No visits logged.</div>
          <?php else: ?>
            <div class="d-grid gap-2">
              <?php foreach ($items as $v): ?>
                <div class="card card-soft p-3">
                  <div class="d-flex justify-content-between gap-2">
                    <div>
                      <div class="fw-semibold"><?php echo htmlspecialchars((string)$v['patient_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                      <div class="small text-muted">File: <?php echo htmlspecialchars((string)$v['file_number'], ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <span class="badge badge-status-completed text-white px-3 py-2">Completed</span>
                  </div>
                  <div class="mt-2">
                    <div class="small"><span class="text-muted">Medication:</span> <?php echo htmlspecialchars((string)$v['medication_administered'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="small text-muted"><span class="text-muted">Frequency:</span> <?php echo htmlspecialchars((string)$v['frequency'], ENT_QUOTES, 'UTF-8'); ?></div>
                  </div>
                  <div class="mt-3 d-flex gap-2">
                    <a class="btn btn-sm btn-outline-secondary flex-fill" href="<?php echo $basePath; ?>/patients/profile.php?id=<?php echo (int)$v['patient_id']; ?>">Profile</a>
                    <?php if (moht_has_role(['admin', 'supervisor'])): ?>
                      <a class="btn btn-sm btn-outline-primary flex-fill" href="<?php echo $basePath; ?>/visits/edit.php?id=<?php echo (int)$v['id']; ?>">Edit Visit</a>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="mt-3 d-grid">
            <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_daily.php?date=<?php echo htmlspecialchars($dayKey, ENT_QUOTES, 'UTF-8'); ?>">Open Daily</a>
          </div>
        </div>
      </div>
    <?php endfor; ?>
  </div>
</div>

<div class="row g-3 d-none d-lg-flex">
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
          <div class="text-muted small">No visits logged.</div>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($items as $v): ?>
              <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <div class="fw-semibold"><?php echo htmlspecialchars((string)$v['patient_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="small text-muted">File: <?php echo htmlspecialchars((string)$v['file_number'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="small text-muted"><?php echo htmlspecialchars((string)$v['medication_administered'], ENT_QUOTES, 'UTF-8'); ?></div>
                  </div>
                  <span class="badge badge-status-completed text-white px-3 py-2">Completed</span>
                </div>
                <div class="mt-2 d-flex gap-2">
                  <a class="btn btn-sm btn-outline-secondary" href="<?php echo $basePath; ?>/patients/profile.php?id=<?php echo (int)$v['patient_id']; ?>">Profile</a>
                  <?php if (moht_has_role(['admin', 'supervisor'])): ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?php echo $basePath; ?>/visits/edit.php?id=<?php echo (int)$v['id']; ?>">Edit</a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="mt-2">
          <a class="btn btn-sm btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_daily.php?date=<?php echo htmlspecialchars($dayKey, ENT_QUOTES, 'UTF-8'); ?>">Open Daily</a>
        </div>
      </div>
    </div>
  <?php endfor; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

