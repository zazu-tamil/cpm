<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Purchase Order - <?php echo html_escape($po['po_no']); ?></title>
  <style>
    * { box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
    body { margin: 0; padding: 18px; color: #111827; font-size: 12px; background: #f3f4f6; }
    .sheet { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #1f2937; padding: 18px; }
    .toolbar { max-width: 820px; margin: 0 auto 10px; text-align: right; }
    .btn { padding: 7px 14px; border: none; border-radius: 4px; background: #2563eb; color: #fff; font-weight: bold; cursor: pointer; font-size: 12px; }
    .hdr { text-align: center; border-bottom: 2px solid #111827; padding-bottom: 8px; margin-bottom: 10px; }
    .hdr h1 { margin: 0; font-size: 20px; letter-spacing: 0.5px; }
    .hdr p { margin: 2px 0; font-size: 11px; color: #374151; }
    .po-title { text-align: center; font-size: 14px; font-weight: bold; background: #e5e7eb; padding: 4px; border: 1px solid #1f2937; margin-bottom: 10px; letter-spacing: 1px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    th, td { border: 1px solid #374151; padding: 5px 6px; vertical-align: top; }
    th { background: #f3f4f6; font-size: 11px; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .no-border td { border: none; padding: 2px 4px; }
    .sign-box { margin-top: 26px; display: flex; justify-content: space-between; font-size: 11px; }
    .sign-col { width: 45%; }
    @media print {
      body { background: #fff; padding: 0; }
      .toolbar { display: none; }
      .sheet { border: none; max-width: none; padding: 8px; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <button type="button" class="btn" onclick="window.print();">Print PO</button>
    <button type="button" class="btn" style="background:#6b7280;" onclick="window.close();">Close</button>
  </div>

  <div class="sheet">
    <div class="hdr">
      <h1><?php echo html_escape($company['company_name'] ?? 'MJP ENTERPRISES'); ?></h1>
      <p>
        <?php echo html_escape(trim(($company['address_line1'] ?? '') . ' ' . ($company['address_line2'] ?? '') . ', ' . ($company['city'] ?? '') . ', ' . ($company['state'] ?? '') . ' - ' . ($company['pincode'] ?? ''), ', -')); ?>
      </p>
      <p>
        <?php if (!empty($company['gst_no'])) echo '<strong>GSTIN:</strong> ' . html_escape($company['gst_no']) . ' &nbsp;|&nbsp; '; ?>
        <?php if (!empty($company['pan_no'])) echo '<strong>PAN:</strong> ' . html_escape($company['pan_no']) . ' &nbsp;|&nbsp; '; ?>
        <?php if (!empty($company['phone']) || !empty($company['mobile'])) echo '<strong>Ph:</strong> ' . html_escape($company['mobile'] ?: $company['phone']) . ' &nbsp;|&nbsp; '; ?>
        <?php if (!empty($company['email'])) echo '<strong>Email:</strong> ' . html_escape($company['email']); ?>
      </p>
    </div>

    <div class="po-title">PURCHASE ORDER</div>

    <table>
      <tr>
        <td style="width:55%;">
          <strong>To (Supplier):</strong><br>
          <strong><?php echo html_escape($vendor['vendor_name'] ?? ''); ?></strong><br>
          <?php echo nl2br(html_escape(trim(($vendor['address_line1'] ?? '') . "\n" . ($vendor['address_line2'] ?? '') . "\n" . ($vendor['city'] ?? '') . ', ' . ($vendor['state'] ?? '') . ' - ' . ($vendor['pincode'] ?? ''), "\n, -"))); ?><br>
          <?php if (!empty($vendor['gst_no'])) echo '<strong>GSTIN:</strong> ' . html_escape($vendor['gst_no']) . '<br>'; ?>
          <?php if (!empty($vendor['contact_person']) || !empty($vendor['mobile'])) echo '<strong>Attn:</strong> ' . html_escape(trim(($vendor['contact_person'] ?? '') . ' ' . ($vendor['mobile'] ?? ''))); ?>
        </td>
        <td style="width:45%;">
          <table class="no-border" style="margin:0;">
            <tr><td><strong>PO No:</strong></td><td><?php echo html_escape($po['po_no']); ?></td></tr>
            <tr><td><strong>PO Date:</strong></td><td><?php echo date('d-m-Y', strtotime($po['po_date'])); ?></td></tr>
            <?php if (!empty($po['quote_ref_no'])) { ?><tr><td><strong>Quote Ref:</strong></td><td><?php echo html_escape($po['quote_ref_no']); ?></td></tr><?php } ?>
            <?php if (!empty($po['delivery_date'])) { ?><tr><td><strong>Delivery By:</strong></td><td><?php echo date('d-m-Y', strtotime($po['delivery_date'])); ?></td></tr><?php } ?>
            <?php if (!empty($po['payment_terms'])) { ?><tr><td><strong>Payment Terms:</strong></td><td><?php echo html_escape($po['payment_terms']); ?></td></tr><?php } ?>
            <?php if (!empty($po['transport_mode'])) { ?><tr><td><strong>Transport:</strong></td><td><?php echo html_escape($po['transport_mode']); ?></td></tr><?php } ?>
          </table>
        </td>
      </tr>
    </table>

    <table>
      <thead>
        <tr>
          <th class="text-center" style="width:32px;">#</th>
          <th>Item / Description</th>
          <th class="text-center" style="width:72px;">HSN</th>
          <th class="text-right" style="width:68px;">Qty</th>
          <th class="text-center" style="width:55px;">UOM</th>
          <th class="text-right" style="width:78px;">Rate</th>
          <th class="text-right" style="width:52px;">Disc%</th>
          <th class="text-right" style="width:52px;">GST%</th>
          <th class="text-right" style="width:92px;">Amount</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $i => $it) { ?>
          <tr>
            <td class="text-center"><?php echo ($i + 1); ?></td>
            <td>
              <?php
                $iname = trim((string) ($it['item_name'] ?? ''));
                $idesc = trim((string) ($it['item_desc'] ?? ''));
                if ($iname !== '' && $idesc !== '' && strcasecmp($iname, $idesc) !== 0) {
                    echo '<strong>' . html_escape($iname) . '</strong><br><small>' . html_escape($idesc) . '</small>';
                } else {
                    echo '<strong>' . html_escape($idesc !== '' ? $idesc : $iname) . '</strong>';
                }
              ?>
            </td>
            <td class="text-center"><?php echo html_escape((string) ($it['hsn_code'] ?? '')); ?></td>
            <td class="text-right"><?php echo number_format((float) ($it['qty'] ?? 0), 3); ?></td>
            <td class="text-center"><?php echo html_escape((string) ($it['uom_name'] ?? '')); ?></td>
            <td class="text-right"><?php echo number_format((float) ($it['rate'] ?? 0), 2); ?></td>
            <td class="text-right"><?php echo number_format((float) ($it['discount_pct'] ?? 0), 2); ?></td>
            <td class="text-right"><?php echo number_format((float) ($it['gst_pct'] ?? 0), 2); ?></td>
            <td class="text-right"><?php echo number_format((float) ($it['line_total'] ?? 0), 2); ?></td>
          </tr>
        <?php } ?>
      </tbody>
    </table>

    <table>
      <tr>
        <td style="width:58%;">
          <strong>Amount in Words (INR):</strong><br>
          <em><?php echo html_escape($amount_words); ?></em>
          <?php if (!empty($po['delivery_address'])) { ?><br><br><strong>Delivery Address:</strong> <?php echo html_escape($po['delivery_address']); ?><?php } ?>
          <?php if (!empty($po['terms_conditions'])) { ?><br><br><strong>Terms &amp; Conditions:</strong><br><small><?php echo nl2br(html_escape($po['terms_conditions'])); ?></small><?php } ?>
        </td>
        <td style="width:42%;padding:0;">
          <table style="margin:0;border:none;">
            <tr><td>Subtotal</td><td class="text-right"><?php echo number_format((float) $po['subtotal'], 2); ?></td></tr>
            <?php if ((float) $po['discount_amt'] > 0) { ?><tr><td>Discount</td><td class="text-right">-<?php echo number_format((float) $po['discount_amt'], 2); ?></td></tr><?php } ?>
            <?php if ($po['tax_type'] === 'CGST_SGST') { ?>
              <tr><td>CGST</td><td class="text-right"><?php echo number_format((float) $po['cgst_amt'], 2); ?></td></tr>
              <tr><td>SGST</td><td class="text-right"><?php echo number_format((float) $po['sgst_amt'], 2); ?></td></tr>
            <?php } elseif ($po['tax_type'] === 'IGST') { ?>
              <tr><td>IGST</td><td class="text-right"><?php echo number_format((float) $po['igst_amt'], 2); ?></td></tr>
            <?php } ?>
            <?php if ((float) $po['freight_amt'] > 0) { ?><tr><td>Freight / Packing</td><td class="text-right"><?php echo number_format((float) $po['freight_amt'], 2); ?></td></tr><?php } ?>
            <tr><td>Round Off</td><td class="text-right"><?php echo number_format((float) $po['round_off'], 2); ?></td></tr>
            <tr style="background:#e5e7eb;font-size:13px;"><th>Grand Total</th><th class="text-right">&#8377; <?php echo number_format((float) $po['grand_total'], 2); ?></th></tr>
          </table>
        </td>
      </tr>
    </table>

    <div style="margin-top:18px;padding-top:8px;border-top:1px dashed #6b7280;text-align:center;font-size:11px;color:#374151;">
      <strong>This is a system-generated Purchase Order issued by M J P Enterprises Private Limited and does not require a signature.</strong>
    </div>
  </div>
</body>
</html>
