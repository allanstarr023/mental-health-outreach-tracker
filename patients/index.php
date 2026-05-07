<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

moht_require_login();

$pdo = moht_db();

$q = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$frequency = (string)($_GET['frequency'] ?? '');
$sort = (string)($_GET['sort'] ?? 'next_due_date_asc');
$upcomingDays = (int)($_GET['upcoming_days'] ?? 0);

$today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
$tomorrow = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');
$upcomingTo = $upcomingDays > 0 ? (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+' . $upcomingDays . ' days')->format('Y-m-d') : null;

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(full_name LIKE :q OR file_number LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}

if (in_array($frequency, ['monthly', 'bi-weekly', 'tri-weekly'], true)) {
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
} elseif ($sort === 'created_desc') {
    $orderBy = 'created_at DESC';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$stmt = $pdo->prepare("SELECT * FROM patients {$whereSql} ORDER BY {$orderBy} LIMIT 500");
$stmt->execute($params);
$patients = $stmt->fetchAll();

$pageTitle = 'Patients';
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
  <a class="btn btn-primary" href="/mental-health-outreach-tracker/patients/create.php">Add Patient</a>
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
            'bi-weekly' => 'Bi-weekly',
            'tri-weekly' => 'Tri-weekly',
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
        <option value="created_desc" <?php echo $sort === 'created_desc' ? 'selected' : ''; ?>>Newest</option>
      </select>
    </div>
    <div class="col-12 col-lg-2">
      <label class="form-label">Upcoming Days</label>
      <input class="form-control" name="upcoming_days" type="number" min="0" max="365" value="<?php echo $upcomingDays > 0 ? (int)$upcomingDays : ''; ?>" placeholder="e.g. 7">
    </div>
    <div class="col-12 d-flex gap-2 mt-2">
      <button class="btn btn-outline-primary" type="submit">Apply</button>
      <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/patients/index.php">Reset</a>
    </div>
  </div>
</form>

<div class="card card-soft p-3">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <div class="fw-semibold"><?php echo count($patients); ?> result(s)</div>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead>
        <tr>
          <th>Name</th>
          <th>File #</th>
          <th class="d-none d-md-table-cell">Frequency</th>
          <th>Next Due</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($patients as $p): ?>
          <tr>
            <td class="fw-semibold"><?php echo htmlspecialchars((string)$p['full_name'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars((string)$p['file_number'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="d-none d-md-table-cell"><?php echo htmlspecialchars((string)($p['last_frequency'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars((string)($p['next_due_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-secondary" href="/mental-health-outreach-tracker/patients/view.php?id=<?php echo (int)$p['id']; ?>">View</a>
              <a class="btn btn-sm btn-outline-primary" href="/mental-health-outreach-tracker/patients/edit.php?id=<?php echo (int)$p['id']; ?>">Edit</a>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$patients): ?>
          <tr>
            <td colspan="5" class="text-muted">No patients found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

