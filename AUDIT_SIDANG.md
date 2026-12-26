# Audit Keamanan & Alur Bisnis (Persiapan Sidang TA)

Pelacakan temuan kerentanan, celah logika bisnis, dan potensi bug dari alur **Pemesanan → Pembayaran → Jemput → Penugasan Sopir → Pengembalian → Laporan**.

Terakhir diperbarui: **26 Desember 2026**

---

## Ringkasan Progres

- **A. Kritis (4/4 selesai)** ✅
- **B. Tinggi (4/4 selesai)** ✅
- **C. Sedang (4/4 selesai)** ✅
- **D. Customer Mobile (3/3 selesai)** ✅

**Total: 15/15 temuan audit selesai diperbaiki.**

---

## A. Kritis (Prioritas Utama Sidang)

- [x] **A.1 — Bypass Deposit via `jaminan = 3` pada Sewa Lepas Kunci**
  - **Masalah**: Opsi `3` (*Tanpa Jaminan Aset / Dengan Supir*) bisa dipilih meski ada unit lepas kunci (`pakai_supir = 0`), sehingga customer bisa pesan tanpa motor dan Rp 0 deposit.
  - **Perbaikan**:
    - `app/Services/BookingService.php`: menolak `JAMINAN_SUPIR (3)` bila ada item `pakai_supir == 0`.
    - `resources/js/booking.js`: menyembunyikan/menonaktifkan `<option value="3">` otomatis di form web kecuali seluruh unit memakai supir.
  - **Tes**: `tests/Feature/AuditKritisTest.php::test_lepas_kunci_tidak_bisa_memilih_jaminan_tanpa_aset`.

- [x] **A.2 — Booking Multi-Mobil: Mobil ke-2 Terkunci Tidak Bisa Dijemput / Ditugaskan & Bug Observer**
  - **Masalah**: Saat Mobil #1 dijemput, `bookings.status` menjadi `On going (2)`, namun tombol jemput Web & Mobile serta `PenugasanService` mensyaratkan `bookings.status == 1`. Selain itu `BookingDetailObserver` memakai relasi cache `$booking->details` dan mengembalikan status booking ke `Booked` pada kombinasi `Done + Booked`.
  - **Perbaikan**:
    - `app/Observers/BookingDetailObserver.php`: query ulang `details()->pluck('status')` dengan cast `int`; kombinasi `Done + Booked` tetap `On going (2)`.
    - `resources/views/admin/transaksi/index.blade.php` & `mobile_app/lib/screens/admin/pesanan_detail_screen.dart`: syarat tombol jemput cukup unit `Booked` & pesanan tidak `Canceled` (+ tampilkan alasan DP/Deposit/Supir di mobile).
    - `app/Services/PenugasanService.php`: `tawarkan()` dan `terima()` mengizinkan penugasan unit ke-2 selama unit `Booked` dan pesanan tidak `Canceled`.
  - **Tes**: `tests/Feature/AuditKritisTest.php::test_multi_mobil_unit_kedua_tetap_bisa_dijemput_dan_status_booking_tidak_mundur`.

- [x] **A.3 — Konfirmasi Jemput Bisa Jalan pada Sewa Dengan Supir Meski Supir Belum Ditugaskan**
  - **Masalah**: Unit `pakai_supir = 1` bisa dikonfirmasi jemput saat `supir_id` masih `null`, lalu selamanya tidak bisa ditugaskan sopir.
  - **Perbaikan**:
    - `app/Services/JemputService.php`: tambah `lockForUpdate()` di transaksi + blokir jemput jika `$detail->pakai_supir && ! $detail->supir_id` (dan jika booking `Canceled`).
    - `mobile_app/lib/models/admin_model.dart` & `pesanan_detail_screen.dart`: tombol jemput menonaktifkan diri & menampilkan `Jemput (Belum ada sopir)` / `Jemput (Deposit belum lunas)`.
  - **Tes**: `tests/Feature/AuditKritisTest.php::test_jemput_unit_dengan_supir_ditolak_bila_supir_belum_ditugaskan`.

- [x] **A.4 — Mobil Berstatus `Rusak` Tidak Bisa Dipulihkan di Web Admin & Tanpa Cek Pesanan Aktif**
  - **Masalah**: `Admin\MobilController::updateStatus()` menolak status `Rusak (0)` (HTTP 400) sehingga mobil yang dikembalikan rusak terjebak selamanya di Web Admin, dan tidak mengecek pesanan aktif saat mengubah ke `Maintenance`.
  - **Perbaikan**:
    - `app/Http/Controllers/Admin/MobilController.php`: mendukung siklus `Rusak → Maintenance → Tersedia ↔ Maintenance` (atau parameter eksplisit `status`), plus menolak perubahan ke `Maintenance/Rusak` bila masih ada pesanan aktif (`Booked`/`Ongoing`).
    - `resources/views/admin/mobil/index.blade.php`: badge status `Rusak` kini bisa diklik untuk ubah ke `Maintenance`, menggunakan `new_status_code` dari server.
  - **Tes**: `tests/Feature/AuditKritisTest.php::test_web_admin_bisa_memulihkan_mobil_rusak_dan_menolak_maintenance_saat_ada_pesanan_aktif`.

---

## B. Tinggi (Selesai)

- [x] **B.5 — Race Condition & Celah Validasi di `PembayaranService` + Filter `jenis=3` di API Admin**
  - **Masalah**: `verifikasi()`, `tandaiLunas()`, dan `tolak()` memeriksa status di luar transaksi tanpa `lockForUpdate()`; `tolak()` tidak mengecek booking batal dan memakai batas `$awalSewa - 2 jam` pada tagihan non-DP; `verifikasi()` pelunasan tidak mengecek DP lunas; API filter `jenis` hanya `in:1,2`.
  - **Perbaikan**:
    - `app/Services/PembayaranService.php`: seluruh aksi dibungkus `DB::transaction` + `lockForUpdate()`; cek DP lunas di `verifikasi()` pelunasan; cek booking batal & logika jatuh tempo khusus non-DP di `tolak()`; hapus file bukti lama setelah transaksi commit.
    - `app/Http/Controllers/Api/Admin/PembayaranApiController.php`: validasi filter `jenis` diperluas ke `in:1,2,3`.
  - **Tes**: `tests/Feature/AuditTinggiTest.php::test_pembayaran_service_validasi_tolak_batal_verifikasi_pelunasan_dan_filter_deposit`.

- [x] **B.6 — Customer Masih Bisa Self-Cancel Saat DP Menunggu Verifikasi / Deposit Sudah Ditahan**
  - **Masalah**: `canBeCanceledByCustomer()` hanya mengecek DP belum lunas (`!== 1`), sehingga pesanan bisa dibatalkan sendiri saat bukti DP sedang diverifikasi (`2`) atau deposit sudah dibayar/menunggu verifikasi.
  - **Perbaikan**:
    - `app/Models/Booking.php`: `canBeCanceledByCustomer()` menolak self-cancel bila DP atau deposit berstatus `1` (lunas) / `2` (pending) atau `status_deposit == 1`.
    - `app/Http/Controllers/Api/BookingApiController.php`: eager-load `deposit` pada `cancel()` dan perbarui pesan error.
    - `mobile_app/lib/screens/booking/booking_list_screen.dart`: menyembunyikan tombol **Batalkan Booking** sesuai aturan server.
  - **Tes**: `tests/Feature/AuditTinggiTest.php::test_customer_tidak_bisa_self_cancel_saat_dp_pending_atau_deposit_sudah_diajukan`.

- [x] **B.7 — Keamanan Login Google Mobile (`GoogleApiController`)**
  - **Masalah**: Tidak mengecek `$user->aktif`, token tanpa masa berlaku dan tanpa ability, serta user baru via Google punya `email_verified_at = null`.
  - **Perbaikan**:
    - `app/Http/Controllers/Api/GoogleApiController.php`: tambah timeout HTTP 10 detik, cek `email_verified`, blokir akun nonaktif (`! $user->aktif` → `403`), isi `email_verified_at` otomatis, dan terbitkan token dengan ability `['customer']` bermasa berlaku 7 hari.
  - **Tes**: `tests/Feature/AuditTinggiTest.php::test_google_login_menolak_akun_nonaktif_dan_menerbitkan_token_berbatas_waktu`.

- [x] **B.8 — Halaman Web Pengembalian Duplikat Baris & Dropdown Menampilkan Mobil yang Sudah `Done`**
  - **Masalah**: Daftar pengembalian query lewat `Pembayaran::where('jenis', 2)` sehingga duplikat bila ada tagihan denda terpisah, dan dropdown unit menampilkan unit `Done`/`Booked`.
  - **Perbaikan**:
    - `app/Http/Controllers/Admin/PengembalianController.php`, `resources/views/admin/pengembalian/index.blade.php`, `resources/views/admin/pengembalian/show.blade.php`: query berbasis `Booking` yang punya detail `ONGOING` dan dropdown hanya menampilkan unit berstatus `ONGOING` beserta plat nomornya.
  - **Tes**: `tests/Feature/AuditTinggiTest.php::test_halaman_pengembalian_tidak_duplikat_dan_hanya_menampilkan_unit_ongoing`.

---

## C. Sedang (Selesai)

- [x] **C.9 — Upload Bukti Web Customer Selalu Tersimpan sebagai `QRIS` & File Lama Tidak Dihapus**
  - **Masalah**: Upload bukti dari web selalu menyimpan `metode_pembayaran = 3` (QRIS) meski customer memilih tab Transfer Bank Mandiri, dan tidak menghapus bukti lama saat upload ulang.
  - **Perbaikan**:
    - `resources/views/customer/pembayaran/index.blade.php`: menambahkan hidden input `metode_pembayaran` yang otomatis sinkron dengan tab aktif (`2` Transfer / `3` QRIS).
    - `app/Http/Controllers/Customer/PembayaranController.php`: memvalidasi & menyimpan `metode_pembayaran` dari form serta menghapus `$fotoLama` dari `Storage::disk('public')` saat upload ulang.
  - **Tes**: `tests/Feature/AuditSedangTest.php::test_web_upload_bukti_menyimpan_metode_bayar_dan_menghapus_foto_lama`.

- [x] **C.10 — Form Booking Web Mengembalikan JSON Mentah Saat Profil Belum Lengkap**
  - **Masalah**: Submit form HTML biasa saat profil belum lengkap menampilkan layar putih berisi JSON `{"status":"incomplete_profile"}`.
  - **Perbaikan**:
    - `app/Http/Controllers/Customer/BookingController.php`: mengalihkan ke `route('profile.edit')` dengan flash `error` untuk request web biasa (dan tetap mengembalikan JSON 422 bila `wantsJson()`).
  - **Tes**: `tests/Feature/AuditSedangTest.php::test_booking_web_profil_tidak_lengkap_redirect_ke_edit_profil`.

- [x] **C.11 — Angka "Unduh Laporan PDF" Admin Tidak Konsisten dengan "Rekap Bulanan"**
  - **Masalah**: `LaporanController` ikut menghitung pesanan `Canceled` dan tagihan belum dibayar sebagai pendapatan, memakai `DATEDIFF()` (bisa `0` untuk sewa < 24 jam), dan mengecek `supir_id IS NOT NULL` bukan `pakai_supir > 0`.
  - **Perbaikan**:
    - `app/Http/Controllers/Admin/LaporanController.php`: mengecualikan booking & detail `Canceled`, menghitung pendapatan dari pembayaran lunas `jenis IN (1, 2)` (tanpa deposit), memakai kolom `lama_sewa` dan `pakai_supir > 0`, serta *eager-load* `mobil.masterMobil`.
  - **Tes**: `tests/Feature/AuditSedangTest.php::test_laporan_pdf_admin_menghasilkan_pdf_dan_mengecualikan_booking_batal`.

- [x] **C.12 — Lencana *Menunggu Verifikasi* di Dashboard Admin Menghitung Booking yang Sudah Batal**
  - **Masalah**: `Pembayaran::where('status_pembayaran', 2)->count()` di dashboard API, dashboard web, dan sidebar admin tetap menghitung bukti bayar milik pesanan yang sudah dibatalkan.
  - **Perbaikan**:
    - `app/Http/Controllers/Api/Admin/DashboardApiController.php`, `app/Http/Controllers/Admin/DashboardController.php`, dan `resources/views/layouts/admin.blade.php`: menyaring `whereHas('booking', fn ($b) => $b->where('status', '!=', Booking::STATUS_CANCELED))` (termasuk untuk hitungan unit perlu penugasan multi-mobil).
  - **Tes**: `tests/Feature/AuditSedangTest.php::test_badge_menunggu_verifikasi_tidak_menghitung_booking_batal`.

---

## D. Customer Mobile (Selesai)

- [x] **D.13 — `GET /api/mobils/{id}` Tidak Memfilter Mobil Nonaktif / Belum Disetujui**
  - **Masalah**: Daftar mobil memakai `->approved()`, tetapi detail mobil tidak, sehingga unit nonaktif/belum disetujui tetap bisa dilihat lewat ID langsung.
  - **Perbaikan**: `app/Http/Controllers/Api/MobilApiController.php` (`show()` kini memakai `->approved()->findOrFail($id)`).
  - **Tes**: `tests/Feature/AuditSedangTest.php::test_detail_mobil_api_menolak_mobil_nonaktif_dan_profil_menolak_user_nonaktif`.

- [x] **D.14 — Endpoint `/api/me` Tidak Mengecek `$user->aktif` & `PUT /api/me` Tidak Mengembalikan `role`**
  - **Masalah**: Rute profil hanya memakai `auth:sanctum` tanpa cek `$user->aktif`, dan respons `updateProfile()` tidak menyertakan `role`/`role_name`.
  - **Perbaikan**: `app/Http/Controllers/Api/AuthController.php` (menolak user nonaktif dengan `403` pada `me`, `updateProfile`, `changePassword`, serta mengembalikan `role` dan `role_name` pada `updateProfile`).
  - **Tes**: `tests/Feature/AuditSedangTest.php::test_detail_mobil_api_menolak_mobil_nonaktif_dan_profil_menolak_user_nonaktif`.

- [x] **D.15 — Layar Detail Mobil Mobile Memblokir Pemesanan Unit Berstatus `Disewa (3)` untuk Tanggal Lain**
  - **Masalah**: `MobilDetailScreen` mematikan tombol **Pesan Sekarang** saat `status != 1`, padahal aturan server mengizinkan pemesanan tanggal lain untuk unit yang hari ini `Disewa (3)` (hanya `Rusak (0)` & `Maintenance (4)` yang diblokir).
  - **Perbaikan**: `mobile_app/lib/models/mobil_model.dart` (`bisaDipesan => status != 0 && status != 4`) dan `mobile_app/lib/screens/mobil/mobil_detail_screen.dart`.

---

## Catatan Verifikasi
- Saat MySQL aktif, jalankan seluruh suite uji untuk memverifikasi nol regresi:
  ```powershell
  php artisan test --filter="AuditKritisTest|AuditTinggiTest|AuditSedangTest|DepositTest|StaffFlowTest|AdminApiTest|PengembalianRulesTest|BookingApiRulesTest|CancelAndPelunasanTest"
  ```
