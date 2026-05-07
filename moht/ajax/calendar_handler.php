<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/response_helpers.php';

if (!moht_is_logged_in()) {
    moht_json_error('Unauthorized', 401);
}

$pdo = moht_db();
$action = (string)($_GET['action'] ?? '');

try {
    if ($action === 'visits_month') {
        $ym = (string)($_GET['month'] ?? '');
        $month = DateTimeImmutable::createFromFormat('Y-m', $ym, new DateTimeZone('UTC')) ?: new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $first = $month->modify('first day of this month')->setTime(0, 0, 0);
        $last = $month->modify('last day of this month')->setTime(0, 0, 0);

        $stmt = $pdo->prepare('
          SELECT visit_date AS date, COUNT(*) AS visitCount
          FROM visits
          WHERE deleted_at IS NULL AND visit_date BETWEEN :from AND :to
          GROUP BY visit_date
        ');
        $stmt->execute([':from' => $first->format('Y-m-d'), ':to' => $last->format('Y-m-d')]);
        moht_json_ok(['month' => $first->format('Y-m'), 'days' => $stmt->fetchAll()]);
    }

    if ($action === 'visits_day') {
        $date = (string)($_GET['date'] ?? '');
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date, new DateTimeZone('UTC'));
        if (!$dt) {
            moht_json_error('Invalid date.', 422);
        }
        $stmt = $pdo->prepare('
          SELECT v.*, p.full_name AS patient_name, p.file_number
          FROM visits v
          JOIN patients p ON p.id = v.patient_id
          WHERE v.deleted_at IS NULL AND p.deleted_at IS NULL AND v.visit_date = :date
          ORDER BY v.created_at DESC
          LIMIT 500
        ');
        $stmt->execute([':date' => $dt->format('Y-m-d')]);
        moht_json_ok(['date' => $dt->format('Y-m-d'), 'visits' => $stmt->fetchAll()]);
    }

    if ($action === 'visits_week') {
        $date = (string)($_GET['date'] ?? '');
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date, new DateTimeZone('UTC')) ?: new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $dow = (int)$dt->format('N');
        $start = $dt->modify('-' . ($dow - 1) . ' days')->setTime(0, 0, 0);
        $end = $start->modify('+6 days')->setTime(0, 0, 0);

        $stmt = $pdo->prepare('
          SELECT v.*, p.full_name AS patient_name, p.file_number
          FROM visits v
          JOIN patients p ON p.id = v.patient_id
          WHERE v.deleted_at IS NULL AND p.deleted_at IS NULL AND v.visit_date BETWEEN :from AND :to
          ORDER BY v.visit_date ASC, v.created_at DESC
          LIMIT 2000
        ');
        $stmt->execute([':from' => $start->format('Y-m-d'), ':to' => $end->format('Y-m-d')]);
        moht_json_ok(['from' => $start->format('Y-m-d'), 'to' => $end->format('Y-m-d'), 'visits' => $stmt->fetchAll()]);
    }

    if ($action === 'month') {
        $ym = (string)($_GET['month'] ?? '');
        $month = DateTimeImmutable::createFromFormat('Y-m', $ym, new DateTimeZone('UTC')) ?: new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $first = $month->modify('first day of this month')->setTime(0, 0, 0);
        $last = $month->modify('last day of this month')->setTime(0, 0, 0);

        $stmt = $pdo->prepare('
          SELECT next_due_date AS date, COUNT(*) AS dueCount
          FROM patients
          WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL AND next_due_date BETWEEN :from AND :to
          GROUP BY next_due_date
        ');
        $stmt->execute([':from' => $first->format('Y-m-d'), ':to' => $last->format('Y-m-d')]);
        moht_json_ok(['month' => $first->format('Y-m'), 'days' => $stmt->fetchAll()]);
    }

    if ($action === 'day') {
        $date = (string)($_GET['date'] ?? '');
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date, new DateTimeZone('UTC'));
        if (!$dt) {
            moht_json_error('Invalid date.', 422);
        }
        $stmt = $pdo->prepare('
          SELECT id, full_name, file_number, address, last_medication, next_due_date
          FROM patients
          WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date = :date
          ORDER BY full_name ASC
          LIMIT 500
        ');
        $stmt->execute([':date' => $dt->format('Y-m-d')]);
        moht_json_ok(['date' => $dt->format('Y-m-d'), 'patients' => $stmt->fetchAll()]);
    }

    if ($action === 'week') {
        $date = (string)($_GET['date'] ?? '');
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date, new DateTimeZone('UTC')) ?: new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $dow = (int)$dt->format('N');
        $start = $dt->modify('-' . ($dow - 1) . ' days')->setTime(0, 0, 0);
        $end = $start->modify('+6 days')->setTime(0, 0, 0);

        $stmt = $pdo->prepare('
          SELECT id, full_name, file_number, address, last_medication, next_due_date
          FROM patients
          WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL AND next_due_date BETWEEN :from AND :to
          ORDER BY next_due_date ASC, full_name ASC
          LIMIT 1000
        ');
        $stmt->execute([':from' => $start->format('Y-m-d'), ':to' => $end->format('Y-m-d')]);
        moht_json_ok(['from' => $start->format('Y-m-d'), 'to' => $end->format('Y-m-d'), 'patients' => $stmt->fetchAll()]);
    }

    if ($action === 'overdue') {
        $today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
        $stmt = $pdo->prepare('
          SELECT id, full_name, file_number, address, last_medication, next_due_date
          FROM patients
          WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL AND next_due_date < :today
          ORDER BY next_due_date ASC, full_name ASC
          LIMIT 500
        ');
        $stmt->execute([':today' => $today]);
        moht_json_ok(['patients' => $stmt->fetchAll()]);
    }

    if ($action === 'upcoming') {
        $days = max(1, min(60, (int)($_GET['days'] ?? 7)));
        $today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
        $to = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+' . $days . ' days')->format('Y-m-d');
        $stmt = $pdo->prepare('
          SELECT id, full_name, file_number, address, last_medication, next_due_date
          FROM patients
          WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL AND next_due_date >= :today AND next_due_date <= :to
          ORDER BY next_due_date ASC, full_name ASC
          LIMIT 500
        ');
        $stmt->execute([':today' => $today, ':to' => $to]);
        moht_json_ok(['from' => $today, 'to' => $to, 'patients' => $stmt->fetchAll()]);
    }

    moht_json_error('Not Found', 404);
} catch (Throwable $e) {
    error_log('MOHT ajax calendar handler failed');
    moht_json_error('Internal Server Error', 500);
}
