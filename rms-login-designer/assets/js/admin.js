jQuery(function ($) {
  function pickImage(targetKey) {
    const frame = wp.media({
      title: 'Select image',
      button: { text: 'Use this image' },
      multiple: false
    });

    frame.on('select', function () {
      const a = frame.state().get('selection').first().toJSON();
      const $btn = $('.rms-pick[data-target="' + targetKey + '"]');
      $btn.closest('div').find('input.rms-media-url').val(a.url);
    });

    frame.open();
  }

  $(document).on('click', '.rms-pick', function (e) {
    e.preventDefault();
    pickImage($(this).data('target'));
  });

  $(document).on('click', '.rms-clear', function (e) {
    e.preventDefault();
    const key = $(this).data('target');
    const $btn = $('.rms-pick[data-target="' + key + '"]');
    $btn.closest('div').find('input.rms-media-url').val('');
  });
});