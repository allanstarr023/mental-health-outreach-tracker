<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function moht_calendar_month(array $query): array
{
    $month = trim((string)($query['month'] ?? ''));
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        http_response_code(422);
        return ['error' => 'month must be YYYY-MM'];
    }

    $from = $month . '-01';
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $from, new DateTimeZone('UTC'));
    if (!$dt) {
        http_response_code(422);
        return ['error' => 'Invalid month'];
    }

    $to = $dt->modify('last day of this month')->format('Y-m-d');

    $pdo = moht_db();
    $stmt = $pdo->prepare('
      SELECT next_due_date AS date, COUNT(*) AS due_count
      FROM patients
      WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL AND next_due_date BETWEEN :from AND :to
      GROUP BY next_due_date
      ORDER BY next_due_date ASC
    ');
    $stmt->execute([':from' => $from, ':to' => $to]);

    return ['from' => $from, 'to' => $to, 'days' => $stmt->fetchAll()];
}

function moht_calendar_day(array $query): array
{
    $date = trim((string)($query['date'] ?? ''));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        http_response_code(422);
        return ['error' => 'date must be YYYY-MM-DD'];
    }

    $pdo = moht_db();
    $stmt = $pdo->prepare('
      SELECT id, full_name, file_number, address, phone_number, risk_flag, last_medication, last_frequency, next_due_date
      FROM patients
      WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date = :date
      ORDER BY full_name ASC
      LIMIT 500
    ');
    $stmt->execute([':date' => $date]);

    return ['date' => $date, 'patients' => $stmt->fetchAll()];
}

function moht_calendar_upcoming(array $query): array
{
    $days = (int)($query['days'] ?? 7);
    $days = max(1, min($days, 60));

    $today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
    $to = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+' . $days . ' days')->format('Y-m-d');

    $pdo = moht_db();
    $stmt = $pdo->prepare('
      SELECT id, full_name, file_number, address, phone_number, risk_flag, last_medication, last_frequency, next_due_date
      FROM patients
      WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL AND next_due_date BETWEEN :today AND :to
      ORDER BY next_due_date ASC, full_name ASC
      LIMIT 1000
    ');
    $stmt->execute([':today' => $today, ':to' => $to]);

    return ['from' => $today, 'to' => $to, 'patients' => $stmt->fetchAll()];
}

function moht_calendar_overdue(): array
{
    $today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
    $pdo = moht_db();

    $stmt = $pdo->prepare('
      SELECT id, full_name, file_number, address, phone_number, risk_flag, last_medication, last_frequency, next_due_date
      FROM patients
      WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL AND next_due_date < :today
      ORDER BY next_due_date ASC, full_name ASC
      LIMIT 1000
    ');
    $stmt->execute([':today' => $today]);

    return ['date' => $today, 'patients' => $stmt->fetchAll()];
}

