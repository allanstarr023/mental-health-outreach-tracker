<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/response_helpers.php';
require_once __DIR__ . '/../includes/csrf_token.php';

if (!moht_is_logged_in()) {
    moht_json_error('Unauthorized', 401);
}

$pdo = moht_db();
$basePath = moht_base_path();
$action = (string)($_GET['action'] ?? '');

try {
    if ($action === 'search') {
        $q = trim((string)($_GET['q'] ?? ''));
        if ($q === '') {
            moht_json_ok(['patients' => []]);
        }
        $stmt = $pdo->prepare('
          SELECT id, full_name, file_number, next_due_date
          FROM patients
          WHERE deleted_at IS NULL AND active_status = 1 AND (full_name LIKE :q OR file_number LIKE :q OR address LIKE :q)
          ORDER BY full_name ASC
          LIMIT 50
        ');
        $stmt->execute([':q' => '%' . $q . '%']);
        $rows = $stmt->fetchAll();

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => (int)$r['id'],
                'full_name' => (string)$r['full_name'],
                'file_number' => (string)$r['file_number'],
                'next_due_date' => (string)($r['next_due_date'] ?? ''),
                'profile_url' => $basePath . '/patients/profile.php?id=' . (int)$r['id'],
            ];
        }
        moht_json_ok(['patients' => $out]);
    }

    if ($action === 'filter') {
        $status = (string)($_GET['status'] ?? '');
        $frequency = (string)($_GET['frequency'] ?? '');
        $q = trim((string)($_GET['q'] ?? ''));
        $upcomingDays = (int)($_GET['upcoming_days'] ?? 0);
        $sort = (string)($_GET['sort'] ?? 'next_due_date_asc');

        $today = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
        $tomorrow = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d');
        $upcomingTo = $upcomingDays > 0 ? (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+' . $upcomingDays . ' days')->format('Y-m-d') : null;

        $where = ['deleted_at IS NULL', 'active_status = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(full_name LIKE :q OR file_number LIKE :q OR address LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if (in_array($frequency, ['monthly', 'bi_weekly', 'tri_weekly'], true)) {
            $where[] = 'last_frequency = :frequency';
            $params[':frequency'] = $frequency;
        }
        if ($status === 'overdue') {
            $where[] = 'next_due_date IS NOT NULL AND next_due_date < :today';
            $params[':today'] = $today;
        } elseif ($status === 'due_today') {
            $where[] = 'next_due_date = :today';
            $params[':today'] = $today;
        } elseif ($status === 'due_tomorrow') {
            $where[] = 'next_due_date = :tomorrow';
            $params[':tomorrow'] = $tomorrow;
        } elseif ($status === 'upcoming') {
            $where[] = 'next_due_date IS NOT NULL AND next_due_date > :today';
            $params[':today'] = $today;
            if ($upcomingTo) {
                $where[] = 'next_due_date <= :upcoming_to';
                $params[':upcoming_to'] = $upcomingTo;
            }
        }
        $orderBy = 'next_due_date ASC, full_name ASC';
        if ($sort === 'name_asc') {
            $orderBy = 'full_name ASC';
        } elseif ($sort === 'last_visit_date_desc') {
            $orderBy = '(last_visit_date IS NULL) ASC, last_visit_date DESC, full_name ASC';
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $pdo->prepare("SELECT id, full_name, file_number, address, next_due_date FROM patients {$whereSql} ORDER BY {$orderBy} LIMIT 200");
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => (int)$r['id'],
                'full_name' => (string)$r['full_name'],
                'file_number' => (string)$r['file_number'],
                'address' => (string)($r['address'] ?? ''),
                'next_due_date' => (string)($r['next_due_date'] ?? ''),
                'profile_url' => $basePath . '/patients/profile.php?id=' . (int)$r['id'],
            ];
        }
        moht_json_ok(['patients' => $out]);
    }

    if ($action === 'create') {
        moht_require_post();
        moht_require_csrf_ajax();
        $body = moht_read_json_body();

        $fullName = trim((string)($body['full_name'] ?? ($_POST['full_name'] ?? '')));
        $fileNumber = trim((string)($body['file_number'] ?? ($_POST['file_number'] ?? '')));
        $address = trim((string)($body['address'] ?? ($_POST['address'] ?? '')));
        $phoneNumber = trim((string)($body['phone_number'] ?? ($_POST['phone_number'] ?? '')));
        $contactInfo = trim((string)($body['contact_info'] ?? ($_POST['contact_info'] ?? '')));
        $riskFlag = (int)(($body['risk_flag'] ?? ($_POST['risk_flag'] ?? '0')) === '1');
        $activeStatus = (int)(($body['active_status'] ?? ($_POST['active_status'] ?? '1')) === '1');

        if ($fullName === '' || $fileNumber === '') {
            moht_json_error('Full name and file number are required.', 422);
        }

        $stmt = $pdo->prepare('
          INSERT INTO patients (full_name, file_number, address, phone_number, contact_info, risk_flag, active_status)
          VALUES (:full_name, :file_number, :address, :phone_number, :contact_info, :risk_flag, :active_status)
        ');
        $stmt->execute([
            ':full_name' => $fullName,
            ':file_number' => $fileNumber,
            ':address' => $address !== '' ? $address : null,
            ':phone_number' => $phoneNumber !== '' ? $phoneNumber : null,
            ':contact_info' => $contactInfo !== '' ? $contactInfo : null,
            ':risk_flag' => $riskFlag,
            ':active_status' => $activeStatus,
        ]);

        $newId = (int)$pdo->lastInsertId();
        $actor = moht_current_user();
        moht_audit($pdo, $actor ? (int)$actor['id'] : null, 'create', 'patient', $newId, ['file_number' => $fileNumber]);
        moht_json_ok(['id' => $newId, 'profile_url' => $basePath . '/patients/profile.php?id=' . $newId], 201);
    }

    if ($action === 'update') {
        moht_require_post();
        moht_require_csrf_ajax();
        $body = moht_read_json_body();

        $id = (int)($body['id'] ?? ($_POST['id'] ?? 0));
        if ($id <= 0) {
            moht_json_error('Invalid patient.', 422);
        }

        $prevStmt = $pdo->prepare('SELECT file_number, active_status, risk_flag FROM patients WHERE id = :id AND deleted_at IS NULL LIMIT 1');
        $prevStmt->execute([':id' => $id]);
        $prev = $prevStmt->fetch();
        if (!$prev) {
            moht_json_error('Patient not found.', 404);
        }

        $fullName = trim((string)($body['full_name'] ?? ($_POST['full_name'] ?? '')));
        $fileNumber = trim((string)($body['file_number'] ?? ($_POST['file_number'] ?? '')));
        $address = trim((string)($body['address'] ?? ($_POST['address'] ?? '')));
        $phoneNumber = trim((string)($body['phone_number'] ?? ($_POST['phone_number'] ?? '')));
        $contactInfo = trim((string)($body['contact_info'] ?? ($_POST['contact_info'] ?? '')));
        $riskFlag = (int)(($body['risk_flag'] ?? ($_POST['risk_flag'] ?? '0')) === '1');
        $activeStatus = (int)(($body['active_status'] ?? ($_POST['active_status'] ?? '1')) === '1');

        if ($fullName === '' || $fileNumber === '') {
            moht_json_error('Full name and file number are required.', 422);
        }

        $upd = $pdo->prepare('
          UPDATE patients
          SET full_name = :full_name,
              file_number = :file_number,
              address = :address,
              phone_number = :phone_number,
              contact_info = :contact_info,
              risk_flag = :risk_flag,
              active_status = :active_status
          WHERE id = :id AND deleted_at IS NULL
        ');
        $upd->execute([
            ':id' => $id,
            ':full_name' => $fullName,
            ':file_number' => $fileNumber,
            ':address' => $address !== '' ? $address : null,
            ':phone_number' => $phoneNumber !== '' ? $phoneNumber : null,
            ':contact_info' => $contactInfo !== '' ? $contactInfo : null,
            ':risk_flag' => $riskFlag,
            ':active_status' => $activeStatus,
        ]);

        $actor = moht_current_user();
        $actorId = $actor ? (int)$actor['id'] : null;
        $fromActive = (int)($prev['active_status'] ?? 1);
        $fromRisk = (int)($prev['risk_flag'] ?? 0);
        moht_audit($pdo, $actorId, 'update', 'patient', $id, [
            'file_number_from' => (string)($prev['file_number'] ?? ''),
            'file_number_to' => $fileNumber,
            'active_status_from' => $fromActive,
            'active_status_to' => $activeStatus,
            'risk_flag_from' => $fromRisk,
            'risk_flag_to' => $riskFlag,
        ]);
        if ($fromActive === 1 && $activeStatus === 0) {
            moht_audit($pdo, $actorId, 'deactivate', 'patient', $id, ['file_number' => $fileNumber]);
        } elseif ($fromActive === 0 && $activeStatus === 1) {
            moht_audit($pdo, $actorId, 'activate', 'patient', $id, ['file_number' => $fileNumber]);
        }
        moht_json_ok(['id' => $id, 'profile_url' => $basePath . '/patients/profile.php?id=' . $id]);
    }

    moht_json_error('Not Found', 404);
} catch (PDOException $e) {
    if ((int)($e->errorInfo[1] ?? 0) === 1062) {
        moht_json_error('File number already exists.', 409);
    }
    error_log('MOHT ajax patient handler failed');
    moht_json_error('Internal Server Error', 500);
} catch (Throwable $e) {
    error_log('MOHT ajax patient handler failed');
    moht_json_error('Internal Server Error', 500);
}
