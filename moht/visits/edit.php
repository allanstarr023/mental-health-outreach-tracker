<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

moht_require_role(['admin', 'supervisor']);

$pdo = moht_db();
$actor = moht_current_user();
$basePath = moht_base_path();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid visit.');
}

$stmt = $pdo->prepare('SELECT * FROM visits WHERE id = :id AND deleted_at IS NULL LIMIT 1');
$stmt->execute([':id' => $id]);
$visit = $stmt->fetch();
if (!$visit) {
    http_response_code(404);
    exit('Visit not found.');
}

$patientId = (int)$visit['patient_id'];

$error = '';
$visitDate = (string)$visit['visit_date'];
$medication = (string)$visit['medication_administered'];
$frequency = (string)$visit['frequency'];
$mentalStateNotes = (string)($visit['mental_state_notes'] ?? '');
$generalNotes = (string)($visit['general_notes'] ?? '');
$nextDue = (string)$visit['next_due_date'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    moht_require_csrf();

    $visitDate = trim((string)($_POST['visit_date'] ?? ''));
    $medication = trim((string)($_POST['medication'] ?? ''));
    $frequency = (string)($_POST['frequency'] ?? '');
    $mentalStateNotes = trim((string)($_POST['mental_state_notes'] ?? ''));
    $generalNotes = trim((string)($_POST['general_notes'] ?? ''));

    if ($visitDate === '' || $medication === '' || !in_array($frequency, ['monthly', 'bi_weekly', 'tri_weekly'], true)) {
        $error = 'Visit date, medication, and frequency are required.';
    } else {
        try {
            $nextDue = moht_calc_next_due_date($visitDate, $frequency);

            $pdo->beginTransaction();

            $upd = $pdo->prepare('
              UPDATE visits
              SET visit_date = :visit_date,
                  medication_administered = :medication_administered,
                  frequency = :frequency,
                  next_due_date = :next_due_date,
                  mental_state_notes = :mental_state_notes,
                  general_notes = :general_notes
              WHERE id = :id
            ');
            $upd->execute([
                ':id' => $id,
                ':visit_date' => $visitDate,
                ':medication_administered' => $medication,
                ':frequency' => $frequency,
                ':next_due_date' => $nextDue,
                ':mental_state_notes' => $mentalStateNotes !== '' ? $mentalStateNotes : null,
                ':general_notes' => $generalNotes !== '' ? $generalNotes : null,
            ]);

            $latestStmt = $pdo->prepare('
              SELECT id
              FROM visits
              WHERE patient_id = :patient_id AND deleted_at IS NULL
              ORDER BY visit_date DESC, created_at DESC
              LIMIT 1
            ');
            $latestStmt->execute([':patient_id' => $patientId]);
            $latest = $latestStmt->fetch();

            if ($latest && (int)$latest['id'] === $id) {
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
            }

            $pdo->commit();

            moht_audit($pdo, $actor ? (int)$actor['id'] : null, 'update', 'visit', $id, [
                'patient_id' => $patientId,
                'visit_date' => $visitDate,
                'frequency' => $frequency,
                'next_due_date' => $nextDue,
            ]);
            moht_flash_set('success', 'Visit updated.');
            moht_redirect($basePath . '/patients/profile.php?id=' . $patientId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Failed to update visit.';
        }
    }
}

$pageTitle = 'Edit Visit';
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
  <h1 class="h4 fw-bold mb-0">Edit Visit</h1>
  <a class="btn btn-outline-secondary" href="<?php echo $basePath; ?>/patients/profile.php?id=<?php echo $patientId; ?>">Back</a>
</div>

<?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<form class="card card-soft p-3 needs-validation" method="post" novalidate>
  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(moht_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">

  <div class="row g-2">
    <div class="col-12 col-lg-4">
      <label class="form-label">Date of Visit</label>
      <input class="form-control" type="date" name="visit_date" data-moht="visit-date" required value="<?php echo htmlspecialchars($visitDate, ENT_QUOTES, 'UTF-8'); ?>">
      <div class="invalid-feedback">Visit date is required.</div>
    </div>
    <div class="col-12 col-lg-4">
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
    <div class="col-12 col-lg-4">
      <label class="form-label">Next Due Date (Auto-calculated)</label>
      <input class="form-control" type="date" data-moht="next-due" readonly value="<?php echo htmlspecialchars($nextDue, ENT_QUOTES, 'UTF-8'); ?>">
      <div class="form-text">Updates automatically when you change visit date or frequency.</div>
      <button class="btn btn-sm btn-outline-secondary mt-2" type="button" data-moht-calc-next-due data-endpoint="<?php echo $basePath; ?>/ajax/visit_handler.php">Recalculate (Server)</button>
    </div>
    <div class="col-12">
      <label class="form-label">Medication Administered</label>
      <input class="form-control" name="medication" required value="<?php echo htmlspecialchars($medication, ENT_QUOTES, 'UTF-8'); ?>">
      <div class="invalid-feedback">Medication is required.</div>
    </div>
    <div class="col-12 col-lg-6">
      <label class="form-label">Mental State Notes</label>
      <textarea class="form-control" name="mental_state_notes" rows="4"><?php echo htmlspecialchars($mentalStateNotes, ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>
    <div class="col-12 col-lg-6">
      <label class="form-label">General Notes</label>
      <textarea class="form-control" name="general_notes" rows="4"><?php echo htmlspecialchars($generalNotes, ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>
    <div class="col-12 mt-2">
      <button class="btn btn-primary" type="submit">Save Changes</button>
    </div>
  </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
