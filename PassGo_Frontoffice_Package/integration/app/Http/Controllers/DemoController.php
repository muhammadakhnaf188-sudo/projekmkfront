<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class DemoController extends Controller
{
    private const DEMO_DATA_VERSION = 3;
    private const ORDER_PAYMENT_STATUSES = ['Dibayar', 'Lunas'];
    private const ORDER_SETTLED_STATUSES = [
        'Dibayar', 'Lunas', 'Diproses', 'Disiapkan UMKM', 'Siap Diambil', 'Selesai',
    ];

    private array $labels = [
        'wisata' => 'Destinasi Wisata',
        'paket-tiket' => 'Paket Tiket',
        'oleh-oleh' => 'Produk Oleh-Oleh',
        'mitra-umkm' => 'Mitra UMKM',
        'eco-wallet' => 'Eco-Wallet',
        'petugas-hub' => 'Petugas Hub',
        'galeri' => 'Galeri',
        'pesanan' => 'Pesanan & E-Tiket',
        'keranjang' => 'Keranjang',
        'pembayaran' => 'Pembayaran',
        'pickup-hub' => 'Pickup Hub',
        'pickup-locker' => 'Loker Pickup',
        'promo' => 'Promo UMKM',
        'ulasan' => 'Ulasan & Rating',
        'pengguna' => 'Pengguna',
        'group-trip' => 'Group Trip',
        'trip-anggota' => 'Anggota Trip',
        'kas-trip' => 'Kontribusi Kas Trip',
        'pengeluaran-trip' => 'Pengeluaran Trip',
        'smart-budget' => 'Smart Budget',
        'split-bill' => 'Split Bill',
        'tagihan-anggota' => 'Tagihan Anggota',
        'rencana-smart-budget' => 'Rencana Smart Budget',
        'riwayat-pengguna' => 'Riwayat Pengguna',
    ];

    private array $fields = [
        'wisata' => [
            'nama' => 'Nama destinasi',
            'lokasi' => 'Lokasi',
            'harga' => 'Harga tiket (Rp)',
            'rating' => 'Rating',
            'tag' => 'Label destinasi',
            'jam' => 'Jam buka',
            'jam_tutup' => 'Jam tutup',
            'deskripsi' => 'Deskripsi',
            'gambar' => 'Path foto',
            'status' => 'Status',
        ],
        'paket-tiket' => [
            'destinasi' => 'Destinasi',
            'nama' => 'Nama paket tiket',
            'deskripsi' => 'Deskripsi',
            'harga' => 'Harga (Rp)',
            'satuan' => 'Satuan tiket',
            'status' => 'Status',
        ],
        'oleh-oleh' => [
            'nama' => 'Nama produk',
            'mitra' => 'Mitra UMKM',
            'kategori' => 'Kategori',
            'varian' => 'Varian',
            'harga' => 'Harga (Rp)',
            'stok' => 'Stok',
            'label' => 'Label produk',
            'info' => 'Informasi produk',
            'best_seller' => 'Best seller',
            'gambar' => 'Path foto',
            'status' => 'Status',
        ],
        'mitra-umkm' => [
            'nama' => 'Nama usaha',
            'pemilik' => 'Nama pemilik',
            'email' => 'Email',
            'telepon' => 'No. telepon',
            'kategori' => 'Kategori usaha',
            'produk' => 'Jumlah produk',
            'status' => 'Status',
        ],
        'eco-wallet' => [
            'pengguna' => 'Nama pengguna',
            'jenis' => 'Jenis transaksi',
            'nominal' => 'Nominal (Rp)',
            'saldo' => 'Saldo setelah (Rp)',
            'eco_points' => 'Eco-Points',
            'referensi' => 'Referensi',
            'tanggal' => 'Tanggal',
            'status' => 'Status',
        ],
        'petugas-hub' => [
            'nama' => 'Nama petugas',
            'username' => 'Username',
            'email' => 'Email',
            'telepon' => 'No. telepon',
            'hub' => 'Pickup Hub',
            'aksi' => 'Aksi terakhir',
            'referensi' => 'Kode pass/pesanan',
            'tanggal' => 'Tanggal',
            'status' => 'Status',
        ],
        'galeri' => [
            'nama' => 'Judul aset',
            'jenis' => 'Jenis aset',
            'kategori' => 'Sumber katalog',
            'gambar' => 'Path foto',
            'keterangan' => 'Keterangan',
            'status' => 'Status',
        ],
        'pesanan' => [
            'kode' => 'Kode pesanan',
            'trx_code' => 'Kode transaksi',
            'jenis' => 'Jenis pesanan',
            'pelanggan' => 'Pelanggan',
            'telepon' => 'No. telepon',
            'email' => 'Email',
            'item' => 'Item dipesan',
            'pickup_hub' => 'Pickup Hub',
            'subtotal' => 'Subtotal (Rp)',
            'poin' => 'Poin dipakai',
            'diskon' => 'Diskon (Rp)',
            'tanggal' => 'Tanggal dibuat',
            'batas_pengambilan' => 'Batas ambil/berlaku',
            'total' => 'Total (Rp)',
            'status' => 'Status',
        ],
        'keranjang' => [
            'pengguna' => 'Pengguna',
            'produk' => 'Produk',
            'varian' => 'Varian',
            'harga' => 'Harga satuan (Rp)',
            'jumlah' => 'Jumlah',
            'subtotal' => 'Subtotal (Rp)',
            'ditambahkan' => 'Waktu ditambahkan',
            'status' => 'Status keranjang',
        ],
        'pembayaran' => [
            'kode' => 'Kode pembayaran',
            'pesanan' => 'Kode pesanan',
            'pelanggan' => 'Pelanggan',
            'metode' => 'Metode pembayaran',
            'jumlah' => 'Jumlah dibayar (Rp)',
            'referensi' => 'Referensi',
            'tanggal' => 'Tanggal pembayaran',
            'status' => 'Status',
        ],
        'pickup-hub' => [
            'nama' => 'Nama pickup hub',
            'lokasi' => 'Lokasi',
            'alamat' => 'Alamat lengkap',
            'deskripsi' => 'Deskripsi',
            'jam' => 'Jam operasional',
            'suhu_dingin' => 'Penyimpanan suhu dingin',
            'status' => 'Status',
        ],
        'pickup-locker' => [
            'hub' => 'Nama pickup hub',
            'kode' => 'Kode loker',
            'status' => 'Status loker',
        ],
        'promo' => [
            'nama' => 'Nama promo',
            'kode' => 'Kode promo',
            'diskon' => 'Diskon',
            'status' => 'Status',
        ],
        'ulasan' => [
            'item' => 'Destinasi',
            'rating' => 'Rating',
            'jumlah_ulasan' => 'Jumlah ulasan',
            'keterangan' => 'Badge destinasi',
            'status' => 'Status',
        ],
        'pengguna' => [
            'nama' => 'Nama pengguna',
            'email' => 'Email',
            'username' => 'Username',
            'telepon' => 'Nomor telepon',
            'kota' => 'Kota',
            'peran' => 'Peran pengguna',
            'saldo' => 'Saldo Eco-Wallet (Rp)',
            'eco_points' => 'Eco-Points',
            'alergen' => 'Alergi makanan',
            'pesanan' => 'Total pesanan',
            'status' => 'Status',
        ],
        'group-trip' => [
            'nama' => 'Nama trip',
            'tanggal' => 'Tanggal perjalanan',
            'ketua' => 'Ketua trip',
            'anggota' => 'Jumlah anggota',
            'anggaran' => 'Total anggaran (Rp)',
            'terpakai' => 'Anggaran terpakai (Rp)',
            'status' => 'Status trip',
        ],
        'trip-anggota' => [
            'trip' => 'Nama trip',
            'pengguna' => 'Nama pengguna',
            'peran' => 'Peran dalam trip',
            'tanggal_bergabung' => 'Tanggal bergabung',
            'status' => 'Status anggota',
        ],
        'kas-trip' => [
            'trip' => 'Nama trip',
            'pengguna' => 'Penyetor',
            'nominal' => 'Nominal kontribusi (Rp)',
            'tanggal' => 'Tanggal kontribusi',
            'referensi' => 'Referensi',
        ],
        'pengeluaran-trip' => [
            'trip' => 'Nama trip',
            'nama' => 'Nama pengeluaran',
            'kategori' => 'Kategori',
            'nominal' => 'Nominal (Rp)',
            'dibayar_oleh' => 'Dibayar oleh',
            'metode' => 'Metode pembayaran',
            'mode_bagi' => 'Mode pembagian',
            'catatan' => 'Catatan',
            'tanggal' => 'Tanggal',
        ],
        'smart-budget' => [
            'trip' => 'Nama trip',
            'kategori' => 'Kategori pengeluaran',
            'terpakai' => 'Pengeluaran (Rp)',
            'persentase' => 'Persentase pengeluaran',
            'anggaran' => 'Total anggaran trip (Rp)',
            'target_harian' => 'Target harian (Rp)',
            'durasi' => 'Durasi (hari)',
        ],
        'split-bill' => [
            'trip' => 'Nama trip',
            'pengeluaran' => 'Nama pengeluaran',
            'kategori' => 'Kategori',
            'dibayar_oleh' => 'Dibayar oleh',
            'total' => 'Total tagihan (Rp)',
            'jumlah_anggota' => 'Jumlah anggota',
            'per_orang' => 'Bagian per orang (Rp)',
            'tanggal' => 'Tanggal',
            'status' => 'Status pembagian',
        ],
        'tagihan-anggota' => [
            'trip' => 'Nama trip',
            'pengeluaran' => 'Nama pengeluaran',
            'dari' => 'Ditagihkan kepada',
            'kepada' => 'Dibayarkan kepada',
            'nominal' => 'Nominal (Rp)',
            'status' => 'Status pembayaran',
            'tanggal' => 'Terakhir diperbarui',
        ],
        'rencana-smart-budget' => [
            'pengguna' => 'Pengguna',
            'anggaran' => 'Anggaran awal (Rp)',
            'orang' => 'Jumlah orang',
            'durasi' => 'Durasi',
            'gaya' => 'Gaya perjalanan',
            'total' => 'Estimasi biaya (Rp)',
            'sisa' => 'Sisa anggaran (Rp)',
            'wisata' => 'Biaya wisata (Rp)',
            'kuliner' => 'Biaya kuliner (Rp)',
            'umkm' => 'Biaya UMKM (Rp)',
            'ringkasan' => 'Ringkasan rencana',
            'tanggal' => 'Tanggal dibuat',
        ],
        'riwayat-pengguna' => [
            'pelanggan' => 'Pengguna',
            'tanggal' => 'Tanggal',
            'aktivitas' => 'Aktivitas',
            'detail' => 'Detail / item',
            'kode' => 'ID pesanan',
            'total' => 'Total (Rp)',
            'status' => 'Status',
        ],
    ];

    private function seed(): array
    {
        return [
            'wisata' => [
                ['id' => 'hutan-pinus', 'nama' => 'Hutan Pinus Limpakuwus', 'lokasi' => 'Desa Limpakuwus, Sumbang, Banyumas', 'harga' => '15000', 'rating' => '4.8', 'tag' => 'Eco-Certified', 'jam' => '08:00 - 17:00', 'deskripsi' => 'Suasana kabut pinus dan wahana slide di lereng Gunung Slamet.', 'gambar' => 'assets/hutan-slide.jpg', 'status' => 'Aktif'],
                ['id' => 'telaga-sunyi', 'nama' => 'Telaga Sunyi', 'lokasi' => 'Baturraden, Banyumas', 'harga' => '15000', 'rating' => '4.9', 'tag' => 'Nature Reserve', 'jam' => '07:00 - 16:30', 'deskripsi' => 'Telaga jernih dengan suasana hutan yang tenang.', 'gambar' => 'assets/telaga-sunyi.jpg', 'status' => 'Aktif'],
                ['id' => 'lokawisata', 'nama' => 'Lokawisata Baturraden', 'lokasi' => 'Baturraden, Banyumas', 'harga' => '25000', 'rating' => '4.7', 'tag' => 'Wellness', 'jam' => '06:30 - 18:00', 'deskripsi' => 'Wisata keluarga dengan pemandangan pegunungan.', 'gambar' => 'assets/lokawisata.jpg', 'status' => 'Aktif'],
            ],
            'paket-tiket' => [
                ['id' => 'ticket-pinus-regular', 'destinasi' => 'Hutan Pinus Limpakuwus', 'nama' => 'Tiket Masuk Reguler', 'deskripsi' => 'Akses seluruh area, spot foto, dan asuransi.', 'harga' => '15000', 'satuan' => 'orang', 'status' => 'Aktif'],
                ['id' => 'ticket-pinus-slide', 'destinasi' => 'Hutan Pinus Limpakuwus', 'nama' => 'Mountain Slide', 'deskripsi' => 'Tiket wahana Mountain Slide.', 'harga' => '20000', 'satuan' => 'peluncuran', 'status' => 'Aktif'],
                ['id' => 'ticket-telaga', 'destinasi' => 'Telaga Sunyi', 'nama' => 'Tiket Masuk', 'deskripsi' => 'Tiket masuk kawasan Telaga Sunyi.', 'harga' => '15000', 'satuan' => 'orang', 'status' => 'Aktif'],
                ['id' => 'ticket-lokawisata', 'destinasi' => 'Lokawisata Baturraden', 'nama' => 'Tiket Terusan', 'deskripsi' => 'Tiket terusan kawasan Lokawisata.', 'harga' => '25000', 'satuan' => 'orang', 'status' => 'Aktif'],
            ],
            'menu-kuliner' => [
                ['id' => 'meal-soto', 'nama' => 'Soto Sokaraja', 'mitra' => 'Warung Soto Sokaraja', 'harga' => '22000', 'status' => 'Aktif'],
                ['id' => 'meal-mendoan', 'nama' => 'Paket Mendoan Hangat', 'mitra' => 'Kedai Mendoan Pinus', 'harga' => '25000', 'status' => 'Aktif'],
                ['id' => 'meal-timbel', 'nama' => 'Nasi Timbel & Kopi Lereng', 'mitra' => 'Warung Lereng Slamet', 'harga' => '40000', 'status' => 'Aktif'],
                ['id' => 'meal-pecel', 'nama' => 'Pecel Baturraden', 'mitra' => 'Warung Pecel Baturraden', 'harga' => '30000', 'status' => 'Aktif'],
            ],
            'oleh-oleh' => [
                ['id' => 'mendoan', 'nama' => 'Tempe Mendoan Mentah Isi 20 + Bumbu Sambal', 'mitra' => 'Toko Bu Nanik Sawangan', 'kategori' => 'Tempe & Olahan', 'harga' => '35000', 'stok' => '45', 'label' => 'Best Seller', 'info' => 'Tahan 48 Jam · Vacuum Seal', 'gambar' => 'assets/mendoan.jpg', 'status' => 'Aktif'],
                ['id' => 'getuk', 'nama' => 'Getuk Goreng Asli Sokaraja Gula Kelapa (Box 500gr)', 'mitra' => 'Getuk Goreng H. Tohirin', 'kategori' => 'Getuk Sokaraja', 'harga' => '40000', 'stok' => '32', 'label' => 'Mitra No. 1', 'info' => 'Besek Bambu · Legendaris 1918', 'gambar' => 'assets/getuk.jpg', 'status' => 'Aktif'],
                ['id' => 'keripik', 'nama' => 'Keripik Tempe Gurih Khas Banyumas Renyah 250gr', 'mitra' => 'Sentra Sawangan No. 24', 'kategori' => 'Tempe & Olahan', 'harga' => '25000', 'stok' => '56', 'label' => 'Renyah', 'info' => 'Gurih Daun Jeruk · Tahan 3 Bulan', 'gambar' => 'assets/keripik.jpg', 'status' => 'Aktif'],
                ['id' => 'nopia', 'nama' => 'Nopia & Mino Mini Coklat Pandan Tradisional', 'mitra' => 'Nopia Pak Narwan Kalisube', 'kategori' => 'Jajanan Tradisional', 'harga' => '20000', 'stok' => '26', 'label' => 'Khas Gentong', 'info' => 'Oven Gentong Tanah · Isi 15 Pcs', 'gambar' => 'assets/nopia.jpg', 'status' => 'Aktif'],
            ],
            'mitra-umkm' => [
                ['id' => 'mitra-nanik', 'nama' => 'Toko Bu Nanik Sawangan', 'pemilik' => 'Bu Nanik', 'email' => 'bunanik@passgo.id', 'telepon' => '081234567801', 'kategori' => 'Tempe & Olahan', 'produk' => '1', 'status' => 'Aktif'],
                ['id' => 'mitra-tohirin', 'nama' => 'Getuk Goreng H. Tohirin', 'pemilik' => 'H. Tohirin', 'email' => 'tohirin@passgo.id', 'telepon' => '081234567802', 'kategori' => 'Getuk Sokaraja', 'produk' => '1', 'status' => 'Aktif'],
                ['id' => 'mitra-narwan', 'nama' => 'Nopia Pak Narwan Kalisube', 'pemilik' => 'Pak Narwan', 'email' => 'narwan@passgo.id', 'telepon' => '081234567803', 'kategori' => 'Jajanan Tradisional', 'produk' => '1', 'status' => 'Aktif'],
            ],
            'eco-wallet' => [
                ['id' => 'wallet1', 'pengguna' => 'Raka Pratama', 'jenis' => 'Top Up', 'nominal' => '500000', 'saldo' => '430000', 'eco_points' => '50', 'referensi' => 'TOPUP-00182', 'tanggal' => '20 Nov 2026', 'status' => 'Berhasil'],
                ['id' => 'wallet2', 'pengguna' => 'Raka Pratama', 'jenis' => 'Pembayaran', 'nominal' => '70000', 'saldo' => '360000', 'eco_points' => '7', 'referensi' => 'PG-2026-00182', 'tanggal' => '20 Nov 2026', 'status' => 'Berhasil'],
                ['id' => 'wallet3', 'pengguna' => 'Raka Pratama', 'jenis' => 'Settlement Patungan', 'nominal' => '60000', 'saldo' => '300000', 'eco_points' => '0', 'referensi' => 'SPLIT-BILL-002', 'tanggal' => '19 Nov 2026', 'status' => 'Berhasil'],
            ],
            'petugas-hub' => [
                ['id' => 'officer1', 'nama' => 'Petugas Hub PWT', 'username' => 'hubpwt', 'email' => 'hub@passgo.id', 'telepon' => '081300000002', 'hub' => 'Loker Pintar Pintu Barat Stasiun Purwokerto', 'aksi' => 'Validasi & serahkan pass', 'referensi' => 'TKT-99182', 'tanggal' => '20 Nov 2026', 'status' => 'Aktif'],
            ],
            'galeri' => [
                ['id' => 'g1', 'nama' => 'Suasana Hutan Pinus', 'jenis' => 'Foto destinasi', 'kategori' => 'Destinasi Wisata', 'gambar' => 'assets/hutan-pinus.jpg', 'keterangan' => 'Hamparan pinus Limpakuwus', 'status' => 'Tampil'],
                ['id' => 'g2', 'nama' => 'Tempe Mendoan Mentah', 'jenis' => 'Foto produk', 'kategori' => 'Produk Oleh-Oleh', 'gambar' => 'assets/mendoan.jpg', 'keterangan' => 'Produk UMKM Bu Nanik', 'status' => 'Tampil'],
                ['id' => 'g3', 'nama' => 'Telaga Sunyi', 'jenis' => 'Foto destinasi', 'kategori' => 'Destinasi Wisata', 'gambar' => 'assets/telaga-sunyi.jpg', 'keterangan' => 'Destinasi relaksasi Baturraden', 'status' => 'Tampil'],
            ],
            'pesanan' => [
                ['id' => 'p1', 'kode' => 'TKT-99182', 'trx_code' => 'TRX-BMS-202611-182', 'jenis' => 'TIKET', 'pelanggan' => 'Raka Pratama', 'item' => 'Tiket Masuk Hutan Pinus ×4', 'pickup_hub' => 'Gerbang Hutan Pinus', 'subtotal' => '70000', 'poin' => '0', 'diskon' => '0', 'tanggal' => '20 Nov 2026', 'batas_pengambilan' => '23 Nov 2026', 'total' => '70000', 'status' => 'Siap Diambil'],
                ['id' => 'p2', 'kode' => 'ORD-BMS-842', 'trx_code' => 'TRX-BMS-202611-181', 'jenis' => 'OLEH_OLEH', 'pelanggan' => 'Raka Pratama', 'item' => 'Tempe Mendoan Mentah ×1', 'pickup_hub' => 'Loker Pintar Pintu Barat Stasiun Purwokerto', 'subtotal' => '35000', 'poin' => '0', 'diskon' => '0', 'tanggal' => '20 Nov 2026', 'batas_pengambilan' => '21 Nov 2026', 'total' => '35000', 'status' => 'Disiapkan UMKM'],
                ['id' => 'p3', 'kode' => 'TKT-99180', 'trx_code' => 'TRX-BMS-202611-180', 'jenis' => 'TIKET', 'pelanggan' => 'Raka Pratama', 'item' => 'Tiket Terusan Lokawisata ×2', 'pickup_hub' => 'Gerbang Lokawisata', 'subtotal' => '50000', 'poin' => '0', 'diskon' => '0', 'tanggal' => '19 Nov 2026', 'batas_pengambilan' => '22 Nov 2026', 'total' => '50000', 'status' => 'Selesai'],
                ['id' => 'p4', 'kode' => 'ORD-BMS-839', 'trx_code' => 'TRX-BMS-202611-179', 'jenis' => 'OLEH_OLEH', 'pelanggan' => 'Raka Pratama', 'item' => 'Getuk Goreng Sokaraja ×1', 'pickup_hub' => 'Loker Pintar Pintu Barat Stasiun Purwokerto', 'subtotal' => '40000', 'poin' => '240', 'diskon' => '10000', 'tanggal' => '19 Nov 2026', 'batas_pengambilan' => '20 Nov 2026', 'total' => '30000', 'status' => 'Selesai'],
            ],
            'keranjang' => [
                ['id' => 'cart-raka-mendoan', 'pengguna' => 'Raka Pratama', 'produk' => 'Tempe Mendoan Mentah Isi 20 + Bumbu Sambal', 'varian' => 'Isi 20', 'harga' => '35000', 'jumlah' => '1', 'subtotal' => '35000', 'ditambahkan' => '20 Nov 2026', 'status' => 'Aktif'],
            ],
            'pembayaran' => [
                ['id' => 'pay1', 'kode' => 'PAY-00182', 'pesanan' => 'TKT-99182', 'pelanggan' => 'Raka Pratama', 'metode' => 'Eco-Wallet', 'jumlah' => '70000', 'referensi' => 'PAY-BMS-00182', 'tanggal' => '20 Nov 2026', 'status' => 'Berhasil'],
                ['id' => 'pay2', 'kode' => 'PAY-00181', 'pesanan' => 'ORD-BMS-842', 'pelanggan' => 'Raka Pratama', 'metode' => 'QRIS', 'jumlah' => '35000', 'referensi' => 'PAY-BMS-00181', 'tanggal' => '20 Nov 2026', 'status' => 'Berhasil'],
                ['id' => 'pay3', 'kode' => 'PAY-00180', 'pesanan' => 'TKT-99180', 'pelanggan' => 'Raka Pratama', 'metode' => 'Virtual Account BRI / BSI', 'jumlah' => '50000', 'referensi' => 'PAY-BMS-00180', 'tanggal' => '19 Nov 2026', 'status' => 'Berhasil'],
                ['id' => 'pay4', 'kode' => 'PAY-00179', 'pesanan' => 'ORD-BMS-839', 'pelanggan' => 'Raka Pratama', 'metode' => 'Eco-Wallet', 'jumlah' => '30000', 'referensi' => 'PAY-BMS-00179', 'tanggal' => '19 Nov 2026', 'status' => 'Berhasil'],
            ],
            'pickup-hub' => [
                ['id' => 'hub1', 'nama' => 'Loker Pintu Barat Stasiun Purwokerto', 'lokasi' => 'Stasiun Purwokerto', 'jam' => '08:00 - 20:00', 'status' => 'Aktif'],
            ],
            'pickup-locker' => [
                ['id' => 'locker-pwt-01', 'hub' => 'Loker Pintu Barat Stasiun Purwokerto', 'kode' => 'LOKER-01', 'status' => 'Kosong'],
                ['id' => 'locker-pwt-02', 'hub' => 'Loker Pintu Barat Stasiun Purwokerto', 'kode' => 'LOKER-02', 'status' => 'Kosong'],
                ['id' => 'locker-pwt-03', 'hub' => 'Loker Pintu Barat Stasiun Purwokerto', 'kode' => 'LOKER-03', 'status' => 'Perawatan'],
                ['id' => 'locker-term-01', 'hub' => 'Drop Point Terminal Baturraden', 'kode' => 'DROP-01', 'status' => 'Kosong'],
            ],
            'promo' => [
                ['id' => 'promo1', 'nama' => 'Promo Wisata Hemat', 'kode' => 'PASSGO10', 'diskon' => '10%', 'status' => 'Aktif'],
            ],
            'ulasan' => [
                ['id' => 'review1', 'item' => 'Hutan Pinus Limpakuwus', 'rating' => '4.8', 'jumlah_ulasan' => '1200', 'keterangan' => 'Eco-Certified', 'status' => 'Aktif'],
                ['id' => 'review2', 'item' => 'Telaga Sunyi', 'rating' => '4.9', 'jumlah_ulasan' => '800', 'keterangan' => 'Nature Reserve', 'status' => 'Aktif'],
                ['id' => 'review3', 'item' => 'Lokawisata Baturraden', 'rating' => '4.7', 'jumlah_ulasan' => '2100', 'keterangan' => 'Wellness', 'status' => 'Aktif'],
            ],
            'pengguna' => [
                ['id' => 'user1', 'nama' => 'Raka Pratama', 'email' => 'raka@passgo.id', 'kota' => 'Purwokerto', 'pesanan' => '5', 'status' => 'Aktif'],
            ],
            'group-trip' => [
                ['id' => 'trip1', 'nama' => 'Trip Baturraden Raka', 'tanggal' => '24 Nov 2026', 'ketua' => 'Raka Pratama', 'anggota' => '1', 'anggaran' => '1500000', 'terpakai' => '450000', 'status' => 'Berjalan'],
            ],
            'trip-anggota' => [
                ['id' => 'member-trip1-raka', 'trip' => 'Trip Baturraden Raka', 'pengguna' => 'Raka Pratama', 'peran' => 'ADMIN', 'tanggal_bergabung' => '18 Nov 2026', 'status' => 'Aktif'],
            ],
            'kas-trip' => [
                ['id' => 'contribution-trip1-raka', 'trip' => 'Trip Baturraden Raka', 'pengguna' => 'Raka Pratama', 'nominal' => '300000', 'tanggal' => '19 Nov 2026', 'referensi' => 'POOL-TRIP1-001'],
            ],
            'pengeluaran-trip' => [
                ['id' => 'expense-trip1-lunch', 'trip' => 'Trip Baturraden Raka', 'nama' => 'Makan siang', 'kategori' => 'Kuliner', 'nominal' => '120000', 'dibayar_oleh' => 'Raka Pratama', 'metode' => 'Kas Bersama', 'mode_bagi' => 'EQUAL', 'catatan' => 'Contoh pengeluaran trip', 'tanggal' => '20 Nov 2026'],
                ['id' => 'expense-trip1-transport', 'trip' => 'Trip Baturraden Raka', 'nama' => 'Transportasi', 'kategori' => 'Transportasi', 'nominal' => '180000', 'dibayar_oleh' => 'Raka Pratama', 'metode' => 'Eco-Wallet', 'mode_bagi' => 'EQUAL', 'catatan' => '', 'tanggal' => '19 Nov 2026'],
            ],
            'smart-budget' => [
                ['id' => 'budget1', 'trip' => 'Trip Baturraden Raka', 'kategori' => 'Transportasi', 'terpakai' => '180000', 'persentase' => '40', 'anggaran' => '1500000', 'target_harian' => '250000', 'durasi' => '6'],
                ['id' => 'budget2', 'trip' => 'Trip Baturraden Raka', 'kategori' => 'Kuliner & Resto', 'terpakai' => '150000', 'persentase' => '33', 'anggaran' => '1500000', 'target_harian' => '250000', 'durasi' => '6'],
                ['id' => 'budget3', 'trip' => 'Trip Baturraden Raka', 'kategori' => 'Tiket Destinasi', 'terpakai' => '80000', 'persentase' => '18', 'anggaran' => '1500000', 'target_harian' => '250000', 'durasi' => '6'],
                ['id' => 'budget4', 'trip' => 'Trip Baturraden Raka', 'kategori' => 'Lainnya', 'terpakai' => '40000', 'persentase' => '9', 'anggaran' => '1500000', 'target_harian' => '250000', 'durasi' => '6'],
            ],
            'split-bill' => [
                ['id' => 'bill1', 'trip' => 'Trip Baturraden Raka', 'pengeluaran' => 'Makan siang', 'kategori' => 'Kuliner', 'dibayar_oleh' => 'Raka Pratama', 'total' => '120000', 'jumlah_anggota' => '1', 'per_orang' => '120000', 'tanggal' => '20 Nov 2026', 'status' => 'Dibagikan'],
                ['id' => 'bill2', 'trip' => 'Trip Baturraden Raka', 'pengeluaran' => 'Transportasi', 'kategori' => 'Transportasi', 'dibayar_oleh' => 'Raka Pratama', 'total' => '180000', 'jumlah_anggota' => '1', 'per_orang' => '180000', 'tanggal' => '19 Nov 2026', 'status' => 'Dibagikan'],
            ],
            'tagihan-anggota' => [
                ['id' => 'settlement-trip1-raka', 'trip' => 'Trip Baturraden Raka', 'pengeluaran' => 'Makan siang', 'dari' => 'Raka Pratama', 'kepada' => 'Raka Pratama', 'nominal' => '120000', 'status' => 'LUNAS', 'tanggal' => '20 Nov 2026'],
            ],
            'rencana-smart-budget' => [
                ['id' => 'plan-raka-001', 'pengguna' => 'Raka Pratama', 'anggaran' => '1500000', 'orang' => '1', 'durasi' => '6 hari', 'gaya' => 'ALAM_RELAKSASI', 'total' => '450000', 'sisa' => '1050000', 'wisata' => '80000', 'kuliner' => '150000', 'umkm' => '220000', 'ringkasan' => 'Transportasi, tiket, kuliner, dan produk UMKM.', 'tanggal' => '18 Nov 2026'],
            ],
            'riwayat-pengguna' => [
                ['id' => 'history1', 'pelanggan' => 'Raka Pratama', 'tanggal' => '20 Nov 2026', 'aktivitas' => 'Memesan tiket wisata', 'detail' => 'Hutan Pinus Limpakuwus', 'kode' => 'PG-2026-00182', 'total' => '70000', 'status' => 'Terkonfirmasi'],
                ['id' => 'history2', 'pelanggan' => 'Raka Pratama', 'tanggal' => '20 Nov 2026', 'aktivitas' => 'Memesan produk UMKM', 'detail' => 'Tempe Mendoan Mentah', 'kode' => 'PG-2026-00181', 'total' => '35000', 'status' => 'Diproses'],
                ['id' => 'history3', 'pelanggan' => 'Raka Pratama', 'tanggal' => '19 Nov 2026', 'aktivitas' => 'Memesan tiket wisata', 'detail' => 'Lokawisata Baturraden', 'kode' => 'PG-2026-00180', 'total' => '50000', 'status' => 'Terkonfirmasi'],
                ['id' => 'history4', 'pelanggan' => 'Raka Pratama', 'tanggal' => '19 Nov 2026', 'aktivitas' => 'Memesan produk UMKM', 'detail' => 'Getuk Goreng Sokaraja', 'kode' => 'PG-2026-00179', 'total' => '40000', 'status' => 'Selesai'],
                ['id' => 'history5', 'pelanggan' => 'Raka Pratama', 'tanggal' => '18 Nov 2026', 'aktivitas' => 'Bergabung ke Group Trip', 'detail' => 'Trip Baturraden Raka', 'kode' => '—', 'total' => '0', 'status' => 'Aktif'],
                ['id' => 'history6', 'pelanggan' => 'Raka Pratama', 'tanggal' => '17 Nov 2026', 'aktivitas' => 'Menambahkan pengeluaran', 'detail' => 'Trip Baturraden Raka · Makan siang', 'kode' => '—', 'total' => '120000', 'status' => 'Tersimpan'],
            ],
        ];
    }

        /**
     * Membaca seluruh data modul dari MySQL.
     * Jika tabel benar-benar kosong, data contoh dari seed() dimasukkan satu kali.
     */
    private function data(Request $request): array
    {
        $seed = $this->seed();

        if (DB::table('passgo_records')->count() === 0) {
            DB::transaction(function () use ($seed) {
                // Periksa ulang di dalam transaksi agar tidak memasukkan seed dua kali.
                if (DB::table('passgo_records')->count() > 0) {
                    return;
                }

                $now = now();
                foreach ($seed as $module => $rows) {
                    foreach ($rows as $row) {
                        DB::table('passgo_records')->insert([
                            'module' => $module,
                            'id' => (string) $row['id'],
                            'data' => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            });
        }

        // Pastikan modul baru ikut tersedia pada database demo yang sudah ada.
        DB::transaction(function () use ($seed) {
            $now = now();
            foreach ($seed as $module => $rows) {
                if (DB::table('passgo_records')->where('module', $module)->exists()) {
                    continue;
                }

                foreach ($rows as $row) {
                    DB::table('passgo_records')->insert([
                        'module' => $module,
                        'id' => (string) $row['id'],
                        'data' => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });

        // Siapkan semua modul agar dashboard tetap aman meskipun suatu modul kosong.
        $data = array_fill_keys(array_keys($seed), []);
        $records = DB::table('passgo_records')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['module', 'id', 'data']);

        foreach ($records as $record) {
            if (!array_key_exists($record->module, $data)) {
                continue;
            }

            $row = is_array($record->data)
                ? $record->data
                : json_decode((string) $record->data, true);

            if (!is_array($row)) {
                continue;
            }

            $row['id'] = (string) $record->id;
            if (in_array($record->module, ['pesanan', 'pembayaran', 'galeri', 'ulasan', 'petugas-hub'], true)) {
                $seedRow = collect($seed[$record->module] ?? [])
                    ->first(fn ($item) => (string) ($item['id'] ?? '') === (string) $record->id);

                if (is_array($seedRow)) {
                    $row = array_merge($seedRow, $row);
                    $row['id'] = (string) $record->id;
                }
            }
            $data[$record->module][] = $row;
        }

        return $data;
    }

    private function rows(Request $request, string $module): array
    {
        $data = $this->data($request);
        return $data[$module] ?? [];
    }

    /**
     * Menyinkronkan satu modul ke MySQL tanpa menghapus data modul lain.
     */
    private function saveRows(Request $request, string $module, array $rows): void
    {
        if (!array_key_exists($module, $this->fields)) {
            abort(404, 'Modul tidak ditemukan.');
        }

        DB::transaction(function () use ($module, $rows) {
            $normalizedRows = [];
            $ids = [];

            foreach ($rows as $row) {
                if (!is_array($row) || !isset($row['id'])) {
                    continue;
                }

                $row['id'] = (string) $row['id'];
                $normalizedRows[] = $row;
                $ids[] = $row['id'];
            }

            // Hapus hanya baris yang sudah tidak ada pada modul ini.
            $deleteQuery = DB::table('passgo_records')->where('module', $module);
            if ($ids === []) {
                $deleteQuery->delete();
            } else {
                $deleteQuery->whereNotIn('id', $ids)->delete();
            }

            foreach ($normalizedRows as $row) {
                $id = $row['id'];
                $values = [
                    'data' => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ];

                $exists = DB::table('passgo_records')
                    ->where('module', $module)
                    ->where('id', $id)
                    ->exists();

                if ($exists) {
                    DB::table('passgo_records')
                        ->where('module', $module)
                        ->where('id', $id)
                        ->update($values);
                } else {
                    DB::table('passgo_records')->insert([
                        'module' => $module,
                        'id' => $id,
                        'data' => $values['data'],
                        'created_at' => now(),
                        'updated_at' => $values['updated_at'],
                    ]);
                }
            }
        });
    }

        private function validatedData(Request $request, string $module): array
    {
        $rules = [];
            $optionalFields = [
                'wilayah', 'alamat', 'jam_tutup', 'ketinggian_mdpl', 'suhu_rata',
                'eco_certified', 'fasilitas', 'highlight', 'varian', 'best_seller',
                'deskripsi', 'suhu_dingin',
                'username', 'telepon', 'peran', 'saldo', 'eco_points', 'kota',
                'pesanan', 'status', 'catatan', 'metode', 'mode_bagi',
                'tanggal_bergabung', 'referensi', 'telepon', 'email',
            ];
        foreach ($this->fields[$module] as $field => $label) {
                $rules[$field] = $field === 'gambar' || in_array($field, $optionalFields, true)
                ? 'nullable|string|max:500'
                : 'required|string|max:500';
        }
        if ($request->hasFile('foto')) {
            $rules['foto'] = 'image|max:4096';
        }

        return $request->validate($rules);
    }

    private function uploadedImage(Request $request, string $module): ?string
    {
        if (!$request->hasFile('foto')) {
            return null;
        }

        $directory = $module === 'galeri' ? 'passgo-gallery' : 'passgo-products';
        return 'storage/' . $request->file('foto')->store($directory, 'public');
    }

    public function login()
    {
        return view('login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $adminEmail = config('passgo.admin_email');
        $adminPassword = config('passgo.admin_password');

        if (!is_string($adminEmail) || $adminEmail === '' || !is_string($adminPassword) || $adminPassword === '') {
            return back()->withErrors(['email' => 'Kredensial admin belum dikonfigurasi di file .env.']);
        }

        if (!hash_equals($adminEmail, $credentials['email']) || !hash_equals($adminPassword, $credentials['password'])) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->withInput();
        }

        $request->session()->put('passgo_admin', true);
        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['passgo_admin', 'passgo_data', 'passgo_demo_version']);
        return redirect()->route('login');
    }

    public function dashboard(Request $request)
    {
        $data = $this->data($request);
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $revenueByMonth = array_fill_keys($months, 0);
        foreach ($data['pembayaran'] as $payment) {
            $status = mb_strtolower(trim((string) ($payment['status'] ?? '')));
            if (!in_array($status, ['berhasil', 'terverifikasi', 'lunas'], true)) {
                continue;
            }

            $timestamp = strtotime((string) ($payment['tanggal'] ?? ''));
            if ($timestamp === false) {
                continue;
            }

            $month = date('M', $timestamp);
            if (array_key_exists($month, $revenueByMonth)) {
                $revenueByMonth[$month] += (int) ($payment['jumlah'] ?? 0);
            }
        }

        $ordersAwaitingPayment = count(array_filter(
            $data['pesanan'],
            fn ($order) => ($order['status'] ?? '') === 'Menunggu Pembayaran'
        ));
        $verificationQueue = array_values(array_filter(
            array_reverse($data['pesanan']),
            fn ($order) => ($order['status'] ?? '') === 'Menunggu Verifikasi'
        ));

        return view('dashboard', [
            'counts' => [
                'wisata' => count($data['wisata']),
                'paket-tiket' => count($data['paket-tiket']),
                'oleh-oleh' => count($data['oleh-oleh']),
                'pesanan' => count($data['pesanan']),
                'pembayaran' => count($data['pembayaran']),
                'pickup-locker' => count($data['pickup-locker']),
                'mitra-umkm' => count($data['mitra-umkm']),
                'eco-wallet' => count($data['eco-wallet']),
                'petugas-hub' => count($data['petugas-hub']),
                'group-trip' => count(array_filter($data['group-trip'], fn ($trip) => $trip['status'] === 'Berjalan')),
                'pengguna' => count($data['pengguna']),
            ],
            'revenueByMonth' => $revenueByMonth,
            'currentRevenue' => $revenueByMonth[now()->format('M')] ?? 0,
            'ordersAwaitingPayment' => $ordersAwaitingPayment,
            'ordersAwaitingVerification' => count($verificationQueue),
            'verificationQueue' => array_slice($verificationQueue, 0, 6),
            'orders' => array_slice(array_reverse($data['pesanan']), 0, 4),
            'history' => array_slice(array_reverse($data['riwayat-pengguna']), 0, 5),
        ]);
    }

    public function index(Request $request, string $module)
    {
        $rows = $this->rows($request, $module);
        $query = strtolower($request->query('q', ''));
        if ($query !== '') {
            $rows = array_values(array_filter($rows, fn ($row) => str_contains(
                strtolower(implode(' ', array_map(fn ($value) => is_scalar($value) ? (string) $value : '', $row))),
                $query
            )));
        }

        return view('module', [
            'module' => $module,
            'label' => $this->labels[$module],
            'fields' => $this->fields[$module],
            'rows' => $rows,
            'statusOptions' => match ($module) {
                'pickup-locker' => ['Kosong' => 'Kosong', 'Terisi' => 'Terisi', 'Perawatan' => 'Perawatan'],
                'keranjang' => ['Aktif' => 'Aktif', 'Checkout' => 'Checkout', 'Dihapus' => 'Dihapus'],
                'pesanan' => [
                    'Menunggu Pembayaran' => 'Menunggu Pembayaran',
                    'Menunggu Verifikasi' => 'Menunggu Verifikasi',
                    'Dibayar' => 'Dibayar',
                    'Lunas' => 'Lunas',
                    'Diproses' => 'Diproses',
                    'Disiapkan UMKM' => 'Disiapkan UMKM',
                    'Siap Diambil' => 'Siap Diambil',
                    'Selesai' => 'Selesai',
                    'Dibatalkan' => 'Dibatalkan',
                    'Kedaluwarsa' => 'Kedaluwarsa',
                ],
                'tagihan-anggota' => ['BELUM_LUNAS' => 'Belum lunas', 'KONFIRMASI' => 'Menunggu konfirmasi', 'LUNAS' => 'Lunas'],
                'pembayaran' => [
                    'Menunggu Pembayaran' => 'Menunggu pembayaran',
                    'Menunggu Verifikasi' => 'Menunggu verifikasi',
                    'Berhasil' => 'Terverifikasi',
                    'Lunas' => 'Lunas',
                    'Gagal' => 'Gagal',
                ],
                'eco-wallet' => ['Menunggu Verifikasi' => 'Menunggu verifikasi', 'Berhasil' => 'Berhasil', 'Gagal' => 'Gagal'],
                'pengguna' => ['Aktif' => 'Aktif', 'Nonaktif' => 'Nonaktif', 'Diblokir' => 'Diblokir'],
                'ulasan' => ['Menunggu Moderasi' => 'Menunggu moderasi', 'Tampil' => 'Tampil', 'Sembunyi' => 'Disembunyikan'],
                'split-bill' => [
                    'Dibagikan' => 'Dibagikan',
                    'Menunggu Pembayaran' => 'Menunggu pembayaran',
                    'Sebagian Dibayar' => 'Sebagian dibayar',
                    'Lunas' => 'Lunas',
                    'Dibatalkan' => 'Dibatalkan',
                ],
                'riwayat-pengguna' => [
                    'Terkonfirmasi' => 'Terkonfirmasi',
                    'Diproses' => 'Diproses',
                    'Selesai' => 'Selesai',
                    'Aktif' => 'Aktif',
                    'Tersimpan' => 'Tersimpan',
                ],
                'trip-anggota' => ['Aktif' => 'Aktif', 'Keluar' => 'Keluar'],
                'group-trip' => ['Berjalan' => 'Berjalan', 'Diarsipkan' => 'Diarsipkan'],
                'galeri' => ['Tampil' => 'Tampil', 'Sembunyi' => 'Sembunyi'],
                default => ['Aktif' => 'Aktif', 'Nonaktif' => 'Nonaktif'],
            },
        ]);
    }

    public function exportOrders(Request $request)
    {
        $rows = $this->rows($request, 'pesanan');
        return response()->streamDownload(function () use ($rows) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['ID Pesanan', 'Pelanggan', 'Item', 'Tanggal', 'Total', 'Status']);
            foreach ($rows as $row) {
                fputcsv($stream, [
                    $row['kode'],
                    $row['pelanggan'],
                    $row['item'],
                    $row['tanggal'],
                    $row['total'],
                    $row['status'],
                ]);
            }
            fclose($stream);
        }, 'passgo-pesanan.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function confirmPayment(Request $request, string $id)
    {
        $paymentCode = DB::transaction(function () use ($id) {
            $record = DB::table('passgo_records')
                ->where('module', 'pesanan')
                ->where('id', $id)
                ->lockForUpdate()
                ->first(['id', 'data']);

            abort_unless($record, 404, 'Pesanan tidak ditemukan.');
            $order = is_array($record->data)
                ? $record->data
                : json_decode((string) $record->data, true);
            abort_unless(is_array($order), 500, 'Data pesanan tidak dapat dibaca.');
            abort_unless(($order['status'] ?? '') === 'Menunggu Verifikasi', 409, 'Konfirmasi hanya tersedia setelah pelanggan meminta verifikasi pembayaran.');

            $order['status'] = 'Dibayar';
            $order['pembayaran_terverifikasi_pada'] = now()->format('d M Y H:i');
            DB::table('passgo_records')
                ->where('module', 'pesanan')
                ->where('id', $id)
                ->update([
                    'data' => json_encode($order, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);

            return $this->recordVerifiedPayment($order, $id);
        });

        return back()->with('success', "Pembayaran terverifikasi. Kode pembayaran: {$paymentCode}.");
    }

    private function recordVerifiedPayment(array $order, string $orderId): string
    {
        $orderCode = (string) ($order['kode'] ?? $orderId);
        $existingPayment = DB::table('passgo_records')
            ->where('module', 'pembayaran')
            ->where('data->pesanan', $orderCode)
            ->exists();
        abort_if($existingPayment, 409, 'Pembayaran untuk pesanan ini sudah tercatat.');

        $paymentId = Str::uuid()->toString();
        $paymentCode = 'PAY-' . now()->format('ymd') . '-' . strtoupper(substr(str_replace('-', '', $paymentId), 0, 8));
        $payment = [
            'id' => $paymentId,
            'kode' => $paymentCode,
            'pesanan' => $orderCode,
            'pelanggan' => (string) ($order['pelanggan'] ?? ''),
            'metode' => 'QRIS',
            'jumlah' => (string) ($order['total'] ?? 0),
            'referensi' => $orderCode,
            'tanggal' => now()->format('d M Y H:i'),
            'status' => 'Berhasil',
        ];

        DB::table('passgo_records')->insert([
            'module' => 'pembayaran',
            'id' => $paymentId,
            'data' => json_encode($payment, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $paymentCode;
    }

    public function store(Request $request, string $module)
    {
        $payload = $this->validatedData($request, $module);
        abort_if(
            $module === 'pesanan' && in_array($payload['status'] ?? '', self::ORDER_SETTLED_STATUSES, true),
            422,
            'Pesanan baru tidak dapat langsung dianggap sudah dibayar atau diproses.'
        );
        $rows = $this->rows($request, $module);
        $payload = array_intersect_key($payload, $this->fields[$module]);
        $payload['id'] = Str::uuid()->toString();
        $image = $this->uploadedImage($request, $module);
        if ($image !== null) {
            $payload['gambar'] = $image;
        }
        $rows[] = $payload;
        $this->saveRows($request, $module, $rows);

        return back()->with('success', 'Data berhasil ditambahkan dan disimpan ke database MySQL.');
    }

    public function update(Request $request, string $module, string $id)
    {
        $payload = $this->validatedData($request, $module);
        if ($module === 'pesanan') {
            $paymentCode = DB::transaction(function () use ($id, $payload) {
                $record = DB::table('passgo_records')
                    ->where('module', 'pesanan')
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->first(['id', 'data']);

                abort_unless($record, 404, 'Pesanan tidak ditemukan.');
                $order = is_array($record->data)
                    ? $record->data
                    : json_decode((string) $record->data, true);
                abort_unless(is_array($order), 500, 'Data pesanan tidak dapat dibaca.');

                $previousStatus = (string) ($order['status'] ?? '');
                $wasAwaitingVerification = $previousStatus === 'Menunggu Verifikasi';
                $isAlreadyPaid = in_array($previousStatus, self::ORDER_SETTLED_STATUSES, true);
                $targetStatus = (string) ($payload['status'] ?? '');
                $targetIsPaid = in_array($targetStatus, self::ORDER_SETTLED_STATUSES, true);
                abort_if(
                    $isAlreadyPaid && !$targetIsPaid,
                    409,
                    'Pesanan yang sudah dibayar tidak dapat dikembalikan ke status sebelum pembayaran.'
                );
                abort_if(
                    $targetIsPaid && !$wasAwaitingVerification && !$isAlreadyPaid,
                    409,
                    'Pesanan harus meminta verifikasi pembayaran sebelum ditandai lunas.'
                );
                abort_if(
                    $wasAwaitingVerification && $targetIsPaid
                        && !in_array($targetStatus, self::ORDER_PAYMENT_STATUSES, true),
                    409,
                    'Verifikasi pembayaran terlebih dahulu sebelum memproses atau menyelesaikan pesanan.'
                );

                foreach ($this->fields['pesanan'] as $field => $label) {
                    if (array_key_exists($field, $payload)) {
                        $order[$field] = $payload[$field];
                    }
                }
                $order['id'] = (string) $record->id;
                $paymentWasVerified = $wasAwaitingVerification
                    && in_array($targetStatus, self::ORDER_PAYMENT_STATUSES, true);
                if ($paymentWasVerified) {
                    $order['pembayaran_terverifikasi_pada'] = now()->format('d M Y H:i');
                }

                DB::table('passgo_records')
                    ->where('module', 'pesanan')
                    ->where('id', $id)
                    ->update([
                        'data' => json_encode($order, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'updated_at' => now(),
                    ]);

                return $paymentWasVerified
                    ? $this->recordVerifiedPayment($order, $id)
                    : null;
            });

            $message = $paymentCode
                ? "Pesanan diperbarui dan pembayaran terverifikasi. Kode pembayaran: {$paymentCode}."
                : 'Pesanan berhasil diperbarui.';

            return back()->with('success', $message);
        }

        $rows = $this->rows($request, $module);
        $found = false;
        foreach ($rows as &$row) {
            if ($row['id'] !== $id) {
                continue;
            }
            foreach ($this->fields[$module] as $field => $label) {
                if (array_key_exists($field, $payload)) {
                    $row[$field] = $payload[$field];
                }
            }
            $image = $this->uploadedImage($request, $module);
            if ($image !== null) {
                $row['gambar'] = $image;
            }
            $found = true;
            break;
        }
        unset($row);

        if (!$found) {
            abort(404, 'Data demo tidak ditemukan.');
        }

        $this->saveRows($request, $module, $rows);
        return back()->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(Request $request, string $module, string $id)
    {
        $rows = array_values(array_filter(
            $this->rows($request, $module),
            fn ($row) => $row['id'] !== $id
        ));
        $this->saveRows($request, $module, $rows);

        return back()->with('success', 'Data berhasil dihapus dari database MySQL.');
    }
}