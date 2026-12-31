// Setiap fitur menghubungkan empat tugas dan satu contoh uji GET.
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
        "aksi": "Perbarui profil",
        "parameter": "",
        "kolom": [
            "username",
            "nama",
            "telepon"
        ]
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
        "aksi": "Ganti password",
        "parameter": "",
        "kolom": [
            "id",
            "waktu_masuk"
        ]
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
        "aksi": "Tambah barang",
        "parameter": "?q=Buku",
        "kolom": [
            "id",
            "kode_barang",
            "nama_barang",
            "stok_tersedia"
        ]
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
        "aksi": "Edit barang",
        "parameter": "?id=1",
        "kolom": [
            "id",
            "nama_barang",
            "harga_jual"
        ]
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
        "aksi": "Unggah foto",
        "parameter": "?q=Buku",
        "kolom": [
            "id",
            "kode_barang",
            "nama_barang"
        ]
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
        "aksi": "Hapus barang",
        "parameter": "?q=Map",
        "kolom": [
            "id",
            "kode_barang",
            "nama_barang"
        ]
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
        "aksi": "Tambah pemasok",
        "parameter": "?q=Sinar",
        "kolom": [
            "id",
            "kode_pemasok",
            "nama_pemasok"
        ]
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
        "aksi": "Edit kontak",
        "parameter": "?id=1",
        "kolom": [
            "id",
            "nama_pemasok",
            "kota"
        ]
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
        "aksi": "Hapus pemasok",
        "parameter": "?q=Karya",
        "kolom": [
            "id",
            "kode_pemasok",
            "nama_pemasok"
        ]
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
        "aksi": "Catat penerimaan",
        "parameter": "?barang_id=2",
        "kolom": [
            "id",
            "pemasok_id",
            "barang_id",
            "jumlah_masuk"
        ]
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
        "aksi": "Cetak bukti penerimaan",
        "parameter": "?id=1",
        "kolom": [
            "id",
            "nama_pemasok",
            "nama_barang",
            "jumlah_masuk"
        ]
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
        "aksi": "Catat penjualan",
        "parameter": "?q=Buku",
        "kolom": [
            "id",
            "nama_barang",
            "harga_jual",
            "stok_tersedia"
        ]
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
        "aksi": "Cetak struk",
        "parameter": "?tanggal_jual=2026-12-11",
        "kolom": [
            "id",
            "nama_barang",
            "jumlah_jual",
            "total"
        ]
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
        "aksi": "Catat hasil hitung",
        "parameter": "?id=1",
        "kolom": [
            "id",
            "nama_barang",
            "stok_tersedia"
        ]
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
        "aksi": "Cetak selisih periode",
        "parameter": "",
        "kolom": [
            "id",
            "nama_barang",
            "stok_lama",
            "stok_fisik"
        ]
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
        "aksi": "Ubah batas minimum",
        "parameter": "",
        "kolom": [
            "id",
            "nama_barang",
            "stok_tersedia",
            "batas_minimum"
        ]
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
        "aksi": "Cetak pasokan periode",
        "parameter": "",
        "kolom": [
            "nama_pemasok",
            "transaksi",
            "unit"
        ]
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
        "aksi": "Cetak peringkat periode",
        "parameter": "",
        "kolom": [
            "nama_barang",
            "unit",
            "omzet"
        ]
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
        "aksi": "Cetak kartu mutasi",
        "parameter": "",
        "kolom": [
            "id",
            "nama_barang",
            "masuk",
            "terjual"
        ]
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
        "aksi": "Cetak nilai persediaan",
        "parameter": "",
        "kolom": [
            "nama_barang",
            "stok_tersedia",
            "harga_jual",
            "nilai"
        ]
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
        "aksi": "Cetak rincian omzet",
        "parameter": "",
        "kolom": [
            "tanggal_jual",
            "transaksi",
            "unit_terjual",
            "omzet"
        ]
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
        "aksi": "Cetak kontrol kas",
        "parameter": "",
        "kolom": [
            "tanggal_jual",
            "tunai",
            "kembalian",
            "bersih"
        ]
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
        "aksi": "Cetak ringkasan toko",
        "parameter": "",
        "kolom": [
            "jenis_barang",
            "stok_habis",
            "transaksi",
            "omzet"
        ]
    }
];
