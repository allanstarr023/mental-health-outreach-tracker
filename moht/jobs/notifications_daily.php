<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

$pdo = moht_db();
$tomorrow = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');

$insert = $pdo->prepare('
  INSERT INTO notifications (user_id, patient_id, due_date, type, message)
  SELECT
    NULL,
    p.id,
    v.next_due_date,
    "due_tomorrow",
    LEFT(CONCAT("Due tomorrow: ", p.full_name, " (", p.file_number, ")"), 255)
  FROM patients p
  JOIN (
    SELECT patient_id, MAX(visit_date) AS last_visit_date
    FROM visits
    WHERE deleted_at IS NULL
    GROUP BY patient_id
  ) lv ON lv.patient_id = p.id
  JOIN visits v
    ON v.patient_id = lv.patient_id AND v.visit_date = lv.last_visit_date AND v.deleted_at IS NULL
  WHERE p.deleted_at IS NULL
    AND p.active_status = 1
    AND v.next_due_date = :tomorrow
    AND NOT EXISTS (
      SELECT 1
      FROM notifications n
      WHERE n.deleted_at IS NULL
        AND n.type = "due_tomorrow"
        AND n.patient_id = p.id
        AND n.due_date = v.next_due_date
    )
');

$insert->execute([':tomorrow' => $tomorrow]);

echo (int)$insert->rowCount();
