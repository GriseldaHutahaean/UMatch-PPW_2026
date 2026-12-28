# Pembayaran Customer → UMKM (Midtrans Snap Sandbox)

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
| SDK dan konfigurasi | [composer.json](../composer.json), [composer.lock](../composer.lock), [.env.example](../.env.example), [services.php](../config/services.php) |
| Persistence | [Migrasi Snap](../database/migrations/2026_12_26_095419_add_snap_fields_to_payments.php) |
| Backend Customer & webhook | [Checkout](../app/Http/Controllers/Customer/CustomerCheckoutController.php), [detail dan polling](../app/Http/Controllers/Customer/CustomerOrderController.php), [gateway](../app/Services/Api/Midtrans/MidtransGateway.php), [notifikasi Midtrans](../app/Http/Controllers/Api/MidtransController.php), [routes](../routes/web.php), [middleware](../bootstrap/app.php) |
| UMKM | [controller](../app/Http/Controllers/Umkm/UmkmDashboardController.php), [metrik](../app/Services/Umkm/UmkmDashboardMetrics.php), [ringkasan](../resources/views/umkm/partials/dashboard-metrics.blade.php), [pesanan](../resources/views/umkm/partials/orders-list.blade.php), [keuangan](../resources/views/umkm/management.blade.php) |
| Antarmuka Customer | [checkout](../resources/views/customer/checkout.blade.php), [riwayat](../resources/views/customer/orders/index.blade.php), [detail dan bukti pembayaran](../resources/views/customer/orders/show.blade.php), [badge bersama](../resources/views/components/payment-badge.blade.php) |
| QA dan dokumentasi | [uji checkout dan webhook](../tests/Feature/Customer/CustomerDashboardTest.php), [uji dashboard](../tests/Feature/Umkm/UmkmDashboardTest.php), [panduan ini](../README.md) |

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
