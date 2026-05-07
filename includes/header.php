<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$basePath = '/mental-health-outreach-tracker';
$user = moht_current_user();
$title = isset($pageTitle) && is_string($pageTitle) ? $pageTitle : 'Mental Health Outreach Tracker';

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?php echo $basePath; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-teal">
  <div class="container-fluid">
    <a class="navbar-brand fw-semibold" href="<?php echo $basePath; ?>/dashboard.php">Mental Health Outreach Tracker</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarMain">
      <ul class="navbar-nav ms-auto">
        <?php if ($user): ?>
          <li class="nav-item">
            <span class="nav-link"><?php echo htmlspecialchars($user['full_name'] ?: $user['email'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8'); ?>)</span>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="<?php echo $basePath; ?>/logout.php">Logout</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container-fluid">
  <div class="row">

