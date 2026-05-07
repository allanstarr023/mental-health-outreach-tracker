<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$pdo = moht_db();
$user = moht_current_user();
$basePath = moht_base_path();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    moht_require_csrf();

    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['notification_id'] ?? 0);

    if ($action === 'mark_read' && $id > 0 && $user) {
        $stmt = $pdo->prepare('
          UPDATE notifications
          SET read_at = COALESCE(read_at, NOW())
          WHERE id = :id AND deleted_at IS NULL AND (user_id IS NULL OR user_id = :user_id)
        ');
        $stmt->execute([':id' => $id, ':user_id' => (int)$user['id']]);
        moht_audit($pdo, (int)$user['id'], 'read', 'notification', $id);
        moht_flash_set('success', 'Notification marked as read.');
        moht_redirect($basePath . '/notifications/index.php');
    }

    if ($action === 'mark_all_read' && $user) {
        $stmt = $pdo->prepare('
          UPDATE notifications
          SET read_at = COALESCE(read_at, NOW())
          WHERE deleted_at IS NULL AND read_at IS NULL AND (user_id IS NULL OR user_id = :user_id)
        ');
        $stmt->execute([':user_id' => (int)$user['id']]);
        moht_audit($pdo, (int)$user['id'], 'read_all', 'notification', null);
        moht_flash_set('success', 'All notifications marked as read.');
        moht_redirect($basePath . '/notifications/index.php');
    }
}

$success = moht_flash_get('success') ?? '';

$show = (string)($_GET['show'] ?? 'unread');
$show = $show === 'all' ? 'all' : 'unread';

$unreadCountStmt = $pdo->prepare('
  SELECT COUNT(*) AS c
  FROM notifications
  WHERE deleted_at IS NULL AND read_at IS NULL AND (user_id IS NULL OR user_id = :user_id)
');
$unreadCountStmt->execute([':user_id' => $user ? (int)$user['id'] : 0]);
$unreadCount = (int)(($unreadCountStmt->fetch()['c'] ?? 0));

$where = ['n.deleted_at IS NULL', '(n.user_id IS NULL OR n.user_id = :user_id)'];
if ($show === 'unread') {
    $where[] = 'n.read_at IS NULL';
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$listStmt = $pdo->prepare("
  SELECT
    n.id,
    n.type,
    n.message,
    n.due_date,
    n.created_at,
    n.read_at,
    p.id AS patient_id,
    p.full_name,
    p.file_number,
    p.address,
    p.last_medication,
    lv.medication_administered
  FROM notifications n
  LEFT JOIN patients p ON p.id = n.patient_id
  LEFT JOIN (
    SELECT v1.patient_id, v1.medication_administered
    FROM visits v1
    JOIN (
      SELECT patient_id, MAX(visit_date) AS last_visit_date
      FROM visits
      WHERE deleted_at IS NULL
      GROUP BY patient_id
    ) x ON x.patient_id = v1.patient_id AND x.last_visit_date = v1.visit_date
    WHERE v1.deleted_at IS NULL
  ) lv ON lv.patient_id = p.id
  {$whereSql}
  ORDER BY (n.read_at IS NULL) DESC, n.created_at DESC
  LIMIT 500
");
$listStmt->execute([':user_id' => $user ? (int)$user['id'] : 0]);
$notifications = $listStmt->fetchAll();

$pageTitle = 'Notifications';
$activeNav = 'notifications';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<?php if ($success !== ''): ?>
  <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 fw-bold mb-1">Notifications</h1>
    <div class="text-muted">Due reminders generated from the database</div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-secondary <?php echo $show === 'unread' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/notifications/index.php">Unread (<?php echo $unreadCount; ?>)</a>
    <a class="btn btn-outline-secondary <?php echo $show === 'all' ? 'active' : ''; ?>" href="<?php echo $basePath; ?>/notifications/index.php?show=all">All</a>
    <?php if ($show === 'unread' && $unreadCount > 0): ?>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="action" value="mark_all_read">
        <button class="btn btn-outline-primary" type="submit">Mark All Read</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-5">
    <div class="card card-soft p-3">
      <div class="fw-semibold mb-1">Push Notifications</div>
      <div class="text-muted small">Push notifications will be enabled later (Firebase Cloud Messaging).</div>
      <div class="mt-3 d-flex gap-2">
        <button class="btn btn-outline-secondary" type="button" data-moht-push-placeholder data-endpoint="<?php echo $basePath; ?>/ajax/notification_handler.php?action=push_placeholder">Enable Push (Placeholder)</button>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-7">
    <div class="card card-soft p-3">
      <div class="fw-semibold mb-2">Notification List</div>

      <?php if (!$notifications): ?>
        <div class="text-muted">No notifications.</div>
      <?php else: ?>
        <div class="list-group list-group-flush moht-timeline">
          <?php foreach ($notifications as $n): ?>
            <?php
              $type = (string)($n['type'] ?? '');
              $badge = $type === 'due_tomorrow' ? moht_status_badge_html('due_tomorrow') : ($type === 'overdue' ? moht_status_badge_html('overdue') : moht_status_badge_html('upcoming'));
              $patientId = (int)($n['patient_id'] ?? 0);
              $dueDate = (string)($n['due_date'] ?? '');
              $unread = empty($n['read_at']);
            ?>
            <div class="list-group-item">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div class="fw-semibold">
                    <?php echo htmlspecialchars((string)($n['full_name'] ?? 'Unknown patient'), ENT_QUOTES, 'UTF-8'); ?>
                    <?php if (!empty($n['file_number'])): ?>
                      <span class="text-muted">• <?php echo htmlspecialchars((string)$n['file_number'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="small text-muted">
                    <?php if (!empty($n['medication_administered']) || !empty($n['last_medication'])): ?>
                      <?php echo htmlspecialchars((string)($n['medication_administered'] ?: $n['last_medication']), ENT_QUOTES, 'UTF-8'); ?> •
                    <?php endif; ?>
                    Due: <?php echo htmlspecialchars($dueDate, ENT_QUOTES, 'UTF-8'); ?>
                  </div>
                  <?php if (!empty($n['address'])): ?>
                    <div class="small text-muted"><?php echo htmlspecialchars((string)$n['address'], ENT_QUOTES, 'UTF-8'); ?></div>
                  <?php endif; ?>
                  <div class="small text-muted"><?php echo htmlspecialchars((string)($n['message'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
                <div class="d-flex flex-column align-items-end gap-2">
                  <?php echo $badge; ?>
                  <?php if ($unread): ?>
                    <span class="badge rounded-pill text-bg-primary">New</span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="mt-3 d-flex flex-wrap gap-2">
                <?php if ($patientId > 0): ?>
                  <a class="btn btn-sm btn-outline-secondary" href="<?php echo $basePath; ?>/patients/profile.php?id=<?php echo $patientId; ?>">Profile</a>
                  <a class="btn btn-sm btn-primary" href="<?php echo $basePath; ?>/visits/add.php?patient_id=<?php echo $patientId; ?>&return=daily&date=<?php echo htmlspecialchars($dueDate, ENT_QUOTES, 'UTF-8'); ?>">Log Visit</a>
                <?php endif; ?>
                <?php if ($unread): ?>
                  <form method="post" class="ms-auto">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="mark_read">
                    <input type="hidden" name="notification_id" value="<?php echo (int)$n['id']; ?>">
                    <button class="btn btn-sm btn-outline-primary" type="submit">Mark Read</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
