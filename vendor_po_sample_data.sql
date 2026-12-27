-- ============================================================
-- MJP Casting ERP — Company Details & Sample Vendor PO Data
-- Run on local AND Hostinger phpMyAdmin (`crit_mjp_casting`)
-- ============================================================

-- 1. Insert M J P Enterprises Private Limited (default company)
INSERT INTO `company_info` (
  `company_code`, `company_name`, `legal_name`,
  `address_line1`, `address_line2`,
  `area`, `city`, `pincode`, `state`, `state_code`, `country`,
  `phone`, `mobile`, `email`,
  `is_default`, `status`, `created_datetime`
) VALUES (
  'MJP',
  'M J P ENTERPRISES PRIVATE LIMITED',
  'M J P ENTERPRISES PRIVATE LIMITED',
  'SF No.7/2, Door No. 19D/1, Kovilpalayam, S.S Kulam Town Panchayat',
  'Sathy Main Road',
  'Kovilpalayam',
  'Coimbatore',
  '641107',
  'Tamilnadu',
  '33',
  'India',
  '94875 17952',
  '94875 17952',
  'mjfoundry@gmail.com',
  1,
  'Active',
  NOW()
) ON DUPLICATE KEY UPDATE
  `company_name` = VALUES(`company_name`),
  `address_line1` = VALUES(`address_line1`),
  `address_line2` = VALUES(`address_line2`),
  `city` = VALUES(`city`),
  `pincode` = VALUES(`pincode`),
  `state` = VALUES(`state`),
  `phone` = VALUES(`phone`),
  `email` = VALUES(`email`),
  `is_default` = 1;

SET @company_id = (SELECT company_id FROM company_info WHERE company_code = 'MJP' LIMIT 1);
SET @vendor_id  = (SELECT vendor_id FROM vendor_info WHERE status = 'Active' ORDER BY vendor_id ASC LIMIT 1);
SET @uom_id     = (SELECT uom_id FROM uom_info WHERE status = 'Active' ORDER BY uom_id ASC LIMIT 1);
SET @item1_id   = (SELECT pur_item_id FROM pur_item_info WHERE status = 'Active' ORDER BY pur_item_id ASC LIMIT 1);
SET @item2_id   = (SELECT pur_item_id FROM pur_item_info WHERE status = 'Active' ORDER BY pur_item_id ASC LIMIT 1, 1);

-- 2. Sample Vendor PO (PO/26-27/0001)
INSERT INTO `vendor_po_info` (
  `po_no`, `po_date`, `company_id`, `vendor_id`,
  `quote_ref_no`, `quote_date`, `delivery_date`, `delivery_address`,
  `payment_terms`, `transport_mode`, `tax_type`,
  `subtotal`, `discount_amt`, `cgst_amt`, `sgst_amt`, `igst_amt`,
  `freight_amt`, `round_off`, `grand_total`,
  `terms_conditions`, `remarks`, `status`, `created_datetime`
) VALUES (
  'PO/26-27/0001',
  CURDATE(),
  @company_id,
  @vendor_id,
  'QTN/2026/104',
  CURDATE(),
  DATE_ADD(CURDATE(), INTERVAL 7 DAY),
  'SF No.7/2, Door No. 19D/1, Kovilpalayam, Sathy Main Road, Coimbatore - 641107, Tamilnadu',
  'Net 30 Days',
  'Road / To Pay',
  'CGST_SGST',
  70000.00,
  1000.00,
  6210.00,
  6210.00,
  0.00,
  500.00,
  0.00,
  81920.00,
  CONCAT(
    '1. Goods must conform to agreed quality specifications.\n',
    '2. Mention PO Number on all invoices and delivery challans.\n',
    '3. Rejected material will be returned at supplier''s cost.'
  ),
  'Sample Vendor PO for testing',
  'Open',
  NOW()
);

SET @po_id = LAST_INSERT_ID();

-- 3. Sample Line Items (2 linked items + 1 custom description without pur_item_id)
INSERT INTO `vendor_po_item_info` (
  `vendor_po_id`, `pur_item_id`, `item_desc`, `hsn_code`, `uom_id`,
  `qty`, `rate`, `discount_pct`, `taxable_amt`, `gst_pct`, `tax_amt`, `line_total`, `status`
) VALUES
  (@po_id, @item1_id, 'Pigiron - Foundry Grade (Sample)', '7201', @uom_id, 1000.000, 45.00, 0.00, 45000.00, 18.00, 8100.00, 53100.00, 'Active'),
  (@po_id, @item2_id, 'C.I Borings - Clean & Dry (Sample)', '7204', @uom_id, 500.000, 40.00, 5.00, 19000.00, 18.00, 3420.00, 22420.00, 'Active'),
  (@po_id, NULL, 'Custom Unloading & Lab Sampling Charges (Sample)', '9967', @uom_id, 1.000, 5000.00, 0.00, 5000.00, 18.00, 900.00, 5900.00, 'Active');
