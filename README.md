<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Pendataan WNI KJRI China

### Pemisahan akun dan data penduduk

Tabel `users` menyimpan data akun untuk login dan hak akses (`admin` atau `member`). Tabel `profiles` menyimpan data penduduk WNI dan terhubung melalui `user_id`. Akun admin tidak perlu memiliki baris profil, sehingga statistik penduduk hanya menghitung profil WNI.

### Data sensitif dan dokumen

- NIK dan nomor paspor disimpan melalui encrypted cast Laravel. Nilai NIK, nomor paspor, dan koordinat rumah hanya disertakan pada endpoint detail admin yang terproteksi; endpoint profil anggota menyembunyikan keempat nilai tersebut.
- Fingerprint satu arah dipakai untuk mencegah nomor NIK/paspor ganda; kolom fingerprint tidak disertakan di respons API.
- Berkas paspor dan visa baru disimpan terenkripsi pada disk `local` privat, bukan di folder publik. Unduhan harus melalui endpoint terautentikasi.
- Jaga `APP_KEY` tetap rahasia dan jangan menggantinya setelah data terenkripsi tersimpan. Cadangkan kunci dengan aman; tanpa kunci yang sama, data terenkripsi tidak dapat dibaca.
- Berkas visa lama yang tersimpan sebelum perubahan masih dapat diunduh sementara. Periksa dahulu dengan `php artisan wni:encrypt-existing-documents --dry-run`, lalu jalankan `php artisan wni:encrypt-existing-documents` untuk mengenkripsinya.

### Menjalankan revisi skema

Versi proyek ini meminta PHP `^8.3` di `composer.json`. Setelah PHP 8.3 atau lebih baru aktif di terminal:

```sh
composer install
php artisan migrate
php artisan wni:encrypt-existing-documents --dry-run
php artisan wni:encrypt-existing-documents
php artisan serve
```

Atur `FRONTEND_URLS` pada `.env` sebagai daftar origin frontend dipisah koma, misalnya `http://localhost:5173,http://127.0.0.1:5173`.

### API laporan dan tag

- `GET /api/admin/reports/grouped?group_by=city` mengelompokkan jumlah WNI menurut `city`, `category`, `visa_type`, atau `visa_status`.
- `GET /api/admin/reports/grouped/export?group_by=city` mengunduh rekap CSV ber-BOM UTF-8 yang dapat dibuka di Excel.
- `GET /api/admin/profiles?tag=mahasiswa` dapat menyaring tag profil; tag dikirim sebagai array teks saat membuat atau memperbarui profil.
- Data lokasi rumah tetap dibatasi untuk admin. Endpoint `/api/map/cities` hanya mengembalikan agregasi jumlah per kota.

### Field tambahan profil

Data profil menerima `nik`, `birth_place`, `birth_date`, `passport_number`, `passport_issue_date`, `passport_expiry_date`, `country`, `address`, `phone`, `institution`, `emergency_contact_name`, `emergency_contact_phone`, `emergency_contact_address`, `home_lat`, `home_lng`, `tags[]`, `passport_document`, dan `visa_document`. Nomor identitas dan paspor harus dikirim sebagai teks supaya angka nol di awal tidak hilang. Unggahan menerima PDF/JPG/JPEG/PNG sampai 5 MB.

### Menyambungkan frontend

Request admin tetap memakai Bearer token Sanctum dan `Accept: application/json`. Untuk upload buat/edit profil, pakai `multipart/form-data`; saat update kirim `POST` dengan `_method=PUT`. Unduh dokumen melalui `/api/admin/profiles/{id}/passport-document` atau `/visa-document`; anggota hanya dapat mengunduh dokumennya sendiri melalui `/api/my-profile/passport-document` dan `/visa-document`. Ekspor biasa tetap CSV pada `/api/admin/profiles/export`, sedangkan rekap kelompok ada di endpoint laporan di atas.

### Catatan peta

Backend menyediakan agregasi kota untuk peta umum dan pin koordinat hanya untuk admin. Backend tidak mengirim koordinat rumah ke endpoint member. Tampilan peta jalan dan geocoding memerlukan provider peta serta API key yang disediakan mitra; jangan masukkan API key server ke repository.
