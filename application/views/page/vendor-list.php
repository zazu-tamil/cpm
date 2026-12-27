<?php include_once(VIEWPATH . '/inc/header.php'); ?>
<section class="content-header">
  <h1>Vendor Info <small>Suppliers &amp; Service Providers</small></h1>
  <ol class="breadcrumb">
    <li><a href="#"><i class="fa fa-cubes"></i> Master</a></li>
    <li class="active">Vendor Info</li>
  </ol>
</section>

<section class="content">
  <?php if (!empty($flash_error)) { ?>
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><?php echo html_escape($flash_error); ?></div>
  <?php } ?>
  <?php if (!empty($flash_success)) { ?>
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><?php echo html_escape($flash_success); ?></div>
  <?php } ?>

  <div class="box box-info">
    <div class="box-body">
      <form method="get" action="<?php echo site_url('vendor-list'); ?>" class="form-inline">
        <div class="form-group">
          <input type="text" name="srch_key" class="form-control" style="min-width:240px;" value="<?php echo html_escape($srch_key ?? ''); ?>" placeholder="Search Vendor Name, Code, GST No">
        </div>
        <div class="form-group">
          <select name="srch_type" class="form-control">
            <option value="">All Types</option>
            <?php foreach ($vendor_type_opt as $vk => $vl) { ?>
              <option value="<?php echo html_escape($vk); ?>" <?php echo (($srch_type ?? '') === $vk) ? 'selected' : ''; ?>><?php echo html_escape($vl); ?></option>
            <?php } ?>
          </select>
        </div>
        <button type="submit" class="btn btn-info"><i class="fa fa-search"></i> Search</button>
        <a href="<?php echo site_url('vendor-list'); ?>" class="btn btn-default">Reset</a>
      </form>
    </div>
  </div>

  <div class="box box-success">
    <div class="box-header with-border">
      <button type="button" class="btn btn-success" data-toggle="modal" data-target="#add_modal"><i class="fa fa-plus-circle"></i> Add Vendor</button>
    </div>
    <div class="box-body table-responsive no-padding">
      <table class="table table-hover table-bordered table-striped">
        <thead>
          <tr>
            <th class="text-center">#</th>
            <th>Code</th>
            <th>Vendor Name</th>
            <th>Type</th>
            <th>City / State</th>
            <th>GST / MSME</th>
            <th>Contact</th>
            <th>Credit Days</th>
            <th>Status</th>
            <th colspan="2" class="text-center">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($record_list)) { ?>
            <tr><td colspan="11" class="text-center text-muted">No vendor records found.</td></tr>
          <?php } else { foreach ($record_list as $j => $ls) { ?>
            <tr>
              <td class="text-center"><?php echo ($j + 1 + $sno); ?></td>
              <td><?php echo html_escape((string) ($ls['vendor_code'] ?? '')); ?></td>
              <td><strong><?php echo html_escape($ls['vendor_name']); ?></strong></td>
              <td><span class="label label-info"><?php echo html_escape((string) ($ls['vendor_type'] ?? '')); ?></span></td>
              <td><?php echo html_escape(trim(($ls['city'] ?? '') . (!empty($ls['state']) ? ', ' . $ls['state'] : ''), ', ')); ?></td>
              <td><?php echo html_escape((string) ($ls['gst_no'] ?? '')); ?><?php if (!empty($ls['msme_no'])) echo '<br><small class="text-muted">MSME: ' . html_escape($ls['msme_no']) . '</small>'; ?></td>
              <td><?php echo html_escape((string) ($ls['contact_person'] ?? '')); ?><?php if (!empty($ls['mobile'])) echo '<br><small class="text-muted">' . html_escape($ls['mobile']) . '</small>'; ?></td>
              <td class="text-center"><?php echo (int) ($ls['credit_days'] ?? 0); ?></td>
              <td><span class="label label-<?php echo ($ls['status'] === 'Active') ? 'success' : 'default'; ?>"><?php echo html_escape($ls['status']); ?></span></td>
              <td class="text-center">
                <button type="button" class="btn btn-primary btn-xs edit_record" data-toggle="modal" data-target="#edit_modal"
                        data-record='<?php echo htmlspecialchars(json_encode($ls), ENT_QUOTES, 'UTF-8'); ?>' title="Edit"><i class="fa fa-edit"></i></button>
              </td>
              <td class="text-center">
                <form method="post" action="" style="display:inline;" onsubmit="return confirm('Delete this vendor?');">
                  <input type="hidden" name="mode" value="Delete">
                  <input type="hidden" name="vendor_id" value="<?php echo (int) $ls['vendor_id']; ?>">
                  <button type="submit" class="btn btn-danger btn-xs" title="Delete"><i class="fa fa-remove"></i></button>
                </form>
              </td>
            </tr>
          <?php } } ?>
        </tbody>
      </table>
    </div>
    <div class="box-footer">
      <div class="col-sm-6"><label>Total Records : <?php echo (int) $total_records; ?></label></div>
      <div class="col-sm-6"><?php echo $pagination; ?></div>
    </div>
  </div>
</section>

<?php foreach (array('add' => 'Add Vendor', 'edit' => 'Edit Vendor') as $mKey => $mTitle) { ?>
<div class="modal fade" id="<?php echo $mKey; ?>_modal" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <form method="post" action="">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><?php echo $mTitle; ?></h4>
          <input type="hidden" name="mode" value="<?php echo ucfirst($mKey); ?>">
          <?php if ($mKey === 'edit') { ?><input type="hidden" name="vendor_id" id="edit_vendor_id"><?php } ?>
        </div>
        <div class="modal-body">
          <div class="row">
            <div class="form-group col-md-3"><label>Vendor Code</label><input type="text" name="vendor_code" class="form-control"></div>
            <div class="form-group col-md-5"><label>Vendor Name <span class="text-red">*</span></label><input type="text" name="vendor_name" class="form-control" required></div>
            <div class="form-group col-md-4">
              <label>Vendor Type</label>
              <select name="vendor_type" class="form-control">
                <?php foreach ($vendor_type_opt as $vk => $vl) { ?>
                  <option value="<?php echo html_escape($vk); ?>"><?php echo html_escape($vl); ?></option>
                <?php } ?>
              </select>
            </div>
          </div>
          <div class="row">
            <div class="form-group col-md-3"><label>Contact Person</label><input type="text" name="contact_person" class="form-control"></div>
            <div class="form-group col-md-3"><label>Phone</label><input type="text" name="phone" class="form-control"></div>
            <div class="form-group col-md-3"><label>Mobile</label><input type="text" name="mobile" class="form-control"></div>
            <div class="form-group col-md-3"><label>Email</label><input type="email" name="email" class="form-control"></div>
          </div>
          <hr style="margin:8px 0;">
          <div class="row">
            <div class="form-group col-md-6"><label>Address Line 1</label><input type="text" name="address_line1" class="form-control"></div>
            <div class="form-group col-md-6"><label>Address Line 2</label><input type="text" name="address_line2" class="form-control"></div>
          </div>
          <div class="row">
            <div class="form-group col-md-3"><label>Area</label><input type="text" name="area" class="form-control"></div>
            <div class="form-group col-md-3"><label>City</label><input type="text" name="city" class="form-control"></div>
            <div class="form-group col-md-2"><label>Pincode</label><input type="text" name="pincode" class="form-control"></div>
            <div class="form-group col-md-2"><label>State</label><input type="text" name="state" class="form-control"></div>
            <div class="form-group col-md-2"><label>State Code</label><input type="text" name="state_code" class="form-control"></div>
          </div>
          <div class="row">
            <div class="form-group col-md-3"><label>GST No</label><input type="text" name="gst_no" class="form-control"></div>
            <div class="form-group col-md-3"><label>PAN No</label><input type="text" name="pan_no" class="form-control"></div>
            <div class="form-group col-md-3"><label>MSME No</label><input type="text" name="msme_no" class="form-control"></div>
            <div class="form-group col-md-3"><label>Credit Days</label><input type="number" name="credit_days" class="form-control" value="0" min="0"></div>
          </div>
          <div class="row">
            <div class="form-group col-md-6"><label>Payment Terms</label><input type="text" name="payment_terms" class="form-control" placeholder="e.g. Net 30 Days"></div>
            <div class="form-group col-md-6"><label>Remarks</label><input type="text" name="remarks" class="form-control"></div>
          </div>
          <hr style="margin:8px 0;">
          <div class="row">
            <div class="form-group col-md-3"><label>Bank Name</label><input type="text" name="bank_name" class="form-control"></div>
            <div class="form-group col-md-3"><label>Branch</label><input type="text" name="branch" class="form-control"></div>
            <div class="form-group col-md-3"><label>Account Holder</label><input type="text" name="ac_holder_name" class="form-control"></div>
            <div class="form-group col-md-3"><label>Account No / IFSC</label>
              <input type="text" name="ac_no" class="form-control" placeholder="A/C No" style="margin-bottom:4px;">
              <input type="text" name="ifsc_code" class="form-control" placeholder="IFSC Code">
            </div>
          </div>
          <div class="row">
            <div class="form-group col-md-12">
              <label style="margin-right:12px;">Status:</label>
              <label class="radio-inline"><input type="radio" name="status" value="Active" checked> Active</label>
              <label class="radio-inline"><input type="radio" name="status" value="InActive"> InActive</label>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
          <input type="submit" value="<?php echo ($mKey === 'edit') ? 'Update' : 'Save'; ?>" class="btn btn-primary">
        </div>
      </form>
    </div>
  </div>
</div>
<?php } ?>
<?php include_once(VIEWPATH . 'inc/footer.php'); ?>
