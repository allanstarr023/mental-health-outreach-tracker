<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

moht_require_role(['admin', 'supervisor']);

$pdo = moht_db();
$basePath = moht_base_path();

$entity = trim((string)($_GET['entity'] ?? ''));
$action = trim((string)($_GET['action'] ?? ''));
$userId = (int)($_GET['user_id'] ?? 0);

$where = [];
$params = [];

if ($entity !== '') {
    $where[] = 'a.entity = :entity';
    $params[':entity'] = $entity;
}
if ($action !== '') {
    $where[] = 'a.action = :action';
    $params[':action'] = $action;
}
if ($userId > 0) {
    $where[] = 'a.user_id = :user_id';
    $params[':user_id'] = $userId;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("
  SELECT a.*, u.email AS user_email, u.full_name AS user_full_name
  FROM audit_logs a
  LEFT JOIN users u ON u.id = a.user_id
  {$whereSql}
  ORDER BY a.created_at DESC
  LIMIT 500
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$usersStmt = $pdo->prepare('SELECT id, email, full_name FROM users WHERE deleted_at IS NULL ORDER BY email ASC LIMIT 500');
$usersStmt->execute();
$userRows = $usersStmt->fetchAll();

$pageTitle = 'Audit Logs';
$activeNav = 'audit';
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
    <div class="col-12 col-md-4 col-lg-3">
      <label class="form-label">Entity</label>
      <input class="form-control" name="entity" value="<?php echo htmlspecialchars($entity, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. patient, visit, user">
    </div>
    <div class="col-12 col-md-4 col-lg-3">
      <label class="form-label">Action</label>
      <input class="form-control" name="action" value="<?php echo htmlspecialchars($action, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. create, update, delete, login">
    </div>
    <div class="col-12 col-md-4 col-lg-3">
      <label class="form-label">User</label>
      <select class="form-select" name="user_id">
        <option value="">Any</option>
        <?php foreach ($userRows as $u): ?>
          <option value="<?php echo (int)$u['id']; ?>" <?php echo $userId === (int)$u['id'] ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars((string)($u['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-lg-3 d-flex gap-2 align-items-end">
      <button class="btn btn-outline-primary flex-fill" type="submit">Apply</button>
      <a class="btn btn-outline-secondary flex-fill" href="<?php echo $basePath; ?>/users/audit.php">Reset</a>
    </div>
  </div>
</form>

<div class="card card-soft p-3">
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead>
        <tr>
          <th>Timestamp</th>
          <th>User</th>
          <th>Action</th>
          <th>Table</th>
          <th>Record ID</th>
          <th class="d-none d-lg-table-cell">Details</th>
          <th class="d-none d-lg-table-cell">IP</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <?php
            $detailsRaw = (string)($r['meta_json'] ?? '');
            $detailsPretty = $detailsRaw;
            if ($detailsRaw !== '') {
                $decoded = json_decode($detailsRaw, true);
                if (is_array($decoded)) {
                    $detailsPretty = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: $detailsRaw;
                }
            }
            $detailsId = 'auditDetails' . (int)($r['id'] ?? 0);
          ?>
          <tr>
            <td class="text-muted small"><?php echo htmlspecialchars((string)$r['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td>
              <div class="fw-semibold"><?php echo htmlspecialchars((string)($r['user_full_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="small text-muted"><?php echo htmlspecialchars((string)($r['user_email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            </td>
            <td class="fw-semibold"><?php echo htmlspecialchars((string)$r['action'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars((string)$r['entity'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars((string)($r['entity_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="d-none d-lg-table-cell">
              <?php if ($detailsRaw === ''): ?>
                <span class="text-muted small">—</span>
              <?php else: ?>
                <div class="d-flex align-items-center gap-2">
                  <span class="text-muted small text-truncate" style="max-width: 240px;"><?php echo htmlspecialchars($detailsRaw, ENT_QUOTES, 'UTF-8'); ?></span>
                  <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#<?php echo htmlspecialchars($detailsId, ENT_QUOTES, 'UTF-8'); ?>">View</button>
                </div>
                <?php
                  echo moht_modal_html(
                      $detailsId,
                      'Audit Details',
                      '<pre class="mb-0 small">' . htmlspecialchars($detailsPretty, ENT_QUOTES, 'UTF-8') . '</pre>'
                  );
                ?>
              <?php endif; ?>
            </td>
            <td class="d-none d-lg-table-cell text-muted small"><?php echo htmlspecialchars((string)($r['ip'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr><td colspan="7" class="text-muted">No audit logs found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
