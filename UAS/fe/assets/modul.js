// Rute bersama. Setiap empat kode membuka satu fitur.
var daftarModul = [
    {
        "nama": "Profil petugas",
        "kode": [
            "SR-001",
            "SR-024",
            "SR-047",
            "SR-070"
        ],
        "path": "akun/profil",
        "grup": "Akun",
        "baca": "Profil saya",
        "aksi": "Perbarui profil"
    },
    {
        "nama": "Aktivitas masuk",
        "kode": [
            "SR-002",
            "SR-025",
            "SR-048",
            "SR-071"
        ],
        "path": "akun/aktivitas",
        "grup": "Akun",
        "baca": "Riwayat login",
        "aksi": "Ganti password"
    },
    {
        "nama": "Katalog barang",
        "kode": [
            "SR-003",
            "SR-026",
            "SR-049",
            "SR-072"
        ],
        "path": "barang/daftar",
        "grup": "Barang",
        "baca": "Daftar barang",
        "aksi": "Tambah barang"
    },
    {
        "nama": "Harga jual",
        "kode": [
            "SR-004",
            "SR-027",
            "SR-050",
            "SR-073"
        ],
        "path": "barang/detail",
        "grup": "Barang",
        "baca": "Detail barang",
        "aksi": "Edit barang"
    },
    {
        "nama": "Foto produk",
        "kode": [
            "SR-005",
            "SR-028",
            "SR-051",
            "SR-074"
        ],
        "path": "barang/foto",
        "grup": "Barang",
        "baca": "Barang tanpa foto",
        "aksi": "Unggah foto"
    },
    {
        "nama": "Administrasi barang",
        "kode": [
            "SR-006",
            "SR-029",
            "SR-052",
            "SR-075"
        ],
        "path": "barang/hapus",
        "grup": "Barang",
        "baca": "Barang tanpa riwayat",
        "aksi": "Hapus barang"
    },
    {
        "nama": "Data pemasok",
        "kode": [
            "SR-007",
            "SR-030",
            "SR-053",
            "SR-076"
        ],
        "path": "pemasok/daftar",
        "grup": "Pemasok",
        "baca": "Daftar pemasok",
        "aksi": "Tambah pemasok"
    },
    {
        "nama": "Kontak pemasok",
        "kode": [
            "SR-008",
            "SR-031",
            "SR-054",
            "SR-077"
        ],
        "path": "pemasok/kontak",
        "grup": "Pemasok",
        "baca": "Detail pemasok",
        "aksi": "Edit kontak"
    },
    {
        "nama": "Administrasi pemasok",
        "kode": [
            "SR-009",
            "SR-032",
            "SR-055",
            "SR-078"
        ],
        "path": "pemasok/hapus",
        "grup": "Pemasok",
        "baca": "Pemasok tanpa transaksi",
        "aksi": "Hapus pemasok"
    },
    {
        "nama": "Penerimaan stok",
        "kode": [
            "SR-010",
            "SR-033",
            "SR-056",
            "SR-079"
        ],
        "path": "masuk/baru",
        "grup": "Penerimaan",
        "baca": "Riwayat penerimaan",
        "aksi": "Catat penerimaan"
    },
    {
        "nama": "Bukti penerimaan",
        "kode": [
            "SR-011",
            "SR-034",
            "SR-057",
            "SR-080"
        ],
        "path": "masuk/bukti",
        "grup": "Penerimaan",
        "baca": "Rincian penerimaan",
        "aksi": "Cetak bukti penerimaan"
    },
    {
        "nama": "Penjualan tunai",
        "kode": [
            "SR-012",
            "SR-035",
            "SR-058",
            "SR-081"
        ],
        "path": "jual/transaksi",
        "grup": "Penjualan",
        "baca": "Katalog kasir",
        "aksi": "Catat penjualan"
    },
    {
        "nama": "Struk belanja",
        "kode": [
            "SR-013",
            "SR-036",
            "SR-059",
            "SR-082"
        ],
        "path": "jual/struk",
        "grup": "Penjualan",
        "baca": "Riwayat penjualan",
        "aksi": "Cetak struk"
    },
    {
        "nama": "Stok opname",
        "kode": [
            "SR-014",
            "SR-037",
            "SR-060",
            "SR-083"
        ],
        "path": "stok/opname",
        "grup": "Stok",
        "baca": "Stok sistem",
        "aksi": "Catat hasil hitung"
    },
    {
        "nama": "Selisih stok",
        "kode": [
            "SR-015",
            "SR-038",
            "SR-061",
            "SR-084"
        ],
        "path": "stok/selisih",
        "grup": "Stok",
        "baca": "Riwayat opname",
        "aksi": "Cetak selisih periode"
    },
    {
        "nama": "Batas persediaan",
        "kode": [
            "SR-016",
            "SR-039",
            "SR-062",
            "SR-085"
        ],
        "path": "stok/minimum",
        "grup": "Stok",
        "baca": "Stok prioritas",
        "aksi": "Ubah batas minimum"
    },
    {
        "nama": "Kontribusi pemasok",
        "kode": [
            "SR-017",
            "SR-040",
            "SR-063",
            "SR-086"
        ],
        "path": "laporan/pemasok",
        "grup": "Laporan",
        "baca": "Rekap per pemasok",
        "aksi": "Cetak pasokan periode"
    },
    {
        "nama": "Barang terlaris",
        "kode": [
            "SR-018",
            "SR-041",
            "SR-064",
            "SR-087"
        ],
        "path": "laporan/populer",
        "grup": "Laporan",
        "baca": "Peringkat barang",
        "aksi": "Cetak peringkat periode"
    },
    {
        "nama": "Mutasi barang",
        "kode": [
            "SR-019",
            "SR-042",
            "SR-065",
            "SR-088"
        ],
        "path": "laporan/mutasi",
        "grup": "Laporan",
        "baca": "Stok per barang",
        "aksi": "Cetak kartu mutasi"
    },
    {
        "nama": "Nilai persediaan",
        "kode": [
            "SR-020",
            "SR-043",
            "SR-066",
            "SR-089"
        ],
        "path": "laporan/nilai",
        "grup": "Laporan",
        "baca": "Nilai stok saat ini",
        "aksi": "Cetak nilai persediaan"
    },
    {
        "nama": "Omzet penjualan",
        "kode": [
            "SR-021",
            "SR-044",
            "SR-067",
            "SR-090"
        ],
        "path": "laporan/omzet",
        "grup": "Laporan",
        "baca": "Omzet harian",
        "aksi": "Cetak rincian omzet"
    },
    {
        "nama": "Rekonsiliasi kas",
        "kode": [
            "SR-022",
            "SR-045",
            "SR-068",
            "SR-091"
        ],
        "path": "laporan/kas",
        "grup": "Laporan",
        "baca": "Kas harian",
        "aksi": "Cetak kontrol kas"
    },
    {
        "nama": "Ringkasan toko",
        "kode": [
            "SR-023",
            "SR-046",
            "SR-069",
            "SR-092"
        ],
        "path": "laporan/dashboard",
        "grup": "Laporan",
        "baca": "Indikator hari ini",
        "aksi": "Cetak ringkasan toko"
    }
];
