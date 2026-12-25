<script>
jQuery(function($) {
  $('.edit_record').on('click', function() {
    var $btn = $(this);
    $('#edit_grade_master_id').val($btn.val());
    $('#edit_grade_master_name').val($btn.data('name'));
    $('#edit_description').val($btn.data('desc'));
    var status = $btn.data('status') || 'Active';
    $('#edit_modal input:radio[name="status"][value="' + status + '"]').prop('checked', true);
  });
});
</script>
