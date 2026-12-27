<?php  include_once(VIEWPATH . '/inc/header.php'); ?>
 <section class="content-header">
  <h1>Headcode wise Stock Report</h1>
  <ol class="breadcrumb">
    <li><a href="#"><i class="fa fa-book"></i> Report</a></li>  
    <li class="active">Headcode wise Stock Report</li>
  </ol>
</section>
<!-- Main content -->
<section class="content" id="hcStockReport"
         data-get-url="<?php echo site_url('reports/get-headcode-qc-details'); ?>"
         data-update-url="<?php echo site_url('reports/update-headcode-qc-item'); ?>"
         data-is-admin="<?php echo !empty($is_admin) ? '1' : '0'; ?>"> 
  
        <div class="box box-info noprint"> 
            <div class="box-header with-border">
              <h3 class="box-title text-white">Search Filter</h3>
            </div>
        <div class="box-body">
             <form method="post" action="" id="frmsearch">          
             <div class="row">  
                 <div class="form-group col-md-2">
                    <label>Planning Date From</label>
                    <input type="date" name="srch_from_date" id="srch_from_date" class="form-control" value="<?php echo html_escape($srch_from_date ?? ''); ?>">
                 </div>
                 <div class="form-group col-md-2">
                    <label>Planning Date To</label>
                    <input type="date" name="srch_to_date" id="srch_to_date" class="form-control" value="<?php echo html_escape($srch_to_date ?? ''); ?>">
                 </div>
                 <div class="form-group col-md-2">
                    <label>Heatcode</label>
                    <input type="text" name="srch_heat_code" id="srch_heat_code" class="form-control" value="<?php echo html_escape($srch_heat_code ?? ''); ?>" placeholder="e.g. A123">
                 </div>
                 <div class="form-group col-md-2">
                    <label>Customer</label>
                    <?php echo form_dropdown('srch_customer_id',array('' => 'All Customer') + (!empty($customer_opt) ? $customer_opt : array())  ,set_value('srch_customer_id', $srch_customer_id ?? '') ,' id="srch_customer_id" class="form-control"');?> 
                 </div>  
                 <div class="form-group col-md-2">
                    <label>Pattern</label>
                    <?php echo form_dropdown('srch_pattern_id',array('' => 'All Pattern') + (!empty($pattern_opt) ? $pattern_opt : array()) ,set_value('srch_pattern_id', $srch_pattern_id ?? '') ,' id="srch_pattern_id" class="form-control"');?> 
                 </div> 
                 <div class="form-group col-md-2 text-left">
                    <br />
                    <button class="btn btn-success" name="btn_show" value="Show Reports"><i class="fa fa-search"></i> Show Reports</button>
                 </div>
             </div>
             <div class="row">
                 <div class="form-group col-md-4" style="margin-bottom:0;">
                    <label style="cursor:pointer;font-weight:600;">
                      <input type="checkbox" name="srch_only_rejected" value="1" <?php echo !empty($srch_only_rejected) ? 'checked' : ''; ?>>
                      Only Rejected Qty (&gt; 0)
                    </label>
                 </div>
             </div>  
            </form>
         </div> 
         </div> 
         <?php if(!empty($submit_flg)) { ?>         
         <div class="box box-success"> 
            <div class="box-header with-border">
              <h3 class="box-title text-white">Headcode wise Stock Report</h3> 
            </div>
            <div class="box-body table-responsive">
                <div class="sticky-table-demo">      
                <?php  if(!empty($record_list)) { ?>    
                  
                    <table class="table table-bordered table-responsive">
                    <thead>
                    <tr class="bg-blue-gradient"> 
                        <th>Planning Date</th> 
                        <th>QC Date</th> 
                        <th>Shift</th> 
                        <th>HeadCode</th> 
                        <th class="text-right">Produced Qty</th>  
                        <th class="text-right">Rejected Qty</th>  
                        <th class="text-right">Despatch Qty</th>  
                        <th class="text-right">Stock Qty</th>  
                    </tr>  
                    </thead>
                    <tbody>
                        <?php  foreach($record_list as $cust => $info1) {  ?>
                            <tr>
                                <th colspan="8" class="text-red">Customer : <?php echo $cust; ?></th>
                            </tr>
                         <?php  foreach($info1 as $item => $info2) {  
                            $grp_id = md5($cust . '|' . $item);
                         ?>
                            <tr>
                                <th colspan="8" class="text-blue">Item : <?php echo $item; ?></th>
                            </tr>
                         <?php 
                            $tot_qty = 0; 
                            $tot_produced_qty = 0; 
                            $tot_rejection_qty = 0; 
                            $tot_despatch_qty = 0; 
                            foreach($info2 as $info) {  
                                $stock_qty     = (float) ($info['stock_qty'] ?? 0);
                                $produced_qty  = (float) ($info['produced_qty'] ?? 0);
                                $rejection_qty = (float) ($info['rejection_qty'] ?? 0);
                                $despatch_qty  = (float) ($info['despatch_qty'] ?? 0);
                                $tot_qty           += $stock_qty;
                                $tot_produced_qty  += $produced_qty;
                                $tot_rejection_qty += $rejection_qty;
                                $tot_despatch_qty  += $despatch_qty;
                         ?>
                            <tr class="hc-data-row"
                                data-grp="<?php echo $grp_id; ?>"
                                data-wp-id="<?php echo (int) $info['work_planning_id']; ?>"
                                data-mh-id="<?php echo (int) $info['melting_heat_log_id']; ?>"
                                data-produced="<?php echo $produced_qty; ?>"
                                data-despatch="<?php echo $despatch_qty; ?>">
                                <td><?php echo (!empty($info['planning_date']) && $info['planning_date'] !== '0000-00-00') ? date('d-M-Y', strtotime($info['planning_date'])) : ''; ?></td>
                                <td><?php echo !empty($info['qc_date']) ? html_escape($info['qc_date']) : ''; ?></td>
                                <td><?php echo $info['shift'] ?? ''; ?></td>
                                <td><?php echo $info['heat_code'] ?? ''; ?><?php if (($info['item_src'] ?? '') === 'Child') { ?> <span class="label label-info">Child</span><?php } ?></td>
                                <td class="text-right hc-prod"><?php echo $produced_qty; ?></td>
                                <td class="text-right hc-rej">
                                  <?php if ($rejection_qty > 0) { ?>
                                    <a href="javascript:void(0);"
                                       class="btn-qc-edit label label-danger"
                                       style="font-size:12px;cursor:pointer;"
                                       data-wp-id="<?php echo (int) $info['work_planning_id']; ?>"
                                       data-mh-id="<?php echo (int) $info['melting_heat_log_id']; ?>"
                                       data-heat-code="<?php echo html_escape($info['heat_code'] ?? ''); ?>"
                                       data-item="<?php echo html_escape($item); ?>"
                                       title="Click to view<?php echo !empty($is_admin) ? ' / edit' : ''; ?> rejection details">
                                       <?php echo $rejection_qty; ?>
                                    </a>
                                  <?php } else { ?>
                                    <span class="hc-rej-val"><?php echo $rejection_qty; ?></span>
                                  <?php } ?>
                                </td>
                                <td class="text-right hc-desp"><?php echo $despatch_qty; ?></td>
                                <td class="text-right hc-stock"><?php echo $stock_qty; ?></td>
                            </tr> 
                        <?php }  ?>
                            <tr class="hc-total-row" data-grp="<?php echo $grp_id; ?>">
                                <th colspan="4" class="text-blue">Total</th>
                                <th class="text-right hc-tot-prod"><?php echo $tot_produced_qty; ?></th>
                                <th class="text-right hc-tot-rej"><?php echo $tot_rejection_qty; ?></th>
                                <th class="text-right hc-tot-desp"><?php echo $tot_despatch_qty; ?></th>
                                <th class="text-right hc-tot-stock"><?php echo $tot_qty; ?></th>
                            </tr>
                        <?php }  ?>    
                        <?php }  ?>   
                    </tbody>
                    </table>
                  <?php } ?>
            </div>
            </div>
             
            </div> 
            <?php } ?> 
</section>

<!-- QC Rejection Details / Edit Modal -->
<div class="modal fade" id="qcRejectionModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-red-active" style="color:#fff;">
        <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:0.9;">&times;</button>
        <h4 class="modal-title">
          <i class="fa fa-exclamation-triangle"></i> Rejection Details &mdash;
          <span id="qcModalItem"></span>
          <small style="color:#fde68a;">(<span id="qcModalHeat"></span>)</small>
        </h4>
      </div>
      <div class="modal-body table-responsive">
        <div id="qcModalMsg"></div>
        <table class="table table-bordered table-striped">
          <thead>
            <tr>
              <th style="width:120px;">QC Date</th>
              <th>Rejection Type</th>
              <th style="width:140px;" class="text-right">Rejection Qty</th>
              <?php if (!empty($is_admin)) { ?>
                <th style="width:90px;" class="text-center">Action</th>
              <?php } ?>
            </tr>
          </thead>
          <tbody id="qcModalBody">
            <tr><td colspan="4" class="text-center text-muted">Loading...</td></tr>
          </tbody>
          <tfoot>
            <tr>
              <th colspan="2" class="text-right">Total Rejected Qty</th>
              <th class="text-right" id="qcModalTotal">0</th>
              <?php if (!empty($is_admin)) { ?><th></th><?php } ?>
            </tr>
          </tfoot>
        </table>
        <?php if (empty($is_admin)) { ?>
          <p class="text-muted" style="margin:0;font-size:12px;"><i class="fa fa-lock"></i> Read-only view. Only Admin users can edit rejection entries.</p>
        <?php } ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- /.content -->
<?php  include_once(VIEWPATH . 'inc/footer.php'); ?>
