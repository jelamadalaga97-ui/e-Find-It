-- Run once on an existing database after taking a full backup.
-- Adds a stable teacher-account owner without changing report contents.
ALTER TABLE reports
    ADD COLUMN user_id INT NULL AFTER id,
    ADD INDEX idx_reports_user_id (user_id),
    ADD CONSTRAINT fk_reports_user_id
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- Backfill only report names that resolve to exactly one active teacher.
-- Ambiguous and unmatched legacy rows remain admin-visible but teacher-private.
UPDATE reports AS r
JOIN users AS u
    ON u.role = 'teacher'
    AND u.status = 'active'
    AND (
        LOWER(TRIM(u.fullname)) = LOWER(TRIM(r.teacher))
        OR LOWER(TRIM(u.username)) = LOWER(TRIM(r.teacher))
    )
SET r.user_id = u.id
WHERE (
    SELECT COUNT(DISTINCT candidate.id)
    FROM users AS candidate
    WHERE candidate.role = 'teacher'
      AND candidate.status = 'active'
      AND (
          LOWER(TRIM(candidate.fullname)) = LOWER(TRIM(r.teacher))
          OR LOWER(TRIM(candidate.username)) = LOWER(TRIM(r.teacher))
      )
) = 1;
