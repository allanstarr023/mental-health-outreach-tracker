<?php

declare(strict_types=1);

$basePath = moht_base_path();
$user = moht_current_user();
$active = isset($activeNav) && is_string($activeNav) ? $activeNav : '';

?>
<nav class="col-12 col-lg-2 d-lg-block bg-light sidebar collapse" id="sidebarMenu">
  <div class="position-sticky p-3">
    <ul class="nav nav-pills flex-column gap-1">
      <li class="nav-item">
        <a class="nav-link <?php echo $active === 'dashboard' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/dashboard/index.php">Dashboard</a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $active === 'calendar' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/calendar/monthly.php">Calendar (Monthly)</a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $active === 'calendar' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/calendar/daily.php">Daily View</a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $active === 'calendar' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/calendar/weekly.php">Weekly View</a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $active === 'patients' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/patients/index.php">Patients</a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $active === 'search' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/search/index.php">Search</a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $active === 'patients' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/filters/index.php">Filters</a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $active === 'visits' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/visits/add.php">Log Visit</a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $active === 'notifications' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/notifications/index.php">Notifications</a>
      </li>
      <?php if ($user && moht_has_role(['admin'])): ?>
        <li class="nav-item">
          <a class="nav-link <?php echo $active === 'users' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/users/index.php">Users</a>
        </li>
      <?php endif; ?>
      <?php if ($user && moht_has_role(['admin', 'supervisor'])): ?>
        <li class="nav-item">
          <a class="nav-link <?php echo $active === 'audit' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/users/audit.php">Audit Logs</a>
        </li>
      <?php endif; ?>
      <li class="nav-item">
        <a class="nav-link <?php echo $active === 'settings' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/settings/index.php">Settings</a>
      </li>
    </ul>
  </div>
</nav>
<main class="col-12 col-lg-10 px-3 py-3">
