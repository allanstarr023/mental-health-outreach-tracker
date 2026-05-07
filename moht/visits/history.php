<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$pdo = moht_db();
$basePath = moht_base_path();

$patientId = (int)($_GET['patient_id'] ?? 0);
if ($patientId <= 0) {
    http_response_code(400);
    exit('Invalid patient.');
}

$pStmt = $pdo->prepare('SELECT id, full_name, file_number FROM patients WHERE id = :id LIMIT 1');
$pStmt->execute([':id' => $patientId]);
$patient = $pStmt->fetch();
if (!$patient) {
    http_response_code(404);
    exit('Patient not found.');
}

$from = trim((string)($_GET['from'] ?? ''));
$to = trim((string)($_GET['to'] ?? ''));

$where = ['v.patient_id = :patient_id', 'v.deleted_at IS NULL'];
$params = [':patient_id' => $patientId];

if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $where[] = 'v.visit_date >= :from';
    $params[':from'] = $from;
}
if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $where[] = 'v.visit_date <= :to';
    $params[':to'] = $to;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$vStmt = $pdo->prepare("
  SELECT v.*, u.full_name AS created_by_name, u.email AS created_by_email
  FROM visits v
  JOIN users u ON u.id = v.user_id
  {$whereSql}
  ORDER BY v.visit_date DESC, v.created_at DESC
  LIMIT 500
");
$vStmt->execute($params);
$visits = $vStmt->fetchAll();

$pageTitle = 'Visit History';
$activeNav = 'visits';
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
    <h1 class="h4 fw-bold mb-1">Visit History</h1>
    <div class="text-muted">
      <?php echo htmlspecialchars((string)$patient['full_name'], ENT_QUOTES, 'UTF-8'); ?>
      • File <?php echo htmlspecialchars((string)$patient['file_number'], ENT_QUOTES, 'UTF-8'); ?>
    </div>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-primary" href="<?php echo $basePath; ?>/visits/add.php?patient_id=<?php echo $patientId; ?>">Add Visit</a>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/patients/profile.php?id=<?php echo $patientId; ?>">Back</a>
  </div>
</div>

<form class="card card-soft p-3 mb-3" method="get">
  <input type="hidden" name="patient_id" value="<?php echo $patientId; ?>">
  <div class="row g-2 align-items-end">
    <div class="col-12 col-md-4">
      <label class="form-label">From</label>
      <input class="form-control" type="date" name="from" value="<?php echo htmlspecialchars($from, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-md-4">
      <label class="form-label">To</label>
      <input class="form-control" type="date" name="to" value="<?php echo htmlspecialchars($to, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-md-4 d-flex gap-2">
      <button class="btn btn-outline-primary" type="submit">Apply</button>
      <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/visits/history.php?patient_id=<?php echo $patientId; ?>">Reset</a>
    </div>
  </div>
</form>

<div class="card card-soft p-3">
  <div class="fw-semibold mb-2"><?php echo count($visits); ?> visit(s)</div>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead>
        <tr>
          <th>Date</th>
          <th>Medication</th>
          <th class="d-none d-md-table-cell">Frequency</th>
          <th class="d-none d-md-table-cell">Next Due</th>
          <th class="d-none d-lg-table-cell">Recorded By</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($visits as $v): ?>
          <tr>
            <td class="fw-semibold"><?php echo htmlspecialchars((string)$v['visit_date'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars((string)$v['medication_administered'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="d-none d-md-table-cell"><?php echo htmlspecialchars((string)$v['frequency'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="d-none d-md-table-cell"><?php echo htmlspecialchars((string)$v['next_due_date'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="d-none d-lg-table-cell">
              <?php echo htmlspecialchars((string)($v['created_by_name'] ?: $v['created_by_email']), ENT_QUOTES, 'UTF-8'); ?>
            </td>
          </tr>
          <?php if (!empty($v['mental_state_notes']) || !empty($v['general_notes'])): ?>
            <tr>
              <td colspan="5" class="text-muted">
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
          <tr>
            <td colspan="5" class="text-muted">No visits found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
