// Semua alamat dihitung dari index.html di folder UAS.
var base_url = 'be/';
var instalasi = false;
var tokenSetup = '';
var aktif;

// Jika sesi habis saat memakai API, kembali ke formulir masuk.
$(document).ajaxError(function (event, xhr) {
    if (xhr.status === 401 && !$('#aplikasi').prop('hidden')) {
        window.location.reload();
    }
});

$.getJSON(base_url+'auth/status.php', function (hasil) {
    if (hasil.masuk) {
        $('#aplikasi, #keluar').prop('hidden', false);
        $('#nama').text(hasil.username);
        buatMenu();
        bukaHalaman();
        return;
    }
    instalasi = !hasil.siap;
    tokenSetup = hasil.setup;
    $('#gerbang').prop('hidden', false);
    $('#keterangan').text('Gunakan akun petugas yang dibuat di komputer ini.');
    if (instalasi) {
        $('#judul-login').text('Siapkan aplikasi');
        $('#keterangan').text('Buat akun petugas lokal. Database dan data contoh akan disiapkan otomatis. Gunakan password latihan minimal 8 karakter.');
        $('#password').attr('autocomplete','new-password');
        $('#masuk').text('Buat database dan akun').prop('disabled', !hasil.lokal);
        if (!hasil.lokal) $('#pesan').text('Buka dari localhost untuk instalasi pertama.');
    }
}).fail(function (xhr) {
    $('#kabar').prop('hidden',false).addClass('alert alert-danger').text(xhr.responseJSON?.msg || 'Gunakan URL localhost melalui XAMPP. Baca baca-petunjuk.html.');
});

$('#akun').on('submit', function (e) {
    e.preventDefault();
    let isi = new FormData(this);
    isi.append('setup',tokenSetup);
    $('#masuk').prop('disabled',true);
    $('#pesan').text('');
    $.ajax({
        url: base_url+'auth/'+(instalasi ? 'instal.php' : 'login.php'),
        type: 'POST', data: isi, contentType: false, processData: false, dataType: 'json',
        success: function () { window.location.reload(); },
        error: function (xhr) {
            $('#pesan').text(xhr.responseJSON?.msg || 'Periksa koneksi ke server.');
            $('#masuk').prop('disabled',false);
        }
    });
});
$('#keluar').on('click', function () {
    $.post(base_url+'auth/logout.php').always(function () { window.location.replace('index.html'); });
});

// Judul dan rute berasal dari daftar modul yang sudah disiapkan untuk kelas ini.
function buatMenu() {
    $('#menu').html('<a href="#beranda">Beranda</a>');
    let grup = '';
    let kotak;
    $.each(daftarModul, function (i, item) {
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
    aktif = daftarModul.find(function (item) { return item.kode.includes(kode); });
    $('#beranda').prop('hidden',!!aktif);
    $('#modul').prop('hidden',!aktif);
    $('#menu a').removeClass('active');
    $('#menu a[href="#'+(aktif ? aktif.kode[0] : 'beranda')+'"]').addClass('active');
    $('#baca,#aksi').empty();
    if (!aktif) {
        $.getJSON(base_url+'contoh/baca.php',function (res) {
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
    $('#contoh').attr('src','acuan/'+aktif.kode[0]+'.png');
    muatBagian('baca');
    muatBagian('aksi');
}
function muatBagian(bagian) {
    let item = aktif;
    let path = 'fe/'+item.path+'/'+bagian+'.html';
    $.get(path, function (html) {
        // Abaikan respons lama jika petugas sudah pindah halaman.
        if (item===aktif) $('#'+bagian).html(html);
    },'html').fail(function () {
        if (item===aktif) $('#'+bagian).text('Periksa file '+path);
    });
}
$(window).on('hashchange',bukaHalaman);
$(window).on('pageshow',function(e){if(e.originalEvent.persisted)window.location.reload();});
