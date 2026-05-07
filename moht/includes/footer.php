<?php

declare(strict_types=1);

$basePath = moht_base_path();
$user = moht_current_user();
$active = isset($activeNav) && is_string($activeNav) ? $activeNav : '';

?>
</main>
  </div>
</div>
<?php if ($user): ?>
  <?php echo moht_bottom_nav_html($basePath, $active); ?>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo $basePath; ?>/assets/js/app.js"></script>
<script src="<?php echo $basePath; ?>/assets/js/calendar.js"></script>
<script src="<?php echo $basePath; ?>/assets/js/patients.js"></script>
<script src="<?php echo $basePath; ?>/assets/js/visits.js"></script>
<script src="<?php echo $basePath; ?>/assets/js/notifications.js"></script>
</body>
</html>
