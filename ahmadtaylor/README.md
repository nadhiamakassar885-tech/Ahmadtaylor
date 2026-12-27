# Ahmad Taylor - Sistem Informasi dan Pemesanan Jasa Jahit (MVP+)

Aplikasi web untuk profil usaha jahit, katalog hasil jahitan, daftar layanan & harga, pemesanan multi-layanan, cek status pesanan, pembayaran, dan panel admin.

## Fitur
**Pelanggan**
- **Profil usaha** (`index.php`): pengenalan usaha, keunggulan, FAQ, jam buka, dan alamat yang bisa diklik langsung ke Google Maps.
- **Katalog jahitan** (`katalog.php`): galeri hasil pekerjaan dengan filter kategori (contoh ilustrasi sudah disediakan, bisa diganti foto asli lewat admin).
- **Daftar layanan** (`layanan.php`): jenis layanan, estimasi pengerjaan, dan harga.
- **Form pemesanan** (`pesan.php`): bisa pilih **beberapa layanan sekaligus**, estimasi harga otomatis, **ukuran terstruktur (cm)**, catatan model/bahan, tanggal diinginkan, lalu konfirmasi via WhatsApp.
- **Cek status pesanan** (`cek-pesanan.php`): lacak progres *Menunggu Konfirmasi → Diproses → Selesai → Sudah Diambil* plus ringkasan pembayaran.
- **WhatsApp**: tombol chat mengambang dan pesan pemesanan/konfirmasi otomatis.

**Admin** (`admin/login.php`)
- Dashboard statistik & peringatan pesanan perlu ditindaklanjuti.
- Kelola pesanan: cari/filter, detail item, atur **estimasi total, DP, status pembayaran, janji tanggal selesai**, update status, template WhatsApp siap kirim, riwayat perubahan, dan log notifikasi.
- Kelola katalog (foto, kategori, deskripsi) & layanan (harga).
- **Pengaturan Usaha**: ubah nama, alamat, link Google Maps, WhatsApp, jam buka, profil, ganti password, dan konfigurasi gateway WhatsApp opsional (Fonnte / webhook custom) untuk notifikasi otomatis.

## Teknologi
- PHP native (PDO), MySQL/MariaDB, HTML/CSS/JS

## Struktur
```text
ahmadtaylor/
├── admin/               # index, pesanan, katalog, layanan, pengaturan, login, logout
├── assets/              # css/style.css, js/app.js, images/favicon.svg
├── config/              # app.php (fallback), database.php
├── includes/            # functions.php, header/footer, admin_header/admin_footer
├── uploads/catalog/     # foto katalog (+ contoh ilustrasi SVG)
├── database.sql         # struktur lengkap + data awal (untuk instalasi baru)
├── migrate.php          # migrasi aman untuk database lama (tanpa hapus data)
├── index.php            # Beranda / profil
├── katalog.php          # Katalog
├── layanan.php          # Layanan & harga
├── pesan.php            # Form pemesanan
└── cek-pesanan.php      # Lacak pesanan
```

## Cara Menjalankan (Laragon)
1. Letakkan folder di `C:\laragon\www\ahmadtaylor`, jalankan Apache & MySQL.
2. **Instalasi baru**: import `database.sql` lewat phpMyAdmin.
   **Database yang sudah ada**: buka `http://localhost/ahmadtaylor/migrate.php` sekali (aman, tidak menghapus data lama).
3. Sesuaikan `config/database.php` bila perlu (default Laragon: `root`, password kosong, db `ahmadtaylor_jahit`).
4. Buka `http://localhost/ahmadtaylor/`.
5. **Wajib**: masuk ke Admin → **Pengaturan Usaha**, isi **Alamat asli** dan **Link Google Maps** lokasi usaha, serta ganti password default.

## Akun Admin Default
- URL: `http://localhost/ahmadtaylor/admin/login.php`
- Username: `admin` / Password: `admin123` (segera ganti di menu Pengaturan)

## Catatan
- Format nomor WhatsApp di kolom `whatsapp`: internasional tanpa `+` (contoh `6282259871005`).
- Upload foto katalog: JPG/PNG/WebP, maks. 2MB, disimpan di `uploads/catalog/`.
- Notifikasi WhatsApp otomatis bersifat opsional; tanpa gateway, admin tetap bisa mengirim update lewat tombol template WhatsApp manual.
