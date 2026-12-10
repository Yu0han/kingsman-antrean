# Kingsman Barbershop — Antrean & Booking Online

Website antrean online + booking jam (dengan DP) untuk 3 cabang Kingsman Barbershop Palu.
Dibuat dengan Laravel 13 (PHP 8.3+) dan MySQL. Tidak butuh Node.js / npm.

## Fitur

**Pelanggan (mobile)**
- Lihat jumlah antrean & perkiraan waktu tunggu tiap cabang (update otomatis).
- **Antre sekarang** (gratis): pilih layanan, kapster (atau "siapa saja"), isi nama + WA → dapat nomor `P-001`.
- **Booking jam** (jika diaktifkan per cabang): pilih kapster, tanggal, jam → bayar **DP** atau **bayar penuh**.
  - DP dipotong dari total di kasir; hangus jika tidak datang (lewat toleransi telat).
  - Bayar penuh bisa **ganti jadwal 1x** (paling lambat N jam sebelum jadwal).
  - Booking yang tidak dibayar dalam 30 menit otomatis dilepas.
- Halaman tiket live: posisi, perkiraan jam dipanggil, tombol bagikan / batalkan.
- WhatsApp otomatis: nomor antrean, "giliranmu sudah dekat", dipanggil, konfirmasi booking, pengingat 1 jam sebelum jadwal.

**Kasir / Admin** (`/admin`)
- Dashboard antrean hari ini: kursi tiap kapster, daftar tunggu, Panggil / Mulai / Selesai / Lewati / Tidak datang, tambah walk-in (`W-001`).
- Verifikasi bukti transfer booking (mode manual).
- Riwayat harian, masukkan lagi pelanggan yang dilewati.
- Pemilik: atur layanan & harga, kapster per cabang, jam buka, nominal DP & aturan booking, pengguna (pemilik/kasir per cabang), laporan pendapatan + DP hangus, log WhatsApp.

Nomor tiket: `P-` antre online, `W-` walk-in, `B-` booking.

## Pembayaran

| `PAYMENT_DRIVER` | Cara kerja |
|---|---|
| `manual` (default) | Pelanggan transfer / scan QRIS statis lalu upload bukti. Kasir klik **Terima** di menu Booking Jam. |
| `midtrans` | QRIS, e-wallet, VA otomatis lewat Midtrans Snap. Butuh akun Midtrans atas nama usaha. |

Untuk Midtrans: isi `MIDTRANS_SERVER_KEY`, lalu di dashboard Midtrans set **Payment Notification URL** ke
`https://domainkamu.com/webhook/midtrans`.

## WhatsApp (Fonnte)

1. Daftar di https://fonnte.com, hubungkan nomor WhatsApp Kingsman (scan QR), salin **token** device.
2. Di `.env`: `WHATSAPP_DRIVER=fonnte` dan `FONNTE_TOKEN=tokenkamu`.
3. Selama uji coba pakai `WHATSAPP_DRIVER=log` — pesan hanya dicatat di menu **Log WhatsApp**.

## Pasang di hosting (cPanel / shared hosting)

1. **Buat database MySQL** di cPanel (catat nama DB, user, password).
2. **Upload** isi file zip ke folder di luar `public_html`, misal `/home/akun/kingsman`.
3. **Arahkan domain/subdomain** ke folder `/home/akun/kingsman/public`
   (cPanel → Domains → Document Root). Kalau tidak bisa diubah, salin isi `public/` ke `public_html`
   lalu edit `public_html/index.php`: ganti `__DIR__.'/../` menjadi `__DIR__.'/../kingsman/`.
4. Salin `.env.production.example` menjadi `.env`, isi data DB, domain, rekening, token.
5. Lewat **Terminal** cPanel (atau SSH), di folder proyek:
   ```bash
   php artisan key:generate
   php artisan migrate --seed --force   # membuat tabel + 3 cabang + layanan contoh + akun pemilik
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
   Pastikan PHP versi **8.3 atau lebih baru** (cPanel → Select PHP Version).
6. **Cron job** (cPanel → Cron Jobs, setiap menit):
   ```
   * * * * * cd /home/akun/kingsman && php artisan schedule:run >> /dev/null 2>&1
   ```
   Ini untuk melepas booking yang tidak dibayar, pengingat WA, dan tutup buku harian.
7. Buka `https://domainkamu.com/admin/login`, masuk dengan `ADMIN_EMAIL` / `ADMIN_PASSWORD`,
   lalu: ganti sandi, isi nama kapster asli, harga terbaru, dan aktifkan booking di cabang yang mau.

Folder `storage/` dan `bootstrap/cache/` harus bisa ditulis (permission 775).

## Pengembangan lokal

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan serve          # http://localhost:8000
php artisan test           # uji otomatis alur antrean, booking, DP, Midtrans, hak akses
```
