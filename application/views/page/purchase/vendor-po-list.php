<?php include_once(VIEWPATH . '/inc/header.php'); ?>
<section class="content-header">
  <h1>Vendor PO List <small>Purchase Orders</small></h1>
  <ol class="breadcrumb">
    <li><a href="#"><i class="fa fa-shopping-cart"></i> Purchase</a></li>
    <li class="active">Vendor PO List</li>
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
      <form method="get" action="<?php echo site_url('vendor-po-list'); ?>" class="row">
        <div class="form-group col-md-2">
          <label>From Date</label>
          <input type="date" name="srch_from_date" class="form-control" value="<?php echo html_escape($srch_from_date); ?>">
        </div>
        <div class="form-group col-md-2">
          <label>To Date</label>
          <input type="date" name="srch_to_date" class="form-control" value="<?php echo html_escape($srch_to_date); ?>">
        </div>
        <div class="form-group col-md-3">
          <label>Vendor</label>
          <select name="srch_vendor_id" class="form-control">
            <option value="0">All Vendors</option>
            <?php foreach ($vendors as $v) { ?>
              <option value="<?php echo (int) $v['vendor_id']; ?>" <?php echo ((int) $srch_vendor_id === (int) $v['vendor_id']) ? 'selected' : ''; ?>>
                <?php echo html_escape($v['vendor_name']); ?>
              </option>
            <?php } ?>
          </select>
        </div>
        <div class="form-group col-md-2">
          <label>PO No</label>
          <input type="text" name="srch_po_no" class="form-control" value="<?php echo html_escape($srch_po_no); ?>" placeholder="PO/...">
        </div>
        <div class="form-group col-md-1">
          <label>Status</label>
          <select name="srch_status" class="form-control">
            <option value="">All</option>
            <?php foreach (array('Open', 'Closed', 'Cancelled') as $st) { ?>
              <option value="<?php echo $st; ?>" <?php echo ($srch_status === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
            <?php } ?>
          </select>
        </div>
        <div class="form-group col-md-2">
          <label>&nbsp;</label><br>
          <button type="submit" class="btn btn-info"><i class="fa fa-search"></i> Search</button>
          <a href="<?php echo site_url('vendor-po-list'); ?>" class="btn btn-default">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <div class="box box-success">
    <div class="box-header with-border">
      <a href="<?php echo site_url('vendor-po-entry'); ?>" class="btn btn-success"><i class="fa fa-plus-circle"></i> Generate New PO</a>
    </div>
    <div class="box-body table-responsive no-padding">
      <table class="table table-hover table-bordered table-striped">
        <thead>
          <tr>
            <th class="text-center">#</th>
            <th>PO No</th>
            <th>PO Date</th>
            <th>Company</th>
            <th>Vendor</th>
            <th class="text-center">Items</th>
            <th class="text-right">Grand Total (INR)</th>
            <th>Status</th>
            <th colspan="3" class="text-center" style="width:140px;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($record_list)) { ?>
            <tr><td colspan="11" class="text-center text-muted">No Purchase Orders found.</td></tr>
          <?php } else { foreach ($record_list as $j => $ls) {
            $badge = ($ls['status'] === 'Open') ? 'primary' : (($ls['status'] === 'Closed') ? 'success' : 'danger');
          ?>
            <tr>
              <td class="text-center"><?php echo ($j + 1 + $sno); ?></td>
              <td><strong><?php echo html_escape($ls['po_no']); ?></strong></td>
              <td><?php echo date('d-m-Y', strtotime($ls['po_date'])); ?></td>
              <td><?php echo html_escape((string) ($ls['company_name'] ?? '')); ?></td>
              <td><?php echo html_escape((string) ($ls['vendor_name'] ?? '')); ?></td>
              <td class="text-center"><span class="label label-info"><?php echo (int) $ls['item_count']; ?></span></td>
              <td class="text-right"><strong><?php echo number_format((float) ($ls['grand_total'] ?? 0), 2); ?></strong></td>
              <td><span class="label label-<?php echo $badge; ?>"><?php echo html_escape($ls['status']); ?></span></td>
              <td class="text-center">
                <a href="<?php echo site_url('print-vendor-po/' . (int) $ls['vendor_po_id']); ?>" target="_blank" class="btn btn-default btn-xs" title="Print PO"><i class="fa fa-print"></i></a>
              </td>
              <td class="text-center">
                <a href="<?php echo site_url('vendor-po-edit/' . (int) $ls['vendor_po_id']); ?>" class="btn btn-primary btn-xs" title="Edit PO"><i class="fa fa-edit"></i></a>
              </td>
              <td class="text-center">
                <form method="post" action="<?php echo site_url('vendor-po-delete'); ?>" style="display:inline;" onsubmit="return confirm('Delete PO <?php echo html_escape($ls['po_no']); ?>?');">
                  <input type="hidden" name="vendor_po_id" value="<?php echo (int) $ls['vendor_po_id']; ?>">
                  <button type="submit" class="btn btn-danger btn-xs" title="Delete PO"><i class="fa fa-remove"></i></button>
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
<?php include_once(VIEWPATH . 'inc/footer.php'); ?>
