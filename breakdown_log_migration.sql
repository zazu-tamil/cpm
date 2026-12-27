-- ============================================================
-- MJP Casting ERP — Reusable Multi-Row Breakdown Log Table
-- Supports Melting / Moulding / Fettling / Core Shop
-- Run on local AND Hostinger phpMyAdmin (`crit_mjp_casting`)
-- ============================================================

CREATE TABLE IF NOT EXISTS `breakdown_log_info` (
  `breakdown_log_id` int(11) NOT NULL AUTO_INCREMENT,
  `department` varchar(50) NOT NULL,
  `ref_id` int(11) NOT NULL,
  `breakdown_date` date DEFAULT NULL,
  `breakdown_type_id` int(11) NOT NULL,
  `time_from` time NOT NULL,
  `time_to` time NOT NULL,
  `duration_mins` int(11) NOT NULL DEFAULT 0,
  `remarks` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Active',
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int(11) DEFAULT NULL,
  `updated_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`breakdown_log_id`),
  KEY `idx_bl_dept_ref` (`department`, `ref_id`, `status`),
  KEY `idx_bl_type` (`breakdown_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
