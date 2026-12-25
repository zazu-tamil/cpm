-- ============================================================
-- MJP Casting ERP — Grade Master (Parent) -> Grade Info (Child)
-- Safe, zero-breakage migration script
-- Run this on local AND Hostinger phpMyAdmin (`crit_mjp_casting`)
-- ============================================================

CREATE TABLE IF NOT EXISTS `grade_master` (
  `grade_master_id` int(11) NOT NULL AUTO_INCREMENT,
  `grade_master_name` varchar(150) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Active',
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int(11) DEFAULT NULL,
  `updated_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`grade_master_id`),
  UNIQUE KEY `uq_grade_master_name` (`grade_master_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Add nullable parent FK to grade_info (idempotent check via procedure not required if run once)
ALTER TABLE `grade_info`
  ADD COLUMN `grade_master_id` int(11) NULL AFTER `grade_id`,
  ADD KEY `idx_grade_info_master` (`grade_master_id`);

-- Seed parent families from existing grade_info data
INSERT IGNORE INTO `grade_master` (`grade_master_name`, `status`) VALUES
  ('FG 200', 'Active'),
  ('FG 260', 'Active'),
  ('FG 300', 'Active'),
  ('FG 350', 'Active'),
  ('SG 500/7', 'Active'),
  ('ASTM A 536', 'Active');

-- Map existing 14 child rows to their parent
UPDATE grade_info g
JOIN grade_master gm ON gm.grade_master_name = 'FG 200'
SET g.grade_master_id = gm.grade_master_id
WHERE g.grade_id IN (3, 5);

UPDATE grade_info g
JOIN grade_master gm ON gm.grade_master_name = 'FG 260'
SET g.grade_master_id = gm.grade_master_id
WHERE g.grade_id IN (4, 9, 10, 11, 13, 14);

UPDATE grade_info g
JOIN grade_master gm ON gm.grade_master_name = 'FG 300'
SET g.grade_master_id = gm.grade_master_id
WHERE g.grade_id IN (6, 12);

UPDATE grade_info g
JOIN grade_master gm ON gm.grade_master_name = 'FG 350'
SET g.grade_master_id = gm.grade_master_id
WHERE g.grade_id IN (8);

UPDATE grade_info g
JOIN grade_master gm ON gm.grade_master_name = 'SG 500/7'
SET g.grade_master_id = gm.grade_master_id
WHERE g.grade_id IN (7);

UPDATE grade_info g
JOIN grade_master gm ON gm.grade_master_name = 'ASTM A 536'
SET g.grade_master_id = gm.grade_master_id
WHERE g.grade_id IN (15, 16);
