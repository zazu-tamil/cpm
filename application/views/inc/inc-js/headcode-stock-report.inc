<script src="<?php echo base_url() ?>asset/bower_components/jquery.stickyTableHeader.js"></script>
<script>
jQuery(function($) {
  $('.sticky-table-demo').stickyTableHeader();

  $("#srch_customer_id").change(function() {
    $.ajax({
      url: "<?php echo site_url('get-data');?>",
      type: "post",
      data: { tbl : 'get-customer-pattern', id: $(this).val() },
      success: function(d) {
        $("#srch_pattern_id > option").remove();
        var opt0 = $('<option />').val('').text('All Item');
        $('#srch_pattern_id').append(opt0);
        $.each(d, function(key, info) {
          var opt = $('<option />').val(info.pattern_id).text(info.pattern_item);
          $('#srch_pattern_id').append(opt);
        });
      }
    });
  });

  var $root = $('#hcStockReport');
  var GET_URL = $root.data('get-url');
  var UPDATE_URL = $root.data('update-url');
  var IS_ADMIN = String($root.data('is-admin')) === '1';

  var activeWpId = 0;
  var activeMhId = 0;

  function esc(s) {
    return String(s === null || s === undefined ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function buildTypeOptions(types, selectedId) {
    var groups = {};
    (types || []).forEach(function(t) {
      var g = t.rejection_group || 'Other';
      if (!groups[g]) groups[g] = [];
      groups[g].push(t);
    });
    var html = '';
    Object.keys(groups).forEach(function(g) {
      html += '<optgroup label="' + esc(g) + '">';
      groups[g].forEach(function(t) {
        var sel = (parseInt(t.rejection_type_id, 10) === parseInt(selectedId, 10)) ? ' selected' : '';
        var code = t.rej_code ? ' (' + esc(t.rej_code) + ')' : '';
        html += '<option value="' + parseInt(t.rejection_type_id, 10) + '"' + sel + '>' +
                esc(t.rejection_type_name) + code + '</option>';
      });
      html += '</optgroup>';
    });
    return html;
  }

  function refreshModalTotal() {
    var total = 0;
    $('#qcModalBody tr').each(function() {
      var $inp = $(this).find('.qc-qty-inp');
      if ($inp.length) {
        total += parseFloat($inp.val()) || 0;
      } else {
        total += parseFloat($(this).data('qty')) || 0;
      }
    });
    $('#qcModalTotal').text(total);
    return total;
  }

  function recalcGroupTotal(grp) {
    var totProd = 0, totRej = 0, totDesp = 0, totStock = 0;
    $('.hc-data-row[data-grp="' + grp + '"]').each(function() {
      totProd  += parseFloat($(this).find('.hc-prod').text()) || 0;
      totRej   += parseFloat($(this).find('.hc-rej').text()) || 0;
      totDesp  += parseFloat($(this).find('.hc-desp').text()) || 0;
      totStock += parseFloat($(this).find('.hc-stock').text()) || 0;
    });
    var $tot = $('.hc-total-row[data-grp="' + grp + '"]');
    $tot.find('.hc-tot-prod').text(totProd);
    $tot.find('.hc-tot-rej').text(totRej);
    $tot.find('.hc-tot-desp').text(totDesp);
    $tot.find('.hc-tot-stock').text(totStock);
  }

  $(document).on('click', '.btn-qc-edit', function() {
    var $btn = $(this);
    activeWpId = parseInt($btn.data('wp-id'), 10);
    activeMhId = parseInt($btn.data('mh-id'), 10);

    $('#qcModalItem').text($btn.data('item'));
    $('#qcModalHeat').text($btn.data('heat-code'));
    $('#qcModalMsg').empty();
    $('#qcModalBody').html('<tr><td colspan="4" class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Loading...</td></tr>');
    $('#qcModalTotal').text('0');
    $('#qcRejectionModal').modal('show');

    $.ajax({
      url: GET_URL,
      type: 'POST',
      dataType: 'json',
      data: { work_planning_id: activeWpId, melting_heat_log_id: activeMhId }
    }).done(function(res) {
      var items = res.items || [];
      var types = res.rejection_types || [];
      var canEdit = IS_ADMIN && res.is_admin;
      var $body = $('#qcModalBody').empty();

      if (!items.length) {
        $body.html('<tr><td colspan="4" class="text-center text-muted">No rejection entries found.</td></tr>');
        return;
      }

      items.forEach(function(it) {
        var rowHtml = '<tr data-qc-id="' + parseInt(it.qc_inspection_id, 10) + '" data-qty="' + (parseFloat(it.rejection_qty) || 0) + '">';
        rowHtml += '<td>' + esc(it.qc_date) + '</td>';
        if (canEdit) {
          rowHtml += '<td><select class="form-control input-sm qc-type-sel">' + buildTypeOptions(types, it.rejection_type_id) + '</select></td>';
          rowHtml += '<td><input type="number" step="any" min="0" class="form-control input-sm text-right qc-qty-inp" value="' + esc(it.rejection_qty) + '"></td>';
          rowHtml += '<td class="text-center"><button type="button" class="btn btn-success btn-xs btn-save-qc"><i class="fa fa-save"></i> Save</button></td>';
        } else {
          rowHtml += '<td><span class="label label-default">' + esc(it.rejection_group) + '</span> ' + esc(it.rejection_type_name) + '</td>';
          rowHtml += '<td class="text-right">' + esc(it.rejection_qty) + '</td>';
        }
        rowHtml += '</tr>';
        $body.append(rowHtml);
      });

      refreshModalTotal();
    }).fail(function(xhr) {
      var msg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to load rejection details.';
      $('#qcModalBody').html('<tr><td colspan="4" class="text-center text-red">' + esc(msg) + '</td></tr>');
    });
  });

  $(document).on('keyup change', '.qc-qty-inp', refreshModalTotal);

  $(document).on('click', '.btn-save-qc', function() {
    var $btn = $(this);
    var $tr = $btn.closest('tr');
    var qcId = parseInt($tr.data('qc-id'), 10);
    var rtId = parseInt($tr.find('.qc-type-sel').val(), 10);
    var qty = parseFloat($tr.find('.qc-qty-inp').val());

    if (isNaN(qty) || qty < 0) {
      $('#qcModalMsg').html('<div class="alert alert-danger">Please enter a valid rejection quantity (0 or more).</div>');
      return;
    }

    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
    $('#qcModalMsg').empty();

    $.ajax({
      url: UPDATE_URL,
      type: 'POST',
      dataType: 'json',
      data: {
        qc_inspection_id: qcId,
        rejection_type_id: rtId,
        rejection_qty: qty
      }
    }).done(function(res) {
      $tr.data('qty', qty);
      var newRej = parseFloat(res.total_rejection_qty) || 0;
      $('#qcModalTotal').text(newRej);
      $('#qcModalMsg').html('<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>Saved successfully. Updated rejection total: <strong>' + newRej + '</strong></div>');

      // Update main report row & group total live
      var $mainRow = $('.hc-data-row[data-wp-id="' + activeWpId + '"][data-mh-id="' + activeMhId + '"]');
      if ($mainRow.length) {
        var prod = parseFloat($mainRow.data('produced')) || 0;
        var desp = parseFloat($mainRow.data('despatch')) || 0;
        var newStock = prod - (newRej + desp);
        var $rejLink = $mainRow.find('.btn-qc-edit');
        if (newRej > 0 && $rejLink.length) {
          $rejLink.text(newRej);
        } else {
          $mainRow.find('.hc-rej').text(newRej);
        }
        $mainRow.find('.hc-stock').text(newStock);
        recalcGroupTotal($mainRow.data('grp'));
      }
    }).fail(function(xhr) {
      var msg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Failed to save rejection entry.';
      $('#qcModalMsg').html('<div class="alert alert-danger">' + esc(msg) + '</div>');
    }).always(function() {
      $btn.prop('disabled', false).html('<i class="fa fa-save"></i> Save');
    });
  });
});
</script>
