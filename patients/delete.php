<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

moht_require_login();
moht_require_role(['admin']);

moht_require_csrf();

$pdo = moht_db();
$user = moht_current_user();
$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    exit('Invalid patient.');
}

$stmt = $pdo->prepare('DELETE FROM patients WHERE id = :id');
$stmt->execute([':id' => $id]);

moht_audit($pdo, $user ? (int)$user['id'] : null, 'delete', 'patient', $id);
moht_flash_set('success', 'Patient deleted.');

moht_redirect('/mental-health-outreach-tracker/patients/index.php');

