<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

moht_require_login();
moht_require_role(['admin', 'supervisor']);

$pdo = moht_db();

$action = trim((string)($_GET['action'] ?? ''));
$entity = trim((string)($_GET['entity'] ?? ''));

$where = [];
$params = [];

if ($action !== '') {
    $where[] = 'a.action = :action';
    $params[':action'] = $action;
}
if ($entity !== '') {
    $where[] = 'a.entity = :entity';
    $params[':entity'] = $entity;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("
  SELECT a.*, u.email AS user_email, u.full_name AS user_name
  FROM audit_logs a
  LEFT JOIN users u ON u.id = a.user_id
  {$whereSql}
  ORDER BY a.created_at DESC
  LIMIT 500
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

$actionsStmt = $pdo->query('SELECT DISTINCT action FROM audit_logs ORDER BY action ASC');
$entitiesStmt = $pdo->query('SELECT DISTINCT entity FROM audit_logs ORDER BY entity ASC');
$actionOptions = $actionsStmt->fetchAll();
$entityOptions = $entitiesStmt->fetchAll();

$pageTitle = 'Audit Logs';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 fw-bold mb-0">Audit Logs</h1>
</div>

<form class="card card-soft p-3 mb-3" method="get">
  <div class="row g-2">
    <div class="col-12 col-lg-4">
      <label class="form-label">Action</label>
      <select class="form-select" name="action">
        <option value="">Any</option>
        <?php foreach ($actionOptions as $opt): ?>
          <?php $val = (string)$opt['action']; ?>
          <option value="<?php echo htmlspecialchars($val, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $action === $val ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($val, ENT_QUOTES, 'UTF-8'); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-lg-4">
      <label class="form-label">Entity</label>
      <select class="form-select" name="entity">
        <option value="">Any</option>
        <?php foreach ($entityOptions as $opt): ?>
          <?php $val = (string)$opt['entity']; ?>
          <option value="<?php echo htmlspecialchars($val, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $entity === $val ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($val, ENT_QUOTES, 'UTF-8'); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-lg-4 d-flex align-items-end gap-2">
      <button class="btn btn-outline-primary" type="submit">Apply</button>
      <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/users/audit.php">Reset</a>
    </div>
  </div>
</form>

<div class="card card-soft p-3">
  <div class="fw-semibold mb-2"><?php echo count($logs); ?> record(s)</div>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead>
        <tr>
          <th>Time</th>
          <th>User</th>
          <th>Action</th>
          <th>Entity</th>
          <th class="d-none d-lg-table-cell">IP</th>
          <th class="d-none d-xl-table-cell">Meta</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $l): ?>
          <tr>
            <td class="text-nowrap"><?php echo htmlspecialchars((string)$l['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars((string)($l['user_name'] ?: $l['user_email'] ?: 'System'), ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="fw-semibold"><?php echo htmlspecialchars((string)$l['action'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars((string)$l['entity'], ENT_QUOTES, 'UTF-8'); ?><?php echo $l['entity_id'] ? ' #' . (int)$l['entity_id'] : ''; ?></td>
            <td class="d-none d-lg-table-cell"><?php echo htmlspecialchars((string)($l['ip'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="d-none d-xl-table-cell text-muted"><?php echo htmlspecialchars((string)($l['meta_json'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$logs): ?>
          <tr>
            <td colspan="6" class="text-muted">No audit records.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

