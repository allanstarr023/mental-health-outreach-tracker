<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

moht_require_login();

$pdo = moht_db();
$user = moht_current_user();

$today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
$tomorrow = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    moht_require_csrf();

    $patientId = (int)($_POST['patient_id'] ?? 0);
    $dueDate = (string)($_POST['due_date'] ?? '');

    if ($patientId > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate) && $user) {
        $ack = $pdo->prepare('
          INSERT INTO notification_ack (user_id, patient_id, due_date, acknowledged_at)
          VALUES (:user_id, :patient_id, :due_date, NOW())
          ON DUPLICATE KEY UPDATE acknowledged_at = VALUES(acknowledged_at)
        ');
        $ack->execute([
            ':user_id' => (int)$user['id'],
            ':patient_id' => $patientId,
            ':due_date' => $dueDate,
        ]);

        moht_audit($pdo, (int)$user['id'], 'acknowledge', 'notification', null, ['patient_id' => $patientId, 'due_date' => $dueDate]);
        moht_flash_set('success', 'Reminder acknowledged.');
        moht_redirect('/mental-health-outreach-tracker/notifications/index.php');
    }
}

$success = moht_flash_get('success') ?? '';

$dueTomorrowStmt = $pdo->prepare('
  SELECT p.*
  FROM patients p
  LEFT JOIN notification_ack a
    ON a.user_id = :user_id AND a.patient_id = p.id AND a.due_date = p.next_due_date
  WHERE p.next_due_date = :tomorrow AND a.user_id IS NULL
  ORDER BY p.full_name ASC
  LIMIT 500
');
$dueTomorrowStmt->execute([':tomorrow' => $tomorrow, ':user_id' => $user ? (int)$user['id'] : 0]);
$dueTomorrow = $dueTomorrowStmt->fetchAll();

$overdueStmt = $pdo->prepare('
  SELECT p.*
  FROM patients p
  LEFT JOIN notification_ack a
    ON a.user_id = :user_id AND a.patient_id = p.id AND a.due_date = p.next_due_date
  WHERE p.next_due_date IS NOT NULL AND p.next_due_date < :today AND a.user_id IS NULL
  ORDER BY p.next_due_date ASC, p.full_name ASC
  LIMIT 500
');
$overdueStmt->execute([':today' => $today, ':user_id' => $user ? (int)$user['id'] : 0]);
$overdue = $overdueStmt->fetchAll();

$pageTitle = 'Notifications';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<?php if ($success !== ''): ?>
  <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 fw-bold mb-1">Notifications</h1>
    <div class="text-muted">In-app reminders for upcoming and overdue visits</div>
  </div>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-6">
    <div class="card card-soft p-3">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="fw-semibold">Due Tomorrow (<?php echo htmlspecialchars($tomorrow, ENT_QUOTES, 'UTF-8'); ?>)</div>
        <span class="badge text-bg-warning"><?php echo count($dueTomorrow); ?></span>
      </div>
      <?php if (!$dueTomorrow): ?>
        <div class="text-muted">No reminders.</div>
      <?php else: ?>
        <div class="list-group list-group-flush">
          <?php foreach ($dueTomorrow as $p): ?>
            <div class="list-group-item">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div class="fw-semibold"><?php echo htmlspecialchars((string)$p['full_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                  <div class="small text-muted">File: <?php echo htmlspecialchars((string)$p['file_number'], ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
                <div class="d-flex gap-2">
                  <a class="btn btn-sm btn-outline-secondary" href="/mental-health-outreach-tracker/patients/view.php?id=<?php echo (int)$p['id']; ?>">View</a>
                  <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="patient_id" value="<?php echo (int)$p['id']; ?>">
                    <input type="hidden" name="due_date" value="<?php echo htmlspecialchars((string)$p['next_due_date'], ENT_QUOTES, 'UTF-8'); ?>">
                    <button class="btn btn-sm btn-outline-primary" type="submit">Acknowledge</button>
                  </form>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-12 col-lg-6">
    <div class="card card-soft p-3">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="fw-semibold">Overdue</div>
        <span class="badge text-bg-danger"><?php echo count($overdue); ?></span>
      </div>
      <?php if (!$overdue): ?>
        <div class="text-muted">No overdue reminders.</div>
      <?php else: ?>
        <div class="list-group list-group-flush">
          <?php foreach ($overdue as $p): ?>
            <div class="list-group-item">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div class="fw-semibold"><?php echo htmlspecialchars((string)$p['full_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                  <div class="small text-muted">
                    Due: <?php echo htmlspecialchars((string)$p['next_due_date'], ENT_QUOTES, 'UTF-8'); ?> • File: <?php echo htmlspecialchars((string)$p['file_number'], ENT_QUOTES, 'UTF-8'); ?>
                  </div>
                </div>
                <div class="d-flex gap-2">
                  <a class="btn btn-sm btn-outline-secondary" href="/mental-health-outreach-tracker/patients/view.php?id=<?php echo (int)$p['id']; ?>">View</a>
                  <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="patient_id" value="<?php echo (int)$p['id']; ?>">
                    <input type="hidden" name="due_date" value="<?php echo htmlspecialchars((string)$p['next_due_date'], ENT_QUOTES, 'UTF-8'); ?>">
                    <button class="btn btn-sm btn-outline-primary" type="submit">Acknowledge</button>
                  </form>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

