-- 002: rejection is per examination: add exam_id to a table created by the first version of 001
-- applied-when: column lab_visit_status.exam_id
ALTER TABLE lab_visit_status ADD COLUMN exam_id INT NULL AFTER date;
ALTER TABLE lab_visit_status ADD KEY lab_vs_idx_exam (client_id, date, exam_id, id);
