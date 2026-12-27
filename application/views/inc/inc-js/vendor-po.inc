<script>
jQuery(function($) {
  function fmt(n) {
    var v = parseFloat(n);
    return isNaN(v) ? '0.00' : v.toFixed(2);
  }

  function recalcPo() {
    var taxType = $('#vpoTaxType').val() || 'CGST_SGST';
    var subtotal = 0, discTot = 0, taxTot = 0;

    $('#poItemRows tr.po-row').each(function() {
      var $tr = $(this);
      var qty = parseFloat($tr.find('.po-qty').val()) || 0;
      var rate = parseFloat($tr.find('.po-rate').val()) || 0;
      var discPct = Math.max(0, Math.min(100, parseFloat($tr.find('.po-disc').val()) || 0));
      var gstPct = taxType === 'NONE' ? 0 : Math.max(0, parseFloat($tr.find('.po-gst').val()) || 0);

      var gross = qty * rate;
      var discAmt = gross * (discPct / 100);
      var taxable = gross - discAmt;
      var taxAmt = taxable * (gstPct / 100);
      var lineTotal = taxable + taxAmt;

      subtotal += gross;
      discTot += discAmt;
      taxTot += taxAmt;
      $tr.find('.po-line-tot').text(fmt(lineTotal));
    });

    var cgst = taxType === 'CGST_SGST' ? (taxTot / 2) : 0;
    var sgst = taxType === 'CGST_SGST' ? (taxTot - cgst) : 0;
    var igst = taxType === 'IGST' ? taxTot : 0;
    var freight = Math.max(0, parseFloat($('#vpoFreight').val()) || 0);

    var rawTotal = (subtotal - discTot) + cgst + sgst + igst + freight;
    var grand = Math.round(rawTotal);
    var roundOff = grand - rawTotal;

    $('#sumSub').text(fmt(subtotal));
    $('#sumDisc').text(discTot > 0 ? '-' + fmt(discTot) : '0.00');
    $('#sumCgst').text(fmt(cgst));
    $('#sumSgst').text(fmt(sgst));
    $('#sumIgst').text(fmt(igst));
    $('#sumRound').text(fmt(roundOff));
    $('#sumGrand').text(fmt(grand));

    $('#rowCgst, #rowSgst').toggle(taxType === 'CGST_SGST');
    $('#rowIgst').toggle(taxType === 'IGST');
  }

  function updateVendorPreview(autoTax) {
    var $v = $('#vpoVendor option:selected');
    var $c = $('#vpoCompany option:selected');
    if (!$v.val()) {
      $('#vpoVendorPreview').text('');
      return;
    }
    var parts = [];
    if ($v.data('gst')) parts.push('GST: ' + $v.data('gst'));
    if ($v.data('addr')) parts.push($v.data('addr'));
    $('#vpoVendorPreview').text(parts.join(' | '));

    if (autoTax) {
      if ($v.data('terms') && !$('#vpoPayTerms').val()) {
        $('#vpoPayTerms').val($v.data('terms'));
      }
      var vState = String($v.data('state') || '');
      var cState = String($c.data('state') || '');
      if (vState && cState) {
        $('#vpoTaxType').val(vState === cState ? 'CGST_SGST' : 'IGST');
      }
      if ($c.data('addr') && !$('#vpoDelivAddr').val()) {
        $('#vpoDelivAddr').val($c.data('addr'));
      }
    }
    recalcPo();
  }

  $('#btnAddPoRow').on('click', function() {
    var $clone = $('#poItemRows tr.po-row:first').clone();
    $clone.find('input').val('');
    $clone.find('.po-disc').val('0');
    $clone.find('.po-gst').val('18');
    $clone.find('select').val('');
    $clone.find('.po-line-tot').text('0.00');
    $('#poItemRows').append($clone);
  });

  $(document).on('click', '.btn-del-po-row', function() {
    if ($('#poItemRows tr.po-row').length > 1) {
      $(this).closest('tr').remove();
      recalcPo();
    }
  });

  $(document).on('change', 'select[name="pur_item_id[]"]', function() {
    var $sel = $(this);
    var $desc = $sel.closest('tr').find('input[name="item_desc[]"]');
    if ($sel.val()) {
      $desc.val($.trim($sel.find('option:selected').text()));
    }
  });

  $(document).on('keyup change', '.po-calc, #vpoTaxType', recalcPo);
  $('#vpoVendor').on('change', function() { updateVendorPreview(true); });
  $('#vpoCompany').on('change', function() { updateVendorPreview(true); });

  updateVendorPreview(false);
  recalcPo();
});
</script>
