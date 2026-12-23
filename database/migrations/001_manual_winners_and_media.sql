-- Run this once against the existing production database (packgeqe_hopebridge_grants)
-- to enable: (1) admin-created winners that are not tied to an application,
-- and (2) uploaded image/video testimonials in addition to external video URLs.
USE packgeqe_hopebridge_grants;

-- Note: application_id normally only carries a UNIQUE key, not an enforced
-- foreign key, on many shared-hosting imports. If your winners table does
-- have a real FK on application_id (check with the query below), drop it
-- first with: ALTER TABLE winners DROP FOREIGN KEY <real_name>;
--   SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME
--   FROM information_schema.KEY_COLUMN_USAGE
--   WHERE TABLE_SCHEMA = 'packgeqe_hopebridge_grants' AND TABLE_NAME = 'winners';
ALTER TABLE winners
  MODIFY application_id BIGINT UNSIGNED NULL;

ALTER TABLE testimonials
  MODIFY video_url VARCHAR(500) NULL,
  MODIFY video_type ENUM('youtube','vimeo','mp4','image') NOT NULL DEFAULT 'youtube',
  ADD COLUMN media_path VARCHAR(255) NULL AFTER thumbnail;
