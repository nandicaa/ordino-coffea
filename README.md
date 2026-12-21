# Ordino Coffee

Website pemesanan dan manajemen pesanan kedai kopi: pelanggan, kasir, barista, dan admin.
Laravel 12, PHP 8.2+, MySQL 8. Tanpa build step (CSS dan JS statis di `public/`).

## Isi

| Peran | Layar |
|---|---|
| Pengunjung | Beranda, Masuk/Daftar, Lupa kata sandi |
| Pelanggan | Menu + atur racikan + keranjang, Checkout (pilih voucher), Reservasi meja, Pesanan (status langsung + struk PDF), Akun saya (kartu stempel + voucher) |
| Kasir | Pesanan & pembayaran (bayar di kasir, status dari barista, kabari pelanggan, sudah diambil), Meja & reservasi, Stok menu, Shift & laporan (PDF) |
| Barista | Panel barista `/barista`: pesanan masuk (terima + estimasi waktu), diterima (mulai proses), sedang diproses (selesai, +5 menit), daftar yang diserahkan ke kasir |
| Admin | Ringkasan, Menu & varian (foto, komposisi gelas, grup varian), Stok menu dan bahan baku, Resep & biaya bahan, Meja (QR unik + aturan reservasi), Pengguna & staf, Laporan omzet/HPP/laba kotor (Excel + PDF), Stempel & voucher (aturan + laporan) |

Sistem otomatis:
- Webhook Midtrans `POST /midtrans/notification`: verifikasi signature SHA-512, cek nominal, notifikasi ganda diabaikan (tabel `payment_notifications`).
- Stok berkurang saat lunas dan tercatat di `stock_logs`.
- Struk dikirim ke email saat lunas kalau pelanggan memilihnya (Resend).
- QR unik tiap meja membuka menu dengan nomor meja terisi otomatis. QR bisa diunduh di Admin > Meja.
- Stok bahan dipotong saat pesanan lunas berdasarkan resep yang diatur di Admin > Bahan baku & resep. Biaya bahan disalin ke pesanan untuk menjaga laporan historis.
- Laporan laba kotor adalah omzet dikurangi HPP bahan; belum termasuk biaya operasional. Transaksi lama sebelum resep/biaya bahan diatur tidak memiliki HPP.
- `php artisan ordino:auto-cancel` tiap menit: batalkan pembayaran lewat 15 menit (bayar di kasir dihitung dari jam tiba) dan reservasi yang lewat 15 menit dari jam tiba.
- Alur status pesanan: `baru` → `diterima` (barista) → `diracik` (barista memproses) → `jadi` (barista selesai) → `siap` (kasir mengabari pelanggan) → `selesai`. Pelanggan melihat animasi koki dan estimasi waktu selama dibuat; status "Siap" baru tampil setelah kasir mengabari.
- Kasir dan barista sama-sama di tabel `cashiers`, dibedakan kolom `position` (`kasir`/`barista`). Admin mengatur posisinya di Pengguna & staf.
- Kartu stempel: 1 stempel per pesanan lunas + selesai dengan total (setelah voucher) minimal `stamp_min_spend` (default Rp 350.000). Setiap `stamp_target` stempel (default 8) jadi voucher sekali pakai di tabel `vouchers`. Kolom `stamps.order_id` unik supaya klik ganda tidak menambah stempel. Potongan voucher disimpan di `orders.discount` dan dikirim ke Midtrans sebagai item negatif. Semua angka diatur di Admin > Stempel & voucher (tabel `settings`).
- Rekomendasi cuaca: `WeatherService` mengambil cuaca Open-Meteo dari server (cache 20 menit, gagal = disembunyikan). Kondisi (hujan/panas/mendung/cerah/dingin) dipetakan ke mesin `CoffeeMatcherService`; menu bertag `products.weather_tags` didahulukan. Lokasi dan batas suhu di Admin > Meja.
- Ordino Bot: `ChatBotService` menjawab pesan `@bot` di ruang Umum dengan aturan (jam buka, reservasi, status pesanan milik sendiri, pembayaran, stempel, rekomendasi). Pertanyaan di luar aturan memakai Gemini kalau `GEMINI_API_KEY` diisi. Tanya-jawab bot disimpan dengan `chat_messages.visible_to` sehingga hanya penanya yang melihat, dan tidak dikirim ke client TCP.
- Middleware `role:` mencegah pelanggan membuka panel kasir/barista/admin, kasir tidak bisa membuka panel barista, dan sebaliknya. Kasir baru wajib ganti kata sandi sementara.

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
   cp .env.example .env    # lalu isi APP_URL, DB_*, MIDTRANS_*, RESEND_KEY, MAIL_*, ADMIN_*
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
6. Resend (resend.com): verifikasi domain pengirim, buat API key, isi `RESEND_KEY`, set `MAIL_MAILER=resend` dan `MAIL_FROM_ADDRESS` dengan alamat di domain itu.
7. Masuk sebagai admin, ganti kata sandi, isi alamat kedai dan alamat website di layar Meja, lalu unduh dan cetak kode QR meja.

## Keputusan yang dipakai
- Pesan dari meja wajib masuk akun (keranjang tersimpan per akun).
- Satu meja tidak menerima dua reservasi aktif yang jaraknya kurang dari 2 jam (lama makan tidak dibatasi). Konstanta `ReservationService::GAP_MINUTES`.
- Menu yang dihapus memakai soft delete, jadi pesanan dan struk lama tetap utuh.
