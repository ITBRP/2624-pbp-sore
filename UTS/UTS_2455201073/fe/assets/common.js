(function (window, $) {
  'use strict';

  window.apiUrl = function (endpoint) {
    var base = window.API_BASE_URL || '../be/';
    return base.replace(/\/$/, '') + '/' + endpoint;
  };

  window.escapeHtml = function (value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char];
    });
  };

  window.clearFieldErrors = function (form) {
    $(form).find('.is-invalid').removeClass('is-invalid');
    $(form).find('.invalid-feedback').text('');
  };

  window.showFieldErrors = function (form, errors) {
    var inputNames = {
      penerima: 'bibit_penerima',
      tanaman: 'bibit_tanaman',
      wilayah: 'bibit_wilayah',
      jumlah: 'bibit_jumlah',
      media: 'bibit_media',
      serah: 'bibit_serah'
    };
    Object.keys(errors || {}).forEach(function (key) {
      var inputName = inputNames[key];
      if (!inputName) return;
      var input = $(form).find('[name="' + inputName + '"]');
      input.addClass('is-invalid');
      input.next('.invalid-feedback').text(errors[key]);
    });
  };

  window.showMessage = function (target, message, type) {
    $(target).removeClass('d-none alert-success alert-danger alert-warning alert-info')
      .addClass('alert-' + (type || 'info')).text(message);
  };

  window.hideMessage = function (target) {
    $(target).addClass('d-none').text('');
  };
})(window, jQuery);
