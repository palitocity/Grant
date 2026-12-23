-- Run against the production database (packgeqe_hopebridge_grants).
-- Adds public winner records (using grant_types seeded by seed.sql) and
-- raises the homepage impact counters. Safe to re-run: it only INSERTs
-- new winner rows and always overwrites the counters to the values below.
USE packgeqe_hopebridge_grants;

INSERT INTO winners (application_id, grant_type_id, public_display_name, status, award_date, success_note, is_public, created_by) VALUES
(NULL, 1, 'James O.',    'Awarded',   '2026-08-01', 'Used the grant to cover rent while completing a job-training program.', 1, NULL),
(NULL, 2, 'Priscilla A.', 'Completed', '2026-08-05', 'Expanded a home catering business with new equipment.', 1, NULL),
(NULL, 3, 'Daniel K.',   'Awarded',   '2026-08-10', 'Covered tuition fees for the final year of a nursing program.', 1, NULL),
(NULL, 4, 'Grace N.',    'Completed', '2026-08-14', 'Paid for essential medical treatment and follow-up care.', 1, NULL),
(NULL, 5, 'Michael T.',  'Awarded',   '2026-08-18', 'Purchased inventory to reopen a small retail shop.', 1, NULL),
(NULL, 6, 'Sarah B.',    'Processing','2026-08-22', 'Support approved for household stabilization needs.', 1, NULL),
(NULL, 1, 'Emeka U.',    'Completed', '2026-08-25', 'Relocated closer to a new job opportunity.', 1, NULL),
(NULL, 3, 'Ruth I.',     'Awarded',   '2026-08-28', 'Covered textbooks and lab fees for the semester.', 1, NULL);

INSERT INTO site_settings (setting_key, setting_value) VALUES
  ('grants_awarded', '1240'),
  ('applicants_supported', '3800'),
  ('communities_reached', '95'),
  ('active_programs', '6')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
