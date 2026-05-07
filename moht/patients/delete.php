<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

moht_require_role(['admin']);
moht_require_csrf();

$pdo = moht_db();
$user = moht_current_user();
$basePath = moht_base_path();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid patient.');
}

$stmt = $pdo->prepare('
  UPDATE patients
  SET active_status = 0, deleted_at = NOW()
  WHERE id = :id AND deleted_at IS NULL
');
$stmt->execute([':id' => $id]);

moht_audit($pdo, $user ? (int)$user['id'] : null, 'delete', 'patient', $id);
moht_flash_set('success', 'Patient deleted.');

moht_redirect($basePath . '/patients/index.php');
