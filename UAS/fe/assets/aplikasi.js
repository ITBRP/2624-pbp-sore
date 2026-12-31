// Versi lama env.js mungkin masih memakai alamat dari komputer lain.
// Login dan API memakai protokol, host, port dan folder aplikasi yang sama.
var alamatAPI = new URL('be/', window.location.href).href;
if (typeof base_url === 'undefined' || base_url !== alamatAPI) {
    window.base_url = alamatAPI;
}
var aktif;
var halamanFitur = {baca: [], aksi: []};

// Jika sesi habis saat memakai API, kembali ke formulir masuk.
$(document).ajaxError(function (event, xhr) {
    if (xhr.status === 401 && !$('#aplikasi').prop('hidden')) {
        window.location.reload();
    }
});

$.getJSON(base_url+'auth/status.php', function (hasil) {
    if (!hasil.masuk) return;
    $('#gerbang').prop('hidden', true);
    $('#aplikasi, #keluar').prop('hidden', false);
    $('#nama').text(hasil.username);
    $.getJSON(base_url+'auth/menu.php', function (res) {
        halamanFitur.baca = res.data;
        halamanFitur.aksi = res.aksi;
        buatMenu(res.data);
        bukaHalaman();
    }).fail(function () { $('#kabar').prop('hidden',false).text('Periksa API menu.'); });
}).fail(function (xhr) {
    $('#pesan').text(xhr.responseJSON?.msg || 'API tidak merespons. Buka aplikasi melalui server PHP dan periksa '+base_url+'auth/status.php');
});

$('#akun').on('submit', function (e) {
    e.preventDefault();
    let isi = new FormData(this);
    $('#masuk').prop('disabled',true);
    $('#pesan').text('');
    $.ajax({
        url: base_url+'auth/login.php',
        type: 'POST', data: isi, contentType: false, processData: false, dataType: 'json',
        success: function () { window.location.reload(); },
        error: function (xhr) {
            $('#pesan').text(xhr.responseJSON?.msg || 'Login gagal. Periksa server PHP dan alamat '+base_url+'auth/login.php');
            $('#masuk').prop('disabled',false);
        }
    });
});
$('#keluar').on('click', function () {
    $.post(base_url+'auth/logout.php').always(function () { window.location.replace('index.html'); });
});

// Judul dan rute berasal dari daftar modul yang sudah disiapkan untuk kelas ini.
function buatMenu(daftarAktif) {
    $('#menu').html('<a href="#beranda">Beranda</a>');
    let grup = '';
    let kotak;
    // Kode tugas tetap dapat dibuka langsung dari petunjuk sebelum masuk menu.
    let tersedia = daftarModul.filter(function (item) { return daftarAktif.includes(item.path); });
    $.each(menuTetap.concat(tersedia), function (i, item) {
        if (grup !== item.grup) {
            grup = item.grup;
            $('#menu').append($('<strong>').text(grup));
            $('#fitur').append($('<h3 class="mt-4">').text(grup));
            kotak = $('<div class="row g-2">').appendTo('#fitur');
        }
        let kata = (item.nama+' '+item.kode.join(' ')+' '+grup).toLowerCase();
        let link = $('<a>').attr('href','#'+item.kode[0]).attr('data-cari',kata);
        $('#menu').append(link.clone().text(item.nama));
        link.addClass('tile').append($('<small>').text(item.kode[0]),$('<b>').text(item.nama),$('<span>').text(item.baca+' · '+item.aksi));
        kotak.append($('<div class="col-lg-6">').append(link));
    });
}
$('#cari').on('input', function () {
    let kata = $(this).val().trim().toLowerCase();
    $('#menu [data-cari]').each(function () { $(this).toggle($(this).attr('data-cari').includes(kata)); });
    $('#menu strong').each(function () { $(this).toggle($(this).nextUntil('strong').filter(':visible').length>0); });
});

// Gunakan kode di URL hanya untuk mencari rute yang terdaftar.
function bukaHalaman() {
    if ($('#aplikasi').prop('hidden')) return;
    let kode = location.hash.slice(1).toUpperCase();
    aktif = menuTetap.concat(daftarModul).find(function (item) { return item.kode.includes(kode); });
    $('#beranda').prop('hidden',!!aktif);
    $('#modul').prop('hidden',!aktif);
    $('#menu a').removeClass('active');
    $('#menu a[href="#'+(aktif ? aktif.kode[0] : 'beranda')+'"]').addClass('active');
    $('#baca,#aksi').empty();
    if (!aktif) {
        $.getJSON(base_url+'ringkasan.php',function (res) {
            $('#koneksi').text('MySQL terhubung');
            $('#angka').empty();
            $.each(res.data,function (i,row) {
                $('#angka').append($('<div class="col-6 col-md-4">').text(row.nama).append($('<span class="angka">').text(row.jumlah)));
            });
        }).fail(function () { $('#koneksi').text('Gagal memuat data'); });
        return;
    }
    $('#judul').text(aktif.nama);
    $('#urutan').text('Minggu 1–4 · '+aktif.kode.join(' → '));
    $('#judul-baca').text(aktif.baca);
    $('#judul-aksi').text(aktif.aksi);
    if (menuTetap.includes(aktif)) {
        $('#urutan').text('Kelola kategori barang dan cetak daftar kategori barang untuk Inventaris dan Penjualan.');
        $('#acuan').prop('hidden',true);
    } else {
        $('#acuan').prop('hidden',false);
        $('#contoh').attr('src','acuan/'+aktif.kode[0]+'.png');
    }
    muatBagian('baca');
    muatBagian('aksi');
}
function muatBagian(bagian) {
    let item = aktif;
    let path = 'fe/'+item.path+'/'+bagian+'.html';
    // Fitur mahasiswa dibuat bertahap. Contoh kelas selalu tersedia.
    if (!menuTetap.includes(item) && !halamanFitur[bagian].includes(item.path)) {
        let minggu = bagian === 'baca' ? 2 : 4;
        $('#' + bagian).text('Minggu ' + minggu + ' · ' + item.kode[minggu-1] +
            ' · Buat UAS/' + path + ' lalu muat ulang halaman.');
        return;
    }
    $.get(path, function (html) {
        // Abaikan respons lama jika petugas sudah pindah halaman.
        if (item===aktif) $('#'+bagian).html(html);
    },'html').fail(function () {
        if (item===aktif) $('#'+bagian).text('Periksa file '+path);
    });
}
$(window).on('hashchange',bukaHalaman);
$(window).on('pageshow',function(e){if(e.originalEvent.persisted)window.location.reload();});

// Pakai fungsi ini pada M4. Hanya salinan area laporan yang dibawa ke dialog cetak.
function cetakPDF(selector) {
    let laporan = $(selector).first().clone();
    if (!laporan.length) return;
    laporan.find('button,form,.tanpa-cetak,script').remove();
    $('#lembar-cetak').empty().append(laporan);
    $('body').addClass('mencetak');
    window.print();
}
$(window).on('afterprint', function () {
    $('body').removeClass('mencetak');
    $('#lembar-cetak').empty();
});
