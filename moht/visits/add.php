<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

$pdo = moht_db();
$user = moht_current_user();
$basePath = moht_base_path();

$patientId = (int)($_GET['patient_id'] ?? 0);
$return = (string)($_GET['return'] ?? '');
$returnDate = trim((string)($_GET['date'] ?? ''));
$apiEndpoint = $basePath . '/api/visits';
$error = '';

$patientsStmt = $pdo->prepare('
  SELECT id, full_name, file_number
  FROM patients
  WHERE deleted_at IS NULL AND active_status = 1
  ORDER BY full_name ASC
  LIMIT 500
');
$patientsStmt->execute();
$patients = $patientsStmt->fetchAll();

$visitDate = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
$medication = '';
$frequency = 'monthly';
$mentalStateNotes = '';
$generalNotes = '';
$nextDue = '';

if (!in_array($return, ['profile', 'daily'], true)) {
    $return = $returnDate !== '' ? 'daily' : ($patientId > 0 ? 'profile' : 'profile');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $returnDate)) {
    $returnDate = $visitDate;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    moht_require_csrf();

    $patientId = (int)($_POST['patient_id'] ?? 0);
    $visitDate = trim((string)($_POST['visit_date'] ?? ''));
    $medication = trim((string)($_POST['medication'] ?? ''));
    $frequency = (string)($_POST['frequency'] ?? '');
    $mentalStateNotes = trim((string)($_POST['mental_state_notes'] ?? ''));
    $generalNotes = trim((string)($_POST['general_notes'] ?? ''));

    if ($patientId <= 0 || $visitDate === '' || $medication === '' || !in_array($frequency, ['monthly', 'bi_weekly', 'tri_weekly'], true)) {
        $error = 'Patient, visit date, medication, and frequency are required.';
    } else {
        try {
            $nextDue = moht_calc_next_due_date($visitDate, $frequency);

            $pdo->beginTransaction();

            $visitStmt = $pdo->prepare('
              INSERT INTO visits (
                patient_id, user_id, visit_date, medication_id, medication_administered,
                frequency, next_due_date, mental_state_notes, general_notes, status
              )
              VALUES (
                :patient_id, :user_id, :visit_date, NULL, :medication_administered,
                :frequency, :next_due_date, :mental_state_notes, :general_notes, :status
              )
            ');
            $visitStmt->execute([
                ':patient_id' => $patientId,
                ':user_id' => $user ? (int)$user['id'] : null,
                ':visit_date' => $visitDate,
                ':medication_administered' => $medication,
                ':frequency' => $frequency,
                ':next_due_date' => $nextDue,
                ':mental_state_notes' => $mentalStateNotes !== '' ? $mentalStateNotes : null,
                ':general_notes' => $generalNotes !== '' ? $generalNotes : null,
                ':status' => 'completed',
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
            if ($return === 'daily') {
                moht_redirect($basePath . '/calendar/daily.php?date=' . urlencode($returnDate));
            }
            moht_redirect($basePath . '/patients/profile.php?id=' . $patientId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Failed to save visit.';
        }
    }
}

$pageTitle = 'Log Visit';
$activeNav = 'visits';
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
  <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/dashboard/index.php">Back</a>
</div>

<?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<form class="card card-soft p-3 needs-validation" method="post" novalidate data-moht="log-visit-form" data-endpoint="<?php echo htmlspecialchars($apiEndpoint, ENT_QUOTES, 'UTF-8'); ?>" data-return="<?php echo htmlspecialchars($return, ENT_QUOTES, 'UTF-8'); ?>" data-return-date="<?php echo htmlspecialchars($returnDate, ENT_QUOTES, 'UTF-8'); ?>">
  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
  <input type="hidden" name="return" value="<?php echo htmlspecialchars($return, ENT_QUOTES, 'UTF-8'); ?>">
  <input type="hidden" name="date" value="<?php echo htmlspecialchars($returnDate, ENT_QUOTES, 'UTF-8'); ?>">

  <div class="row g-2">
    <div class="col-12 col-lg-6">
      <label class="form-label">Patient Search</label>
      <input class="form-control" type="search" placeholder="Search by name or file number" data-moht="patient-search" data-endpoint="<?php echo $basePath; ?>/ajax/patient_handler.php">
      <div class="mt-2" data-moht="patient-search-results"></div>
    </div>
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
      <div class="invalid-feedback">Select a patient.</div>
    </div>
    <div class="col-12 col-lg-3">
      <label class="form-label">Date of Visit</label>
      <input class="form-control" type="date" name="visit_date" data-moht="visit-date" required value="<?php echo htmlspecialchars($visitDate, ENT_QUOTES, 'UTF-8'); ?>">
      <div class="invalid-feedback">Visit date is required.</div>
    </div>
    <div class="col-12 col-lg-3">
      <label class="form-label">Frequency</label>
      <div class="btn-group w-100" role="group" aria-label="Frequency">
        <input class="btn-check" type="radio" name="frequency" id="freqMonthly" data-moht="frequency" required value="monthly" <?php echo $frequency === 'monthly' ? 'checked' : ''; ?>>
        <label class="btn btn-outline-primary" for="freqMonthly">Monthly</label>
        <input class="btn-check" type="radio" name="frequency" id="freqBiWeekly" data-moht="frequency" value="bi_weekly" <?php echo $frequency === 'bi_weekly' ? 'checked' : ''; ?>>
        <label class="btn btn-outline-primary" for="freqBiWeekly">Bi-weekly</label>
        <input class="btn-check" type="radio" name="frequency" id="freqTriWeekly" data-moht="frequency" value="tri_weekly" <?php echo $frequency === 'tri_weekly' ? 'checked' : ''; ?>>
        <label class="btn btn-outline-primary" for="freqTriWeekly">Tri-weekly</label>
      </div>
      <div class="invalid-feedback">Select a frequency.</div>
    </div>
    <div class="col-12">
      <label class="form-label">Medication Administered</label>
      <input class="form-control" name="medication" required value="<?php echo htmlspecialchars($medication, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g., Haloperidol 50mg IM">
      <div class="invalid-feedback">Medication is required.</div>
    </div>
    <div class="col-12 col-lg-4">
      <label class="form-label">Next Due Date (Auto-calculated)</label>
      <input class="form-control" type="date" name="next_due_date" data-moht="next-due" readonly value="<?php echo htmlspecialchars($nextDue, ENT_QUOTES, 'UTF-8'); ?>">
      <div class="form-text">Updates automatically when you change visit date or frequency.</div>
      <button class="btn btn-sm btn-outline-secondary mt-2" type="button" data-moht-calc-next-due data-endpoint="<?php echo $basePath; ?>/ajax/visit_handler.php">Recalculate (Server)</button>
    </div>
    <div class="col-12 col-lg-6">
      <label class="form-label">Mental State Notes</label>
      <textarea class="form-control" name="mental_state_notes" rows="4" placeholder="Mental state observations, compliance..."><?php echo htmlspecialchars($mentalStateNotes, ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>
    <div class="col-12 col-lg-6">
      <label class="form-label">General Notes</label>
      <textarea class="form-control" name="general_notes" rows="4" placeholder="Any concerns, follow-up..."><?php echo htmlspecialchars($generalNotes, ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>
    <div class="col-12 mt-2">
      <button class="btn btn-primary" type="submit">Save Visit</button>
    </div>
  </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
