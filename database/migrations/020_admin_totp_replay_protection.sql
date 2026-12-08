-- Prevent reuse of a valid TOTP value within its 30-second time step.
ALTER TABLE admin_mfa_methods
 ADD COLUMN last_totp_counter BIGINT UNSIGNED NULL AFTER confirmed_at;
