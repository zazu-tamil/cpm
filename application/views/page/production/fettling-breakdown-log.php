<?php include_once(VIEWPATH . '/inc/header.php'); ?>
<section class="content-header">
  <h1>Fettling Breakdown Log <small>Department Downtime Entry</small></h1>
  <ol class="breadcrumb">
    <li><a href="#"><i class="fa fa-book"></i> Production</a></li>
    <li class="active">Fettling Breakdown Log</li>
  </ol>
</section>

<section class="content">
  <?php if ($this->session->flashdata('success')) { ?>
    <div class="alert alert-success alert-dismissible">
      <button type="button" class="close" data-dismiss="alert">&times;</button>
      <?php echo html_escape($this->session->flashdata('success')); ?>
    </div>
  <?php } ?>
  <?php if ($this->session->flashdata('error')) { ?>
    <div class="alert alert-danger alert-dismissible">
      <button type="button" class="close" data-dismiss="alert">&times;</button>
      <?php echo html_escape($this->session->flashdata('error')); ?>
    </div>
  <?php } ?>

  <!-- Filter Box (POST) -->
  <div class="box box-info">
    <div class="box-body">
      <form method="post" action="<?php echo site_url('fettling-breakdown-log'); ?>" class="row">
        <div class="form-group col-md-2">
          <label>From Date</label>
          <input type="date" name="srch_from_date" class="form-control" value="<?php echo html_escape($srch_from_date); ?>" required>
        </div>
        <div class="form-group col-md-2">
          <label>To Date</label>
          <input type="date" name="srch_to_date" class="form-control" value="<?php echo html_escape($srch_to_date); ?>" required>
        </div>
        <div class="form-group col-md-2">
          <label>Shift</label>
          <select name="srch_shift" class="form-control">
            <option value="">All Shifts</option>
            <?php foreach ($shift_opt as $sk => $sl) { ?>
              <option value="<?php echo html_escape($sk); ?>" <?php echo ($srch_shift === $sk) ? 'selected' : ''; ?>><?php echo html_escape($sl); ?></option>
            <?php } ?>
          </select>
        </div>
        <div class="form-group col-md-6">
          <label>&nbsp;</label><br>
          <button type="submit" class="btn btn-success"><i class="fa fa-search"></i> Show</button>
          <button type="button" class="btn btn-primary pull-right" data-toggle="modal" data-target="#addFettlingBdModal">
            <i class="fa fa-plus"></i> Add Fettling Breakdown
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Summary Strip -->
  <div class="row">
    <div class="col-md-3 col-xs-6">
      <div class="small-box bg-red">
        <div class="inner">
          <h3><?php echo count($record_list); ?></h3>
          <p>Total Events</p>
        </div>
        <div class="icon"><i class="fa fa-wrench"></i></div>
      </div>
    </div>
    <div class="col-md-3 col-xs-6">
      <div class="small-box bg-yellow">
        <div class="inner">
          <h3><?php echo floor($total_mins / 60) . 'h ' . ($total_mins % 60) . 'm'; ?></h3>
          <p>Total Downtime (<?php echo (int) $total_mins; ?> mins)</p>
        </div>
        <div class="icon"><i class="fa fa-clock-o"></i></div>
      </div>
    </div>
  </div>

  <!-- List Table -->
  <div class="box box-success">
    <div class="box-header with-border">
      <h3 class="box-title"><i class="fa fa-list"></i> Fettling Breakdown Records</h3>
    </div>
    <div class="box-body table-responsive no-padding">
      <table class="table table-bordered table-striped table-hover">
        <thead>
          <tr>
            <th style="width:45px;">#</th>
            <th>Planning Date</th>
            <th>Shift</th>
            <th>Breakdown Type</th>
            <th class="text-center">Time From</th>
            <th class="text-center">Time To</th>
            <th class="text-right">Mins</th>
            <th>Reason / Remarks</th>
            <th class="text-center" style="width:110px;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($record_list)) { ?>
            <tr><td colspan="9" class="text-center text-muted">No Fettling breakdown records found for selected range.</td></tr>
          <?php } else {
            $sno = 1;
            foreach ($record_list as $r) {
              $tf = substr((string) ($r['time_from'] ?? ''), 0, 5);
              $tt = substr((string) ($r['time_to'] ?? ''), 0, 5);
          ?>
            <tr>
              <td><?php echo $sno++; ?></td>
              <td><?php echo !empty($r['breakdown_date']) ? date('d-m-Y', strtotime($r['breakdown_date'])) : '-'; ?></td>
              <td><span class="label label-info"><?php echo html_escape($r['shift'] ?? '-'); ?></span></td>
              <td>
                <?php echo html_escape($r['breakdown_type_name']); ?>
                <?php if (!empty($r['breakdown_code'])) { ?>
                  <small class="text-muted">(<?php echo html_escape($r['breakdown_code']); ?>)</small>
                <?php } ?>
              </td>
              <td class="text-center"><?php echo html_escape($tf); ?></td>
              <td class="text-center"><?php echo html_escape($tt); ?></td>
              <td class="text-right"><strong><?php echo (int) ($r['duration_mins'] ?? 0); ?></strong></td>
              <td><?php echo html_escape($r['remarks'] ?? ''); ?></td>
              <td class="text-center">
                <button type="button" class="btn btn-xs btn-primary btn-edit-ftbd"
                  data-id="<?php echo (int) $r['breakdown_log_id']; ?>"
                  data-date="<?php echo html_escape($r['breakdown_date'] ?? ''); ?>"
                  data-shift="<?php echo html_escape($r['shift'] ?? ''); ?>"
                  data-type="<?php echo (int) ($r['breakdown_type_id'] ?? 0); ?>"
                  data-from="<?php echo html_escape($tf); ?>"
                  data-to="<?php echo html_escape($tt); ?>"
                  data-mins="<?php echo (int) ($r['duration_mins'] ?? 0); ?>"
                  data-remarks="<?php echo html_escape($r['remarks'] ?? ''); ?>"
                  title="Edit"><i class="fa fa-edit"></i></button>
                <a href="<?php echo site_url('fettling-breakdown-log/delete/' . (int) $r['breakdown_log_id']); ?>"
                   class="btn btn-xs btn-danger"
                   onclick="return confirm('Delete this Fettling breakdown entry?');"
                   title="Delete"><i class="fa fa-trash"></i></a>
              </td>
            </tr>
          <?php } } ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<!-- Add Modal (Multi-row) -->
<div class="modal fade" id="addFettlingBdModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <form method="post" action="<?php echo site_url('fettling-breakdown-log'); ?>" class="modal-content">
      <input type="hidden" name="form_action" value="add_fettling_breakdown">
      <div class="modal-header bg-blue">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title"><i class="fa fa-plus-circle"></i> Add Fettling Breakdown</h4>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="form-group col-md-4">
            <label>Planning Date <span class="text-danger">*</span></label>
            <input type="date" name="breakdown_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
          </div>
          <div class="form-group col-md-4">
            <label>Shift <span class="text-danger">*</span></label>
            <select name="shift" class="form-control" required>
              <option value="">-- Select Shift --</option>
              <?php foreach ($shift_opt as $sk => $sl) { ?>
                <option value="<?php echo html_escape($sk); ?>"><?php echo html_escape($sl); ?></option>
              <?php } ?>
            </select>
          </div>
        </div>

        <table class="table table-bordered table-condensed" id="ftBdRowsTable">
          <thead>
            <tr class="bg-gray-light">
              <th style="width:26%;">Breakdown Type *</th>
              <th style="width:14%;">Time From *</th>
              <th style="width:14%;">Time To *</th>
              <th style="width:10%;">Mins</th>
              <th>Reason / Remarks</th>
              <th style="width:42px;"></th>
            </tr>
          </thead>
          <tbody>
            <tr class="ft-bd-row">
              <td>
                <select name="breakdown_type_id[]" class="form-control input-sm" required>
                  <option value="">-- Select --</option>
                  <?php foreach ($breakdown_type_opt as $bt) { ?>
                    <option value="<?php echo (int) $bt['breakdown_type_id']; ?>">
                      <?php echo html_escape($bt['breakdown_type_name'] . (!empty($bt['breakdown_code']) ? ' (' . $bt['breakdown_code'] . ')' : '')); ?>
                    </option>
                  <?php } ?>
                </select>
              </td>
              <td><input type="time" name="time_from[]" class="form-control input-sm ft-tfrom" required></td>
              <td><input type="time" name="time_to[]" class="form-control input-sm ft-tto" required></td>
              <td><input type="text" class="form-control input-sm ft-mins text-right" value="0" readonly></td>
              <td><input type="text" name="remarks[]" class="form-control input-sm" placeholder="Reason / remarks"></td>
              <td class="text-center">
                <button type="button" class="btn btn-xs btn-danger btn-remove-ftrow" title="Remove"><i class="fa fa-times"></i></button>
              </td>
            </tr>
          </tbody>
        </table>
        <button type="button" class="btn btn-xs btn-info" id="btnAddFtBdRow">
          <i class="fa fa-plus"></i> Add Row
        </button>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Save Breakdown</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Modal (Single Row) -->
<div class="modal fade" id="editFettlingBdModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <form method="post" action="<?php echo site_url('fettling-breakdown-log'); ?>" class="modal-content">
      <input type="hidden" name="form_action" value="edit_fettling_breakdown">
      <input type="hidden" name="breakdown_log_id" id="edit_ft_id" value="0">
      <div class="modal-header bg-primary">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title"><i class="fa fa-edit"></i> Edit Fettling Breakdown</h4>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="form-group col-md-6">
            <label>Planning Date <span class="text-danger">*</span></label>
            <input type="date" name="breakdown_date" id="edit_ft_date" class="form-control" required>
          </div>
          <div class="form-group col-md-6">
            <label>Shift <span class="text-danger">*</span></label>
            <select name="shift" id="edit_ft_shift" class="form-control" required>
              <?php foreach ($shift_opt as $sk => $sl) { ?>
                <option value="<?php echo html_escape($sk); ?>"><?php echo html_escape($sl); ?></option>
              <?php } ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>Breakdown Type <span class="text-danger">*</span></label>
          <select name="breakdown_type_id" id="edit_ft_type" class="form-control" required>
            <option value="">-- Select --</option>
            <?php foreach ($breakdown_type_opt as $bt) { ?>
              <option value="<?php echo (int) $bt['breakdown_type_id']; ?>">
                <?php echo html_escape($bt['breakdown_type_name'] . (!empty($bt['breakdown_code']) ? ' (' . $bt['breakdown_code'] . ')' : '')); ?>
              </option>
            <?php } ?>
          </select>
        </div>
        <div class="row">
          <div class="form-group col-md-4">
            <label>Time From <span class="text-danger">*</span></label>
            <input type="time" name="time_from" id="edit_ft_from" class="form-control" required>
          </div>
          <div class="form-group col-md-4">
            <label>Time To <span class="text-danger">*</span></label>
            <input type="time" name="time_to" id="edit_ft_to" class="form-control" required>
          </div>
          <div class="form-group col-md-4">
            <label>Mins</label>
            <input type="text" id="edit_ft_mins" class="form-control text-right" value="0" readonly>
          </div>
        </div>
        <div class="form-group">
          <label>Reason / Remarks</label>
          <textarea name="remarks" id="edit_ft_remarks" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Update</button>
      </div>
    </form>
  </div>
</div>

<?php include_once(VIEWPATH . '/inc/footer.php'); ?>
<script>
(function() {
  function calcMins(fromVal, toVal) {
    if (!fromVal || !toVal) return 0;
    var fp = fromVal.split(':'), tp = toVal.split(':');
    if (fp.length < 2 || tp.length < 2) return 0;
    var fm = parseInt(fp[0], 10) * 60 + parseInt(fp[1], 10);
    var tm = parseInt(tp[0], 10) * 60 + parseInt(tp[1], 10);
    var diff = tm - fm;
    if (diff < 0) diff += 1440;
    return diff;
  }

  $(document).on('change input', '#ftBdRowsTable .ft-tfrom, #ftBdRowsTable .ft-tto', function() {
    var $tr = $(this).closest('tr');
    $tr.find('.ft-mins').val(calcMins($tr.find('.ft-tfrom').val(), $tr.find('.ft-tto').val()));
  });

  $('#btnAddFtBdRow').on('click', function() {
    var $first = $('#ftBdRowsTable tbody tr:first');
    var $clone = $first.clone();
    $clone.find('select').val('');
    $clone.find('input[type="time"], input[type="text"]').val('');
    $clone.find('.ft-mins').val('0');
    $('#ftBdRowsTable tbody').append($clone);
  });

  $(document).on('click', '.btn-remove-ftrow', function() {
    if ($('#ftBdRowsTable tbody tr').length > 1) {
      $(this).closest('tr').remove();
    } else {
      var $tr = $(this).closest('tr');
      $tr.find('select').val('');
      $tr.find('input[type="time"], input[type="text"]').val('');
      $tr.find('.ft-mins').val('0');
    }
  });

  $(document).on('click', '.btn-edit-ftbd', function() {
    var $b = $(this);
    $('#edit_ft_id').val($b.data('id'));
    $('#edit_ft_date').val($b.data('date'));
    $('#edit_ft_shift').val($b.data('shift'));
    $('#edit_ft_type').val($b.data('type'));
    $('#edit_ft_from').val($b.data('from'));
    $('#edit_ft_to').val($b.data('to'));
    $('#edit_ft_mins').val($b.data('mins'));
    $('#edit_ft_remarks').val($b.data('remarks'));
    $('#editFettlingBdModal').modal('show');
  });

  $('#edit_ft_from, #edit_ft_to').on('change input', function() {
    $('#edit_ft_mins').val(calcMins($('#edit_ft_from').val(), $('#edit_ft_to').val()));
  });
})();
</script>
