<?php

declare(strict_types=1);

$basePath = '/mental-health-outreach-tracker';
$user = moht_current_user();

?>
<nav class="col-12 col-lg-2 d-lg-block bg-light sidebar collapse" id="sidebarMenu">
  <div class="position-sticky p-3">
    <ul class="nav nav-pills flex-column gap-1">
      <li class="nav-item">
        <a class="nav-link" href="<?php echo $basePath; ?>/dashboard.php">Dashboard</a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="<?php echo $basePath; ?>/calendar/index.php">Calendar (Monthly)</a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="<?php echo $basePath; ?>/calendar/daily.php">Daily View</a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="<?php echo $basePath; ?>/calendar/weekly.php">Weekly View</a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="<?php echo $basePath; ?>/patients/index.php">Patients</a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="<?php echo $basePath; ?>/visits/index.php">Log Visit</a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="<?php echo $basePath; ?>/notifications/index.php">Notifications</a>
      </li>
      <?php if ($user && moht_has_role(['admin'])): ?>
        <li class="nav-item">
          <a class="nav-link" href="<?php echo $basePath; ?>/users/index.php">Users</a>
        </li>
      <?php endif; ?>
      <?php if ($user && moht_has_role(['admin', 'supervisor'])): ?>
        <li class="nav-item">
          <a class="nav-link" href="<?php echo $basePath; ?>/users/audit.php">Audit Logs</a>
        </li>
      <?php endif; ?>
    </ul>
  </div>
</nav>
<main class="col-12 col-lg-10 px-3 py-3">

