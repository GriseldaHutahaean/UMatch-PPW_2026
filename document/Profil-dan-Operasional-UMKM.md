# Profil toko, pesanan, stok, dan keuangan UMKM

**Audit dan perubahan.** Form toko lama menyatukan informasi usaha dalam satu halaman. Kategori keuangan kosong jika belum ada data awal; daftar status menawarkan transisi yang ditolak server; dan pembayaran lama tidak selalu mempunyai baris buku kas. Profil baru menggunakan lima tab, memanfaatkan identitas pemilik, dokumen dan keputusan Admin yang sudah ada. Tombol Perbarui hanya menawarkan langkah berikut yang sah. Pesanan yang sudah dibayar dapat diselesaikan dari Diproses tanpa dipaksa melalui Dikirim untuk layanan atau pengambilan. Penyelesaian bukan bukti pembayaran.

[Migrasi profil dan pemenuhan](../database/migrations/2026_12_26_104759_extend_umkm_store_profiles.php) menambah pengaturan toko JSON dan rekening terenkripsi nullable pada profil, serta metode pemenuhan dan ongkir pada pesanan. Migrasi ini juga menyediakan kategori transaksi dan mencatat pesanan lama yang sudah selesai dan dibayar jika belum memiliki catatan yang terhubung. Sebelum penerapan, cocokkan pemasukan historis yang dicatat manual dan tidak memiliki ID pembayaran: aplikasi tidak dapat membedakan pemasukan manual yang serupa hanya dari nominal. Tidak ada pengurangan stok historis saat pengisian buku kas.

**File profil dan integrasi**, selain daftar pembayaran di atas:

| Area | File |
| --- | --- |
| Akses dan persistensi | [pengaturan toko](../app/Http/Controllers/Umkm/StoreSettingsController.php), [validasi](../app/Http/Requests/Umkm/UpdateStoreSettingsRequest.php), [profil](../app/Models/UmkmProfile.php), [Gate](../app/Providers/AppServiceProvider.php), [storage](../config/filesystems.php) |
| UI UMKM | [lima tab](../resources/views/umkm/partials/store-profile.blade.php), [logo](../resources/views/components/store-logo.blade.php), [navbar](../resources/views/components/profile-menu.blade.php), [halaman manajemen](../resources/views/umkm/management.blade.php) |
| Pesanan dan stok | [transisi](../app/Models/Order.php), [keranjang](../app/Http/Controllers/Customer/CustomerCartController.php), [validasi edit stok](../app/Http/Requests/Umkm/UpdateProductRequest.php), [form produk](../resources/views/components/umkm-product-form.blade.php), [checkout](../app/Http/Controllers/Customer/CustomerCheckoutController.php) |
| Storefront dan privasi | [controller toko Customer](../app/Http/Controllers/Customer/CustomerStoreController.php), [storefront](../resources/views/customer/stores/show.blade.php), [produk](../resources/views/customer/products/show.blade.php), [chat](../resources/views/chat/_show-content.blade.php), [pencarian Investor](../app/Http/Controllers/Investor/InvestorDashboardController.php), [daftar](../resources/views/investor/explore.blade.php), [detail](../resources/views/investor/umkms/show.blade.php) |
| QA | [tes profil, operasional, keuangan](../tests/Feature/Umkm/UmkmDashboardTest.php), [tes lokasi publik Investor](../tests/Feature/Investor/InvestorDashboardTest.php), [desktop](./screenshots/profil-toko-desktop.png), [mobile](./screenshots/profil-toko-mobile.png) |

**Menjalankan.** Gunakan langkah instalasi dan pemeriksaan migrasi pada panduan Sandbox di atas. Untuk storage publik bawaan, jalankan `php artisan storage:link`. Jalankan `npm run build` lalu `php artisan serve`. Login sebagai UMKM → Toko. Pengaturan toko tutup/libur, jam dengan zona waktu toko, batas pembelian, delivery/pickup dan ongkir digunakan kembali oleh checkout. Nomor rekening tidak diperlukan untuk transaksi Sandbox. Simpan APP_KEY yang sama secara aman pada instance yang mengakses rekening terenkripsi.

**Lintas perangkat.** Azure MySQL menyimpan metadata, bukan berkas. Dua perangkat yang membuka satu server aplikasi menggunakan media server tersebut. Untuk beberapa server, gunakan volume bersama untuk PUBLIC_STORAGE_ROOT dengan PUBLIC_STORAGE_URL yang melayani volume itu, atau disk publik bersama yang sudah disediakan melalui STORE_MEDIA_DISK. PRIVATE_STORAGE_ROOT khusus dokumen privat dan tidak boleh menjadi bagian dari web root. Tidak ada layanan berbayar yang diprovisikan. Tanpa penyimpanan bersama, file unggahan satu laptop tidak otomatis tersedia di laptop lain. Tidak ada dataset wilayah bertingkat atau sumber ulasan di repository: alamat diisi manual dan rating ditampilkan sebagai empty state.

| Verifikasi | Hasil | Bukti |
| --- | --- | --- |
| Dua checkout konkuren pada MySQL 8 terisolasi | PASS | Dua proses PHP memakai Customer berbeda dan masing-masing memesan satu stok terakhir: satu diterima, satu ditolak; satu order, satu pembayaran, stok 0. Respons Snap dikendalikan selama uji ini. |
| Pengeluaran melalui browser | PASS | Kategori Bahan baku/Operasional tersedia; transaksi pembelian Rp100.000 tersimpan dan muncul pada riwayat akun uji. |
| Profil dan persistensi | PASS | Deskripsi tetap tersedia setelah logout dan login. Tes mencakup upload, rekening tersamarkan, pengaturan profil pemilik, status toko, jam, minimum, pickup dan pencatatan pesanan lama. |
| Responsivitas profil | PASS | Lima tab × tujuh viewport (360–1920 px); pada data demo tidak ditemukan horizontal overflow, gambar rusak, page error atau respons HTTP gagal. |
| Sinkronisasi melalui dua perangkat fisik dan shared storage tim | NOT VERIFIED | Belum dilakukan pada deployment tim. |
| Token merchant, pembayaran dan webhook Midtrans publik | NOT VERIFIED | Berbeda dari pengujian lokal dengan respons gateway terkontrol. |
