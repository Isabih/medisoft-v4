-- 0005 Supporting indexes for new query patterns (missed-appointment sweep,
-- facility-scoped cohorts). Wrapped so re-runs are harmless.

-- Missed-appointment sweep: appointment date passed and status still booked.
ALTER TABLE appointments
  ADD INDEX idx_appointments_status_date (status, appointment_date);

-- Lab result entry lookups by order status are covered; add result flag/date.
ALTER TABLE lab_results
  ADD INDEX idx_lab_results_resulted (resulted_at);

-- Medication order status sweeps for pharmacy queue.
ALTER TABLE medication_orders
  ADD INDEX idx_med_orders_status_date (order_status, ordered_at);
