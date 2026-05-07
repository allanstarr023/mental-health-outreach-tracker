<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

moht_require_login();

$pdo = moht_db();
$user = moht_current_user();

$patientId = (int)($_GET['patient_id'] ?? 0);
$error = '';

$patientsStmt = $pdo->prepare('SELECT id, full_name, file_number FROM patients ORDER BY full_name ASC LIMIT 500');
$patientsStmt->execute();
$patients = $patientsStmt->fetchAll();

$visitDate = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
$medication = '';
$frequency = 'monthly';
$notes = '';
$nextDue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    moht_require_csrf();

    $patientId = (int)($_POST['patient_id'] ?? 0);
    $visitDate = trim((string)($_POST['visit_date'] ?? ''));
    $medication = trim((string)($_POST['medication'] ?? ''));
    $frequency = (string)($_POST['frequency'] ?? '');
    $notes = trim((string)($_POST['notes'] ?? ''));

    if ($patientId <= 0 || $visitDate === '' || $medication === '' || !in_array($frequency, ['monthly', 'bi-weekly', 'tri-weekly'], true)) {
        $error = 'Patient, visit date, medication, and frequency are required.';
    } else {
        try {
            $nextDue = moht_calc_next_due_date($visitDate, $frequency);

            $pdo->beginTransaction();

            $visitStmt = $pdo->prepare('
              INSERT INTO visits (patient_id, visit_date, medication, frequency, next_due_date, notes, created_by)
              VALUES (:patient_id, :visit_date, :medication, :frequency, :next_due_date, :notes, :created_by)
            ');
            $visitStmt->execute([
                ':patient_id' => $patientId,
                ':visit_date' => $visitDate,
                ':medication' => $medication,
                ':frequency' => $frequency,
                ':next_due_date' => $nextDue,
                ':notes' => $notes !== '' ? $notes : null,
                ':created_by' => $user ? (int)$user['id'] : null,
            ]);
            $visitId = (int)$pdo->lastInsertId();

            $patientUpd = $pdo->prepare('
              UPDATE patients
              SET last_visit_date = :visit_date,
                  last_medication = :medication,
                  last_frequency = :frequency,
                  next_due_date = :next_due_date
              WHERE id = :id
            ');
            $patientUpd->execute([
                ':id' => $patientId,
                ':visit_date' => $visitDate,
                ':medication' => $medication,
                ':frequency' => $frequency,
                ':next_due_date' => $nextDue,
            ]);

            $pdo->commit();

            moht_audit($pdo, $user ? (int)$user['id'] : null, 'create', 'visit', $visitId, ['patient_id' => $patientId]);
            moht_flash_set('success', 'Visit saved.');
            moht_redirect('/mental-health-outreach-tracker/patients/view.php?id=' . $patientId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Failed to save visit.';
        }
    }
}

$pageTitle = 'Log Visit';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';

?>
<div class="d-flex d-lg-none mb-3">
  <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-expanded="false">
    Menu
  </button>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 fw-bold mb-0">Log Visit</h1>
  <a class="btn btn-outline-secondary" href="/mental-health-outreach-tracker/dashboard.php">Back</a>
</div>

<?php if ($error !== ''): ?>
  <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<form class="card card-soft p-3" method="post" novalidate>
  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

  <div class="row g-2">
    <div class="col-12 col-lg-6">
      <label class="form-label">Patient</label>
      <select class="form-select" name="patient_id" required>
        <option value="">Select a patient</option>
        <?php foreach ($patients as $p): ?>
          <option value="<?php echo (int)$p['id']; ?>" <?php echo (int)$p['id'] === $patientId ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars((string)$p['full_name'] . ' (File ' . (string)$p['file_number'] . ')', ENT_QUOTES, 'UTF-8'); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-lg-3">
      <label class="form-label">Date of Visit</label>
      <input class="form-control" type="date" name="visit_date" data-moht="visit-date" required value="<?php echo htmlspecialchars($visitDate, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12 col-lg-3">
      <label class="form-label">Frequency</label>
      <select class="form-select" name="frequency" data-moht="frequency" required>
        <option value="monthly" <?php echo $frequency === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
        <option value="bi-weekly" <?php echo $frequency === 'bi-weekly' ? 'selected' : ''; ?>>Bi-weekly</option>
        <option value="tri-weekly" <?php echo $frequency === 'tri-weekly' ? 'selected' : ''; ?>>Tri-weekly</option>
      </select>
    </div>
    <div class="col-12">
      <label class="form-label">Medication Administered</label>
      <input class="form-control" name="medication" required value="<?php echo htmlspecialchars($medication, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g., Haloperidol 50mg IM">
    </div>
    <div class="col-12 col-lg-4">
      <label class="form-label">Next Due Date (Auto-calculated)</label>
      <input class="form-control" type="date" name="next_due_date" data-moht="next-due" readonly value="<?php echo htmlspecialchars($nextDue, ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-12">
      <label class="form-label">Notes</label>
      <textarea class="form-control" name="notes" rows="4" placeholder="Mental state observations, compliance, concerns..."><?php echo htmlspecialchars($notes, ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>
    <div class="col-12 mt-2">
      <button class="btn btn-primary" type="submit">Save Visit</button>
    </div>
  </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>

