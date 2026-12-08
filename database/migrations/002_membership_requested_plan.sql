-- Retain the requested membership plan even when the plan catalogue is not yet configured.
SET @velora_has_requested_plan_key = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'memberships'
    AND column_name = 'requested_plan_key'
);
SET @velora_requested_plan_sql = IF(
  @velora_has_requested_plan_key = 0,
  'ALTER TABLE memberships ADD COLUMN requested_plan_key VARCHAR(60) NULL AFTER plan_id',
  'SELECT 1'
);
PREPARE velora_requested_plan_stmt FROM @velora_requested_plan_sql;
EXECUTE velora_requested_plan_stmt;
DEALLOCATE PREPARE velora_requested_plan_stmt;
