-- Speed (8 Dec 2026): indexes on the columns Medisoft joins and filters on everywhere, found missing by the query
-- statistics (performance_schema). Worst cases before: the reception payment list checked receipts with no index on
-- client_id (a full scan of 174 000 receipts per patient listed: 13.7 s per list, 56.8 s for 200 patients), and
-- upid_patients had no index at all, so every patient list scanned its 29 000 rows (6 of the 10 slowest queries).
-- Each index is added only when the table and its columns exist and no index of that name is there (safe to run
-- again); ALGORITHM=INPLACE, LOCK=NONE keeps the tables usable while it is built. Nothing is changed or deleted.

-- upid_patients.idx_up_patient: joined by almost every patient list (worklists, reception, FP, NCD, payments)
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'upid_patients' AND column_name IN ('patient_id'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'upid_patients' AND index_name = 'idx_up_patient');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `upid_patients` ADD INDEX idx_up_patient (`patient_id`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- upid_patients.idx_up_upid: search and lookup by UPID
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'upid_patients' AND column_name IN ('upid'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'upid_patients' AND index_name = 'idx_up_upid');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `upid_patients` ADD INDEX idx_up_upid (`upid`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- upid_patients.idx_up_client: joins on client_id
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'upid_patients' AND column_name IN ('client_id'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'upid_patients' AND index_name = 'idx_up_client');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `upid_patients` ADD INDEX idx_up_client (`client_id`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- receipts.idx_receipts_client_date: payment status per patient and day (reception, NCD, billing lists)
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'receipts' AND column_name IN ('client_id', 'receipt_date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'receipts' AND index_name = 'idx_receipts_client_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE `receipts` ADD INDEX idx_receipts_client_date (`client_id`, `receipt_date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- posologies.idx_poso_client_date: prescriptions of a patient
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'posologies' AND column_name IN ('client_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'posologies' AND index_name = 'idx_poso_client_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE `posologies` ADD INDEX idx_poso_client_date (`client_id`, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- encounters.idx_enc_client_date: encounters of a patient
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'encounters' AND column_name IN ('client_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'encounters' AND index_name = 'idx_enc_client_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE `encounters` ADD INDEX idx_enc_client_date (`client_id`, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- encounter_patients.idx_encp_client_date: encounters of a patient
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'encounter_patients' AND column_name IN ('client_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'encounter_patients' AND index_name = 'idx_encp_client_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE `encounter_patients` ADD INDEX idx_encp_client_date (`client_id`, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- ncds.idx_ncds_date: NCD lists by day
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'ncds' AND column_name IN ('date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'ncds' AND index_name = 'idx_ncds_date');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `ncds` ADD INDEX idx_ncds_date (`date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- upids.idx_upids_upid: UPID lookup
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'upids' AND column_name IN ('upid'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'upids' AND index_name = 'idx_upids_upid');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `upids` ADD INDEX idx_upids_upid (`upid`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- upids.idx_upids_client: UPID of a patient
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'upids' AND column_name IN ('client_id'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'upids' AND index_name = 'idx_upids_client');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `upids` ADD INDEX idx_upids_client (`client_id`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- referral.idx_referral_client: referrals of a patient
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'referral' AND column_name IN ('client_id'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'referral' AND index_name = 'idx_referral_client');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `referral` ADD INDEX idx_referral_client (`client_id`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- cpns_2.idx_cpns2_client_date: ANC visits of a patient
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'cpns_2' AND column_name IN ('client_id', 'date'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'cpns_2' AND index_name = 'idx_cpns2_client_date');
SET @s = IF(@c = 2 AND @i = 0, 'ALTER TABLE `cpns_2` ADD INDEX idx_cpns2_client_date (`client_id`, `date`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- sms.idx_sms_client: messages of a patient
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'sms' AND column_name IN ('client_id'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'sms' AND index_name = 'idx_sms_client');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `sms` ADD INDEX idx_sms_client (`client_id`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- rhie_upload_queue.idx_rhieq_client: RHIE queue of a patient
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'rhie_upload_queue' AND column_name IN ('client_id'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'rhie_upload_queue' AND index_name = 'idx_rhieq_client');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `rhie_upload_queue` ADD INDEX idx_rhieq_client (`client_id`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- fp_obstetric_history.idx_fpobs_patient: FP obstetric history of a client
SET @c = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'fp_obstetric_history' AND column_name IN ('patient_id'));
SET @i = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'fp_obstetric_history' AND index_name = 'idx_fpobs_patient');
SET @s = IF(@c = 1 AND @i = 0, 'ALTER TABLE `fp_obstetric_history` ADD INDEX idx_fpobs_patient (`patient_id`), ALGORITHM=INPLACE, LOCK=NONE', 'SELECT 1');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
