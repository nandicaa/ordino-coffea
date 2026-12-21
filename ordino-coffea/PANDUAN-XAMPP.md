# Panduan Menjalankan Ordino Coffee di XAMPP

Isi paket ini:

```
ordino-xampp/
├── 1-htdocs/
│   └── ordino-coffea/     → folder website (taruh di htdocs, buka di VS Code)
├── 2-mysql/
│   └── ordino.sql          → database (import lewat phpMyAdmin)
└── PANDUAN-XAMPP.md        → file ini
```

Folder **ordino-coffea** sudah lengkap: kode, folder `vendor` (library Laravel), dan file `.env` yang sudah diatur untuk XAMPP. Jadi tidak perlu menjalankan `composer install`.

## Syarat

- XAMPP dengan **PHP 8.2 atau lebih baru** (cek di XAMPP Control Panel → Shell → ketik `php -v`). XAMPP lama dengan PHP 7.x / 8.0 / 8.1 tidak bisa, unduh versi terbaru dari apachefriends.org.
- VS Code (opsional, untuk mengedit kode).

## Langkah 1: Salin folder website ke htdocs

1. Salin folder folder `ordino-coffea` ke `C:\xampp\htdocs\`.
2. Hasilnya: `C:\xampp\htdocs\ordino-coffea\` (di dalamnya ada folder `app`, `public`, `vendor`, dll).

## Langkah 2: Buka di VS Code

Di VS Code pilih **File → Open Folder** lalu pilih `C:\xampp\htdocs\ordino-coffea`.
Folder yang dibuka di VS Code adalah folder yang sama dengan yang dijalankan XAMPP, jadi setiap perubahan yang disimpan langsung terlihat di browser.

Bagian yang biasa diedit:

| Bagian | Lokasi |
|---|---|
| Tampilan (HTML/Blade) | `resources/views/` |
| CSS dan JavaScript | `public/css/ordino.css`, `public/js/ordino.js` |
| Logika / backend | `app/` dan `routes/web.php` |
| Pengaturan (database, email, Midtrans) | `.env` |

## Langkah 3: Buat database dan import

1. Buka XAMPP Control Panel, klik **Start** pada **Apache** dan **MySQL**.
2. Buka http://localhost/phpmyadmin
3. Klik **New** (Baru) → nama database: `ordino` → collation `utf8mb4_unicode_ci` → **Create**.
4. Pilih database `ordino` → tab **Import** → pilih file `ordino.sql` → **Import** (Go).
5. Jika berhasil, akan muncul 21 tabel (users, products, orders, dll) berisi menu dan data contoh.

## Langkah 4: Buka website

Buka http://localhost/ordino-coffea/public

Akun contoh:

| Peran | Email | Password |
|---|---|---|
| Admin | admin@ordino.id | admin1234 |
| Kasir | rina@ordino.id | kasir1234 |
| Kasir | budi@ordino.id | kasir1234 |
| Pelanggan | sari@contoh.id | rahasia123 |

Halaman masuk ada di http://localhost/ordino-coffea/public/masuk. Ganti password admin setelah login pertama.

## Pengaturan di file .env

Sudah diisi untuk XAMPP standar:

```
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ordino
DB_USERNAME=root
DB_PASSWORD=
MAIL_MAILER=log
```

- Jika MySQL XAMPP Anda memakai password, isi `DB_PASSWORD`.
- `MAIL_MAILER=log` berarti email (struk, reset password) tidak benar-benar dikirim; alur reset lokal akan langsung membuka form buat kata sandi baru. Untuk kirim email sungguhan, isi `RESEND_API_KEY` dan ubah ke `MAIL_MAILER=resend`.
- Pembayaran Midtrans: isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` (sandbox) dari dashboard Midtrans. Tanpa itu, tombol bayar tidak bisa membuka Snap. Notifikasi Midtrans juga tidak bisa sampai ke localhost kecuali memakai ngrok.

## Fitur batal otomatis (opsional)

Pesanan yang belum dibayar dibatalkan otomatis lewat scheduler. Di localhost, jalankan di terminal VS Code:

```
php artisan schedule:work
```

## Masalah umum

| Masalah | Solusi |
|---|---|
| Error `Your Composer dependencies require a PHP version ">= 8.2.0"` | PHP XAMPP terlalu lama, pasang XAMPP terbaru. |
| `SQLSTATE[HY000] [1049] Unknown database 'ordino'` | Database belum dibuat atau namanya beda (Langkah 3). |
| `SQLSTATE[HY000] [2002]` | MySQL di XAMPP belum di-Start. |
| `Access denied for user 'root'` | Isi `DB_PASSWORD` di `.env` sesuai password MySQL Anda. |
| Halaman selain beranda 404 | Pastikan alamat diawali `/ordino-coffea/public/`, dan `mod_rewrite` Apache aktif (default XAMPP sudah aktif). |
| Tampilan berubah tapi tidak terlihat | Jalankan `php artisan view:clear` di terminal VS Code. |

Ingin mulai dari database kosong (tanpa data contoh)? Kosongkan database lalu jalankan di terminal VS Code: `php artisan migrate --seed`.
