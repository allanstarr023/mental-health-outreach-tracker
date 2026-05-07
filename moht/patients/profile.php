<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$pdo = moht_db();
$basePath = moht_base_path();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid patient.');
}

$pStmt = $pdo->prepare('SELECT * FROM patients WHERE id = :id AND deleted_at IS NULL LIMIT 1');
$pStmt->execute([':id' => $id]);
$patient = $pStmt->fetch();
if (!$patient) {
    http_response_code(404);
    exit('Patient not found.');
}

$vStmt = $pdo->prepare('
  SELECT v.*, u.full_name AS created_by_name, u.email AS created_by_email
  FROM visits v
  JOIN users u ON u.id = v.user_id
  WHERE v.patient_id = :patient_id AND v.deleted_at IS NULL
  ORDER BY v.visit_date DESC, v.created_at DESC
  LIMIT 200
');
$vStmt->execute([':patient_id' => $id]);
$visits = $vStmt->fetchAll();

$pageTitle = 'Patient Profile';
$activeNav = 'patients';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<?php moht_render_flash_alerts(); ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 fw-bold mb-1"><?php echo htmlspecialchars((string)$patient['full_name'], ENT_QUOTES, 'UTF-8'); ?></h1>
    <div class="text-muted d-flex align-items-center gap-2 flex-wrap">
      <span>File: <?php echo htmlspecialchars((string)$patient['file_number'], ENT_QUOTES, 'UTF-8'); ?></span>
      <?php if ((int)($patient['risk_flag'] ?? 0) === 1): ?>
        <span class="badge rounded-pill text-bg-danger">Risk Flag</span>
      <?php endif; ?>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-primary" href="<?php echo $basePath; ?>/visits/add.php?patient_id=<?php echo (int)$patient['id']; ?>&return=profile">Add New Visit</a>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/visits/history.php?patient_id=<?php echo (int)$patient['id']; ?>">Full History</a>
    <a class="btn btn-outline-primary" href="<?php echo $basePath; ?>/patients/edit.php?id=<?php echo (int)$patient['id']; ?>">Edit Patient</a>
    <button class="btn btn-outline-secondary" type="button" onclick="window.print()">Print Summary</button>
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/patients/index.php">Back</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-5">
    <div class="card card-soft p-3">
      <h2 class="h6 fw-bold mb-2">Details</h2>
      <?php
        $due = isset($patient['next_due_date']) ? (string)$patient['next_due_date'] : null;
        $status = moht_status_for_due_date($due);
      ?>
      <div class="mb-2"><?php echo moht_status_badge_html($status); ?></div>
      <div class="mb-2"><span class="text-muted">Address:</span> <?php echo htmlspecialchars((string)($patient['address'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="mb-2"><span class="text-muted">Phone Number:</span> <?php echo htmlspecialchars((string)($patient['phone_number'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="mb-2"><span class="text-muted">Risk Flag:</span> <?php echo (int)($patient['risk_flag'] ?? 0) ? 'Yes' : 'No'; ?></div>
      <div class="mb-2"><span class="text-muted">Contact Info:</span> <?php echo htmlspecialchars((string)($patient['contact_info'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="mb-2"><span class="text-muted">Last Visit:</span> <?php echo htmlspecialchars((string)($patient['last_visit_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="mb-2"><span class="text-muted">Last Medication:</span> <?php echo htmlspecialchars((string)($patient['last_medication'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="mb-2"><span class="text-muted">Frequency:</span> <?php echo htmlspecialchars((string)($patient['last_frequency'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="mb-0"><span class="text-muted">Next Due:</span> <span class="fw-semibold"><?php echo htmlspecialchars((string)($patient['next_due_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></div>
    </div>
  </div>
  <div class="col-12 col-lg-7">
    <div class="card card-soft p-3">
      <h2 class="h6 fw-bold mb-2">Recent Visit History</h2>
      <div class="d-md-none">
        <div class="list-group list-group-flush moht-timeline">
          <?php foreach ($visits as $v): ?>
            <div class="list-group-item">
              <div class="d-flex justify-content-between gap-2">
                <div class="fw-semibold"><?php echo htmlspecialchars((string)$v['visit_date'], ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="small text-muted">Next Due: <?php echo htmlspecialchars((string)$v['next_due_date'], ENT_QUOTES, 'UTF-8'); ?></div>
              </div>
              <div class="small"><?php echo htmlspecialchars((string)$v['medication_administered'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="small text-muted">
                <?php echo htmlspecialchars((string)$v['frequency'], ENT_QUOTES, 'UTF-8'); ?>
                • Officer: <?php echo htmlspecialchars((string)($v['created_by_name'] ?: $v['created_by_email']), ENT_QUOTES, 'UTF-8'); ?>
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
            </div>
          <?php endforeach; ?>
          <?php if (!$visits): ?>
            <div class="list-group-item text-muted">No visits recorded yet.</div>
          <?php endif; ?>
        </div>
      </div>

      <div class="table-responsive d-none d-md-block">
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
