<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$pdo = moht_db();
$basePath = moht_base_path();

$q = trim((string)($_GET['q'] ?? ''));
$patients = [];

if ($q !== '') {
    $stmt = $pdo->prepare('
      SELECT id, full_name, file_number, address, next_due_date, last_frequency
      FROM patients
      WHERE deleted_at IS NULL AND active_status = 1 AND (full_name LIKE :q OR file_number LIKE :q OR address LIKE :q)
      ORDER BY full_name ASC
      LIMIT 200
    ');
    $stmt->execute([':q' => '%' . $q . '%']);
    $patients = $stmt->fetchAll();
}

$pageTitle = 'Search Patients';
$activeNav = 'search';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 fw-bold mb-0">Search Patients</h1>
  <a class="btn btn-outline-primary" href="<?php echo $basePath; ?>/patients/index.php">Open Patient List</a>
</div>

<form class="card card-soft p-3 mb-3" method="get" role="search" data-moht="patients-search-form" data-endpoint="<?php echo $basePath; ?>/ajax/patient_handler.php">
  <div class="row g-2 align-items-end">
    <div class="col-12 col-md-8">
      <label class="form-label">Search by name or file number</label>
      <input class="form-control" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. John Doe or F10001" autofocus>
    </div>
    <div class="col-12 col-md-4 d-flex gap-2">
      <button class="btn btn-primary flex-fill" type="submit">Search</button>
      <a class="btn btn-outline-secondary flex-fill" href="<?php echo $basePath; ?>/search/index.php">Reset</a>
    </div>
  </div>
</form>

<div data-moht="patients-live-results"></div>

<?php moht_render_flash_alerts(); ?>

<?php if ($q === ''): ?>
  <div class="card card-soft p-3">
    <div class="text-muted">Enter a patient name or file number to begin.</div>
  </div>
<?php else: ?>
  <div class="card card-soft p-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <div class="fw-semibold"><?php echo count($patients); ?> result(s)</div>
      <a class="btn btn-sm btn-outline-secondary" href="<?php echo $basePath; ?>/filters/index.php">Filters</a>
    </div>

    <div class="d-md-none d-grid gap-2">
      <?php foreach ($patients as $p): ?>
        <?php echo moht_patient_card_html($p, $basePath); ?>
      <?php endforeach; ?>
      <?php if (!$patients): ?>
        <div class="text-muted">No matches found.</div>
      <?php endif; ?>
    </div>

    <div class="table-responsive d-none d-md-block">
      <table class="table table-sm align-middle mb-0">
        <thead>
          <tr>
            <th>Patient</th>
            <th class="d-none d-lg-table-cell">Address</th>
            <th>Next Due</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($patients as $p): ?>
            <?php
              $due = isset($p['next_due_date']) ? (string)$p['next_due_date'] : null;
              $status = moht_status_for_due_date($due);
            ?>
            <tr>
              <td class="fw-semibold">
                <?php echo htmlspecialchars((string)$p['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                <div class="small text-muted">File: <?php echo htmlspecialchars((string)$p['file_number'], ENT_QUOTES, 'UTF-8'); ?></div>
              </td>
              <td class="d-none d-lg-table-cell"><?php echo htmlspecialchars((string)($p['address'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars((string)($p['next_due_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo moht_status_badge_html($status); ?></td>
              <td class="text-end">
                <a class="btn btn-sm btn-outline-secondary" href="<?php echo $basePath; ?>/patients/profile.php?id=<?php echo (int)$p['id']; ?>">Profile</a>
                <a class="btn btn-sm btn-primary" href="<?php echo $basePath; ?>/visits/add.php?patient_id=<?php echo (int)$p['id']; ?>">Log Visit</a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$patients): ?>
            <tr><td colspan="5" class="text-muted">No matches found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
