<?php  include_once(VIEWPATH . '/inc/header.php'); ?>
 <section class="content-header">
  <h1>Customer Wise Despatch Report</h1>
  <ol class="breadcrumb">
    <li><a href="#"><i class="fa fa-book"></i> Report</a></li> 
    <li><a href="#"><i class="fa fa-book"></i> Despatch Report</a></li> 
    <li class="active">Customer Wise Despatch Report</li>
  </ol>
</section>
<!-- Main content -->
<section class="content"> 
  
        <div class="box box-info noprint"> 
            <div class="box-header with-border">
              <h3 class="box-title text-white">Search Filter</h3>
            </div>
        <div class="box-body">
             <form method="post" action="" id="frmsearch">          
             <div class="row">   
                 <div class="form-group col-md-2"> 
                    <label>From Date</label>
                    <div class="input-group date">
                      <div class="input-group-addon">
                        <i class="fa fa-calendar"></i>
                      </div>
                      <input type="text" class="form-control pull-right datepicker" id="srch_from_date" name="srch_from_date" value="<?php echo set_value('srch_from_date',$srch_from_date);?>" required>
                    </div>
                    <!-- /.input group -->                                             
                 </div> 
                 <div class="form-group col-md-2"> 
                    <label>To Date</label>
                    <div class="input-group date">
                      <div class="input-group-addon">
                        <i class="fa fa-calendar"></i>
                      </div>
                      <input type="text" class="form-control pull-right datepicker" id="srch_to_date" name="srch_to_date" value="<?php echo set_value('srch_to_date',$srch_to_date);?>" required>
                    </div>
                    <!-- /.input group -->                                             
                 </div>
                 <div class="form-group col-md-3">
                    <label>Customer</label>
                      <div class="input-group">
                        <?php echo form_dropdown('srch_customer_id',array('' => 'All Customer') + $customer_opt  ,set_value('srch_customer_id') ,' id="srch_customer_id" class="form-control" ');?> 
                            
                      </div>                                   
                 </div>  
                 <div class="form-group col-md-3">
                    <label>Pattern</label>
                      <div class="input-group">
                        <?php echo form_dropdown('srch_pattern_id',array('' => 'All Pattern') + $pattern_opt ,set_value('srch_pattern_id') ,' id="srch_pattern_id" class="form-control" ');?> 
                            
                      </div>                                   
                 </div>
                 <div class="form-group col-md-3">
                    <label>Grade Master</label>
                      <div class="input-group">
                        <?php echo form_dropdown('srch_grade_master_id',array('' => 'All Grade Master') + (!empty($grade_master_opt) ? $grade_master_opt : array()) ,set_value('srch_grade_master_id', $srch_grade_master_id ?? '') ,' id="srch_grade_master_id" class="form-control" ');?> 
                      </div>                                   
                 </div>
                 <div class="form-group col-md-3">
                    <label>Sub Contractor[Machining]</label>
                      <div class="input-group">
                        <?php echo form_dropdown('srch_sub_contractor_id',array('' => 'All Sub-Contractor[Machining]') + $sub_contractor_opt  ,set_value('srch_sub_contractor_id') ,' id="srch_sub_contractor_id" class="form-control" ');?> 
                            
                      </div>                                   
                 </div>  
                <div class="form-group col-md-2 text-left">
                    <br />
                    <button class="btn btn-success" name="btn_show" value="Show Reports'"><i class="fa fa-search"></i> Show Reports</button>
                </div>
             </div>  
            </form>
         </div> 
         </div> 
         <?php if(($submit_flg)) { ?>         
         <div class="box box-success"> 
            <div class="box-header with-border">
              <h3 class="box-title text-white">Customer Wise Despatch Report : <span><i> [ <?php echo $srch_from_date ?> to <?php echo $srch_to_date ?> ]</i></span></h3> 
            </div>
            <div class="box-body table-responsive">
                <div class="sticky-table-demo">      
                <?php  if(!empty($record_list)) { ?>  
                    <table class="table table-bordered table-condensed">
                    <thead>
                    <tr class="bg-green-gradient">
                        <th>Date</th> 
                        <th>DC.No</th>
                        <th>Inv.No</th>  
                        <th>Sub-Cont[Machining]</th> 
                        <th>Item</th> 
                        <th class="text-right">Qty</th>  
                        <th class="text-right">Weight</th>
                    </tr>  
                    </thead>
                    <tbody>
                        <?php  
                         $grand['qty'] = $grand['wt'] = 0; 
                        foreach($record_list as $gm_name => $cust_list) {  
                            $gm_tot['qty'] = $gm_tot['wt'] = 0;
                        ?>
                            <tr class="bg-gray">
                                <th colspan="7" class="text-red">Grade Master : <?php echo html_escape($gm_name); ?></th>
                            </tr>
                            <?php foreach($cust_list as $cust => $info1) { ?>
                            <tr>
                                <th colspan="7" class="text-blue">Customer : <?php echo html_escape($cust); ?></th>
                            </tr>
                            <?php  
                             $tot['qty'] = $tot['wt'] = 0;
                            foreach($info1 as $j => $info) {  
                                $q = (float) ($info['qty'] ?? 0);
                                $w = (float) ($info['wt'] ?? 0);
                                $tot['qty'] += $q;
                                $tot['wt']  += $w;
                            ?>
                            <tr>
                                <td><?php echo (!empty($info['despatch_date']) && $info['despatch_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($info['despatch_date'])) : ''; ?></td>
                                <td><?php echo $info['dc_no'] ?? ''?></td>
                                <td><?php echo $info['invoice_no'] ?? ''?></td>
                                <td><?php echo $info['sub_contractor'] ?? ''?></td>
                                <td><?php echo $info['item'] ?? ''?></td>
                                <td class="text-right"><?php echo number_format($q,0);?></td>
                                <td class="text-right"><?php echo number_format($w,3);?></td>
                            </tr>
                            <?php } ?>
                            <tr>
                                <th colspan="5">Total (<?php echo html_escape($cust); ?>)</th>
                                <th class="text-right"><?php echo number_format($tot['qty'],0);?></th>
                                <th class="text-right"><?php echo number_format($tot['wt'],3);?></th>
                            </tr>
                            <?php 
                                $gm_tot['qty'] += $tot['qty'];
                                $gm_tot['wt']  += $tot['wt'];
                            } ?>
                            <tr class="bg-warning">
                                <th colspan="5">Grade Master Total (<?php echo html_escape($gm_name); ?>)</th>
                                <th class="text-right"><?php echo number_format($gm_tot['qty'],0);?></th>
                                <th class="text-right"><?php echo number_format($gm_tot['wt'],3);?></th>
                            </tr>
                        <?php 
                                $grand['qty'] += $gm_tot['qty'];
                                $grand['wt']  += $gm_tot['wt'];
                        } ?>
                            <tr>
                                <th colspan="5">Cumulative</th>
                                <th class="text-right"><?php echo number_format($grand['qty'],0);?></th>
                                <th class="text-right"><?php echo number_format($grand['wt'],3);?></th>
                            </tr>
                    </tbody>
                    </table>
                  <?php } ?>
            </div>
            </div>
             
            </div> 
            <?php } ?> 
        
            
           
         
</section>
<!-- /.content -->
<?php  include_once(VIEWPATH . 'inc/footer.php'); ?>
