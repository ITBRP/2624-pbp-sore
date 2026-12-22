$(function () {
  var form = $('#bibitForm');
  var button = $('#submitButton');
  var params = new URLSearchParams(window.location.search);
  var id = params.get('id');

  if (!id) {
    $('#loadingMessage').addClass('d-none');
    showMessage('#pageMessage', 'ID data tidak ditemukan pada URL.', 'danger');
    return;
  }

  $.ajax({ url: apiUrl('select_by_id.php') + '?id=' + encodeURIComponent(id), type: 'GET', dataType: 'json' })
    .done(function (response) {
      var data = response.data;
      $('#bibit_penerima').val(data.penerima);
      $('#bibit_tanaman').val(data.tanaman);
      $('#bibit_wilayah').val(data.wilayah);
      $('#bibit_jumlah').val(data.jumlah);
      $('#bibit_media').val(data.media);
      if (data.serah_url) {
        $('#currentImageWrap').html('<img src="' + escapeHtml(data.serah_url) + '" alt="Foto serah terima saat ini">');
      }
      $('#loadingMessage').addClass('d-none');
      form.removeClass('d-none');
    })
    .fail(function (xhr) {
      $('#loadingMessage').addClass('d-none');
      var response = xhr.responseJSON || {};
      showMessage('#pageMessage', response.msg || 'Detail data tidak dapat dimuat.', 'danger');
    });

  form.on('submit', function (event) {
    event.preventDefault();
    clearFieldErrors(form);
    hideMessage('#pageMessage');
    var formData = new FormData(form[0]);
    button.prop('disabled', true).text('Menyimpan...');

    $.ajax({
      url: apiUrl('update.php') + '?id=' + encodeURIComponent(id),
      type: 'POST', data: formData, processData: false, contentType: false, dataType: 'json'
    }).done(function (response) {
      showMessage('#pageMessage', response.msg || 'Perubahan berhasil disimpan.', 'success');
      $('#pageMessage').append(' <a class="alert-link ms-1" href="select.html?updated=1">Lihat daftar terbaru</a>');
      if (response.data && response.data.serah_url) {
        $('#currentImageWrap').html('<img src="' + escapeHtml(response.data.serah_url) + '" alt="Foto serah terima terbaru">');
      } else {
        $('#currentImageWrap').html('<span class="text-secondary">Tidak ada gambar tersimpan.</span>');
      }
      $('#bibit_serah').val('');
    }).fail(function (xhr) {
      var response = xhr.responseJSON || {};
      if (xhr.status === 400 && response.errors) {
        showFieldErrors(form, response.errors);
        showMessage('#pageMessage', response.msg || 'Periksa kembali isian yang ditandai.', 'danger');
      } else {
        showMessage('#pageMessage', response.msg || 'Perubahan gagal disimpan.', 'danger');
      }
    }).always(function () {
      button.prop('disabled', false).text('Simpan perubahan');
    });
  });
});
