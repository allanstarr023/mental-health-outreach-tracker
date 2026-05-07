<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

moht_require_login();

$pdo = moht_db();

$date = trim((string)($_GET['date'] ?? ''));
$dt = DateTimeImmutable::createFromFormat('Y-m-d', $date, new DateTimeZone('UTC')) ?: new DateTimeImmutable('now', new DateTimeZone('UTC'));
$dateYmd = $dt->format('Y-m-d');

$prev = $dt->modify('-1 day')->format('Y-m-d');
$next = $dt->modify('+1 day')->format('Y-m-d');

$stmt = $pdo->prepare('
  SELECT
    p.*,
    v.notes AS last_visit_notes
  FROM patients p
  LEFT JOIN (
    SELECT vv.patient_id, vv.notes
    FROM visits vv
    INNER JOIN (
      SELECT patient_id, MAX(visit_date) AS max_visit_date
      FROM visits
      GROUP BY patient_id
    ) latest ON latest.patient_id = vv.patient_id AND latest.max_visit_date = vv.visit_date
  ) v ON v.patient_id = p.id
  WHERE p.next_due_date = :date
  ORDER BY p.full_name ASC
  LIMIT 500
');
$stmt->execute([':date' => $dateYmd]);
$patients = $stmt->fetchAll();

$pageTitle = 'Daily View';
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
    <h1 class="h4 fw-bold mb-1">Daily View</h1>
    <div class="text-muted"><?php echo htmlspecialchars($dateYmd, ENT_QUOTES, 'UTF-8'); ?> • <?php echo count($patients); ?> due</div>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/calendar/daily.php?date=<?php echo htmlspecialchars($prev, ENT_QUOTES, 'UTF-8'); ?>">Prev</a>
    <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/calendar/daily.php?date=<?php echo htmlspecialchars($next, ENT_QUOTES, 'UTF-8'); ?>">Next</a>
  </div>
</div>

<div class="card card-soft p-3">
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead>
        <tr>
          <th>Patient</th>
          <th class="d-none d-md-table-cell">Address</th>
          <th>Medication</th>
          <th class="d-none d-lg-table-cell">Notes</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($patients as $p): ?>
          <tr>
            <td class="fw-semibold">
              <?php echo htmlspecialchars((string)$p['full_name'], ENT_QUOTES, 'UTF-8'); ?>
              <div class="small text-muted">File: <?php echo htmlspecialchars((string)$p['file_number'], ENT_QUOTES, 'UTF-8'); ?></div>
            </td>
            <td class="d-none d-md-table-cell"><?php echo htmlspecialchars((string)($p['address'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars((string)($p['last_medication'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="d-none d-lg-table-cell text-muted"><?php echo htmlspecialchars((string)($p['last_visit_notes'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-secondary" href="/mental-health-outreach-tracker/patients/view.php?id=<?php echo (int)$p['id']; ?>">View</a>
              <a class="btn btn-sm btn-primary" href="/mental-health-outreach-tracker/visits/index.php?patient_id=<?php echo (int)$p['id']; ?>">Log Visit</a>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$patients): ?>
          <tr>
            <td colspan="5" class="text-muted">No due visits for this date.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
