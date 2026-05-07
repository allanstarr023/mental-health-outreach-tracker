<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/dueDateService.php';

function moht_visits_list(array $query): array
{
    $pdo = moht_db();

    $where = ['v.deleted_at IS NULL'];
    $params = [];

    if (!empty($query['patient_id'])) {
        $where[] = 'v.patient_id = :patient_id';
        $params[':patient_id'] = (int)$query['patient_id'];
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $stmt = $pdo->prepare("
      SELECT v.*, p.full_name AS patient_full_name, p.file_number, u.full_name AS user_full_name, u.email AS user_email
      FROM visits v
      JOIN patients p ON p.id = v.patient_id
      JOIN users u ON u.id = v.user_id
      {$whereSql}
      ORDER BY v.visit_date DESC, v.created_at DESC
      LIMIT 500
    ");
    $stmt->execute($params);
    return ['visits' => $stmt->fetchAll()];
}

function moht_visits_get(int $id): array
{
    $pdo = moht_db();
    $stmt = $pdo->prepare('
      SELECT v.*, p.full_name AS patient_full_name, p.file_number, u.full_name AS user_full_name, u.email AS user_email
      FROM visits v
      JOIN patients p ON p.id = v.patient_id
      JOIN users u ON u.id = v.user_id
      WHERE v.id = :id AND v.deleted_at IS NULL
      LIMIT 1
    ');
    $stmt->execute([':id' => $id]);
    $visit = $stmt->fetch();

    if (!$visit) {
        http_response_code(404);
        return ['error' => 'Visit not found.'];
    }

    return ['visit' => $visit];
}

function moht_visits_list_for_patient(int $patientId, array $query): array
{
    $pdo = moht_db();

    $stmt = $pdo->prepare('
      SELECT v.*, u.full_name AS user_full_name, u.email AS user_email
      FROM visits v
      JOIN users u ON u.id = v.user_id
      WHERE v.patient_id = :patient_id AND v.deleted_at IS NULL
      ORDER BY v.visit_date DESC, v.created_at DESC
      LIMIT 500
    ');
    $stmt->execute([':patient_id' => $patientId]);

    return ['visits' => $stmt->fetchAll()];
}

function moht_visits_create(array $body): array
{
    $pdo = moht_db();
    $actor = moht_current_user();
    if (!$actor) {
        http_response_code(401);
        return ['error' => 'Unauthorized'];
    }

    $patientId = (int)($body['patient_id'] ?? 0);
    $visitDate = trim((string)($body['visit_date'] ?? ''));
    $medicationAdministered = trim((string)($body['medication_administered'] ?? ($body['medication'] ?? '')));
    $frequency = (string)($body['frequency'] ?? '');
    $mentalStateNotes = trim((string)($body['mental_state_notes'] ?? ''));
    $generalNotes = trim((string)($body['general_notes'] ?? ''));

    if ($patientId <= 0 || $visitDate === '' || $medicationAdministered === '' || !in_array($frequency, ['monthly', 'bi_weekly', 'tri_weekly'], true)) {
        http_response_code(422);
        return ['error' => 'patient_id, visit_date, medication_administered, and frequency are required.'];
    }

    $patientStmt = $pdo->prepare('SELECT id FROM patients WHERE id = :id AND deleted_at IS NULL LIMIT 1');
    $patientStmt->execute([':id' => $patientId]);
    if (!$patientStmt->fetch()) {
        http_response_code(404);
        return ['error' => 'Patient not found.'];
    }

    $nextDue = moht_calc_next_due_date_api($visitDate, $frequency);

    $medicationId = null;
    $medStmt = $pdo->prepare('SELECT id FROM medications WHERE name = :name AND deleted_at IS NULL AND active_status = 1 LIMIT 1');
    $medStmt->execute([':name' => $medicationAdministered]);
    $medRow = $medStmt->fetch();
    if ($medRow) {
        $medicationId = (int)$medRow['id'];
    }

    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare('
          INSERT INTO visits (
            patient_id, user_id, visit_date, medication_id, medication_administered,
            frequency, next_due_date, mental_state_notes, general_notes, status
          )
          VALUES (
            :patient_id, :user_id, :visit_date, :medication_id, :medication_administered,
            :frequency, :next_due_date, :mental_state_notes, :general_notes, :status
          )
        ');
        $ins->execute([
            ':patient_id' => $patientId,
            ':user_id' => (int)$actor['id'],
            ':visit_date' => $visitDate,
            ':medication_id' => $medicationId,
            ':medication_administered' => $medicationAdministered,
            ':frequency' => $frequency,
            ':next_due_date' => $nextDue,
            ':mental_state_notes' => $mentalStateNotes !== '' ? $mentalStateNotes : null,
            ':general_notes' => $generalNotes !== '' ? $generalNotes : null,
            ':status' => 'completed',
        ]);

        $visitId = (int)$pdo->lastInsertId();

        $pUpd = $pdo->prepare('
          UPDATE patients
          SET last_visit_date = :visit_date,
              last_medication = :medication,
              last_frequency = :frequency,
              next_due_date = :next_due_date
          WHERE id = :id
        ');
        $pUpd->execute([
            ':id' => $patientId,
            ':visit_date' => $visitDate,
            ':medication' => $medicationAdministered,
            ':frequency' => $frequency,
            ':next_due_date' => $nextDue,
        ]);

        moht_audit($pdo, (int)$actor['id'], 'create', 'visit', $visitId, ['patient_id' => $patientId, 'next_due_date' => $nextDue]);
        $pdo->commit();

        return moht_visits_get($visitId);
    } catch (Throwable $e) {
        $pdo->rollBack();
        http_response_code(500);
        return ['error' => 'Failed to create visit.'];
    }
}

