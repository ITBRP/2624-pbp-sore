$(function () {
  var list = $('#bibitList');

  function renderCard(item) {
    var photo = item.serah_url
      ? '<img class="bibit-photo" src="' + escapeHtml(item.serah_url) + '" alt="Foto serah terima bibit">'
      : '<div class="photo-placeholder" aria-label="Tidak ada gambar">🌱</div>';
    return '<div class="col-md-6 col-xl-4">' +
      '<article class="card bibit-card shadow-sm">' + photo +
      '<div class="card-body">' +
      '<div class="d-flex justify-content-between align-items-start gap-2 mb-3"><h2 class="h5 fw-bold mb-0">' + escapeHtml(item.tanaman) + '</h2><span class="badge bg-success text-white">' + escapeHtml(item.wilayah) + '</span></div>' +
      '<div class="mb-2"><div class="card-data-label">Kelompok penerima</div><div class="card-data-value">' + escapeHtml(item.penerima) + '</div></div>' +
      '<div class="row g-2 mb-3"><div class="col-6"><div class="card-data-label">Jumlah bibit</div><div class="card-data-value">' + escapeHtml(item.jumlah) + ' bibit</div></div><div class="col-6"><div class="card-data-label">Media tanam</div><div class="card-data-value">' + escapeHtml(item.media) + '</div></div></div>' +
      '<div class="d-flex flex-wrap gap-2"><button class="btn btn-outline-primary btn-sm flex-grow-1 detail-button" data-id="' + encodeURIComponent(item.id) + '">Detail</button><a class="btn btn-outline-success btn-sm flex-grow-1" href="edit.html?id=' + encodeURIComponent(item.id) + '">Ubah</a><button class="btn btn-outline-danger btn-sm flex-grow-1 delete-button" data-id="' + encodeURIComponent(item.id) + '">Hapus</button></div>' +
      '</div></article></div>';
  }

  function loadData() {
    $('#loadingMessage').removeClass('d-none');
    $('#emptyMessage').addClass('d-none');
    list.empty();
    $.ajax({ url: apiUrl('select.php'), type: 'GET', dataType: 'json' })
      .done(function (response) {
        if (response.status !== 'success' || !Array.isArray(response.data)) {
          showMessage('#pageMessage', response.msg || 'Respons daftar tidak sesuai.', 'danger');
          return;
        }
        if (response.data.length === 0) {
          $('#emptyMessage').removeClass('d-none');
          return;
        }
        response.data.forEach(function (item) { list.append(renderCard(item)); });
      })
      .fail(function (xhr) {
        var response = xhr.responseJSON || {};
        showMessage('#pageMessage', response.msg || 'Tidak dapat memuat daftar data.', 'danger');
      })
      .always(function () { $('#loadingMessage').addClass('d-none'); });
  }

  list.on('click', '.detail-button', function () {
    var id = $(this).data('id');
    $('#detailModalBody').html('<div class="text-center text-secondary">Memuat detail...</div>');
    var modal = new bootstrap.Modal(document.getElementById('detailModal'));
    modal.show();
    $.ajax({ url: apiUrl('select_by_id.php') + '?id=' + encodeURIComponent(id), type: 'GET', dataType: 'json' })
      .done(function (response) {
        var item = response.data;
        var image = item.serah_url
          ? '<img class="img-fluid rounded mb-3" style="max-height:220px;object-fit:cover" src="' + escapeHtml(item.serah_url) + '" alt="Foto serah terima">'
          : '<div class="text-secondary mb-3">Tidak ada foto serah terima.</div>';
        $('#detailModalBody').html(image +
          '<dl class="row mb-0">' +
          '<dt class="col-5">ID</dt><dd class="col-7">' + escapeHtml(item.id) + '</dd>' +
          '<dt class="col-5">Kelompok penerima</dt><dd class="col-7">' + escapeHtml(item.penerima) + '</dd>' +
          '<dt class="col-5">Nama tanaman</dt><dd class="col-7">' + escapeHtml(item.tanaman) + '</dd>' +
          '<dt class="col-5">Kode wilayah</dt><dd class="col-7">' + escapeHtml(item.wilayah) + '</dd>' +
          '<dt class="col-5">Jumlah bibit</dt><dd class="col-7">' + escapeHtml(item.jumlah) + '</dd>' +
          '<dt class="col-5">Media tanam</dt><dd class="col-7">' + escapeHtml(item.media) + '</dd>' +
          '</dl>');
      })
      .fail(function (xhr) {
        var response = xhr.responseJSON || {};
        $('#detailModalBody').html('<div class="alert alert-danger mb-0">' + escapeHtml(response.msg || 'Detail gagal dimuat.') + '</div>');
      });
  });

  list.on('click', '.delete-button', function () {
    var id = $(this).data('id');
    if (!window.confirm('Apakah kamu yakin ingin menghapus data distribusi bibit ini?')) return;
    $.ajax({ url: apiUrl('delete.php') + '?id=' + encodeURIComponent(id), type: 'DELETE', dataType: 'json' })
      .done(function (response) {
        showMessage('#pageMessage', response.msg || 'Data berhasil dihapus.', 'success');
        loadData();
      })
      .fail(function (xhr) {
        var response = xhr.responseJSON || {};
        showMessage('#pageMessage', response.msg || 'Data gagal dihapus.', 'danger');
      });
  });

  var params = new URLSearchParams(window.location.search);
  if (params.get('created') === '1') showMessage('#pageMessage', 'Data distribusi bibit berhasil ditambahkan.', 'success');
  if (params.get('updated') === '1') showMessage('#pageMessage', 'Data distribusi bibit berhasil diperbarui.', 'success');
  loadData();
});
