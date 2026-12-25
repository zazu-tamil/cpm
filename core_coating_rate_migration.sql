-- ============================================================
-- MJP Casting ERP — Core Coating Rate Migration
-- Run on local AND Hostinger phpMyAdmin (`crit_mjp_casting`)
-- ============================================================

ALTER TABLE `core_maker_rate_info`
  ADD COLUMN `coating_rate` FLOAT(12,2) NOT NULL DEFAULT 0.00 AFTER `rate`;

ALTER TABLE `core_plan_info`
  ADD COLUMN `is_coated` TINYINT(1) NOT NULL DEFAULT 0 AFTER `core_maker_rate`,
  ADD COLUMN `coating_rate` FLOAT(12,2) NOT NULL DEFAULT 0.00 AFTER `is_coated`;
