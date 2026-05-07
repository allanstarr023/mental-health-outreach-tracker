<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/response_helpers.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!moht_is_logged_in()) {
    moht_json_error('Unauthorized', 401);
}

$pdo = moht_db();
$actor = moht_current_user();
$action = (string)($_GET['action'] ?? '');

try {
    if ($action === 'calc_next_due') {
        $visitDate = trim((string)($_GET['visit_date'] ?? ''));
        $frequency = (string)($_GET['frequency'] ?? '');
        if ($visitDate === '' || !in_array($frequency, ['monthly', 'bi_weekly', 'tri_weekly'], true)) {
            moht_json_error('Invalid input.', 422);
        }
        $next = moht_calc_next_due_date($visitDate, $frequency);
        moht_json_ok(['next_due_date' => $next]);
    }

    if ($action === 'history') {
        $patientId = (int)($_GET['patient_id'] ?? 0);
        if ($patientId <= 0) {
            moht_json_error('Invalid patient.', 422);
        }
        $stmt = $pdo->prepare('
          SELECT id, visit_date, medication_administered, frequency, next_due_date, mental_state_notes, general_notes
          FROM visits
          WHERE patient_id = :patient_id AND deleted_at IS NULL
          ORDER BY visit_date DESC, created_at DESC
          LIMIT 200
        ');
        $stmt->execute([':patient_id' => $patientId]);
        moht_json_ok(['visits' => $stmt->fetchAll()]);
    }

    if ($action === 'create') {
        moht_require_post();
        moht_require_csrf_ajax();
        $body = moht_read_json_body();

        $patientId = (int)($body['patient_id'] ?? ($_POST['patient_id'] ?? 0));
        $visitDate = trim((string)($body['visit_date'] ?? ($_POST['visit_date'] ?? '')));
        $medication = trim((string)($body['medication'] ?? ($_POST['medication'] ?? '')));
        $frequency = (string)($body['frequency'] ?? ($_POST['frequency'] ?? ''));
        $mental = trim((string)($body['mental_state_notes'] ?? ($_POST['mental_state_notes'] ?? '')));
        $general = trim((string)($body['general_notes'] ?? ($_POST['general_notes'] ?? '')));

        if ($patientId <= 0 || $visitDate === '' || $medication === '' || !in_array($frequency, ['monthly', 'bi_weekly', 'tri_weekly'], true)) {
            moht_json_error('Patient, visit date, medication, and frequency are required.', 422);
        }

        $nextDue = moht_calc_next_due_date($visitDate, $frequency);

        $pdo->beginTransaction();
        $ins = $pdo->prepare('
          INSERT INTO visits (patient_id, user_id, visit_date, medication_id, medication_administered, frequency, next_due_date, mental_state_notes, general_notes, status)
          VALUES (:patient_id, :user_id, :visit_date, NULL, :medication, :frequency, :next_due_date, :mental, :general, :status)
        ');
        $ins->execute([
            ':patient_id' => $patientId,
            ':user_id' => $actor ? (int)$actor['id'] : null,
            ':visit_date' => $visitDate,
            ':medication' => $medication,
            ':frequency' => $frequency,
            ':next_due_date' => $nextDue,
            ':mental' => $mental !== '' ? $mental : null,
            ':general' => $general !== '' ? $general : null,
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
            ':medication' => $medication,
            ':frequency' => $frequency,
            ':next_due_date' => $nextDue,
        ]);

        $pdo->commit();

        moht_audit($pdo, $actor ? (int)$actor['id'] : null, 'create', 'visit', $visitId, ['patient_id' => $patientId]);
        moht_json_ok(['id' => $visitId, 'next_due_date' => $nextDue], 201);
    }

    if ($action === 'update') {
        moht_require_post();
        moht_require_csrf_ajax();
        $body = moht_read_json_body();

        $id = (int)($body['id'] ?? ($_POST['id'] ?? 0));
        if ($id <= 0) {
            moht_json_error('Invalid visit.', 422);
        }

        $visitDate = trim((string)($body['visit_date'] ?? ($_POST['visit_date'] ?? '')));
        $medication = trim((string)($body['medication'] ?? ($_POST['medication'] ?? '')));
        $frequency = (string)($body['frequency'] ?? ($_POST['frequency'] ?? ''));
        $mental = trim((string)($body['mental_state_notes'] ?? ($_POST['mental_state_notes'] ?? '')));
        $general = trim((string)($body['general_notes'] ?? ($_POST['general_notes'] ?? '')));

        if ($visitDate === '' || $medication === '' || !in_array($frequency, ['monthly', 'bi_weekly', 'tri_weekly'], true)) {
            moht_json_error('Visit date, medication, and frequency are required.', 422);
        }

        $nextDue = moht_calc_next_due_date($visitDate, $frequency);

        $pdo->beginTransaction();
        $upd = $pdo->prepare('
          UPDATE visits
          SET visit_date = :visit_date,
              medication_administered = :medication,
              frequency = :frequency,
              next_due_date = :next_due_date,
              mental_state_notes = :mental,
              general_notes = :general
          WHERE id = :id AND deleted_at IS NULL
        ');
        $upd->execute([
            ':id' => $id,
            ':visit_date' => $visitDate,
            ':medication' => $medication,
            ':frequency' => $frequency,
            ':next_due_date' => $nextDue,
            ':mental' => $mental !== '' ? $mental : null,
            ':general' => $general !== '' ? $general : null,
        ]);
        $pdo->commit();

        moht_audit($pdo, $actor ? (int)$actor['id'] : null, 'update', 'visit', $id);
        moht_json_ok(['id' => $id, 'next_due_date' => $nextDue]);
    }

    moht_json_error('Not Found', 404);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('MOHT ajax visit handler failed');
    moht_json_error('Internal Server Error', 500);
}
