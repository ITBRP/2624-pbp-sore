function tampilkanJSON(data) {
    $('#isi-json').text(JSON.stringify(data, null, 2));
    document.getElementById('detail-json').showModal();
}
// Pemeriksaan ini hanya mengirim GET ke API baca. Tidak ada data yang disimpan atau dihapus.
$('#cek-baca').on('click', function () {
    let tombol = $(this);
    tombol.prop('disabled', true).text('Memeriksa…');
    $('#hasil-baca').prop('hidden', false);
    $('#baris-baca').empty();
    let tersedia = [];
    let selesai = 0;
    let sesuai = 0;
    let kosong = 0;
    let belum = 0;
    let periksa = 0;

    function tampilkanRingkasan() {
        $('#jumlah-baca').text(selesai + ' dari ' + daftarModul.length + ' API diperiksa');
        $('#sesuai-baca').text(sesuai);
        $('#kosong-baca').text(kosong);
        $('#belum-baca').text(belum);
        $('#periksa-baca').text(periksa);
    }

    // Jalankan satu per satu sesuai urutan fitur supaya mudah dilacak di Network.
    function lanjut() {
        tampilkanRingkasan();
        if (selesai === daftarModul.length) {
            tombol.prop('disabled', false).text('Periksa ulang');
            return;
        }
        let item = daftarModul[selesai];
        if (!tersedia.includes(item.path)) {
            let baris = $('<tr>').appendTo('#baris-baca');
            $('<td>').text(item.kode[0]).appendTo(baris);
            $('<td>').text(item.baca).appendTo(baris);
            $('<td>').text('Belum dikerjakan · Buat UAS/be/' + item.path + '/baca.php').appendTo(baris);
            belum++;
            selesai++;
            lanjut();
            return;
        }
        let url = base_url + item.path + '/baca.php' + item.parameter;
        let baris = $('<tr>').appendTo('#baris-baca');
        let tujuan = $('<button type="button" class="btn btn-link p-0">').text(item.kode[0]);
        tujuan.on('click', function () {
            $.getJSON(url).done(tampilkanJSON).fail(function (xhr) {
                tampilkanJSON(xhr.responseJSON || {msg:'Periksa API.'});
            });
        });
        $('<td>').append(tujuan).appendTo(baris);
        $('<td>').text(item.baca).appendTo(baris);
        let hasil = $('<td>').text('Menunggu…').appendTo(baris);
        $.ajax({
            url: url, type: 'GET', dataType: 'json', timeout: 6000,
            success: function (res, teks, xhr) {
                // Periksa bentuk respons tanpa menampilkan isi data akun.
                if (xhr.status !== 200 || !res || res.status !== 'success' || typeof res.msg !== 'string' || !Array.isArray(res.data)) {
                    hasil.text('Periksa status, msg dan array data.');
                    periksa++;
                    return;
                }
                if (!res.data.length) {
                    hasil.text('200 · Kosong. Uji lagi dengan data yang cocok.');
                    kosong++;
                    return;
                }
                let salah = res.data.some(function (row) {
                    return !row || item.kolom.some(function (nama) {
                        return !Object.prototype.hasOwnProperty.call(row, nama);
                    });
                });
                if (salah) {
                    hasil.text('Periksa kolom ' + item.kolom.join(', '));
                    periksa++;
                } else {
                    hasil.text('200 · ' + res.data.length + ' baris sesuai format').addClass('text-success');
                    sesuai++;
                }
            },
            error: function (xhr) {
                hasil.text(xhr.status ? 'Periksa HTTP ' + xhr.status + ' dan JSON.' : 'Periksa koneksi.');
                periksa++;
            },
            complete: function () {
                selesai++;
                lanjut();
            }
        });
    }
    // Baca ulang agar file baru terdeteksi tanpa login ulang.
    $.getJSON(base_url + 'auth/menu.php', function (res) {
        tersedia = res.api;
        lanjut();
    }).fail(function () {
        $('#jumlah-baca').text('Daftar API gagal dimuat. Coba lagi.');
        tombol.prop('disabled', false).text('Periksa ulang');
    });
});
