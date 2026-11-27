# SmartPOS Backend

Laravel 12 / PHP 8.3 REST API. Lihat README.md di direktori project utama untuk setup lokal dan Docker.

- `composer install`, salin `.env.example` ke `.env`, isi koneksi MySQL, lalu `php artisan key:generate` dan `php artisan migrate --seed` pada database demo baru.
- `php artisan serve --host=127.0.0.1 --port=8000` menjalankan API.
- `php artisan test` menjalankan suite; baca `../TESTING.md` sebelum memakai database test MySQL.
- `docs/API.md` menjelaskan kontrak endpoint, idempotensi dan otorisasi.
- `docs/ARCHITECTURE.md` menjelaskan domain, data, HPP dan operasional.
- `docs/PRD_SmartPOS.md` mempertahankan salinan spesifikasi sumber.

Tidak ada build frontend pada direktori backend. React berada seluruhnya di `../frontend/`. Role bersifat tetap; permission mapping ada di `app/Support/Access.php`. Master bisnis satu organisasi; data operasional dibatasi penugasan cabang.
