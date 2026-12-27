-- Migration: Add nullable shift column to breakdown_log_info for standalone Fettling breakdown log
-- Safe for existing Melting, Moulding, Core Shop records (shift remains NULL)

ALTER TABLE `breakdown_log_info`
  ADD COLUMN `shift` VARCHAR(20) NULL DEFAULT NULL AFTER `breakdown_date`,
  ADD INDEX `idx_bd_dept_date_shift` (`department`, `breakdown_date`, `shift`);
