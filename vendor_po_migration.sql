-- ============================================================
-- MJP Casting ERP — Vendor Purchase Order (PO) Module
-- Run on local AND Hostinger phpMyAdmin (`crit_mjp_casting`)
-- ============================================================

CREATE TABLE IF NOT EXISTS `vendor_po_info` (
  `vendor_po_id` int(11) NOT NULL AUTO_INCREMENT,
  `po_no` varchar(50) NOT NULL,
  `po_date` date NOT NULL,
  `company_id` int(11) NOT NULL,
  `vendor_id` int(11) NOT NULL,
  `quote_ref_no` varchar(100) DEFAULT NULL,
  `quote_date` date DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `delivery_address` text DEFAULT NULL,
  `payment_terms` varchar(150) DEFAULT NULL,
  `transport_mode` varchar(100) DEFAULT NULL,
  `tax_type` varchar(20) NOT NULL DEFAULT 'CGST_SGST',
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount_amt` decimal(14,2) NOT NULL DEFAULT 0.00,
  `cgst_amt` decimal(14,2) NOT NULL DEFAULT 0.00,
  `sgst_amt` decimal(14,2) NOT NULL DEFAULT 0.00,
  `igst_amt` decimal(14,2) NOT NULL DEFAULT 0.00,
  `freight_amt` decimal(14,2) NOT NULL DEFAULT 0.00,
  `round_off` decimal(10,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `terms_conditions` text DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'Open',
  `created_by` int(11) DEFAULT NULL,
  `created_datetime` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int(11) DEFAULT NULL,
  `updated_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`vendor_po_id`),
  UNIQUE KEY `uq_vendor_po_no` (`po_no`),
  KEY `idx_vpo_date_status` (`po_date`, `status`),
  KEY `idx_vpo_vendor` (`vendor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `vendor_po_item_info` (
  `vendor_po_item_id` int(11) NOT NULL AUTO_INCREMENT,
  `vendor_po_id` int(11) NOT NULL,
  `pur_item_id` int(11) DEFAULT NULL,
  `item_desc` varchar(255) DEFAULT NULL,
  `hsn_code` varchar(30) DEFAULT NULL,
  `uom_id` int(11) DEFAULT NULL,
  `qty` decimal(14,3) NOT NULL DEFAULT 0.000,
  `rate` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount_pct` decimal(6,2) NOT NULL DEFAULT 0.00,
  `taxable_amt` decimal(14,2) NOT NULL DEFAULT 0.00,
  `gst_pct` decimal(6,2) NOT NULL DEFAULT 0.00,
  `tax_amt` decimal(14,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`vendor_po_item_id`),
  KEY `idx_vpoi_po` (`vendor_po_id`),
  KEY `idx_vpoi_item` (`pur_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
