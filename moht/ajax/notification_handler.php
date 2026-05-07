<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/response_helpers.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!moht_is_logged_in()) {
    moht_json_error('Unauthorized', 401);
}

$pdo = moht_db();
$user = moht_current_user();
$action = (string)($_GET['action'] ?? '');

try {
    $today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
    $tomorrow = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');

    if ($action === 'summary') {
        $stmt = $pdo->prepare('
          SELECT
            SUM(CASE WHEN next_due_date < :today THEN 1 ELSE 0 END) AS overdueCount,
            SUM(CASE WHEN next_due_date = :today THEN 1 ELSE 0 END) AS dueTodayCount,
            SUM(CASE WHEN next_due_date = :tomorrow THEN 1 ELSE 0 END) AS dueTomorrowCount
          FROM patients
          WHERE deleted_at IS NULL AND active_status = 1 AND next_due_date IS NOT NULL
        ');
        $stmt->execute([':today' => $today, ':tomorrow' => $tomorrow]);
        $row = $stmt->fetch() ?: [];

        $unreadStmt = $pdo->prepare('
          SELECT COUNT(*) AS c
          FROM notifications
          WHERE deleted_at IS NULL AND read_at IS NULL AND (user_id IS NULL OR user_id = :user_id)
        ');
        $unreadStmt->execute([':user_id' => $user ? (int)$user['id'] : 0]);
        $unread = (int)(($unreadStmt->fetch()['c'] ?? 0));

        moht_json_ok([
            'summary' => [
                'overdue' => (int)($row['overdueCount'] ?? 0),
                'due_today' => (int)($row['dueTodayCount'] ?? 0),
                'due_tomorrow' => (int)($row['dueTomorrowCount'] ?? 0),
                'unread_notifications' => $unread,
            ],
        ]);
    }

    if ($action === 'list') {
        $show = (string)($_GET['show'] ?? 'unread');
        $show = $show === 'all' ? 'all' : 'unread';
        $where = ['n.deleted_at IS NULL', '(n.user_id IS NULL OR n.user_id = :user_id)'];
        if ($show === 'unread') {
            $where[] = 'n.read_at IS NULL';
        }
        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $stmt = $pdo->prepare("
          SELECT
            n.id,
            n.type,
            n.message,
            n.due_date,
            n.created_at,
            n.read_at,
            p.id AS patient_id,
            p.full_name,
            p.file_number,
            p.address,
            p.last_medication,
            lv.medication_administered
          FROM notifications n
          LEFT JOIN patients p ON p.id = n.patient_id
          LEFT JOIN (
            SELECT v1.patient_id, v1.medication_administered
            FROM visits v1
            JOIN (
              SELECT patient_id, MAX(visit_date) AS last_visit_date
              FROM visits
              WHERE deleted_at IS NULL
              GROUP BY patient_id
            ) x ON x.patient_id = v1.patient_id AND x.last_visit_date = v1.visit_date
            WHERE v1.deleted_at IS NULL
          ) lv ON lv.patient_id = p.id
          {$whereSql}
          ORDER BY (n.read_at IS NULL) DESC, n.created_at DESC
          LIMIT 200
        ");
        $stmt->execute([':user_id' => $user ? (int)$user['id'] : 0]);
        moht_json_ok(['notifications' => $stmt->fetchAll()]);
    }

    if ($action === 'mark_read') {
        moht_require_post();
        moht_require_csrf_ajax();
        $body = moht_read_json_body();

        $notificationId = (int)($body['notification_id'] ?? ($_POST['notification_id'] ?? 0));
        if ($notificationId <= 0) {
            moht_json_error('Invalid input.', 422);
        }

        $upd = $pdo->prepare('
          UPDATE notifications
          SET read_at = COALESCE(read_at, NOW())
          WHERE id = :id AND deleted_at IS NULL AND (user_id IS NULL OR user_id = :user_id)
        ');
        $upd->execute([':id' => $notificationId, ':user_id' => $user ? (int)$user['id'] : 0]);

        moht_audit($pdo, $user ? (int)$user['id'] : null, 'read', 'notification', $notificationId);
        moht_json_ok();
    }

    if ($action === 'push_placeholder') {
        moht_json_ok(['status' => 'placeholder']);
    }

    moht_json_error('Not Found', 404);
} catch (Throwable $e) {
    error_log('MOHT ajax notification handler failed');
    moht_json_error('Internal Server Error', 500);
}
