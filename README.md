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

## Admin local setup

Admin users are stored in the configured database, not in Git. With the default SQLite configuration, each contributor has an independent local database, so an Admin account created on one device is not automatically available on another. Each contributor must seed their own local database.

Known repository blocker: two existing migrations both create the `conversations` table (`2026_12_02_082106_create_conversations_table.php` and `2026_12_02_085900_create_conversations_table.php`). A fresh `php artisan migrate` and the feature-test database setup can stop at that conflict. This is outside the Admin scope and was left unchanged. Do not reset the database; use `php artisan migrate:status` to confirm the `users`, `roles`, `user_roles`, and `add_username_admin_to_users_table` migrations have run before seeding Admin accounts. Full migration/test setup still requires that unrelated conflict to be resolved.

1. Inspect and sync the shared `main` source. If `resources/views/admin/login.blade.php` has local edits, compare them before pulling and preserve any needed work; do not discard it blindly:

   ```bash
   git status --short
   git diff -- resources/views/admin/login.blade.php
   git show origin/main:resources/views/admin/login.blade.php
   git pull --ff-only origin main
   ```

   The committed view is the canonical Admin login UI.
2. Copy `.env.example` to `.env` if needed and set a shared development-only `ADMIN_SEED_PASSWORD` locally. Coordinate that secret with the team through a secure channel; do not commit it. The Admin seeder requires at least 12 characters.
3. Run the non-destructive database setup and Admin seeder:

   ```bash
   php artisan config:clear
   php artisan migrate
   php artisan db:seed --class=AdminSeeder
   ```

   The seeder creates missing authorized Admin accounts and does not update or delete existing accounts or passwords. Re-running it will not duplicate accounts. It is intentionally not called by the general `DatabaseSeeder`.
4. Install the exact frontend dependencies and build the local Vite assets:

   ```bash
   npm ci
   npm run build
   ```

5. Clear only local compiled view/config/route caches when the page is stale, then hard-refresh the browser:

   ```bash
   php artisan view:clear
   php artisan config:clear
   php artisan route:clear
   ```

   `public/build` and Laravel's compiled views are generated locally and are not source-of-truth files. Do not use a destructive database reset to sync environments.
6. Visit `/admin/login`. The default seeded username is `griselda`; use the shared local `ADMIN_SEED_PASSWORD`. The same setup must be completed separately on all four contributor devices.

The interactive `php artisan umatch:admin:create` command also requires an authorized Admin username. Passwords are hashed by Laravel and are never stored in repository configuration.

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Pembayaran Customer → UMKM (Midtrans Snap Sandbox)

1. Pilih **Sandbox** pada Merchant Administration Portal Midtrans. Salin Server Key dan Client Key dari **Settings → Access Keys** ke variabel MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY pada environment lokal. Biarkan MIDTRANS_IS_PRODUCTION=false. Checkout memakai Snap Redirect; browser tidak memerlukan Server Key maupun Snap.js.
2. Jalankan `composer install`, `npm ci`, `npm run build`, dan `php artisan config:clear`. Pertahankan koneksi Azure MySQL tim. Tinjau `php artisan migrate:status` dan `php artisan migrate --pretend` sebelum administrator menjalankan `php artisan migrate`. Jangan reset database.
3. Jalankan `php artisan serve --port=8000`. Untuk demo lokal, jalankan `ngrok http 8000`, pasang URL HTTPS tunnel sebagai APP_URL, dan buka aplikasi melalui URL itu. Atur **Payment Notification URL** di pengaturan pembayaran Sandbox ke `https://HOST-TUNNEL/payments/midtrans/notification`. Perbarui bila alamat tunnel berubah. Jangan gunakan hostname database. Batasi tunnel ke lingkungan demo dan matikan APP_DEBUG.
4. Masuk sebagai Customer, isi keranjang dan alamat, lalu pilih **Bayar sekarang**. Setiap UMKM mendapat satu tagihan. Selesaikan tagihan pertama di Snap; tagihan berikutnya dibuka dari **Pesanan → Detail → Lanjutkan pembayaran**. Gunakan kanal yang diaktifkan di akun dan simulator resmi Sandbox Midtrans. Jangan gunakan uang sungguhan.
5. Sebelum pembayaran terverifikasi, stok direservasi tetapi tidak ada pemasukan. Setelah notifikasi diverifikasi dengan signature dan Status API, periksa bukti pembayaran Customer serta pesanan, notifikasi, grafik, dan Keuangan pada akun UMKM terkait. Notifikasi gagal, batal, atau kedaluwarsa yang terverifikasi mengembalikan reservasi. Menutup browser saja bukan pembatalan.
6. Angka Sandbox adalah pendapatan penjualan bruto internal, bukan saldo bank atau pencairan. Tidak ada disbursement, pemotongan biaya gateway, atau alur refund pada tahap ini. Jika status tidak berubah, cek riwayat delivery notifikasi di dashboard Midtrans, URL tunnel, dan kunci untuk merchant yang sama. Kirim ulang notifikasi setelah memperbaiki konfigurasi.
7. Suite Pest menggunakan SQLite in-memory khusus pengujian. Jalankan `php vendor/bin/pest` tanpa cache konfigurasi deployment. Uji locking MySQL dengan dua sesi terhadap database MySQL pengujian terpisah, bukan Azure bersama.

### Laporan implementasi dan verifikasi lokal

**Audit awal.** Checkout sebelumnya mempercayai hasil simulasi dari formulir. Pesanan sudah dipisahkan per UMKM, harga berasal dari produk, dan stok dikurangi saat checkout. Dashboard penjualan sudah membaca pembayaran berhasil, sedangkan modul keuangan membaca buku transaksi terpisah. Integrasi ini menggunakan tabel dan halaman tersebut, bukan membangun sistem pesanan kedua.

**Skema.** Migrasi aditif menambahkan referensi order Midtrans dan transaksi Midtrans (unik), URL Snap dan token Snap (nullable untuk pembayaran lama) ke payments, serta FK payment_id nullable dan unik ke financial_transactions. Tidak ada perubahan koneksi utama, penghapusan data lama, atau migrasi ke Azure dalam verifikasi lokal.

| Area | File dibuat atau diubah |
| --- | --- |
| SDK dan konfigurasi | [composer.json](./composer.json), [composer.lock](./composer.lock), [.env.example](./.env.example), [services.php](./config/services.php) |
| Persistence | [Migrasi Snap](./database/migrations/2026_12_26_095419_add_snap_fields_to_payments.php) |
| Backend Customer & webhook | [Checkout](./app/Http/Controllers/CustomerCheckoutController.php), [detail dan polling](./app/Http/Controllers/CustomerOrderController.php), [gateway](./app/Services/MidtransGateway.php), [notifikasi Midtrans](./app/Http/Controllers/MidtransController.php), [routes](./routes/web.php), [middleware](./bootstrap/app.php) |
| UMKM | [controller](./app/Http/Controllers/UmkmDashboardController.php), [metrik](./app/Services/UmkmDashboardMetrics.php), [ringkasan](./resources/views/umkm/partials/dashboard-metrics.blade.php), [pesanan](./resources/views/umkm/partials/orders-list.blade.php), [keuangan](./resources/views/umkm/management.blade.php) |
| Antarmuka Customer | [checkout](./resources/views/customer/checkout.blade.php), [riwayat](./resources/views/customer/orders/index.blade.php), [detail dan bukti pembayaran](./resources/views/customer/orders/show.blade.php), [badge bersama](./resources/views/components/payment-badge.blade.php) |
| QA dan dokumentasi | [uji checkout dan webhook](./tests/Feature/CustomerDashboardTest.php), [uji dashboard](./tests/Feature/UmkmDashboardTest.php), [panduan ini](./README.md) |

| Skenario | Hasil | Batas verifikasi |
| --- | --- | --- |
| Checkout, pemisahan per UMKM, nominal dari database, rollback tanpa gateway | PASS | Laravel Feature Test, SQLite terisolasi |
| Redirect Snap dan penggunaan kembali tagihan | PASS untuk redirect lokal | Respons gateway dikendalikan test; token merchant asli NOT VERIFIED |
| Status pending, berhasil, gagal, batal, kedaluwarsa | PASS | Status API digantikan oleh test double; perubahan database dan transaksi lokal nyata |
| Duplikasi submit/webhook, signature salah, manipulasi total, otorisasi Customer dan UMKM | PASS | Pengujian HTTP lokal |
| Stok, pengembalian reservasi, dua keranjang memperebutkan unit terakhir, pendapatan dan notifikasi | PASS | Feature test dua pembeli berurutan; uji dua proses MySQL terpisah dijelaskan di bawah |
| Metrik UMKM dan regresi lintas role | PASS | Suite lengkap: 250 tes, 1.392 assertion; PHP GD diaktifkan untuk tes upload |
| Build aset | PASS | Vite production build |
| Pembayaran melalui kanal Sandbox, webhook HTTPS publik, dan dua perangkat fisik | NOT VERIFIED | Memerlukan demonstrasi lingkungan terkait; jangan menganggap hasil lokal sebagai bukti settlement |

**Checklist demo:** [x] checkout, persistensi, verifikasi backend, pencatatan internal, pesanan UMKM, stok, idempotensi, kontrol akses, grafik dan regresi lokal; [x] panduan tim; [ ] pasang kredensial Sandbox; [ ] jalankan migrasi yang telah ditinjau pada lingkungan demo; [ ] verifikasi transaksi Sandbox dan webhook publik; [x] periksa ukuran layar dan konkurensi MySQL terisolasi; [ ] periksa dua perangkat fisik.
## Profil toko, pesanan, stok, dan keuangan UMKM

**Audit dan perubahan.** Form toko lama menyatukan informasi usaha dalam satu halaman. Kategori keuangan kosong jika belum ada data awal; daftar status menawarkan transisi yang ditolak server; dan pembayaran lama tidak selalu mempunyai baris buku kas. Profil baru menggunakan lima tab, memanfaatkan identitas pemilik, dokumen dan keputusan Admin yang sudah ada. Tombol Perbarui hanya menawarkan langkah berikut yang sah. Pesanan yang sudah dibayar dapat diselesaikan dari Diproses tanpa dipaksa melalui Dikirim untuk layanan atau pengambilan. Penyelesaian bukan bukti pembayaran.

[Migrasi profil dan pemenuhan](./database/migrations/2026_12_26_104759_extend_umkm_store_profiles.php) menambah pengaturan toko JSON dan rekening terenkripsi nullable pada profil, serta metode pemenuhan dan ongkir pada pesanan. Migrasi ini juga menyediakan kategori transaksi dan mencatat pesanan lama yang sudah selesai dan dibayar jika belum memiliki catatan yang terhubung. Sebelum penerapan, cocokkan pemasukan historis yang dicatat manual dan tidak memiliki ID pembayaran: aplikasi tidak dapat membedakan pemasukan manual yang serupa hanya dari nominal. Tidak ada pengurangan stok historis saat pengisian buku kas.

**File profil dan integrasi**, selain daftar pembayaran di atas:

| Area | File |
| --- | --- |
| Akses dan persistensi | [pengaturan toko](./app/Http/Controllers/StoreSettingsController.php), [validasi](./app/Http/Requests/UpdateStoreSettingsRequest.php), [profil](./app/Models/UmkmProfile.php), [Gate](./app/Providers/AppServiceProvider.php), [storage](./config/filesystems.php) |
| UI UMKM | [lima tab](./resources/views/umkm/partials/store-profile.blade.php), [logo](./resources/views/components/store-logo.blade.php), [navbar](./resources/views/components/profile-menu.blade.php), [halaman manajemen](./resources/views/umkm/management.blade.php) |
| Pesanan dan stok | [transisi](./app/Models/Order.php), [keranjang](./app/Http/Controllers/CustomerCartController.php), [validasi edit stok](./app/Http/Requests/UpdateProductRequest.php), [form produk](./resources/views/components/umkm-product-form.blade.php), [checkout](./app/Http/Controllers/CustomerCheckoutController.php) |
| Storefront dan privasi | [controller toko Customer](./app/Http/Controllers/CustomerStoreController.php), [storefront](./resources/views/customer/stores/show.blade.php), [produk](./resources/views/customer/products/show.blade.php), [chat](./resources/views/chat/_show-content.blade.php), [pencarian Investor](./app/Http/Controllers/InvestorDashboardController.php), [daftar](./resources/views/investor/explore.blade.php), [detail](./resources/views/investor/umkms/show.blade.php) |
| QA | [tes profil, operasional, keuangan](./tests/Feature/UmkmDashboardTest.php), [tes lokasi publik Investor](./tests/Feature/InvestorDashboardTest.php), [desktop](./profil-toko-desktop.png), [mobile](./profil-toko-mobile.png) |

**Menjalankan.** Gunakan langkah instalasi dan pemeriksaan migrasi pada panduan Sandbox di atas. Untuk storage publik bawaan, jalankan `php artisan storage:link`. Jalankan `npm run build` lalu `php artisan serve`. Login sebagai UMKM → Toko. Pengaturan toko tutup/libur, jam dengan zona waktu toko, batas pembelian, delivery/pickup dan ongkir digunakan kembali oleh checkout. Nomor rekening tidak diperlukan untuk transaksi Sandbox. Simpan APP_KEY yang sama secara aman pada instance yang mengakses rekening terenkripsi.

**Lintas perangkat.** Azure MySQL menyimpan metadata, bukan berkas. Dua perangkat yang membuka satu server aplikasi menggunakan media server tersebut. Untuk beberapa server, gunakan volume bersama untuk PUBLIC_STORAGE_ROOT dengan PUBLIC_STORAGE_URL yang melayani volume itu, atau disk publik bersama yang sudah disediakan melalui STORE_MEDIA_DISK. PRIVATE_STORAGE_ROOT khusus dokumen privat dan tidak boleh menjadi bagian dari web root. Tidak ada layanan berbayar yang diprovisikan. Tanpa penyimpanan bersama, file unggahan satu laptop tidak otomatis tersedia di laptop lain. Tidak ada dataset wilayah bertingkat atau sumber ulasan di repository: alamat diisi manual dan rating ditampilkan sebagai empty state.

| Verifikasi | Hasil | Bukti |
| --- | --- | --- |
| Dua checkout konkuren pada MySQL 8 terisolasi | PASS | Dua proses PHP memakai Customer berbeda dan masing-masing memesan satu stok terakhir: satu diterima, satu ditolak; satu order, satu pembayaran, stok 0. Respons Snap dikendalikan selama uji ini. |
| Pengeluaran melalui browser | PASS | Kategori Bahan baku/Operasional tersedia; transaksi pembelian Rp100.000 tersimpan dan muncul pada riwayat akun uji. |
| Profil dan persistensi | PASS | Deskripsi tetap tersedia setelah logout dan login. Tes mencakup upload, rekening tersamarkan, akses pemilik KYC, status toko, jam, minimum, pickup dan pencatatan pesanan lama. |
| Responsivitas profil | PASS | Lima tab × tujuh viewport (360–1920 px); pada data demo tidak ditemukan horizontal overflow, gambar rusak, page error atau respons HTTP gagal. |
| Sinkronisasi melalui dua perangkat fisik dan shared storage tim | NOT VERIFIED | Belum dilakukan pada deployment tim. |
| Token merchant, pembayaran dan webhook Midtrans publik | NOT VERIFIED | Berbeda dari pengujian lokal dengan respons gateway terkontrol. |