-- ============================================================
-- MJP Casting ERP — company_info & vendor_info Masters
-- Safe, non-breaking migration script
-- Run on local AND Hostinger phpMyAdmin (`crit_mjp_casting`)
-- ============================================================

CREATE TABLE IF NOT EXISTS `company_info` (
  `company_id` int(11) NOT NULL AUTO_INCREMENT,
  `company_code` varchar(30) DEFAULT NULL,
  `company_name` varchar(200) NOT NULL,
  `legal_name` varchar(200) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `address_line1` varchar(150) DEFAULT NULL,
  `address_line2` varchar(150) DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `pincode` varchar(20) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `state_code` varchar(10) DEFAULT NULL,
  `country` varchar(100) DEFAULT 'India',
  `phone` varchar(50) DEFAULT NULL,
  `mobile` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `website` varchar(150) DEFAULT NULL,
  `gst_no` varchar(50) DEFAULT NULL,
  `pan_no` varchar(30) DEFAULT NULL,
  `cin_no` varchar(50) DEFAULT NULL,
  `bank_name` varchar(150) DEFAULT NULL,
  `branch` varchar(150) DEFAULT NULL,
  `ac_holder_name` varchar(150) DEFAULT NULL,
  `ac_no` varchar(50) DEFAULT NULL,
  `ifsc_code` varchar(30) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(50) NOT NULL DEFAULT 'Active',
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int(11) DEFAULT NULL,
  `updated_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`company_id`),
  UNIQUE KEY `uq_company_code` (`company_code`),
  KEY `idx_company_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `vendor_info` (
  `vendor_id` int(11) NOT NULL AUTO_INCREMENT,
  `vendor_code` varchar(30) DEFAULT NULL,
  `vendor_name` varchar(200) NOT NULL,
  `vendor_type` varchar(100) DEFAULT 'Raw Material',
  `contact_person` varchar(100) DEFAULT NULL,
  `address_line1` varchar(150) DEFAULT NULL,
  `address_line2` varchar(150) DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `pincode` varchar(20) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `state_code` varchar(10) DEFAULT NULL,
  `country` varchar(100) DEFAULT 'India',
  `phone` varchar(50) DEFAULT NULL,
  `mobile` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `gst_no` varchar(50) DEFAULT NULL,
  `pan_no` varchar(30) DEFAULT NULL,
  `msme_no` varchar(50) DEFAULT NULL,
  `payment_terms` varchar(100) DEFAULT NULL,
  `credit_days` int(11) NOT NULL DEFAULT 0,
  `bank_name` varchar(150) DEFAULT NULL,
  `branch` varchar(150) DEFAULT NULL,
  `ac_holder_name` varchar(150) DEFAULT NULL,
  `ac_no` varchar(50) DEFAULT NULL,
  `ifsc_code` varchar(30) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Active',
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int(11) DEFAULT NULL,
  `updated_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`vendor_id`),
  UNIQUE KEY `uq_vendor_code` (`vendor_code`),
  KEY `idx_vendor_name` (`vendor_name`),
  KEY `idx_vendor_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Optional non-breaking link to purchase_inward_info
ALTER TABLE `purchase_inward_info`
  ADD COLUMN `vendor_id` int(11) NULL AFTER `item_id`,
  ADD KEY `idx_pur_inward_vendor` (`vendor_id`);

-- One-time backfill of distinct supplier names into vendor_info
INSERT IGNORE INTO `vendor_info` (`vendor_name`, `vendor_type`, `status`)
SELECT DISTINCT UPPER(TRIM(supplier_name)), 'Raw Material', 'Active'
FROM `purchase_inward_info`
WHERE `status` != 'Delete'
  AND `supplier_name` IS NOT NULL
  AND TRIM(`supplier_name`) != '';
