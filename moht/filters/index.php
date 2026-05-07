<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$basePath = moht_base_path();

$status = (string)($_GET['status'] ?? '');
$frequency = (string)($_GET['frequency'] ?? '');
$sort = (string)($_GET['sort'] ?? 'next_due_date_asc');
$upcomingDays = (string)($_GET['upcoming_days'] ?? '7');

$pageTitle = 'Filters';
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
  <h1 class="h4 fw-bold mb-0">Filters</h1>
  <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/patients/index.php">Back to Patients</a>
</div>

<form class="card card-soft p-3" method="get" action="<?php echo $basePath; ?>/patients/index.php">
  <div class="row g-3">
    <div class="col-12 col-lg-6">
      <div class="fw-semibold mb-2">Filter by Status</div>
      <div class="d-grid gap-2">
        <?php
          $statusOptions = [
            '' => ['Any', 'badge-status-none'],
            'due_today' => ['Due Today', 'badge-status-today'],
            'due_tomorrow' => ['Due Tomorrow', 'badge-status-tomorrow'],
            'upcoming' => ['Upcoming', 'badge-status-upcoming'],
            'overdue' => ['Overdue', 'badge-status-overdue'],
          ];
          foreach ($statusOptions as $val => $meta):
            $label = $meta[0];
            $cls = $meta[1];
        ?>
          <label class="d-flex align-items-center gap-2">
            <input class="form-check-input mt-0" type="radio" name="status" value="<?php echo htmlspecialchars($val, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $status === $val ? 'checked' : ''; ?>>
            <span class="calendar-dot <?php echo htmlspecialchars($val !== '' ? $val : 'none', ENT_QUOTES, 'UTF-8'); ?>"></span>
            <span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="col-12 col-lg-6">
      <div class="fw-semibold mb-2">Filter by Frequency</div>
      <div class="d-grid gap-2">
        <?php
          $freqOptions = [
            '' => 'Any',
            'monthly' => 'Monthly',
            'bi_weekly' => 'Bi-weekly',
            'tri_weekly' => 'Tri-weekly',
          ];
          foreach ($freqOptions as $val => $label):
        ?>
          <label class="d-flex align-items-center gap-2">
            <input class="form-check-input mt-0" type="radio" name="frequency" value="<?php echo htmlspecialchars($val, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $frequency === $val ? 'checked' : ''; ?>>
            <span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
          </label>
        <?php endforeach; ?>
      </div>

      <div class="fw-semibold mt-3 mb-2">Sort By</div>
      <select class="form-select" name="sort">
        <option value="next_due_date_asc" <?php echo $sort === 'next_due_date_asc' ? 'selected' : ''; ?>>Next Due Date (Earliest)</option>
        <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name (A-Z)</option>
        <option value="last_visit_date_desc" <?php echo $sort === 'last_visit_date_desc' ? 'selected' : ''; ?>>Last Visit Date</option>
      </select>

      <div class="fw-semibold mt-3 mb-2">Upcoming Days (when Upcoming selected)</div>
      <input class="form-control" type="number" name="upcoming_days" min="0" max="365" value="<?php echo htmlspecialchars($upcomingDays, ENT_QUOTES, 'UTF-8'); ?>">
    </div>

    <div class="col-12 d-flex gap-2">
      <button class="btn btn-primary" type="submit">Apply</button>
      <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/filters/index.php">Reset</a>
    </div>
  </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
