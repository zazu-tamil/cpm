<script>
jQuery(function($) {
  $('.edit_record').on('click', function() {
    var rec = $(this).data('record') || {};
    var $m = $('#edit_modal');
    $m.find('#edit_company_id').val(rec.company_id || '');
    Object.keys(rec).forEach(function(k) {
      if (k === 'status' || k === 'is_default') return;
      var $el = $m.find('[name="' + k + '"]');
      if ($el.length) $el.val(rec[k] === null ? '' : rec[k]);
    });
    $m.find('input[name="is_default"]').prop('checked', parseInt(rec.is_default || 0, 10) === 1);
    $m.find('input:radio[name="status"][value="' + (rec.status || 'Active') + '"]').prop('checked', true);
  });
});
</script>
