-- ============================================================
-- MJP Casting ERP — breakdown_type_info Master & Seed Data
-- Run on local AND Hostinger phpMyAdmin (`crit_mjp_casting`)
-- ============================================================

CREATE TABLE IF NOT EXISTS `breakdown_type_info` (
  `breakdown_type_id` int(11) NOT NULL AUTO_INCREMENT,
  `department` varchar(100) NOT NULL,
  `breakdown_type_name` varchar(150) NOT NULL,
  `breakdown_code` varchar(50) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Active',
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int(11) DEFAULT NULL,
  `updated_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`breakdown_type_id`),
  UNIQUE KEY `uq_bt_dept_name` (`department`, `breakdown_type_name`),
  KEY `idx_bt_dept_status` (`department`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

INSERT IGNORE INTO `breakdown_type_info` (`department`, `breakdown_type_name`, `breakdown_code`, `status`) VALUES
  ('Melting',   'Furnace Lining Patch',           'MLT-01', 'Active'),
  ('Melting',   'Induction Coil Failure',         'MLT-02', 'Active'),
  ('Melting',   'Power Trip / EB Cut',            'MLT-03', 'Active'),
  ('Melting',   'Cooling Tower Issue',            'MLT-04', 'Active'),
  ('Moulding',  'Moulding Machine Hydraulic Leak','MLD-01', 'Active'),
  ('Moulding',  'Sand Mullar Jam',                'MLD-02', 'Active'),
  ('Moulding',  'Conveyor Belt Breakdown',        'MLD-03', 'Active'),
  ('Moulding',  'Compressor Pressure Drop',       'MLD-04', 'Active'),
  ('Fettling',  'Shot Blasting Wheel Fault',      'FTL-01', 'Active'),
  ('Fettling',  'Grinding Machine Failure',       'FTL-02', 'Active'),
  ('Fettling',  'Tumblast Belt Issue',            'FTL-03', 'Active'),
  ('Core Shop', 'Core Shooter Nozzle Block',      'CRS-01', 'Active'),
  ('Core Shop', 'Sand Mixer Fault',               'CRS-02', 'Active'),
  ('Core Shop', 'Heater / Oven Failure',          'CRS-03', 'Active');
