<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$pdo = moht_db();
$basePath = moht_base_path();

$q = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$frequency = (string)($_GET['frequency'] ?? '');
$sort = (string)($_GET['sort'] ?? 'next_due_date_asc');
$upcomingDays = (int)($_GET['upcoming_days'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));

$settings = isset($_SESSION['settings']) && is_array($_SESSION['settings']) ? $_SESSION['settings'] : [];
$perPage = (int)($settings['patients_per_page'] ?? 25);
$perPage = max(10, min($perPage, 200));
$offset = ($page - 1) * $perPage;

$today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
$tomorrow = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');
$upcomingTo = $upcomingDays > 0 ? (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+' . $upcomingDays . ' days')->format('Y-m-d') : null;

$where = [];
$params = [];

$where[] = 'deleted_at IS NULL';
$where[] = 'active_status = 1';

if ($q !== '') {
    $where[] = '(full_name LIKE :q OR file_number LIKE :q OR address LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}

if (in_array($frequency, ['monthly', 'bi_weekly', 'tri_weekly'], true)) {
    $where[] = 'last_frequency = :frequency';
    $params[':frequency'] = $frequency;
}

if ($status === 'overdue') {
    $where[] = 'next_due_date IS NOT NULL AND next_due_date < :today';
    $params[':today'] = $today;
} elseif ($status === 'due_today') {
    $where[] = 'next_due_date = :today';
    $params[':today'] = $today;
} elseif ($status === 'due_tomorrow') {
    $where[] = 'next_due_date = :tomorrow';
    $params[':tomorrow'] = $tomorrow;
} elseif ($status === 'upcoming') {
    $where[] = 'next_due_date IS NOT NULL AND next_due_date > :today';
    $params[':today'] = $today;
    if ($upcomingTo) {
        $where[] = 'next_due_date <= :upcoming_to';
        $params[':upcoming_to'] = $upcomingTo;
    }
}

$orderBy = 'next_due_date ASC, full_name ASC';
if ($sort === 'name_asc') {
    $orderBy = 'full_name ASC';
} elseif ($sort === 'last_visit_date_desc') {
    $orderBy = '(last_visit_date IS NULL) ASC, last_visit_date DESC, full_name ASC';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM patients {$whereSql}");
$countStmt->execute($params);
$total = (int)(($countStmt->fetch()['c'] ?? 0));
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT * FROM patients {$whereSql} ORDER BY {$orderBy} LIMIT :limit OFFSET :offset");
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$patients = $stmt->fetchAll();

$pageTitle = 'Patients';
$activeNav = 'patients';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 fw-bold mb-0">Patients</h1>
  <a class="btn btn-primary" href="<?php echo $basePath; ?>/patients/add.php">Add Patient</a>
</div>

<form class="card card-soft p-3 mb-3" method="get">
  <div class="row g-2">
    <div class="col-12 col-lg-4">
      <label class="form-label">Search</label>
      <input class="form-control" name="q" placeholder="Name or file number" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-md-4 col-lg-2">
      <label class="form-label">Status</label>
      <select class="form-select" name="status">
        <?php
        $statusOptions = [
            '' => 'Any',
            'due_today' => 'Due Today',
            'due_tomorrow' => 'Due Tomorrow',
            'upcoming' => 'Upcoming',
            'overdue' => 'Overdue',
        ];
        foreach ($statusOptions as $value => $label):
        ?>
          <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $status === $value ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-md-4 col-lg-2">
      <label class="form-label">Frequency</label>
      <select class="form-select" name="frequency">
        <?php
        $freqOptions = [
            '' => 'Any',
            'monthly' => 'Monthly',
            'bi_weekly' => 'Bi-weekly',
            'tri_weekly' => 'Tri-weekly',
        ];
        foreach ($freqOptions as $value => $label):
        ?>
          <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $frequency === $value ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-md-4 col-lg-2">
      <label class="form-label">Sort</label>
      <select class="form-select" name="sort">
        <option value="next_due_date_asc" <?php echo $sort === 'next_due_date_asc' ? 'selected' : ''; ?>>Next Due (Earliest)</option>
        <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name (A-Z)</option>
        <option value="last_visit_date_desc" <?php echo $sort === 'last_visit_date_desc' ? 'selected' : ''; ?>>Last Visit Date</option>
      </select>
    </div>
    <div class="col-12 col-lg-2">
      <label class="form-label">Upcoming Days</label>
      <input class="form-control" name="upcoming_days" type="number" min="0" max="365" value="<?php echo $upcomingDays > 0 ? (int)$upcomingDays : ''; ?>" placeholder="e.g. 7">
    </div>
    <div class="col-12 d-flex gap-2 mt-2">
      <button class="btn btn-outline-primary" type="submit">Apply</button>
      <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/patients/index.php">Reset</a>
      <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/filters/index.php">Filters Page</a>
    </div>
  </div>
</form>

<div class="card card-soft p-3">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <div class="fw-semibold"><?php echo (int)$total; ?> result(s)</div>
  </div>

  <div class="d-md-none d-grid gap-2">
    <?php foreach ($patients as $p): ?>
      <?php echo moht_patient_card_html($p, $basePath); ?>
    <?php endforeach; ?>
    <?php if (!$patients): ?>
      <div class="text-muted">No patients found.</div>
    <?php endif; ?>
  </div>

  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0 d-none d-md-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>File #</th>
          <th class="d-none d-lg-table-cell">Address</th>
          <th class="d-none d-lg-table-cell">Frequency</th>
          <th>Next Due</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($patients as $p): ?>
          <?php
            $due = isset($p['next_due_date']) ? (string)$p['next_due_date'] : null;
            $s = moht_status_for_due_date($due);
          ?>
          <tr>
            <td class="fw-semibold"><?php echo htmlspecialchars((string)$p['full_name'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars((string)$p['file_number'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="d-none d-lg-table-cell"><?php echo htmlspecialchars((string)($p['address'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="d-none d-lg-table-cell"><?php echo htmlspecialchars((string)($p['last_frequency'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars((string)($p['next_due_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo moht_status_badge_html($s); ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-secondary" href="<?php echo $basePath; ?>/patients/profile.php?id=<?php echo (int)$p['id']; ?>">Profile</a>
              <a class="btn btn-sm btn-outline-primary" href="<?php echo $basePath; ?>/patients/edit.php?id=<?php echo (int)$p['id']; ?>">Edit</a>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$patients): ?>
          <tr>
            <td colspan="7" class="text-muted">No patients found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
    <nav class="mt-3" aria-label="Patients pagination">
      <ul class="pagination pagination-sm mb-0 flex-wrap">
        <?php
          $qs = $_GET;
          $qs['page'] = max(1, $page - 1);
        ?>
        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
          <a class="page-link" href="<?php echo $basePath; ?>/patients/index.php?<?php echo htmlspecialchars(http_build_query($qs), ENT_QUOTES, 'UTF-8'); ?>">Prev</a>
        </li>
        <?php
          $start = max(1, $page - 2);
          $end = min($totalPages, $page + 2);
          for ($i = $start; $i <= $end; $i++):
            $qs['page'] = $i;
        ?>
          <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
            <a class="page-link" href="<?php echo $basePath; ?>/patients/index.php?<?php echo htmlspecialchars(http_build_query($qs), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $i; ?></a>
          </li>
        <?php endfor; ?>
        <?php $qs['page'] = min($totalPages, $page + 1); ?>
        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
          <a class="page-link" href="<?php echo $basePath; ?>/patients/index.php?<?php echo htmlspecialchars(http_build_query($qs), ENT_QUOTES, 'UTF-8'); ?>">Next</a>
        </li>
      </ul>
    </nav>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
