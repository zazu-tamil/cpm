<?php include_once(VIEWPATH . '/inc/header.php'); ?>
<section class="content-header">
  <h1>Breakdown Type List <small>Department-wise Breakdowns</small></h1>
  <ol class="breadcrumb">
    <li><a href="#"><i class="fa fa-cubes"></i> Master</a></li>
    <li class="active">Breakdown Type List</li>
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
      <form method="get" action="<?php echo site_url('breakdown-type-list'); ?>" class="form-inline">
        <div class="form-group">
          <select name="srch_department" class="form-control">
            <option value="">All Departments</option>
            <?php foreach ($dept_opt as $dk => $dl) { ?>
              <option value="<?php echo html_escape($dk); ?>" <?php echo (($srch_department ?? '') === $dk) ? 'selected' : ''; ?>><?php echo html_escape($dl); ?></option>
            <?php } ?>
          </select>
        </div>
        <div class="form-group">
          <input type="text" name="srch_key" class="form-control" style="min-width:220px;" value="<?php echo html_escape($srch_key ?? ''); ?>" placeholder="Search Breakdown Name or Code">
        </div>
        <button type="submit" class="btn btn-info"><i class="fa fa-search"></i> Search</button>
        <a href="<?php echo site_url('breakdown-type-list'); ?>" class="btn btn-default">Reset</a>
      </form>
    </div>
  </div>

  <div class="box box-success">
    <div class="box-header with-border">
      <button type="button" class="btn btn-success" data-toggle="modal" data-target="#add_modal"><i class="fa fa-plus-circle"></i> Add Breakdown Type</button>
    </div>
    <div class="box-body table-responsive no-padding">
      <table class="table table-hover table-bordered table-striped">
        <thead>
          <tr>
            <th class="text-center" style="width:55px;">#</th>
            <th>Department</th>
            <th>Code</th>
            <th>Breakdown Type Name</th>
            <th>Description</th>
            <th>Status</th>
            <th colspan="2" class="text-center" style="width:110px;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($record_list)) { ?>
            <tr><td colspan="8" class="text-center text-muted">No breakdown types found.</td></tr>
          <?php } else {
            $deptColors = array('Melting' => 'warning', 'Moulding' => 'primary', 'Fettling' => 'danger', 'Core Shop' => 'info');
            foreach ($record_list as $j => $ls) {
              $dc = isset($deptColors[$ls['department']]) ? $deptColors[$ls['department']] : 'default';
          ?>
            <tr>
              <td class="text-center"><?php echo ($j + 1 + $sno); ?></td>
              <td><span class="label label-<?php echo $dc; ?>"><?php echo html_escape($ls['department']); ?></span></td>
              <td><?php echo html_escape((string) ($ls['breakdown_code'] ?? '')); ?></td>
              <td><strong><?php echo html_escape($ls['breakdown_type_name']); ?></strong></td>
              <td><?php echo html_escape((string) ($ls['description'] ?? '')); ?></td>
              <td><span class="label label-<?php echo ($ls['status'] === 'Active') ? 'success' : 'default'; ?>"><?php echo html_escape($ls['status']); ?></span></td>
              <td class="text-center">
                <button type="button" class="btn btn-primary btn-xs edit_record" data-toggle="modal" data-target="#edit_modal"
                        data-record='<?php echo htmlspecialchars(json_encode($ls), ENT_QUOTES, 'UTF-8'); ?>' title="Edit"><i class="fa fa-edit"></i></button>
              </td>
              <td class="text-center">
                <form method="post" action="" style="display:inline;" onsubmit="return confirm('Delete this breakdown type?');">
                  <input type="hidden" name="mode" value="Delete">
                  <input type="hidden" name="breakdown_type_id" value="<?php echo (int) $ls['breakdown_type_id']; ?>">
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

<?php foreach (array('add' => 'Add Breakdown Type', 'edit' => 'Edit Breakdown Type') as $mKey => $mTitle) { ?>
<div class="modal fade" id="<?php echo $mKey; ?>_modal" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post" action="">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><?php echo $mTitle; ?></h4>
          <input type="hidden" name="mode" value="<?php echo ucfirst($mKey); ?>">
          <?php if ($mKey === 'edit') { ?><input type="hidden" name="breakdown_type_id" id="edit_breakdown_type_id"><?php } ?>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Department <span class="text-red">*</span></label>
            <select name="department" class="form-control" required>
              <option value="">Select Department</option>
              <?php foreach ($dept_opt as $dk => $dl) { ?>
                <option value="<?php echo html_escape($dk); ?>"><?php echo html_escape($dl); ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="form-group">
            <label>Breakdown Type Name <span class="text-red">*</span></label>
            <input type="text" name="breakdown_type_name" class="form-control" placeholder="e.g. Induction Coil Failure" required>
          </div>
          <div class="form-group">
            <label>Breakdown Code</label>
            <input type="text" name="breakdown_code" class="form-control" placeholder="e.g. MLT-05">
          </div>
          <div class="form-group">
            <label>Description</label>
            <input type="text" name="description" class="form-control" placeholder="Optional note">
          </div>
          <div class="form-group">
            <label style="margin-right:12px;">Status:</label>
            <label class="radio-inline"><input type="radio" name="status" value="Active" checked> Active</label>
            <label class="radio-inline"><input type="radio" name="status" value="InActive"> InActive</label>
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
