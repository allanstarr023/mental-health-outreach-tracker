<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$pdo = moht_db();
$user = moht_current_user();
$basePath = moht_base_path();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid patient.');
}

$stmt = $pdo->prepare('SELECT * FROM patients WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$patient = $stmt->fetch();
if (!$patient) {
    http_response_code(404);
    exit('Patient not found.');
}

$error = '';
$fullName = (string)$patient['full_name'];
$fileNumber = (string)$patient['file_number'];
$address = (string)($patient['address'] ?? '');
$phoneNumber = (string)($patient['phone_number'] ?? '');
$contactInfo = (string)($patient['contact_info'] ?? '');
$riskFlag = (int)($patient['risk_flag'] ?? 0);
$activeStatus = (int)($patient['active_status'] ?? 1);
$prevRiskFlag = $riskFlag;
$prevActiveStatus = $activeStatus;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    moht_require_csrf();

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $fileNumber = trim((string)($_POST['file_number'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $phoneNumber = trim((string)($_POST['phone_number'] ?? ''));
    $contactInfo = trim((string)($_POST['contact_info'] ?? ''));
    $riskFlag = (int)(($_POST['risk_flag'] ?? '0') === '1');
    $activeStatus = (int)isset($_POST['active_status']);

    if ($fullName === '' || $fileNumber === '') {
        $error = 'Full name and file number are required.';
    } else {
        try {
            $upd = $pdo->prepare('
              UPDATE patients
              SET full_name = :full_name,
                  file_number = :file_number,
                  address = :address,
                  phone_number = :phone_number,
                  contact_info = :contact_info,
                  risk_flag = :risk_flag,
                  active_status = :active_status
              WHERE id = :id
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

            $actorId = $user ? (int)$user['id'] : null;
            moht_audit($pdo, $actorId, 'update', 'patient', $id, [
                'file_number' => $fileNumber,
                'active_status_from' => $prevActiveStatus,
                'active_status_to' => $activeStatus,
                'risk_flag_from' => $prevRiskFlag,
                'risk_flag_to' => $riskFlag,
            ]);
            if ($prevActiveStatus === 1 && $activeStatus === 0) {
                moht_audit($pdo, $actorId, 'deactivate', 'patient', $id, ['file_number' => $fileNumber]);
            } elseif ($prevActiveStatus === 0 && $activeStatus === 1) {
                moht_audit($pdo, $actorId, 'activate', 'patient', $id, ['file_number' => $fileNumber]);
            }
            moht_flash_set('success', 'Patient updated.');
            moht_redirect($basePath . '/patients/profile.php?id=' . $id);
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $error = 'File number already exists.';
            } else {
                $error = 'Failed to update patient.';
            }
        }
    }
}

$pageTitle = 'Edit Patient';
$activeNav = 'patients';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 fw-bold mb-0">Edit Patient</h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/patients/profile.php?id=<?php echo $id; ?>">Back</a>
    <?php if (moht_has_role(['admin'])): ?>
      <form method="post" action="<?php echo $basePath; ?>/patients/delete.php" onsubmit="return confirm('Delete this patient? This also deletes their visits.');">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <button class="btn btn-outline-danger" type="submit">Delete</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<form class="card card-soft p-3 needs-validation" method="post" novalidate>
  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
  <div class="row g-2">
    <div class="col-12 col-lg-6">
      <label class="form-label">Full Name</label>
      <input class="form-control" name="full_name" required value="<?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?>">
      <div class="invalid-feedback">Full name is required.</div>
    </div>
    <div class="col-12 col-lg-6">
      <label class="form-label">File Number</label>
      <input class="form-control" name="file_number" required value="<?php echo htmlspecialchars($fileNumber, ENT_QUOTES, 'UTF-8'); ?>">
      <div class="invalid-feedback">File number is required.</div>
    </div>
    <div class="col-12">
      <label class="form-label">Address</label>
      <input class="form-control" name="address" value="<?php echo htmlspecialchars($address, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-lg-6">
      <label class="form-label">Phone Number (optional)</label>
      <input class="form-control" name="phone_number" value="<?php echo htmlspecialchars($phoneNumber, ENT_QUOTES, 'UTF-8'); ?>" inputmode="tel">
    </div>
    <div class="col-12 col-lg-6">
      <label class="form-label">Contact Info (optional)</label>
      <input class="form-control" name="contact_info" value="<?php echo htmlspecialchars($contactInfo, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-lg-6">
      <label class="form-label">Risk Flag</label>
      <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" role="switch" id="riskFlag" name="risk_flag" value="1" <?php echo $riskFlag ? 'checked' : ''; ?>>
        <label class="form-check-label" for="riskFlag">High risk</label>
      </div>
    </div>
    <div class="col-12 col-lg-6">
      <label class="form-label">Status</label>
      <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" role="switch" id="activeStatus" name="active_status" value="1" <?php echo $activeStatus ? 'checked' : ''; ?>>
        <label class="form-check-label" for="activeStatus">Active</label>
      </div>
    </div>
    <div class="col-12 mt-2">
      <button class="btn btn-primary" type="submit">Save Changes</button>
    </div>
  </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
