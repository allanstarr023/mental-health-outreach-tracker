<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

moht_require_login();

$pdo = moht_db();
$user = moht_current_user();

$error = '';
$fullName = '';
$fileNumber = '';
$address = '';
$phone = '';
$contactInfo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    moht_require_csrf();

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $fileNumber = trim((string)($_POST['file_number'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $contactInfo = trim((string)($_POST['contact_info'] ?? ''));

    if ($fullName === '' || $fileNumber === '') {
        $error = 'Full name and file number are required.';
    } else {
        try {
            $stmt = $pdo->prepare('
              INSERT INTO patients (full_name, file_number, address, phone, contact_info)
              VALUES (:full_name, :file_number, :address, :phone, :contact_info)
            ');
            $stmt->execute([
                ':full_name' => $fullName,
                ':file_number' => $fileNumber,
                ':address' => $address !== '' ? $address : null,
                ':phone' => $phone !== '' ? $phone : null,
                ':contact_info' => $contactInfo !== '' ? $contactInfo : null,
            ]);

            $patientId = (int)$pdo->lastInsertId();
            moht_audit($pdo, $user ? (int)$user['id'] : null, 'create', 'patient', $patientId, ['file_number' => $fileNumber]);

            moht_flash_set('success', 'Patient created.');
            moht_redirect('/mental-health-outreach-tracker/patients/view.php?id=' . $patientId);
        } catch (PDOException $e) {
            if ((int)$e->errorInfo[1] === 1062) {
                $error = 'File number already exists.';
            } else {
                $error = 'Failed to create patient.';
            }
        }
    }
}

$pageTitle = 'Add Patient';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 fw-bold mb-0">Add Patient</h1>
  <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/patients/index.php">Back</a>
</div>

<?php if ($error !== ''): ?>
  <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<form class="card card-soft p-3" method="post" novalidate>
  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

  <div class="row g-2">
    <div class="col-12 col-lg-6">
      <label class="form-label">Full Name</label>
      <input class="form-control" name="full_name" required value="<?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-lg-6">
      <label class="form-label">File Number</label>
      <input class="form-control" name="file_number" required value="<?php echo htmlspecialchars($fileNumber, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12">
      <label class="form-label">Address</label>
      <input class="form-control" name="address" value="<?php echo htmlspecialchars($address, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-lg-6">
      <label class="form-label">Phone (optional)</label>
      <input class="form-control" name="phone" value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-lg-6">
      <label class="form-label">Contact Info (optional)</label>
      <input class="form-control" name="contact_info" value="<?php echo htmlspecialchars($contactInfo, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 mt-2">
      <button class="btn btn-primary" type="submit">Save Patient</button>
    </div>
  </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>

