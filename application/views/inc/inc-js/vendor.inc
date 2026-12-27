<script>
jQuery(function($) {
  $('.edit_record').on('click', function() {
    var rec = $(this).data('record') || {};
    var $m = $('#edit_modal');
    $m.find('#edit_vendor_id').val(rec.vendor_id || '');
    Object.keys(rec).forEach(function(k) {
      if (k === 'status') return;
      var $el = $m.find('[name="' + k + '"]');
      if ($el.length) $el.val(rec[k] === null ? '' : rec[k]);
    });
    $m.find('input:radio[name="status"][value="' + (rec.status || 'Active') + '"]').prop('checked', true);
  });
});
</script>
