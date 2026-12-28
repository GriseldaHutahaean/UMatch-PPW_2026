# UMatch: verifikasi dan pendanaan

> Arsip implementasi sebelum penghapusan KYC. Saat ini registrasi, profil dan pendanaan tidak membutuhkan verifikasi identitas; halaman unggah dan pemeriksaan admin di bawah sudah dihentikan. Daftar file dan hasil uji berikut adalah catatan pada saat implementasi awal.

## Alur pengguna

| Fitur | Perilaku |
| --- | --- |
| Verifikasi UMKM | Unggah dokumen usaha saat mendaftar atau lewat Profil Toko, tab KYC. Dokumen disimpan pada disk lokal privat. Admin memeriksa dokumen, lalu menyetujui, menolak dengan alasan, atau meminta perbaikan. Perubahan identitas usaha memerlukan peninjauan ulang. |
| Verifikasi investor | Investor mengunggah KTP dan selfie. Status dan permintaan perbaikan tersedia pada halaman KYC. Akses dokumen pemeriksaan dipisahkan dari media toko publik. |
| Membuka pendanaan | Pemilik menetapkan target rupiah pada Profil Toko dan mengaktifkan penerimaan tawaran. Hanya UMKM terverifikasi yang sedang membuka pendanaan tampil di Jelajahi dan dapat dibuka melalui URL detail. Daftar dan kapasitas di detail memeriksa perubahan setiap 15 detik selama tab aktif. Menutup pendanaan tidak menghapus tawaran atau investasi. |
| Pengajuan | Investor terverifikasi mengirim nominal, persentase ekuitas, serta ekspektasi return opsional. Nominal minimal Rp1.000.000, maksimal sisa target setelah kesepakatan; total ekuitas investor maksimal 49%. Satu investor dapat bernegosiasi di beberapa UMKM, tetapi tidak memiliki dua tawaran aktif di UMKM yang sama. |
| Negosiasi dan pembayaran | Penerima dapat menerima, menolak, atau mengubah persyaratan lewat tawaran balik pada ID yang sama. Versi tawaran diperiksa agar formulir lama tidak menyepakati revisi baru. Investor dapat membatalkan tawaran aktif. Kesepakatan mencadangkan nominal dan ekuitas sejak diterima, bukan baru setelah pembayaran. Alur pembayaran dan pencatatan return aktual tetap terpisah dari ekspektasi yang tidak dijamin. |
| Pengawasan dan warna | Laporan Platform admin menampilkan riwayat perubahan beserta waktu, pelaku, nominal, skema, ekspektasi, dan status. Menunggu kuning, Negosiasi biru, Disetujui hijau, Ditolak merah, Dibatalkan abu-abu. Nilai database lama `diterima` tetap dipakai untuk kompatibilitas pembayaran. |

## Database

[Migration penambahan data pendanaan](../database/migrations/2026_12_28_121113_extend_investment_negotiations.php) menambahkan `target_pendanaan` pada profil UMKM, `expected_return`, `proposed_by`, dan `revision` pada tawaran, serta tabel `investment_offer_history`. Tawaran lama disalin sebagai snapshot saat migrasi, tanpa mengarang riwayat sebelumnya. Target yang belum diketahui dibiarkan kosong; pemilik perlu mengisinya supaya tawaran baru dapat diajukan. Rollback otomatis yang akan menghilangkan riwayat tidak disediakan.

Pembuatan dan persetujuan tawaran mengunci baris profil UMKM dalam transaksi sebelum memeriksa kapasitas. Tawaran menunggu atau dalam negosiasi belum mengurangi kapasitas; keputusan persetujuan memeriksa ulang sisa yang tersedia. Kedua pihak tidak dapat menyetujui proposal mereka sendiri. Perubahan tawaran dan penulisan riwayat disimpan dalam transaksi yang sama.

## Pengujian dan batas verifikasi

| Pemeriksaan | Hasil |
| --- | --- |
| Seluruh suite Pest dengan PHP 8.5, ekstensi GD, dan SQLite in-memory | **PASS: 323/323 tes, 1.740 assertions, 0 gagal** |
| Registrasi, dashboard UMKM, KYC admin, pembatasan akses dokumen, Monitor Stok, Laporan Usaha, Chat, dan pembayaran | **PASS** dalam suite di atas |
| Negosiasi dua arah, penolakan revisi kedaluwarsa, kombinasi batas ekuitas/nominal, dan penerimaan tawaran berjalan setelah pendanaan ditutup | **PASS** dalam suite di atas |
| Build aset produksi Vite/Tailwind | **PASS**; hanya pemberitahuan optimasi font opsional |
| Laravel Pint dan pemeriksaan whitespace Git | **PASS** setelah pemformatan |

Koneksi untuk pemeriksaan metadata Azure MySQL tidak berhasil (SQLSTATE HY000); migration **tidak** diterapkan ke Azure. Instalasi produksi, perlombaan antar-koneksi MySQL/InnoDB, konfigurasi storage/web server produksi, dan tampilan interaktif pada browser/perangkat nyata belum diverifikasi. Tidak ada data bisnis dummy yang ditambahkan.

## File dibuat atau dipulihkan

- [app/Http/Controllers/Admin/InvestorKycController.php](../app/Http/Controllers/Admin/InvestorKycController.php)
- [app/Http/Controllers/Admin/UmkmVerificationController.php](../app/Http/Controllers/Admin/UmkmVerificationController.php)
- [app/Http/Controllers/Investor/InvestorKycController.php](../app/Http/Controllers/Investor/InvestorKycController.php)
- [database/migrations/2026_12_28_121113_extend_investment_negotiations.php](../database/migrations/2026_12_28_121113_extend_investment_negotiations.php)
- [resources/views/admin/investor-kyc.blade.php](../resources/views/admin/investor-kyc.blade.php)
- [resources/views/admin/umkm-verification.blade.php](../resources/views/admin/umkm-verification.blade.php)
- [resources/views/components/offer-response.blade.php](../resources/views/components/offer-response.blade.php)
- [resources/views/investor/kyc.blade.php](../resources/views/investor/kyc.blade.php)
- [Laporan ini](./Laporan-Verifikasi-dan-Pendanaan.md)

## File diubah

- [app/Http/Controllers/Admin/AdminDashboardController.php](../app/Http/Controllers/Admin/AdminDashboardController.php)
- [app/Http/Controllers/Admin/AdminNotificationController.php](../app/Http/Controllers/Admin/AdminNotificationController.php)
- [app/Http/Controllers/Admin/PlatformReportController.php](../app/Http/Controllers/Admin/PlatformReportController.php)
- [app/Http/Controllers/Admin/UserManagementController.php](../app/Http/Controllers/Admin/UserManagementController.php)
- [app/Http/Controllers/Auth/AuthController.php](../app/Http/Controllers/Auth/AuthController.php)
- [app/Http/Controllers/Investor/InvestorDashboardController.php](../app/Http/Controllers/Investor/InvestorDashboardController.php)
- [app/Http/Controllers/Investor/InvestorOfferController.php](../app/Http/Controllers/Investor/InvestorOfferController.php)
- [app/Http/Controllers/Investor/InvestorUmkmController.php](../app/Http/Controllers/Investor/InvestorUmkmController.php)
- [app/Http/Controllers/Umkm/StoreSettingsController.php](../app/Http/Controllers/Umkm/StoreSettingsController.php)
- [app/Http/Controllers/Umkm/UmkmDashboardController.php](../app/Http/Controllers/Umkm/UmkmDashboardController.php)
- [app/Http/Requests/Investor/StoreInvestmentOfferRequest.php](../app/Http/Requests/Investor/StoreInvestmentOfferRequest.php)
- [app/Http/Requests/Umkm/UpdateStoreSettingsRequest.php](../app/Http/Requests/Umkm/UpdateStoreSettingsRequest.php)
- [app/Models/InvestmentOffer.php](../app/Models/InvestmentOffer.php)
- [app/Models/InvestorProfile.php](../app/Models/InvestorProfile.php)
- [app/Models/UmkmProfile.php](../app/Models/UmkmProfile.php)
- [app/Providers/AppServiceProvider.php](../app/Providers/AppServiceProvider.php)
- [app/Services/Admin/AdminVerificationService.php](../app/Services/Admin/AdminVerificationService.php)
- [resources/css/app.css](../resources/css/app.css)
- [resources/views/admin/dashboard.blade.php](../resources/views/admin/dashboard.blade.php)
- [resources/views/admin/reports.blade.php](../resources/views/admin/reports.blade.php)
- [resources/views/admin/users.blade.php](../resources/views/admin/users.blade.php)
- [resources/views/auth/partials/register-page.blade.php](../resources/views/auth/partials/register-page.blade.php)
- [resources/views/components/investor-navigation.blade.php](../resources/views/components/investor-navigation.blade.php)
- [resources/views/investor/dashboard.blade.php](../resources/views/investor/dashboard.blade.php)
- [resources/views/investor/explore.blade.php](../resources/views/investor/explore.blade.php)
- [resources/views/investor/offers.blade.php](../resources/views/investor/offers.blade.php)
- [resources/views/investor/umkms/show.blade.php](../resources/views/investor/umkms/show.blade.php)
- [resources/views/layouts/admin.blade.php](../resources/views/layouts/admin.blade.php)
- [resources/views/umkm/management.blade.php](../resources/views/umkm/management.blade.php)
- [resources/views/umkm/partials/store-profile.blade.php](../resources/views/umkm/partials/store-profile.blade.php)
- [routes/web.php](../routes/web.php)
- [tests/Feature/Investor/InvestorAccountTest.php](../tests/Feature/Investor/InvestorAccountTest.php)
- [tests/Feature/Investor/InvestorDashboardTest.php](../tests/Feature/Investor/InvestorDashboardTest.php)
- [tests/Feature/Investor/InvestorOfferManageTest.php](../tests/Feature/Investor/InvestorOfferManageTest.php)
- [tests/Feature/Investor/InvestorOfferSendTest.php](../tests/Feature/Investor/InvestorOfferSendTest.php)
- [tests/Feature/Investor/InvestorUmkmDetailTest.php](../tests/Feature/Investor/InvestorUmkmDetailTest.php)
- [tests/Feature/Auth/RegisterTest.php](../tests/Feature/Auth/RegisterTest.php)
- [tests/Feature/Umkm/UmkmDashboardTest.php](../tests/Feature/Umkm/UmkmDashboardTest.php)
