(function ($) {
  function bindMediaButtons() {
    var frame;

    $(document).on('click', '.laville-media-button', function (e) {
      e.preventDefault();

      var fieldName = $(this).data('target-name');
      var $target = $('input[name="' + fieldName.replace(/([\[\]])/g, '\\$1') + '"]');

      if (!$target.length) {
        return;
      }

      frame = wp.media({
        title: 'Select image',
        button: { text: 'Use image' },
        multiple: false,
        library: { type: 'image' }
      });

      frame.on('select', function () {
        var attachment = frame.state().get('selection').first().toJSON();
        if (attachment && attachment.url) {
          $target.val(attachment.url).trigger('change');
        }
      });

      frame.open();
    });
  }

  $(bindMediaButtons);
})(jQuery);
