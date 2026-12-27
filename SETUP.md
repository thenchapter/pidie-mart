# Pidie Mart: panduan pemasangan (toko satu warung, data sementara di file JSON)

Butuh: PHP 8.2+, Composer.

```bash
composer create-project laravel/laravel pidiemart "^11.0"
cd pidiemart
# Salin isi folder ini ke dalam proyek (timpa file yang sama:
# routes/web.php, routes/console.php, app/Providers/AppServiceProvider.php)
```

Opsional di `.env` (aplikasi sudah memaksa sesi dan cache memakai file, jadi tidak butuh database):

```env
APP_NAME="Pidie Mart"
APP_DEBUG=true
```

Lalu jalankan:

```bash
php artisan optimize:clear
php artisan storage:link
php artisan pidiemart:seed --fresh
php artisan serve
```

Buka http://127.0.0.1:8000

Akun dummy (kata sandi semuanya `password`):
- pembeli@pidiemart.test (Pembeli)
- pemilik@pidiemart.test (Pemilik Pidie Mart: kelola produk, pesanan, kurir, profil toko dan lokasi di peta)
- kurir1@pidiemart.test (Kurir)

Data tersimpan di `storage/app/pidiemart/*.json`. Ulang dari awal: `php artisan pidiemart:seed --fresh`.

## Menyambung ke Google Sheets nanti
Semua akses data lewat interface `App\Contracts\DataStore`. Cukup buat `GoogleSheetService`
yang mengimplementasikan interface itu, lalu ganti satu baris binding di
`app/Providers/AppServiceProvider.php`. Controller dan view tidak perlu diubah.

## Jika masih muncul error 500
1. Buka http://127.0.0.1:8000/cek (hanya aktif saat `APP_DEBUG=true`) untuk melihat versi PHP/Laravel dan apakah folder data bisa ditulis.
2. Lihat baris error terakhir di `storage/logs/laravel.log` dan kirim ke pengembang.
3. Pastikan `storage/` dan `bootstrap/cache/` bisa ditulis, lalu jalankan `php artisan optimize:clear`.
