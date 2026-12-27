<?php include_once(VIEWPATH . '/inc/header.php'); ?>
<section class="content-header">
  <h1><?php echo ($mode === 'Edit') ? 'Edit Vendor PO' : 'Generate Vendor PO'; ?> <small><?php echo html_escape($po['po_no']); ?></small></h1>
  <ol class="breadcrumb">
    <li><a href="#"><i class="fa fa-shopping-cart"></i> Purchase</a></li>
    <li><a href="<?php echo site_url('vendor-po-list'); ?>">Vendor PO List</a></li>
    <li class="active"><?php echo ($mode === 'Edit') ? 'Edit' : 'Generate'; ?></li>
  </ol>
</section>

<section class="content">
  <?php if (!empty($flash_error)) { ?>
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><?php echo html_escape($flash_error); ?></div>
  <?php } ?>

  <?php if (empty($companies)) { ?>
    <div class="alert alert-warning">
      <i class="fa fa-warning"></i> No active company found in <strong>company_info</strong>.
      <a href="<?php echo site_url('company-list'); ?>" class="alert-link">Add a Company first &rarr;</a>
    </div>
  <?php } ?>

  <form method="post" action="" id="frmVendorPo">
    <div class="box box-primary">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-file-text-o"></i> PO Header Details</h3>
        <div class="box-tools">
          <a href="<?php echo site_url('vendor-po-list'); ?>" class="btn btn-default btn-xs"><i class="fa fa-list"></i> Back to PO List</a>
        </div>
      </div>
      <div class="box-body">
        <div class="row">
          <div class="form-group col-md-3">
            <label>PO No <span class="text-red">*</span></label>
            <input type="text" name="po_no" class="form-control" value="<?php echo html_escape($po['po_no']); ?>" required>
          </div>
          <div class="form-group col-md-2">
            <label>PO Date <span class="text-red">*</span></label>
            <input type="date" name="po_date" class="form-control" value="<?php echo html_escape($po['po_date']); ?>" required>
          </div>
          <div class="form-group col-md-4">
            <label>Company (Buyer) <span class="text-red">*</span></label>
            <select name="company_id" id="vpoCompany" class="form-control" required>
              <option value="">Select Company</option>
              <?php foreach ($companies as $c) { ?>
                <option value="<?php echo (int) $c['company_id']; ?>"
                        data-state="<?php echo html_escape(strtolower(trim((string) ($c['state'] ?? '')))); ?>"
                        data-addr="<?php echo html_escape(trim(($c['address_line1'] ?? '') . ' ' . ($c['city'] ?? '') . ' ' . ($c['state'] ?? '') . ' ' . ($c['pincode'] ?? ''))); ?>"
                        <?php echo ((int) $po['company_id'] === (int) $c['company_id']) ? 'selected' : ''; ?>>
                  <?php echo html_escape($c['company_name']); ?>
                </option>
              <?php } ?>
            </select>
          </div>
          <div class="form-group col-md-3">
            <label>Tax Type</label>
            <select name="tax_type" id="vpoTaxType" class="form-control">
              <option value="CGST_SGST" <?php echo ($po['tax_type'] === 'CGST_SGST') ? 'selected' : ''; ?>>CGST + SGST (Intra-State)</option>
              <option value="IGST" <?php echo ($po['tax_type'] === 'IGST') ? 'selected' : ''; ?>>IGST (Inter-State)</option>
              <option value="NONE" <?php echo ($po['tax_type'] === 'NONE') ? 'selected' : ''; ?>>No Tax</option>
            </select>
          </div>
        </div>

        <div class="row">
          <div class="form-group col-md-5">
            <label>Vendor (Supplier) <span class="text-red">*</span></label>
            <select name="vendor_id" id="vpoVendor" class="form-control" required>
              <option value="">Select Vendor</option>
              <?php foreach ($vendors as $v) { ?>
                <option value="<?php echo (int) $v['vendor_id']; ?>"
                        data-state="<?php echo html_escape(strtolower(trim((string) ($v['state'] ?? '')))); ?>"
                        data-gst="<?php echo html_escape((string) ($v['gst_no'] ?? '')); ?>"
                        data-terms="<?php echo html_escape((string) ($v['payment_terms'] ?? '')); ?>"
                        data-addr="<?php echo html_escape(trim(($v['address_line1'] ?? '') . ', ' . ($v['city'] ?? '') . ', ' . ($v['state'] ?? '') . ' ' . ($v['pincode'] ?? ''), ', ')); ?>"
                        <?php echo ((int) $po['vendor_id'] === (int) $v['vendor_id']) ? 'selected' : ''; ?>>
                  <?php echo html_escape($v['vendor_name']); ?>
                </option>
              <?php } ?>
            </select>
            <div id="vpoVendorPreview" class="text-muted" style="font-size:11px;margin-top:4px;"></div>
          </div>
          <div class="form-group col-md-2">
            <label>Quote Ref No</label>
            <input type="text" name="quote_ref_no" class="form-control" value="<?php echo html_escape((string) ($po['quote_ref_no'] ?? '')); ?>">
          </div>
          <div class="form-group col-md-2">
            <label>Quote Date</label>
            <input type="date" name="quote_date" class="form-control" value="<?php echo html_escape((string) ($po['quote_date'] ?? '')); ?>">
          </div>
          <div class="form-group col-md-3">
            <label>Expected Delivery Date</label>
            <input type="date" name="delivery_date" class="form-control" value="<?php echo html_escape((string) ($po['delivery_date'] ?? '')); ?>">
          </div>
        </div>

        <div class="row">
          <div class="form-group col-md-4">
            <label>Payment Terms</label>
            <input type="text" name="payment_terms" id="vpoPayTerms" class="form-control" value="<?php echo html_escape((string) ($po['payment_terms'] ?? '')); ?>" placeholder="e.g. Net 30 Days">
          </div>
          <div class="form-group col-md-3">
            <label>Transport / Dispatch Mode</label>
            <input type="text" name="transport_mode" class="form-control" value="<?php echo html_escape((string) ($po['transport_mode'] ?? '')); ?>" placeholder="e.g. Road / To Pay">
          </div>
          <div class="form-group col-md-3">
            <label>Delivery Address</label>
            <input type="text" name="delivery_address" id="vpoDelivAddr" class="form-control" value="<?php echo html_escape((string) ($po['delivery_address'] ?? '')); ?>">
          </div>
          <div class="form-group col-md-2">
            <label>Status</label>
            <select name="status" class="form-control">
              <?php foreach (array('Open', 'Closed', 'Cancelled') as $st) { ?>
                <option value="<?php echo $st; ?>" <?php echo ($po['status'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
              <?php } ?>
            </select>
          </div>
        </div>
      </div>
    </div>

    <div class="box box-success">
      <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-cubes"></i> Line Items</h3>
        <div class="box-tools">
          <button type="button" id="btnAddPoRow" class="btn btn-success btn-xs"><i class="fa fa-plus"></i> Add Item Row</button>
        </div>
      </div>
      <div class="box-body table-responsive no-padding">
        <table class="table table-bordered table-condensed" id="tblPoItems">
          <thead>
            <tr class="bg-gray">
              <th style="width:200px;">Item</th>
              <th>Description <span class="text-red">*</span></th>
              <th style="width:95px;">HSN</th>
              <th style="width:95px;">UOM</th>
              <th style="width:90px;" class="text-right">Qty</th>
              <th style="width:105px;" class="text-right">Rate</th>
              <th style="width:75px;" class="text-right">Disc %</th>
              <th style="width:75px;" class="text-right">GST %</th>
              <th style="width:115px;" class="text-right">Line Total</th>
              <th style="width:45px;" class="text-center">#</th>
            </tr>
          </thead>
          <tbody id="poItemRows">
            <?php
            $seedRows = !empty($po_items) ? $po_items : array(array('pur_item_id' => 0, 'item_desc' => '', 'hsn_code' => '', 'uom_id' => 0, 'qty' => '', 'rate' => '', 'discount_pct' => 0, 'gst_pct' => 18, 'line_total' => 0));
            foreach ($seedRows as $ln) { ?>
              <tr class="po-row">
                <td>
                  <select name="pur_item_id[]" class="form-control input-sm">
                    <option value="">-- Optional --</option>
                    <?php foreach ($items as $it) { ?>
                      <option value="<?php echo (int) $it['pur_item_id']; ?>" <?php echo ((int) ($ln['pur_item_id'] ?? 0) === (int) $it['pur_item_id']) ? 'selected' : ''; ?>>
                        <?php echo html_escape($it['item_name']); ?>
                      </option>
                    <?php } ?>
                  </select>
                </td>
                <td><input type="text" name="item_desc[]" class="form-control input-sm" value="<?php echo html_escape((string) ($ln['item_desc'] ?? '')); ?>" placeholder="Select item or type description" required></td>
                <td><input type="text" name="hsn_code[]" class="form-control input-sm" value="<?php echo html_escape((string) ($ln['hsn_code'] ?? '')); ?>"></td>
                <td>
                  <select name="uom_id[]" class="form-control input-sm">
                    <option value="">UOM</option>
                    <?php foreach ($uoms as $u) { ?>
                      <option value="<?php echo (int) $u['uom_id']; ?>" <?php echo ((int) ($ln['uom_id'] ?? 0) === (int) $u['uom_id']) ? 'selected' : ''; ?>>
                        <?php echo html_escape($u['uom_name']); ?>
                      </option>
                    <?php } ?>
                  </select>
                </td>
                <td><input type="number" step="any" min="0" name="qty[]" class="form-control input-sm text-right po-calc po-qty" value="<?php echo html_escape((string) ($ln['qty'] ?? '')); ?>" required></td>
                <td><input type="number" step="any" min="0" name="rate[]" class="form-control input-sm text-right po-calc po-rate" value="<?php echo html_escape((string) ($ln['rate'] ?? '')); ?>" required></td>
                <td><input type="number" step="any" min="0" max="100" name="discount_pct[]" class="form-control input-sm text-right po-calc po-disc" value="<?php echo html_escape((string) ($ln['discount_pct'] ?? 0)); ?>"></td>
                <td><input type="number" step="any" min="0" name="gst_pct[]" class="form-control input-sm text-right po-calc po-gst" value="<?php echo html_escape((string) ($ln['gst_pct'] ?? 18)); ?>"></td>
                <td class="text-right" style="vertical-align:middle;"><strong class="po-line-tot">0.00</strong></td>
                <td class="text-center" style="vertical-align:middle;"><button type="button" class="btn btn-danger btn-xs btn-del-po-row" title="Remove"><i class="fa fa-trash"></i></button></td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <div class="box-body">
        <div class="row">
          <div class="col-md-7">
            <div class="form-group">
              <label>Terms &amp; Conditions</label>
              <textarea name="terms_conditions" rows="3" class="form-control"><?php echo html_escape((string) ($po['terms_conditions'] ?? '')); ?></textarea>
            </div>
            <div class="form-group">
              <label>Internal Remarks</label>
              <input type="text" name="remarks" class="form-control" value="<?php echo html_escape((string) ($po['remarks'] ?? '')); ?>">
            </div>
          </div>
          <div class="col-md-5">
            <table class="table table-bordered table-condensed">
              <tr><th>Subtotal</th><td class="text-right" id="sumSub">0.00</td></tr>
              <tr><th>Discount</th><td class="text-right text-red" id="sumDisc">0.00</td></tr>
              <tr id="rowCgst"><th>CGST</th><td class="text-right" id="sumCgst">0.00</td></tr>
              <tr id="rowSgst"><th>SGST</th><td class="text-right" id="sumSgst">0.00</td></tr>
              <tr id="rowIgst" style="display:none;"><th>IGST</th><td class="text-right" id="sumIgst">0.00</td></tr>
              <tr>
                <th>Freight / Packing</th>
                <td class="text-right"><input type="number" step="any" min="0" name="freight_amt" id="vpoFreight" class="form-control input-sm text-right po-calc" style="width:120px;display:inline-block;" value="<?php echo html_escape((string) ($po['freight_amt'] ?? 0)); ?>"></td>
              </tr>
              <tr><th>Round Off</th><td class="text-right" id="sumRound">0.00</td></tr>
              <tr class="bg-green-active" style="color:#fff;font-size:16px;"><th>Grand Total (INR)</th><th class="text-right" id="sumGrand">0.00</th></tr>
            </table>
          </div>
        </div>
      </div>
      <div class="box-footer text-right">
        <a href="<?php echo site_url('vendor-po-list'); ?>" class="btn btn-default">Cancel</a>
        <button type="submit" name="btn_save" value="1" class="btn btn-primary btn-lg"><i class="fa fa-save"></i> <?php echo ($mode === 'Edit') ? 'Update PO' : 'Generate PO'; ?></button>
      </div>
    </div>
  </form>
</section>
<?php include_once(VIEWPATH . 'inc/footer.php'); ?>
