<?php include_once(VIEWPATH . '/inc/header.php'); ?>
<section class="content-header">
  <h1>Grade Master <small>Parent Grade Families</small></h1>
  <ol class="breadcrumb">
    <li><a href="#"><i class="fa fa-cubes"></i> Master</a></li>
    <li class="active">Grade Master</li>
  </ol>
</section>

<section class="content">
  <?php if (!empty($flash_error)) { ?>
    <div class="alert alert-danger alert-dismissible">
      <button type="button" class="close" data-dismiss="alert">&times;</button>
      <i class="fa fa-warning"></i> <?php echo html_escape($flash_error); ?>
    </div>
  <?php } ?>
  <?php if (!empty($flash_success)) { ?>
    <div class="alert alert-success alert-dismissible">
      <button type="button" class="close" data-dismiss="alert">&times;</button>
      <i class="fa fa-check-circle"></i> <?php echo html_escape($flash_success); ?>
    </div>
  <?php } ?>

  <div class="box">
    <div class="box-header with-border">
      <button type="button" class="btn btn-success mb-1" data-toggle="modal" data-target="#add_modal">
        <span class="fa fa-plus-circle"></span> Add Parent Grade
      </button>
      <a href="<?php echo site_url('grade-list'); ?>" class="btn btn-info mb-1">
        <i class="fa fa-sitemap"></i> Manage Child Grades
      </a>
      <div class="box-tools pull-right">
        <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
      </div>
    </div>
    <div class="box-body table-responsive no-padding">
      <table class="table table-hover table-bordered table-striped">
        <thead>
          <tr>
            <th class="text-center" style="width:60px;">#</th>
            <th>Grade Master Name (Parent)</th>
            <th>Description</th>
            <th class="text-center">Child Grades</th>
            <th>Status</th>
            <th colspan="2" class="text-center" style="width:110px;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($record_list)) { ?>
            <tr><td colspan="7" class="text-center text-muted">No parent grades found.</td></tr>
          <?php } else { foreach ($record_list as $j => $ls) { ?>
            <tr>
              <td class="text-center"><?php echo ($j + 1 + $sno); ?></td>
              <td><strong><?php echo html_escape($ls['grade_master_name']); ?></strong></td>
              <td><?php echo html_escape((string) ($ls['description'] ?? '')); ?></td>
              <td class="text-center">
                <a href="<?php echo site_url('grade-list') . '?srch_grade_master_id=' . (int) $ls['grade_master_id']; ?>" class="label label-info">
                  <?php echo (int) $ls['child_count']; ?> child(ren)
                </a>
              </td>
              <td>
                <span class="label label-<?php echo ($ls['status'] === 'Active') ? 'success' : 'default'; ?>">
                  <?php echo html_escape($ls['status']); ?>
                </span>
              </td>
              <td class="text-center">
                <button type="button"
                        data-toggle="modal"
                        data-target="#edit_modal"
                        value="<?php echo (int) $ls['grade_master_id']; ?>"
                        data-name="<?php echo html_escape($ls['grade_master_name']); ?>"
                        data-desc="<?php echo html_escape((string) ($ls['description'] ?? '')); ?>"
                        data-status="<?php echo html_escape($ls['status']); ?>"
                        class="edit_record btn btn-primary btn-xs"
                        title="Edit"><i class="fa fa-edit"></i></button>
              </td>
              <td class="text-center">
                <form method="post" action="" style="display:inline;" onsubmit="return confirm('Delete this Parent Grade?');">
                  <input type="hidden" name="mode" value="Delete">
                  <input type="hidden" name="grade_master_id" value="<?php echo (int) $ls['grade_master_id']; ?>">
                  <button type="submit" class="btn btn-danger btn-xs" title="Delete"><i class="fa fa-remove"></i></button>
                </form>
              </td>
            </tr>
          <?php } } ?>
        </tbody>
      </table>

      <!-- Add Modal -->
      <div class="modal fade" id="add_modal" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <form method="post" action="">
              <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Add Parent Grade</h4>
                <input type="hidden" name="mode" value="Add" />
              </div>
              <div class="modal-body">
                <div class="form-group">
                  <label>Parent Grade Name <span class="text-red">*</span></label>
                  <input class="form-control" type="text" name="grade_master_name" placeholder="e.g. FG 200" required>
                </div>
                <div class="form-group">
                  <label>Description</label>
                  <input class="form-control" type="text" name="description" placeholder="Optional note">
                </div>
                <div class="form-group">
                  <label>Status</label>
                  <div class="radio"><label><input type="radio" name="status" value="Active" checked> Active</label></div>
                  <div class="radio"><label><input type="radio" name="status" value="InActive"> InActive</label></div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <input type="submit" value="Save" class="btn btn-primary" />
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Edit Modal -->
      <div class="modal fade" id="edit_modal" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <form method="post" action="">
              <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Edit Parent Grade</h4>
                <input type="hidden" name="mode" value="Edit" />
                <input type="hidden" name="grade_master_id" id="edit_grade_master_id" />
              </div>
              <div class="modal-body">
                <div class="form-group">
                  <label>Parent Grade Name <span class="text-red">*</span></label>
                  <input class="form-control" type="text" name="grade_master_name" id="edit_grade_master_name" required>
                </div>
                <div class="form-group">
                  <label>Description</label>
                  <input class="form-control" type="text" name="description" id="edit_description">
                </div>
                <div class="form-group">
                  <label>Status</label>
                  <div class="radio"><label><input type="radio" name="status" value="Active"> Active</label></div>
                  <div class="radio"><label><input type="radio" name="status" value="InActive"> InActive</label></div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <input type="submit" value="Update" class="btn btn-primary" />
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="box-footer">
      <div class="form-group col-sm-6">
        <label>Total Records : <?php echo (int) $total_records; ?></label>
      </div>
      <div class="form-group col-sm-6">
        <?php echo $pagination; ?>
      </div>
    </div>
  </div>
</section>
<?php include_once(VIEWPATH . 'inc/footer.php'); ?>
