// Pemeriksaan ini hanya mengirim GET ke API baca. Tidak ada data yang disimpan atau dihapus.
$('#cek-m1').on('click', function () {
    let tombol = $(this);
    tombol.prop('disabled', true).text('Memeriksa…');
    $('#hasil-m1').prop('hidden', false);
    $('#baris-m1').empty();
    let selesai = 0;
    let sesuai = 0;
    let kosong = 0;
    let belum = 0;
    let periksa = 0;

    function tampilkanRingkasan() {
        $('#jumlah-m1').text(selesai + ' dari ' + daftarModul.length + ' API diperiksa');
        $('#sesuai-m1').text(sesuai);
        $('#kosong-m1').text(kosong);
        $('#belum-m1').text(belum);
        $('#periksa-m1').text(periksa);
    }

    // Jalankan satu per satu sesuai urutan fitur supaya mudah dilacak di Network.
    function lanjut() {
        tampilkanRingkasan();
        if (selesai === daftarModul.length) {
            tombol.prop('disabled', false).text('Periksa ulang');
            return;
        }
        let item = daftarModul[selesai];
        let url = base_url + item.path + '/baca.php' + item.parameter;
        let baris = $('<tr>').appendTo('#baris-m1');
        let tujuan = $('<a>').attr({href:url, target:'_blank', rel:'noopener'}).text(item.kode[0]);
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
                if (xhr.status === 501) {
                    hasil.text('501 · Belum dikerjakan').addClass('text-secondary');
                    belum++;
                } else {
                    hasil.text(xhr.status ? 'Periksa HTTP ' + xhr.status + ' dan JSON.' : 'Periksa koneksi.');
                    periksa++;
                }
            },
            complete: function () {
                selesai++;
                lanjut();
            }
        });
    }
    lanjut();
});
