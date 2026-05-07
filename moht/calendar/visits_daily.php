<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$pdo = moht_db();
$basePath = moht_base_path();

$date = trim((string)($_GET['date'] ?? ''));
$dt = DateTimeImmutable::createFromFormat('Y-m-d', $date, new DateTimeZone('UTC')) ?: new DateTimeImmutable('now', new DateTimeZone('UTC'));
$dateYmd = $dt->format('Y-m-d');

$prev = $dt->modify('-1 day')->format('Y-m-d');
$next = $dt->modify('+1 day')->format('Y-m-d');

$stmt = $pdo->prepare('
  SELECT
    v.*,
    p.full_name AS patient_name,
    p.file_number,
    u.full_name AS created_by_name,
    u.email AS created_by_email
  FROM visits v
  JOIN patients p ON p.id = v.patient_id
  LEFT JOIN users u ON u.id = v.user_id
  WHERE v.deleted_at IS NULL AND p.deleted_at IS NULL AND v.visit_date = :date
  ORDER BY v.created_at DESC
  LIMIT 500
');
$stmt->execute([':date' => $dateYmd]);
$visits = $stmt->fetchAll();

$pageTitle = 'Daily Visits';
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
    <h1 class="h4 fw-bold mb-1">Daily Visits</h1>
    <div class="text-muted"><?php echo htmlspecialchars($dateYmd, ENT_QUOTES, 'UTF-8'); ?> • <?php echo count($visits); ?> logged</div>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_daily.php?date=<?php echo htmlspecialchars($prev, ENT_QUOTES, 'UTF-8'); ?>">Prev</a>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_daily.php?date=<?php echo htmlspecialchars($next, ENT_QUOTES, 'UTF-8'); ?>">Next</a>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_weekly.php?date=<?php echo htmlspecialchars($dateYmd, ENT_QUOTES, 'UTF-8'); ?>">Weekly</a>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/calendar/visits_monthly.php?ym=<?php echo htmlspecialchars($dt->format('Y-m'), ENT_QUOTES, 'UTF-8'); ?>">Back to Month</a>
  </div>
</div>

<div class="card card-soft p-3">
  <div class="d-md-none d-grid gap-2">
    <?php foreach ($visits as $v): ?>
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
          <div class="small text-muted mt-1"><span class="text-muted">Next Due:</span> <?php echo htmlspecialchars((string)($v['next_due_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
        <?php if (!empty($v['mental_state_notes']) || !empty($v['general_notes'])): ?>
          <div class="small text-muted mt-2">
            <?php
              $notes = trim((string)($v['mental_state_notes'] ?? ''));
              $general = trim((string)($v['general_notes'] ?? ''));
              $combined = $notes !== '' && $general !== '' ? ($notes . "\n" . $general) : ($notes !== '' ? $notes : $general);
              echo nl2br(htmlspecialchars($combined, ENT_QUOTES, 'UTF-8'));
            ?>
          </div>
        <?php endif; ?>
        <div class="mt-3 d-flex gap-2">
          <a class="btn btn-sm btn-outline-secondary flex-fill" href="<?php echo $basePath; ?>/patients/profile.php?id=<?php echo (int)$v['patient_id']; ?>">Profile</a>
          <?php if (moht_has_role(['admin', 'supervisor'])): ?>
            <a class="btn btn-sm btn-outline-primary flex-fill" href="<?php echo $basePath; ?>/visits/edit.php?id=<?php echo (int)$v['id']; ?>">Edit Visit</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$visits): ?>
      <div class="text-muted">No visits logged for this date.</div>
    <?php endif; ?>
  </div>

  <div class="table-responsive d-none d-md-block">
    <table class="table table-sm align-middle mb-0">
      <thead>
        <tr>
          <th>Patient</th>
          <th>Medication</th>
          <th class="d-none d-lg-table-cell">Frequency</th>
          <th class="d-none d-lg-table-cell">Next Due</th>
          <th class="d-none d-xl-table-cell">Recorded By</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($visits as $v): ?>
          <tr>
            <td class="fw-semibold">
              <?php echo htmlspecialchars((string)$v['patient_name'], ENT_QUOTES, 'UTF-8'); ?>
              <div class="small text-muted">File: <?php echo htmlspecialchars((string)$v['file_number'], ENT_QUOTES, 'UTF-8'); ?></div>
            </td>
            <td><?php echo htmlspecialchars((string)$v['medication_administered'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="d-none d-lg-table-cell"><?php echo htmlspecialchars((string)$v['frequency'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="d-none d-lg-table-cell"><?php echo htmlspecialchars((string)($v['next_due_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="d-none d-xl-table-cell text-muted">
              <?php echo htmlspecialchars((string)($v['created_by_name'] ?: $v['created_by_email'] ?: ''), ENT_QUOTES, 'UTF-8'); ?>
            </td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-secondary" href="<?php echo $basePath; ?>/patients/profile.php?id=<?php echo (int)$v['patient_id']; ?>">Profile</a>
              <?php if (moht_has_role(['admin', 'supervisor'])): ?>
                <a class="btn btn-sm btn-outline-primary" href="<?php echo $basePath; ?>/visits/edit.php?id=<?php echo (int)$v['id']; ?>">Edit Visit</a>
              <?php endif; ?>
            </td>
          </tr>
          <?php if (!empty($v['mental_state_notes']) || !empty($v['general_notes'])): ?>
            <tr>
              <td colspan="6" class="text-muted">
                <?php
                  $notes = trim((string)($v['mental_state_notes'] ?? ''));
                  $general = trim((string)($v['general_notes'] ?? ''));
                  $combined = $notes !== '' && $general !== '' ? ($notes . "\n" . $general) : ($notes !== '' ? $notes : $general);
                  echo nl2br(htmlspecialchars($combined, ENT_QUOTES, 'UTF-8'));
                ?>
              </td>
            </tr>
          <?php endif; ?>
        <?php endforeach; ?>
        <?php if (!$visits): ?>
          <tr><td colspan="6" class="text-muted">No visits logged for this date.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
