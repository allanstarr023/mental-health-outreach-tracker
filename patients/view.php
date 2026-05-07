<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

moht_require_login();

$pdo = moht_db();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid patient.');
}

$pStmt = $pdo->prepare('SELECT * FROM patients WHERE id = :id LIMIT 1');
$pStmt->execute([':id' => $id]);
$patient = $pStmt->fetch();
if (!$patient) {
    http_response_code(404);
    exit('Patient not found.');
}

$vStmt = $pdo->prepare('
  SELECT v.*, u.full_name AS created_by_name, u.email AS created_by_email
  FROM visits v
  JOIN users u ON u.id = v.created_by
  WHERE v.patient_id = :patient_id
  ORDER BY v.visit_date DESC, v.created_at DESC
  LIMIT 200
');
$vStmt->execute([':patient_id' => $id]);
$visits = $vStmt->fetchAll();

$success = moht_flash_get('success') ?? '';

$pageTitle = 'Patient Profile';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<?php if ($success !== ''): ?>
  <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 fw-bold mb-1"><?php echo htmlspecialchars((string)$patient['full_name'], ENT_QUOTES, 'UTF-8'); ?></h1>
    <div class="text-muted">File: <?php echo htmlspecialchars((string)$patient['file_number'], ENT_QUOTES, 'UTF-8'); ?></div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-primary" href="/mental-health-outreach-tracker/visits/index.php?patient_id=<?php echo (int)$patient['id']; ?>">Add Visit</a>
    <a class="btn btn-outline-primary" href="/mental-health-outreach-tracker/patients/edit.php?id=<?php echo (int)$patient['id']; ?>">Edit</a>
    <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/patients/index.php">Back</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-5">
    <div class="card card-soft p-3">
      <h2 class="h6 fw-bold mb-2">Details</h2>
      <div class="mb-2"><span class="text-muted">Address:</span> <?php echo htmlspecialchars((string)($patient['address'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="mb-2"><span class="text-muted">Phone:</span> <?php echo htmlspecialchars((string)($patient['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="mb-2"><span class="text-muted">Contact Info:</span> <?php echo htmlspecialchars((string)($patient['contact_info'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="mb-2"><span class="text-muted">Last Visit:</span> <?php echo htmlspecialchars((string)($patient['last_visit_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="mb-2"><span class="text-muted">Last Medication:</span> <?php echo htmlspecialchars((string)($patient['last_medication'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="mb-2"><span class="text-muted">Frequency:</span> <?php echo htmlspecialchars((string)($patient['last_frequency'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="mb-0"><span class="text-muted">Next Due:</span> <span class="fw-semibold"><?php echo htmlspecialchars((string)($patient['next_due_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></div>
    </div>
  </div>
  <div class="col-12 col-lg-7">
    <div class="card card-soft p-3">
      <h2 class="h6 fw-bold mb-2">Visit History</h2>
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
                <td><?php echo htmlspecialchars((string)$v['medication'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td class="d-none d-md-table-cell"><?php echo htmlspecialchars((string)$v['frequency'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td class="d-none d-md-table-cell"><?php echo htmlspecialchars((string)$v['next_due_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td class="d-none d-lg-table-cell">
                  <?php echo htmlspecialchars((string)($v['created_by_name'] ?: $v['created_by_email']), ENT_QUOTES, 'UTF-8'); ?>
                </td>
              </tr>
              <?php if (!empty($v['notes'])): ?>
                <tr>
                  <td colspan="5" class="text-muted"><?php echo nl2br(htmlspecialchars((string)$v['notes'], ENT_QUOTES, 'UTF-8')); ?></td>
                </tr>
              <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!$visits): ?>
              <tr>
                <td colspan="5" class="text-muted">No visits recorded yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

