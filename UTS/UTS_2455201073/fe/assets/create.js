$(function () {
  var form = $('#bibitForm');
  var button = $('#submitButton');

  form.on('submit', function (event) {
    event.preventDefault();
    clearFieldErrors(form);
    hideMessage('#pageMessage');

    var formData = new FormData(form[0]);
    button.prop('disabled', true).text('Menyimpan...');

    $.ajax({
      url: apiUrl('create.php'),
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      dataType: 'json'
    }).done(function (response) {
      if (response.status === 'success') {
        window.location.href = 'select.html?created=1';
      } else {
        showMessage('#pageMessage', response.msg || 'Data tidak dapat disimpan.', 'danger');
      }
    }).fail(function (xhr) {
      var response = xhr.responseJSON || {};
      if (xhr.status === 400 && response.errors) {
        showFieldErrors(form, response.errors);
        showMessage('#pageMessage', response.msg || 'Periksa kembali isian yang ditandai.', 'danger');
      } else {
        showMessage('#pageMessage', response.msg || 'Terjadi gangguan saat menyimpan data.', 'danger');
      }
    }).always(function () {
      button.prop('disabled', false).text('Simpan data');
    });
  });
});
