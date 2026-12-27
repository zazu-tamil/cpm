<script src="<?php echo base_url() ?>asset/plugins/input-mask/jquery.inputmask.js"></script>
<script src="<?php echo base_url() ?>asset/plugins/input-mask/jquery.inputmask.date.extensions.js"></script>
<script src="<?php echo base_url() ?>asset/plugins/input-mask/jquery.inputmask.extensions.js"></script>
<script>
jQuery(function($) {    
    
    $('.datepicker').datepicker({
      autoclose: true,
      format : 'yyyy-mm-dd' 
    });  
    
    //Timepicker
    $('.timepicker').timepicker({
      showInputs: false,
      showMeridian: false 
    })
    
    $('[data-mask]').inputmask('hh:mm:ss', { 'placeholder': 'HH:mm:ss' })

    $(".add_record").click(function() {  
        //alert($(this).closest('tr').find('td').eq(4).text());
        $('#frmadd #work_planning_id').val($(this).val());
        $('#frmadd #pattern').val($(this).closest('tr').find('td').eq(4).text());
    });    
    
    $(".edit_record").click(function() {  
     
     $.ajax({
               // url: "send-enquiry.php",
                url: "<?php echo site_url('get-data');?>",
                type: "post",
                data: { tbl : 'get-moulding-log-item', id: $(this).val() },
                success: function(d) {                                 
                    //alert(d.supervisor);
                    $('#edit_modal #pattern').val(d.match_plate_no + '-' + d.pattern_item) ; 
                    $('#edit_modal #moulding_log_item_id').val(d.moulding_log_item_id) ; 
                    $('#edit_modal #work_planning_id').val(d.work_planning_id) ; 
                    $('#edit_modal #pattern_change_time').val(d.pattern_change_time) ; 
                    $('#edit_modal #heat_no').val(d.heat_no) ; 
                    $('#edit_modal #pattern_prod_from_datetime').val(d.pattern_prod_from_datetime) ; 
                     
                    $('#edit_modal #pattern_prod_from_time').timepicker('setTime', d.pattern_prod_from_time);
                    $('#edit_modal #pattern_prod_to_time').timepicker('setTime', d.pattern_prod_to_time); 
                    
                    $('#edit_modal #pattern_prod_to_datetime').val(d.pattern_prod_to_datetime) ; 
                    $('#edit_modal #breakdown_from_time').val(d.breakdown_from_time) ;
                    $('#edit_modal #breakdown_remarks').val(d.breakdown_remarks) ;
                    $('#edit_modal #breakdown_to_time').val(d.breakdown_to_time).change() ; 
                    $('#edit_modal #machine_on_time').val(d.machine_on_time) ; 
                    $('#edit_modal #machine_off_time').val(d.machine_off_time) ; 
                    $('#edit_modal #produced_box').val(d.produced_box) ;  
                    $('#edit_modal #closed_mould_qty').val(d.closed_mould_qty) ;  
                    $('#edit_modal #leftout_box').val(d.leftout_box) ;  
                    $('#edit_modal #leftout_remarks').val(d.leftout_remarks) ;  
                    $('#edit_modal #knock_out_time').val(d.knock_out_time) ;  
                    $('#edit_modal #remarks').val(d.remarks) ;  
                    $('#edit_modal #modification_details').val(d.modification_details) ;  
                    $('#edit_modal #manpower_comsumption').val(d.manpower_comsumption) ;
                    
                    $('#edit_modal input:radio[value="'+ d.chk_pattern_condition +'"]').prop('checked', true); 
                    $('#edit_modal input:radio[value="'+ d.chk_logo_identify +'"]').prop('checked', true); 
                    $('#edit_modal input:radio[value="'+ d.chk_gating_sys_identify +'"]').prop('checked', true); 
                    $('#edit_modal input:radio[value="'+ d.chk_mold_closing_status +'"]').prop('checked', true); 
                      
                    $('#edit_modal #bottom_moulding_machine_operator').val(d.bottom_moulding_machine_operator) ;  
                    $('#edit_modal #top_moulding_machine_operator').val(d.top_moulding_machine_operator) ;  
                    $('#edit_modal #core_setter_name').val(d.core_setter_name) ;  
                    $('#edit_modal #mould_closer_name').val(d.mould_closer_name) ;  
                    $('#edit_modal #mullar_operator_name').val(d.mullar_operator_name) ;  
                    $('#edit_modal #addt_other_operators').val(d.addt_other_operators) ;  
                    $('#edit_modal #supervisor').val(d.supervisor) ;  
                    $('#edit_modal #moulding_hrd_top').val(d.moulding_hrd_top) ;  
                    $('#edit_modal #moulding_hrd_bottom').val(d.moulding_hrd_bottom) ;  

                    // Populate Breakdown Log rows (Moulding / Fettling)
                    var $bdBody = $('#edit_modal .bd-log-body');
                    var $bdTpl = $bdBody.find('tr.bd-row:first').clone();
                    $bdTpl.find('input, select').val('');
                    $bdTpl.find('.bd-mins').text('0');
                    var bdList = d.breakdowns || [];
                    $bdBody.empty();
                    if (bdList.length) {
                        $.each(bdList, function(i, b) {
                            var $r = $bdTpl.clone();
                            $r.find('[name="bd_type_id[]"]').val(b.breakdown_type_id);
                            $r.find('[name="bd_time_from[]"]').val(String(b.time_from || '').slice(0, 5));
                            $r.find('[name="bd_time_to[]"]').val(String(b.time_to || '').slice(0, 5));
                            $r.find('[name="bd_remarks[]"]').val(b.remarks || '');
                            $r.find('.bd-mins').text(b.duration_mins || 0);
                            $bdBody.append($r);
                        });
                    } else {
                        $bdBody.append($bdTpl);
                    }
                    recalcBdTable($('#edit_modal .bd-log-table'));

                     

                   
                }
      }); 
       
                
    });
    
    
    $('.del_record').click(function() {  
        if (confirm('Are U sure want to delete ??')) {
             $.ajax({
                    url: "<?php echo site_url('delete-record');?>",
                    type: "post",
                    data: { tbl : 'moulding-log-item', id: $(this).val() },
                    success: function(d) {  
                        alert(d);
                        location.reload();
                    }
             });
         }
        
     });  

});

$(document).ready(function() {

    function calculateBreakdownHours(containerId) {
      let container = $('#' + containerId);

      let from = container.find('[name="breakdown_from_time"]').val();
      let to = container.find('[name="breakdown_to_time"]').val();

      if (from && to) {
          let fromParts = from.split(':');
          let toParts = to.split(':');

          let fromDate = new Date(0, 0, 0, fromParts[0], fromParts[1], fromParts[2] || 0);
          let toDate = new Date(0, 0, 0, toParts[0], toParts[1], toParts[2] || 0);

          // If crosses midnight
          if (toDate < fromDate) {
              toDate.setDate(toDate.getDate() + 1);
          }

          let diffMs = toDate - fromDate;
          let diffHrs = Math.floor(diffMs / 1000 / 60 / 60);
          let diffMins = Math.floor((diffMs / 1000 / 60) % 60);
          let diffSecs = Math.floor((diffMs / 1000) % 60);

          let total = 
              String(diffHrs).padStart(2, '0') + ":" + 
              String(diffMins).padStart(2, '0') + ":" + 
              String(diffSecs).padStart(2, '0');

          container.find('[name="breakdown_hrs"]').val(total);
      }
  }

    // Trigger on time change
    $('#add_modal [name="breakdown_from_time"], #add_modal [name="breakdown_to_time"]').on('change keyup', function() {
        calculateBreakdownHours('add_modal');
    });

    $('#edit_modal [name="breakdown_from_time"], #edit_modal [name="breakdown_to_time"]').on('change keyup', function() {
        calculateBreakdownHours('edit_modal');
    });

    function calcBdMins(fromStr, toStr) {
        if (!fromStr || !toStr) return 0;
        var f = fromStr.split(':'), t = toStr.split(':');
        if (f.length < 2 || t.length < 2) return 0;
        var m1 = parseInt(f[0], 10) * 60 + parseInt(f[1], 10);
        var m2 = parseInt(t[0], 10) * 60 + parseInt(t[1], 10);
        var diff = m2 - m1;
        if (diff < 0) diff += 1440;
        return diff;
    }

    function recalcBdTable($tbl) {
        var total = 0;
        $tbl.find('tbody tr.bd-row').each(function() {
            var mins = calcBdMins($(this).find('.bd-from').val(), $(this).find('.bd-to').val());
            $(this).find('.bd-mins').text(mins);
            total += mins;
        });
        var hrs = Math.floor(total / 60);
        var rem = total % 60;
        var lbl = hrs > 0 ? (hrs + 'h ' + rem + 'm') : (rem + 'm');
        $tbl.closest('.panel').find('.bd-total-label').text('Total: ' + lbl);
    }

    window.recalcBdTable = recalcBdTable;

    $(document).on('click', '.btn-add-bd-row', function() {
        var $tbl = $(this).closest('.panel').find('.bd-log-table');
        var $clone = $tbl.find('tbody tr.bd-row:first').clone();
        $clone.find('input, select').val('');
        $clone.find('.bd-mins').text('0');
        $tbl.find('tbody').append($clone);
    });

    $(document).on('click', '.btn-del-bd-row', function() {
        var $tbl = $(this).closest('.bd-log-table');
        if ($tbl.find('tbody tr.bd-row').length > 1) {
            $(this).closest('tr').remove();
        } else {
            $(this).closest('tr').find('input, select').val('');
            $(this).closest('tr').find('.bd-mins').text('0');
        }
        recalcBdTable($tbl);
    });

    $(document).on('change keyup', '.bd-from, .bd-to', function() {
        recalcBdTable($(this).closest('.bd-log-table'));
    });
});

</script> 
