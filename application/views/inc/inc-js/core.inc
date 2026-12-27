<script>
jQuery(function($) {    
    
    $('.datepicker').datepicker({
      autoclose: true,
      format : 'yyyy-mm-dd' 
    });
    
    
    $('#add_modal #customer_id').change(function() {  
        $("#add_modal #pattern_id > option").remove();      
          $.ajax({
                url: "<?php echo site_url('get-data');?>",
                type: "post",
                data: { tbl : 'get-customer-pattern', id: $(this).val(),  pattern_type:"Core" },
                success: function(d) {  
                    var opt1 = $('<option />'); 
                    opt1.val('');
                    opt1.text('Select Pattern Item');
                    $('#add_modal #pattern_id').append(opt1); 
			
    				$.each(d,function(key,info) 
	                {
	                    var opt1 = $('<option />'); 
	                    opt1.val(info.pattern_id);
	                    opt1.text(info.pattern_item);
	                    $('#add_modal #pattern_id').append(opt1); 
	                });
                }
         });  
     }); 
     
     
    $('#add_modal #pattern_id').change(function() {    
        $("#add_modal #core_item_id > option").remove();      
          $.ajax({
                url: "<?php echo site_url('get-data');?>",
                type: "post",
                data: { tbl : 'get-pattern-core-item', id: $(this).val()  },
                success: function(d) {  
                    var opt1 = $('<option />'); 
                    opt1.val('');
                    opt1.text('Select Core Item');
                    $('#add_modal #core_item_id').append(opt1); 
			
    				$.each(d,function(key,info) 
	                {
	                    var opt1 = $('<option />'); 
	                    opt1.val(info.core_item_id);
	                    opt1.text(info.core_item_name);
                        //opt1.attr('data-rate',info.core_maker_rate);
	                    $('#add_modal #core_item_id').append(opt1); 
	                });
                }
         });  
     }); 
     
    function calcCoreAmount($modal) {
        var prod = parseFloat($modal.find('#produced_qty').val()) || 0;
        var dmg  = parseFloat($modal.find('#damage_qty').val()) || 0;
        var ok   = prod - dmg;
        var rate = parseFloat($modal.find('#core_maker_rate').val()) || 0;
        var coated = $modal.find('#is_coated').is(':checked');
        var coatRate = coated ? (parseFloat($modal.find('#coating_rate').val()) || 0) : 0;
        $modal.find('#ok_qty').val(ok);
        $modal.find('#amount').val((ok * (rate + coatRate)).toFixed(2));
    }

    function fetchCoreMakerRate($modal) {
        var itemId = $modal.find('#core_item_id').val();
        var makerId = $modal.find('#core_maker_id').val();
        if (!itemId || !makerId) return;
        $.ajax({
            url: "<?php echo site_url('get-data');?>",
            type: "post",
            data: { tbl : 'get-core-maker-rate', id: itemId, core_maker_id: makerId },
            success: function(d) {
                var r = (d && d.rate !== undefined) ? d.rate : 0;
                var cr = (d && d.coating_rate !== undefined) ? d.coating_rate : 0;
                $modal.find('#core_maker_rate').val(r);
                $modal.data('master-coating-rate', cr);
                if ($modal.find('#is_coated').is(':checked')) {
                    $modal.find('#coating_rate').val(cr);
                } else {
                    $modal.find('#coating_rate').val(0);
                }
                calcCoreAmount($modal);
            }
        });
    }

    $('#add_modal #core_item_id, #add_modal #core_maker_id').change(function() {
        fetchCoreMakerRate($('#add_modal'));
    });

    $('#edit_modal #core_item_id, #edit_modal #core_maker_id').change(function() {
        fetchCoreMakerRate($('#edit_modal'));
    });

    $('#add_modal #is_coated, #edit_modal #is_coated').change(function() {
        var $modal = $(this).closest('.modal');
        if ($(this).is(':checked')) {
            var cached = $modal.data('master-coating-rate');
            if (cached !== undefined && cached !== null && cached !== '') {
                $modal.find('#coating_rate').val(cached);
                calcCoreAmount($modal);
            } else {
                fetchCoreMakerRate($modal);
            }
        } else {
            $modal.find('#coating_rate').val(0);
            calcCoreAmount($modal);
        }
    });

    $(".edit_record").click(function() {   
      
     $.ajax({
                
                url: "<?php echo site_url('get-data');?>",
                type: "post",
                data: { tbl : 'core-plan', id: $(this).val() },
                success: function(d) {                                 
                    // alert(d);
                    $('#edit_modal #core_plan_id').val(d.core_plan_id) ; 
                    $('#edit_modal #core_plan_date').val(d.core_plan_date) ; 
                    $('#edit_modal #core_maker_id').val(d.core_maker_id) ; 
                    $('#edit_modal #customer_id').val(d.customer_id) ; 
                    
                    $("#edit_modal #pattern_id > option").remove();      
                      $.ajax({
                            url: "<?php echo site_url('get-data');?>",
                            type: "post",
                            data: { tbl : 'get-customer-pattern', id: d.customer_id,  pattern_type:"Core" },
                            success: function(d1) {  
                                var opt1 = $('<option />'); 
                                opt1.val('');
                                opt1.text('Select  Item');
                                $('#edit_modal #pattern_id').append(opt1); 
            			
                				$.each(d1,function(key,info) 
            	                {
            	                    var opt1 = $('<option />'); 
            	                    opt1.val(info.pattern_id);
            	                    opt1.text(info.pattern_item);
                                    if(d.pattern_id == info.pattern_id)
                                        opt1.attr('selected','selected');
            	                    $('#edit_modal #pattern_id').append(opt1); 
            	                });
                            }
                     });  
                   
                   
                    $("#edit_modal #core_item_id > option").remove();      
                      $.ajax({
                            url: "<?php echo site_url('get-data');?>",
                            type: "post",
                            data: { tbl : 'get-pattern-core-item', id: d.pattern_id },
                            success: function(d2) {  
                                var opt1 = $('<option />'); 
                                opt1.val('');
                                opt1.text('Select Core Item');
                                $('#edit_modal #core_item_id').append(opt1); 
            			
                				$.each(d2,function(key,info2) 
            	                {
            	                    var opt12 = $('<option />'); 
            	                    opt12.val(info2.core_item_id);
            	                    opt12.text(info2.core_item_name);
                                   // opt12.attr('data-rate',info2.core_maker_rate);
                                    if(d.core_item_id == info2.core_item_id)
                                        opt12.attr('selected','selected');
            	                    $('#edit_modal #core_item_id').append(opt12); 
            	                });
                            }
                     });  
                    
                     
                    $('#edit_modal #produced_qty').val(d.produced_qty) ; 
                    $('#edit_modal #inspected_qty').val(d.inspected_qty) ; 
                    $('#edit_modal #core_hardness').val(d.core_hardness) ; 
                    $('#edit_modal #damage_qty').val(d.damage_qty) ; 
                    $('#edit_modal #m_damage_qty').val(d.m_damage_qty) ; 
                    $('#edit_modal #core_maker_rate').val(d.core_maker_rate) ;  
                    var isCoated = parseInt(d.is_coated || 0, 10) === 1;
                    $('#edit_modal #is_coated').prop('checked', isCoated);
                    $('#edit_modal #coating_rate').val(isCoated ? (d.coating_rate || 0) : 0);
                    $('#edit_modal').data('master-coating-rate', undefined);
                    $.ajax({
                        url: "<?php echo site_url('get-data');?>",
                        type: "post",
                        data: { tbl : 'get-core-maker-rate', id: d.core_item_id, core_maker_id: d.core_maker_id },
                        success: function(mr) {
                            $('#edit_modal').data('master-coating-rate', (mr && mr.coating_rate !== undefined) ? mr.coating_rate : 0);
                        }
                    });
                    calcCoreAmount($('#edit_modal'));

                    // Populate Core Shop Breakdown Log rows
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
                    data: { tbl : 'core-plan', id: $(this).val() },
                    success: function(d) {  
                        alert(d);
                        location.reload();
                    }
             });
         }
        
     }); 
     
      $('.del_record_cfs').click(function() {  
        if (confirm('Are U sure want to delete ??')) {
             $.ajax({
                    url: "<?php echo site_url('delete-record');?>",
                    type: "post",
                    data: { tbl : 'core-floor-stock', id: $(this).val() },
                    success: function(d) {  
                        alert(d);
                        location.reload();
                    }
             });
         }
        
     });
     
     $('#add_modal #produced_qty').keyup(function() {  
     
        $('#add_modal #inspected_qty').val($(this).val()) ; 
       // $('#add_modal #inspected_qty').val($(this).val()) ; 
        
        
     });
     
     $('#add_modal .calc').click(function() {
        calcCoreAmount($('#add_modal'));
     });
      
     $('#add_modal .calc').keyup(function() {  
        calcCoreAmount($('#add_modal'));
     });    
     
     $('#edit_modal .calc').click(function() {
        calcCoreAmount($('#edit_modal'));
     });
      
     $('#edit_modal .calc').keyup(function() {  
        calcCoreAmount($('#edit_modal'));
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