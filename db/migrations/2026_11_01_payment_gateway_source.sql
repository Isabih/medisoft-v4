-- Records which gateway created an IremboPay invoice.
-- Existing records remain NULL until their origin is verified.

ALTER TABLE payment_transactions
ADD COLUMN gateway_source ENUM('central', 'local') NULL
AFTER payment_method;
