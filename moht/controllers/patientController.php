<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function moht_patients_list(array $query): array
{
    $pdo = moht_db();

    $q = trim((string)($query['q'] ?? ''));
    $frequency = (string)($query['frequency'] ?? '');
    $risk = (string)($query['risk_flag'] ?? '');

    $where = ['deleted_at IS NULL', 'active_status = 1'];
    $params = [];

    if ($q !== '') {
        $where[] = '(full_name LIKE :q OR file_number LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }

    if (in_array($frequency, ['monthly', 'bi_weekly', 'tri_weekly'], true)) {
        $where[] = 'last_frequency = :frequency';
        $params[':frequency'] = $frequency;
    }

    if ($risk === '1' || $risk === '0') {
        $where[] = 'risk_flag = :risk_flag';
        $params[':risk_flag'] = (int)$risk;
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $stmt = $pdo->prepare("
      SELECT
        id, full_name, file_number, address, phone_number, risk_flag, active_status,
        last_visit_date, last_medication, last_frequency, next_due_date,
        created_at, updated_at
      FROM patients
      {$whereSql}
      ORDER BY full_name ASC
      LIMIT 1000
    ");
    $stmt->execute($params);

    return ['patients' => $stmt->fetchAll()];
}

function moht_patients_get(int $id): array
{
    $pdo = moht_db();

    $p = $pdo->prepare('SELECT * FROM patients WHERE id = :id AND deleted_at IS NULL LIMIT 1');
    $p->execute([':id' => $id]);
    $patient = $p->fetch();

    if (!$patient) {
        http_response_code(404);
        return ['error' => 'Patient not found.'];
    }

    $v = $pdo->prepare('
      SELECT v.*, u.full_name AS user_full_name, u.email AS user_email
      FROM visits v
      JOIN users u ON u.id = v.user_id
      WHERE v.patient_id = :patient_id AND v.deleted_at IS NULL
      ORDER BY v.visit_date DESC, v.created_at DESC
      LIMIT 200
    ');
    $v->execute([':patient_id' => $id]);

    return ['patient' => $patient, 'visits' => $v->fetchAll()];
}

function moht_patients_create(array $body): array
{
    $pdo = moht_db();
    $actor = moht_current_user();

    $fullName = trim((string)($body['full_name'] ?? ''));
    $fileNumber = trim((string)($body['file_number'] ?? ''));
    $address = trim((string)($body['address'] ?? ''));
    $phoneNumber = trim((string)($body['phone_number'] ?? ''));
    $riskFlag = (int)($body['risk_flag'] ?? 0);

    if ($fullName === '' || $fileNumber === '') {
        http_response_code(422);
        return ['error' => 'full_name and file_number are required.'];
    }

    $ins = $pdo->prepare('
      INSERT INTO patients (full_name, file_number, address, phone_number, risk_flag, active_status)
      VALUES (:full_name, :file_number, :address, :phone_number, :risk_flag, 1)
    ');

    try {
        $ins->execute([
            ':full_name' => $fullName,
            ':file_number' => $fileNumber,
            ':address' => $address !== '' ? $address : null,
            ':phone_number' => $phoneNumber !== '' ? $phoneNumber : null,
            ':risk_flag' => $riskFlag ? 1 : 0,
        ]);
    } catch (Throwable $e) {
        http_response_code(409);
        return ['error' => 'file_number already exists.'];
    }

    $id = (int)$pdo->lastInsertId();
    moht_audit($pdo, $actor ? (int)$actor['id'] : null, 'create', 'patient', $id, ['file_number' => $fileNumber]);

    return moht_patients_get($id);
}

function moht_patients_update(int $id, array $body): array
{
    $pdo = moht_db();
    $actor = moht_current_user();

    $p = $pdo->prepare('SELECT id, file_number, active_status, risk_flag FROM patients WHERE id = :id AND deleted_at IS NULL LIMIT 1');
    $p->execute([':id' => $id]);
    $existing = $p->fetch();
    if (!$existing) {
        http_response_code(404);
        return ['error' => 'Patient not found.'];
    }

    $fullName = trim((string)($body['full_name'] ?? ''));
    $fileNumber = trim((string)($body['file_number'] ?? ''));
    $address = trim((string)($body['address'] ?? ''));
    $phoneNumber = trim((string)($body['phone_number'] ?? ''));
    $riskFlag = isset($body['risk_flag']) ? (int)$body['risk_flag'] : null;
    $activeStatus = isset($body['active_status']) ? (int)$body['active_status'] : null;

    if ($fullName === '' || $fileNumber === '') {
        http_response_code(422);
        return ['error' => 'full_name and file_number are required.'];
    }

    $upd = $pdo->prepare('
      UPDATE patients
      SET full_name = :full_name,
          file_number = :file_number,
          address = :address,
          phone_number = :phone_number,
          risk_flag = :risk_flag,
          active_status = :active_status
      WHERE id = :id
    ');

    try {
        $upd->execute([
            ':id' => $id,
            ':full_name' => $fullName,
            ':file_number' => $fileNumber,
            ':address' => $address !== '' ? $address : null,
            ':phone_number' => $phoneNumber !== '' ? $phoneNumber : null,
            ':risk_flag' => $riskFlag === null ? 0 : ($riskFlag ? 1 : 0),
            ':active_status' => $activeStatus === null ? 1 : ($activeStatus ? 1 : 0),
        ]);
    } catch (Throwable $e) {
        http_response_code(409);
        return ['error' => 'file_number already exists.'];
    }

    $actorId = $actor ? (int)$actor['id'] : null;
    $fromActive = (int)($existing['active_status'] ?? 1);
    $toActive = $activeStatus === null ? $fromActive : ($activeStatus ? 1 : 0);
    $fromRisk = (int)($existing['risk_flag'] ?? 0);
    $toRisk = $riskFlag === null ? $fromRisk : ($riskFlag ? 1 : 0);

    moht_audit($pdo, $actorId, 'update', 'patient', $id, [
        'file_number_from' => (string)($existing['file_number'] ?? ''),
        'file_number_to' => $fileNumber,
        'active_status_from' => $fromActive,
        'active_status_to' => $toActive,
        'risk_flag_from' => $fromRisk,
        'risk_flag_to' => $toRisk,
    ]);
    if ($fromActive === 1 && $toActive === 0) {
        moht_audit($pdo, $actorId, 'deactivate', 'patient', $id, ['file_number' => $fileNumber]);
    } elseif ($fromActive === 0 && $toActive === 1) {
        moht_audit($pdo, $actorId, 'activate', 'patient', $id, ['file_number' => $fileNumber]);
    }

    return moht_patients_get($id);
}

function moht_patients_delete(int $id): array
{
    $pdo = moht_db();
    $actor = moht_current_user();

    $upd = $pdo->prepare('
      UPDATE patients
      SET active_status = 0, deleted_at = NOW()
      WHERE id = :id AND deleted_at IS NULL
    ');
    $upd->execute([':id' => $id]);

    if ($upd->rowCount() < 1) {
        http_response_code(404);
        return ['error' => 'Patient not found.'];
    }

    moht_audit($pdo, $actor ? (int)$actor['id'] : null, 'delete', 'patient', $id);
    return ['ok' => true];
}
