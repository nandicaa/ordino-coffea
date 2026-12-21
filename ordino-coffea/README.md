# Ordino Coffee

Website pemesanan dan manajemen pesanan kedai kopi: pelanggan, kasir/barista, dan admin.
Laravel 12, PHP 8.2+, MySQL 8. Tanpa build step (CSS dan JS statis di `public/`).

## Isi

| Peran | Layar |
|---|---|
| Pengunjung | Beranda, Masuk/Daftar, Lupa kata sandi |
| Pelanggan | Menu + atur racikan + keranjang, Checkout, Reservasi meja, Pesanan (status langsung + struk PDF), Akun saya |
| Kasir | Penerimaan pembayaran, pemantauan progres barista, konfirmasi pesanan siap ke pelanggan, meja & reservasi, stok menu, shift & laporan (PDF) |
| Barista | Antrean pesanan lunas dengan aksi Terima, Mulai diproses, dan Selesai diracik; board diperbarui otomatis |
| Admin | Ringkasan, Menu & varian (foto, komposisi gelas, grup varian), Stok menu dan bahan baku, Resep & biaya bahan, Meja (QR unik + aturan reservasi), Pengguna & staf, Laporan omzet/HPP/laba kotor (Excel + PDF) |

Sistem otomatis:
- Webhook Midtrans `POST /midtrans/notification`: verifikasi signature SHA-512, cek nominal, notifikasi ganda diabaikan (tabel `payment_notifications`).
- Stok berkurang saat lunas dan tercatat di `stock_logs`.
- Struk dikirim ke email saat lunas kalau pelanggan memilihnya (Resend).
- QR unik tiap meja membuka menu dengan nomor meja terisi otomatis. QR bisa diunduh di Admin > Meja.
- Stok bahan dipotong saat pesanan lunas berdasarkan resep yang diatur di Admin > Bahan baku & resep. Biaya bahan disalin ke pesanan untuk menjaga laporan historis.
- Laporan laba kotor adalah omzet dikurangi HPP bahan; belum termasuk biaya operasional. Transaksi lama sebelum resep/biaya bahan diatur tidak memiliki HPP.
- Barista dan kasir memakai panel terpisah. Setelah barista menandai selesai diracik, kasir memeriksa lalu menandai siap agar status siap baru terlihat oleh pelanggan.
- Estimasi siap tampil saat peracikan berlangsung: 5 menit dasar + 2 menit per item, dibatasi 5–30 menit. Ini perkiraan antrean, bukan jaminan waktu.
- Untuk database yang sudah ada, jalankan `php artisan migrate` setelah pencadangan agar role barista dan kolom estimasi siap ditambahkan. Akun staf lama tetap berperan sebagai kasir.
- `php artisan ordino:auto-cancel` tiap menit: batalkan pembayaran lewat 15 menit (bayar di kasir dihitung dari jam tiba) dan reservasi yang lewat 15 menit dari jam tiba.
- Middleware `role:` mencegah pelanggan membuka panel kasir/admin. Kasir baru wajib ganti kata sandi sementara.

## Menjalankan di komputer sendiri

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed

# Terminal 1 — Web server Laravel (http://127.0.0.1:8000)
php artisan serve

# Terminal 2 — TCP Chat Server internal + bridge 2-arah ke /chat (port 5050)
php artisan ordino:tcp-server
```

Live Chat **Ordino Barista Lounge** tersedia di `http://127.0.0.1:8000/chat` (dan widget floating di seluruh halaman). Seluruh log aktivitas TCP dicatat otomatis di `storage/logs/chat_tcp.log`. Jika `ordino:tcp-server` belum dijalankan, Live Chat tetap berjalan rapi di mode lokal (tersimpan di database) dengan tombol **Hubungkan ulang**.

Tes otomatis: `php artisan test`.

## Pasang di hosting (cPanel / VPS)

Syarat: PHP 8.2+ dengan ekstensi pdo_mysql, mbstring, gd, zip, intl; MySQL 8; akses cron; HTTPS.

1. Buat database MySQL dan user-nya di panel hosting.
2. Unggah semua file proyek ke luar folder publik, misalnya `~/ordino`. Arahkan domain (document root) ke `~/ordino/public`.
   Kalau hosting tidak bisa mengubah document root, pindahkan isi `public/` ke `public_html/` dan sesuaikan path di `public_html/index.php`.
3. Di terminal hosting (atau lewat fitur "Setup PHP App"):
   ```bash
   cd ~/ordino
   composer install --no-dev --optimize-autoloader
   cp .env.example .env    # lalu isi APP_URL, DB_*, MIDTRANS_*, RESEND_API_KEY, MAIL_*, ADMIN_*
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force      # admin pertama, menu awal, meja, pengaturan
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
   Set `APP_ENV=production` dan `APP_DEBUG=false`.
4. Cron (wajib untuk batal otomatis), tiap menit:
   ```
   * * * * * cd ~/ordino && php artisan schedule:run >> /dev/null 2>&1
   ```
5. Midtrans (dashboard.midtrans.com): salin Server Key dan Client Key ke `.env`. Di Settings > Payment > Notification URL isi `https://domainmu/midtrans/notification`. Coba dulu dengan `MIDTRANS_PRODUCTION=false` (sandbox), baru ganti ke `true`.
6. Resend (resend.com): verifikasi domain pengirim, buat API key, isi `RESEND_API_KEY`, set `MAIL_MAILER=resend` dan `MAIL_FROM_ADDRESS` dengan alamat di domain itu.
7. Masuk sebagai admin, ganti kata sandi, isi alamat kedai dan alamat website di layar Meja, lalu unduh dan cetak kode QR meja.

## Keputusan yang dipakai
- Pesan dari meja wajib masuk akun (keranjang tersimpan per akun).
- Satu meja tidak menerima dua reservasi aktif yang jaraknya kurang dari 2 jam (lama makan tidak dibatasi). Konstanta `ReservationService::GAP_MINUTES`.
- Menu yang dihapus memakai soft delete, jadi pesanan dan struk lama tetap utuh.
