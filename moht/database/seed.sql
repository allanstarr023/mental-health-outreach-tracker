USE quantwr6_moht;

SET FOREIGN_KEY_CHECKS = 0;
DELETE FROM notification_ack;
DELETE FROM notifications;
DELETE FROM audit_logs;
DELETE FROM visits;
DELETE FROM medications;
DELETE FROM patients;
DELETE FROM users;

ALTER TABLE users AUTO_INCREMENT = 1;
ALTER TABLE patients AUTO_INCREMENT = 1;
ALTER TABLE medications AUTO_INCREMENT = 1;
ALTER TABLE visits AUTO_INCREMENT = 1;
ALTER TABLE notifications AUTO_INCREMENT = 1;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO users (email, password_hash, full_name, role, active_status) VALUES
('admin@moht.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MOHT Admin', 'admin', 1),
('officer@moht.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MOHT Officer', 'officer', 1),
('supervisor@moht.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MOHT Supervisor', 'supervisor', 1);

INSERT INTO medications (name, route, active_status) VALUES
('Haloperidol 50mg IM', 'IM', 1),
('Fluphenazine 25mg IM', 'IM', 1),
('Zuclopenthixol 200mg IM', 'IM', 1);

INSERT INTO patients (full_name, file_number, address, phone_number, risk_flag, active_status, contact_info) VALUES
('Alex Rivera (Fake)', 'F20001', '12 Bay Street, Port Example', '868-555-0201', 1, 1, NULL),
('Jordan Singh (Fake)', 'F20002', '8 Hill Road, Port Example', '868-555-0202', 0, 1, NULL),
('Casey Chen (Fake)', 'F20003', '44 Cedar Ave, Port Example', '868-555-0203', 0, 1, NULL),
('Taylor James (Fake)', 'F20004', '3 Sunrise Drive, Port Example', '868-555-0204', 0, 1, NULL),
('Morgan Ali (Fake)', 'F20005', '19 Palm Court, Port Example', '868-555-0205', 0, 1, NULL),
('Riley Francis (Fake)', 'F20006', '27 Orchid Lane, Port Example', '868-555-0206', 1, 1, NULL),
('Avery Pierre (Fake)', 'F20007', '5 Mango Street, Port Example', '868-555-0207', 0, 1, NULL),
('Quinn Patel (Fake)', 'F20008', '101 Harbour View, Port Example', '868-555-0208', 0, 1, NULL);

INSERT INTO visits (patient_id, user_id, visit_date, medication_id, medication_administered, frequency, next_due_date, mental_state_notes, general_notes, status) VALUES
-- Patient 1 (overdue)
(1, 2, DATE_SUB(CURDATE(), INTERVAL 60 DAY), 1, 'Haloperidol 50mg IM', 'monthly', DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 60 DAY), INTERVAL 1 MONTH), 'Fake seed: stable.', 'Fake seed: routine follow-up.', 'completed'),
(1, 2, DATE_SUB(CURDATE(), INTERVAL 39 DAY), 2, 'Fluphenazine 25mg IM', 'tri_weekly', DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 39 DAY), INTERVAL 21 DAY), 'Fake seed: calm.', 'Fake seed: no issues reported.', 'completed'),
(1, 1, DATE_SUB(CURDATE(), INTERVAL 17 DAY), 1, 'Haloperidol 50mg IM', 'bi_weekly', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Fake seed: stable mood.', 'Fake seed: adherence good.', 'completed'),

-- Patient 2 (due today)
(2, 2, DATE_SUB(CURDATE(), INTERVAL 28 DAY), 2, 'Fluphenazine 25mg IM', 'bi_weekly', DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 28 DAY), INTERVAL 14 DAY), 'Fake seed: cooperative.', NULL, 'completed'),
(2, 3, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 2, 'Fluphenazine 25mg IM', 'bi_weekly', CURDATE(), 'Fake seed: calm.', 'Fake seed: due today scenario.', 'completed'),

-- Patient 3 (due tomorrow)
(3, 2, DATE_SUB(CURDATE(), INTERVAL 41 DAY), 3, 'Zuclopenthixol 200mg IM', 'tri_weekly', DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 41 DAY), INTERVAL 21 DAY), 'Fake seed: neutral affect.', NULL, 'completed'),
(3, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 3, 'Zuclopenthixol 200mg IM', 'tri_weekly', DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Fake seed: stable.', 'Fake seed: due tomorrow scenario.', 'completed'),

-- Patient 4 (upcoming this week)
(4, 2, DATE_SUB(CURDATE(), INTERVAL 24 DAY), 2, 'Fluphenazine 25mg IM', 'tri_weekly', DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 24 DAY), INTERVAL 21 DAY), 'Fake seed: calm.', NULL, 'completed'),
(4, 3, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 2, 'Fluphenazine 25mg IM', 'bi_weekly', DATE_ADD(CURDATE(), INTERVAL 4 DAY), NULL, 'Fake seed: upcoming this week scenario.', 'completed'),

-- Patient 5 (upcoming later)
(5, 3, DATE_SUB(CURDATE(), INTERVAL 55 DAY), 3, 'Zuclopenthixol 200mg IM', 'monthly', DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 55 DAY), INTERVAL 1 MONTH), NULL, 'Fake seed: routine visit.', 'completed'),
(5, 1, DATE_SUB(CURDATE(), INTERVAL 33 DAY), 1, 'Haloperidol 50mg IM', 'bi_weekly', DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 33 DAY), INTERVAL 14 DAY), 'Fake seed: stable.', NULL, 'completed'),
(5, 2, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 3, 'Zuclopenthixol 200mg IM', 'tri_weekly', DATE_ADD(CURDATE(), INTERVAL 9 DAY), 'Fake seed: stable.', 'Fake seed: upcoming later scenario.', 'completed'),

-- Patient 6 (overdue)
(6, 2, DATE_SUB(CURDATE(), INTERVAL 40 DAY), 2, 'Fluphenazine 25mg IM', 'monthly', DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 40 DAY), INTERVAL 1 MONTH), NULL, 'Fake seed: routine visit.', 'completed'),
(6, 3, DATE_SUB(CURDATE(), INTERVAL 29 DAY), 1, 'Haloperidol 50mg IM', 'tri_weekly', DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 29 DAY), INTERVAL 21 DAY), 'Fake seed: calm.', NULL, 'completed'),
(6, 2, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 2, 'Fluphenazine 25mg IM', 'bi_weekly', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Fake seed: anxious but cooperative.', 'Fake seed: overdue scenario.', 'completed'),

-- Patient 7 (due tomorrow)
(7, 1, DATE_SUB(CURDATE(), INTERVAL 48 DAY), 1, 'Haloperidol 50mg IM', 'monthly', DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 48 DAY), INTERVAL 1 MONTH), NULL, 'Fake seed: routine visit.', 'completed'),
(7, 2, DATE_SUB(CURDATE(), INTERVAL 27 DAY), 3, 'Zuclopenthixol 200mg IM', 'tri_weekly', DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 27 DAY), INTERVAL 21 DAY), 'Fake seed: stable.', NULL, 'completed'),
(7, 2, DATE_SUB(CURDATE(), INTERVAL 13 DAY), 1, 'Haloperidol 50mg IM', 'bi_weekly', DATE_ADD(CURDATE(), INTERVAL 1 DAY), NULL, 'Fake seed: due tomorrow scenario.', 'completed'),

-- Patient 8 (upcoming further out)
(8, 2, DATE_SUB(CURDATE(), INTERVAL 30 DAY), 3, 'Zuclopenthixol 200mg IM', 'tri_weekly', DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 30 DAY), INTERVAL 21 DAY), 'Fake seed: calm.', NULL, 'completed'),
(8, 3, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 2, 'Fluphenazine 25mg IM', 'tri_weekly', DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'Fake seed: stable.', 'Fake seed: upcoming scenario.', 'completed');

UPDATE patients p
JOIN (
  SELECT patient_id, MAX(visit_date) AS last_visit_date
  FROM visits
  WHERE deleted_at IS NULL
  GROUP BY patient_id
) lv ON lv.patient_id = p.id
JOIN visits v
  ON v.patient_id = lv.patient_id
  AND v.visit_date = lv.last_visit_date
  AND v.deleted_at IS NULL
SET
  p.last_visit_date = v.visit_date,
  p.last_medication = v.medication_administered,
  p.last_frequency = v.frequency,
  p.next_due_date = v.next_due_date;

INSERT INTO notifications (patient_id, due_date, type, message) VALUES
(1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'overdue', 'Overdue follow-up required (seed).'),
(2, CURDATE(), 'upcoming', 'Due today reminder (seed).'),
(3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'due_tomorrow', 'Due tomorrow reminder (seed).'),
(6, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'overdue', 'Overdue reminder (seed).');
