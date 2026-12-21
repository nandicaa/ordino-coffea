# Panduan Menjalankan Ordino Coffee di XAMPP

Syarat: XAMPP dengan **PHP 8.2 atau lebih baru** (cek: `C:\xampp\php\php.exe -v`).

## Isi paket

```
ordino-coffea/   → folder website (taruh di C:\xampp\htdocs\, buka di VS Code)
ordino.sql       → database lengkap (import lewat phpMyAdmin)
```

## Langkah 0 (wajib setiap kali): nyalakan MySQL di XAMPP

Buka **XAMPP Control Panel**, lalu klik **Start** di baris **Apache** dan **MySQL** sampai keduanya berwarna hijau.
Kalau MySQL belum menyala, website menampilkan error seperti:

```
SQLSTATE[HY000] [2002] No connection could be made because the target machine actively refused it
```

Artinya koneksi ke MySQL **ditolak** karena MySQL belum jalan, bukan karena kodenya rusak. Start MySQL, lalu muat ulang halaman.
Kalau MySQL langsung mati lagi setelah di-Start, biasanya port 3306 dipakai program lain (misalnya MySQL lain yang terpasang). Klik **Logs** di XAMPP untuk melihat penyebabnya.

## A. Pasang baru (database dari nol)

1. Salin folder `ordino-coffea` ke `C:\xampp\htdocs\`, jadi `C:\xampp\htdocs\ordino-coffea\artisan`.
2. XAMPP Control Panel: **Start** Apache dan MySQL (Langkah 0).
3. Buka http://localhost/phpmyadmin, pilih tab **Import**, pilih `ordino.sql`, lalu klik **Import**.
   File ini otomatis membuat database `ordino`. Kalau database `ordino` lama sudah ada, hapus dulu (pilih `ordino`, buka tab Operations, lalu klik Drop the database).
4. Pengaturan database sudah ada di file `.env` (database `ordino`, user `root`, tanpa password, bawaan XAMPP). Kalau `.env` hilang, salin `.env.example` menjadi `.env`, lalu jalankan `C:\xampp\php\php.exe artisan key:generate`.
5. Buka http://localhost/ordino-coffea/public

## B. Memperbarui proyek lama (data tetap aman)

Kalau database `ordino` Anda sudah berisi data dan tidak ingin di-import ulang:

1. Timpa folder lama di `htdocs` dengan folder `ordino-coffea` yang baru. File `.env` lama boleh dipakai lagi.
2. Di terminal VS Code (di folder `ordino-coffea`), jalankan:
   ```
   C:\xampp\php\php.exe artisan migrate
   C:\xampp\php\php.exe artisan db:seed
   ```
   `migrate` menambah tabel dan kolom baru (panel barista, kartu stempel, voucher, tag cuaca menu, pesan bot). `db:seed` hanya menambah yang belum ada (akun barista contoh, aturan stempel, lokasi cuaca); menu, meja, dan akun lain tidak digandakan.

## Akun contoh

| Peran | Email | Password | Panel |
|---|---|---|---|
| Admin | admin@ordino.id | admin1234 | /admin (bisa membuka panel kasir dan barista) |
| Kasir | ilham@gmail.com | kasir123 | /kasir |
| Kasir | loisa@gmail.com | kasir123 | /kasir |
| Barista | barista@gmail.com | barista123 | /barista |

Pelanggan cukup daftar sendiri lewat halaman **Daftar**. Staf baru (kasir atau barista) dibuat admin di **Pengguna & staf**: pilih Peran *Kasir* atau *Barista*. Posisi staf bisa diganti lewat tombol **Ubah**.

## Alur pesanan

1. **Pelanggan** memesan dan membayar (online, atau bayar di kasir).
2. **Kasir**, kolom *Bayar di kasir*: menerima pembayaran tunai atau QRIS. Pesanan masuk ke barista.
3. **Barista** (`/barista`):
   - *Pesanan masuk*: pilih estimasi waktu, klik **Terima pesanan**.
   - *Diterima*: klik **Mulai proses**.
   - *Sedang diproses*: klik **Selesai** (atau **+5 menit estimasi** kalau butuh lebih lama).
4. **Kasir**: kolom *Sedang diproses* menampilkan status dari barista secara otomatis. Setelah barista selesai, pesanan pindah ke *Selesai dari barista*. Kasir klik **Kabari pelanggan**, lalu **Sudah diambil** saat pesanan diambil.
5. **Pelanggan** (halaman Pesanan): melihat animasi koki memasak dan estimasi waktu selama pesanan dibuat. Status "Siap" baru muncul setelah kasir mengabari.

## Kartu stempel digital

- Pelanggan dapat **1 stempel** untuk setiap pesanan yang **lunas** dan **selesai** (kasir menekan *Sudah diambil* atau *Sudah diantar*) dengan total minimal **Rp 350.000**.
- Pesanan batal, belum dibayar, atau di bawah minimal tidak dapat stempel. Satu pesanan hanya memberi satu stempel walaupun tombolnya ditekan dua kali.
- Setiap **8 stempel** otomatis jadi voucher **gratis 1 minuman** (memotong harga satu minuman termahal di keranjang), sekali pakai, berlaku 30 hari, dengan kode `STAMP-xxxxxx`.
- Pelanggan melihat kartunya di **Akun saya** dan memilih voucher di **Checkout**. Checkout juga menampilkan "Pesanan ini dapat 1 stempel" atau berapa rupiah lagi yang perlu ditambah.
- Kalau voucher membuat total jadi Rp 0, pesanan langsung lunas dan masuk ke barista.
- Kalau pesanan yang memakai voucher batal sebelum dibayar, vouchernya kembali aktif.
- Admin mengatur semuanya di **Admin > Stempel & voucher**: nyala/mati, minimal belanja, jumlah stempel, jenis hadiah (gratis minuman atau potongan nominal), dan masa berlaku. Halaman yang sama menampilkan laporan voucher terbit, dipakai, kedaluwarsa, total potongan, dan pelanggan paling setia.

## Rekomendasi menu sesuai cuaca

- Beranda menampilkan kartu cuaca beserta alasan singkat dan label suhu sajian (🧊 Minuman dingin / ☕ Minuman hangat).
- Halaman **Menu** langsung menampilkan kartu "Cuaca hari ini" (suhu, kondisi, kota) dan 3 menu yang cocok dengan tombol "Langsung racik ini", tanpa perlu memilih apa pun. Pilihan manual Suhu dan tombol "Sesuai cuaca" sudah dihapus; tombol suasana hati (Fokus, Santai, dll.) tetap ada dan suhu sajiannya ikut cuaca.
- Aturannya: hujan atau sejuk (di bawah batas dingin) → minuman hangat; mendung → kopi susu/latte hangat; cerah atau panas → minuman dingin.
- Data cuaca dari Open-Meteo (gratis, tanpa API key), diambil oleh server dan disimpan 20 menit. Komputer harus terhubung internet. Kalau cuaca gagal diambil, kartu cuaca disembunyikan dan beranda tetap tampil seperti biasa.
- **Atur lokasi kafe** di **Admin > Meja**, kotak *Cuaca untuk rekomendasi menu*. Bawaannya **Jakarta**; ketik nama kota kafe lalu simpan, lintang dan bujur dicari otomatis. Di sana juga ada batas suhu "panas" (bawaan 32°C) dan "dingin" (bawaan 22°C).
- **Tag per menu**: di **Admin > Menu & varian > Ubah**, centang *Cocok untuk cuaca* (Panas, Cerah, Mendung, Hujan, Dingin). Menu bertag didahulukan. Kalau tidak ada tag, sistem memilih otomatis: hujan → minuman hangat dan manis, panas → minuman dingin yang segar, mendung → kopi susu/latte hangat.

## Ordino Bot di Live Chat

- Tampilan chat berbentuk **bubble**: pesanmu di kanan (karamel), Ordino Bot di kiri (biru, 🤖), Kasir/Barista/Admin di kiri (hijau), pelanggan lain di kiri (abu-cokelat). Panel mini Live Chat (tombol bulat kanan bawah) memakai tampilan yang sama.
- Di tab **Kasir / Barista**, Ordino Bot membalas duluan (jam buka, status pesanan, rekomendasi sesuai cuaca, cara reservasi). Klik **Hubungkan ke staf** (atau ketik "hubungkan ke staf") untuk tersambung ke kasir/barista sungguhan; selama tersambung bot diam. Klik **Kembali ke bot** untuk kembali. Setelah 3 jam tanpa pesan, chat otomatis kembali ke bot. Inbox staf menandai pelanggan yang baru minta dengan label oranye **Minta staf**.
- Di ruang **Umum**, awali pesan dengan `@bot`, atau klik tombol cepat di atas kotak pesan. Contoh: `@bot jam buka`, `@bot status pesananku`, `@bot rekomendasi menu`, `@bot cara reservasi meja`.
- Pertanyaan ke bot dan jawabannya **hanya terlihat oleh penanya**. Bot hanya menampilkan pesanan milik akun penanya sendiri; tamu yang belum masuk diminta masuk dulu.
- Pesan bot diberi label **BOT**. Setiap jawaban punya tombol **Hubungkan ke staf**. Tombol ini meneruskan pertanyaan ke tab *Kasir / Barista*, dan pertanyaannya muncul di *Inbox Pelanggan* staf.
- **Opsional, Gemini AI**: supaya bot bisa menjawab pertanyaan di luar daftar, buat kunci gratis di https://aistudio.google.com/apikey lalu tambahkan ke `.env`:
  ```
  GEMINI_API_KEY=isi_kunci_anda
  GEMINI_MODEL=gemini-3.5-flash-lite
  ```
  Lalu jalankan `C:\xampp\php\php.exe artisan config:clear`. Kunci hanya dipakai di server dan tidak pernah dikirim ke browser. Gemini hanya menerima info kedai dan daftar menu, tidak menerima data pelanggan. Kalau kunci kosong, salah, atau kuota habis, bot otomatis memakai jawaban bawaan.

## Menjalankan lewat terminal (opsional)

```
C:\xampp\php\php.exe artisan serve
```
Lalu buka http://127.0.0.1:8000. MySQL XAMPP tetap harus menyala.

Batal otomatis untuk pesanan yang tidak dibayar:
```
C:\xampp\php\php.exe artisan schedule:work
```

## Font

Font website tetap seperti semula. Hanya nomor pesanan (misalnya `#OD0193`) yang memakai font **Geist Mono**. File fontnya ada di `public/fonts`, jadi tetap tampil walaupun tanpa internet.

## Masalah umum

| Masalah | Solusi |
|---|---|
| `Your Composer dependencies require a PHP version ">= 8.2.0"` | PHP XAMPP terlalu lama. Pasang XAMPP dengan PHP 8.2 atau lebih baru. |
| `Unknown database 'ordino'` | Import `ordino.sql` dulu (Langkah A3). |
| `Unknown column 'position'`, `'prep_minutes'`, `'discount'`, `'weather_tags'`, `'visible_to'`, atau tabel `vouchers` tidak ada | Database masih versi lama. Jalankan `artisan migrate` (Langkah B2). |
| `SQLSTATE[HY000] [2002]` / "target machine actively refused it" / koneksi ditolak | MySQL di XAMPP belum di-Start. Lihat Langkah 0. |
| `Access denied for user 'root'` | Isi `DB_PASSWORD` di `.env` sesuai password MySQL Anda. |
| Halaman selain beranda 404 | Pastikan alamatnya diawali `/ordino-coffea/public/`. |
| Kartu cuaca tidak muncul | Cek internet, lalu cek lokasi di Admin > Meja. Hasil cuaca disimpan 20 menit; jalankan `C:\xampp\php\php.exe artisan cache:clear` untuk mengambil ulang. |
| Tampilan tidak berubah | Tekan Ctrl+F5, atau jalankan `C:\xampp\php\php.exe artisan view:clear`. |
