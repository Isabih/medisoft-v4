-- 001: laboratory visit status log (one row per change; the latest row is the current status)
-- Visit-level rows have exam_id NULL: pending, progress (received, samples collected), completed.
-- Per-test rows carry exam_id: rejected (with a reason) or pending (reopened).
-- applied-when: table lab_visit_status
CREATE TABLE IF NOT EXISTS lab_visit_status (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  client_id  INT NOT NULL,
  date       DATE NOT NULL,
  exam_id    INT NULL,
  status     ENUM('pending','progress','completed','rejected') NOT NULL,
  reason     VARCHAR(40) NULL,
  note       VARCHAR(250) NULL,
  user_id    INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY lab_vs_idx_visit (client_id, date, id),
  KEY lab_vs_idx_exam (client_id, date, exam_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
