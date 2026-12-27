<script>
jQuery(function($) {
  $('.edit_record').on('click', function() {
    var rec = $(this).data('record') || {};
    var $m = $('#edit_modal');
    $m.find('#edit_breakdown_type_id').val(rec.breakdown_type_id || '');
    $m.find('[name="department"]').val(rec.department || '');
    $m.find('[name="breakdown_type_name"]').val(rec.breakdown_type_name || '');
    $m.find('[name="breakdown_code"]').val(rec.breakdown_code || '');
    $m.find('[name="description"]').val(rec.description || '');
    $m.find('input:radio[name="status"][value="' + (rec.status || 'Active') + '"]').prop('checked', true);
  });
});
</script>
