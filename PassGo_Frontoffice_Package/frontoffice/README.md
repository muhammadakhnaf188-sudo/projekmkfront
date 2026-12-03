# PassGo Frontoffice Web

Frontoffice responsif, disiapkan terpisah dari kode tampilan backoffice. Jalankan bersama Laravel supaya katalog memakai API dan database PassGo yang sama.

## Menjalankan

1. Pastikan MySQL lokal dan Laravel backoffice berjalan.
2. Buka `http://127.0.0.1:8000/frontoffice/`.
3. Dashboard admin tetap tersedia di `http://127.0.0.1:8000/login`.

File ini harus tetap berada di `public/frontoffice` supaya browser bisa mengambil API dari origin Laravel yang sama. API root yang dipakai adalah `/api/passgo`.

## Sinkronisasi data

- Destinasi, paket tiket, produk oleh-oleh, kuliner, dan pickup hub dibaca dari `passgo_records` melalui API Laravel.
- Perubahan katalog di backoffice tampil setelah tombol muat ulang atau pemuatan ulang halaman.
- Checkout mencatat pesanan ke modul `pesanan` pada `passgo_records`; admin dapat memeriksanya di menu Pesanan & E-Tiket.
- Stok produk oleh-oleh dikurangi di dalam transaksi database ketika pesanan berhasil dicatat.
- Setelah pesanan dibuat, halaman pembayaran menampilkan QRIS Toko ramaa dan nominal yang harus dibayar.
- QRIS pada demo ini statis: pembeli memasukkan nominal secara manual dan menekan `Saya sudah transfer` untuk meminta verifikasi. Status menjadi `Menunggu Verifikasi`; admin mencocokkan mutasi lalu menekan `Konfirmasi` di dashboard. Halaman pembayaran mengecek status dan berubah setelah admin menyetujui. Web tidak menerima notifikasi otomatis dari bank.
- Foto destinasi dan produk disimpan lokal di folder `assets`, sehingga kartu katalog dan hero detail tidak bergantung pada tautan gambar Figma.
- Smart Budget membandingkan semua destinasi aktif. Estimasi menghitung tiket per orang, satu kuliner per orang per hari, dan satu produk oleh-oleh per grup; biaya perjalanan, penginapan, dan biaya lain tidak termasuk.

Login memakai akun demo `testing` / `12345678` dan status login tersimpan lokal di browser. Ini simulasi front-end, bukan autentikasi aman; jangan gunakan kata sandi pribadi atau menerapkannya sebagai login produksi. Keranjang, favorit, riwayat perangkat, dan rencana trip juga tersimpan di browser. Fitur grup online/split-bill belum tersedia.

## Batasan dan keamanan

Endpoint checkout publik dibatasi 10 permintaan per menit per alamat IP, memeriksa harga/status/stok di server, dan tidak menerima harga dari browser. Pemberitahuan pembayaran dibatasi 5 permintaan per menit dan hanya mengubah status menjadi menunggu verifikasi; hanya admin login yang dapat menandai pembayaran lunas. Akun demo tidak melindungi API checkout; untuk production, ganti dengan autentikasi server-side, verifikasi pembayaran melalui penyedia resmi, dan HTTPS. Jangan taruh kredensial database di file frontoffice.

Desain mengikuti warna hijau, mint, dan kuning serta pola layar mobile pada frame login dan pembayaran Figma PassGo yang tersedia.
