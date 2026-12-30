# Checklist Revisi Dokumen Tugas Akhir & Dokumentasi Proyek

Pelacakan pembaruan naskah Tugas Akhir (`D:\Joki\TA Betrand Alfayedh (revisi).docx`) dan dokumentasi teknis di folder `docs/` agar 100% sinkron dengan sistem terbaru sebelum sidang.

Terakhir diperbarui: **28 Desember 2026**

---

## Ringkasan Progres

- **Prioritas 1 — Kritis / Wajib Sinkron dengan Sistem (10/10)** ✅
- **Prioritas 2 — Menengah / Visual, Alur & Pengujian (3/4)** 🔄 *(tersisa tangkapan layar aplikasi/peramban pada P2.4)*
- **Sinkronisasi Pembaruan 28 Des — Jaminan Sopir, Konfirmasi Berangkat & Kalender (3/3)** ✅
- **Prioritas 3 — Editorial Naskah TA (0/4)** *(dikerjakan sendiri oleh penulis)*

---

## Prioritas 1 — Wajib Diubah (Langsung Bertentangan dengan Sistem Saat Ini)

- [x] **P1.1 — Struktur Tabel `tipe_mobils` (Tabel 3.21 & `docs/erd.md`)**
  - Tambah kolom `nominal_deposit` (`BIGINT UNSIGNED`, default `0`) untuk deposit jaminan per kelas kendaraan (City Car Rp250.000, MPV Rp750.000, SUV Rp1.250.000, Mini Bus Rp1.750.000).
- [x] **P1.2 — Struktur Tabel `bookings` (Tabel 3.25 & `docs/erd.md`)**
  - Perbarui keterangan `jaminan`: `1` KTP, SIM A & Deposit Uang; `2` KTP, Motor & STNK (warga Yogyakarta); `3` Tanpa jaminan aset (khusus dengan sopir).
  - Tambah 3 kolom baru: `nominal_deposit`, `potongan_deposit`, `status_deposit` (`0` tidak ada, `1` ditahan, `2` dikembalikan).
- [x] **P1.3 — Struktur Tabel `pembayarans` (Tabel 3.27 & `docs/erd.md`)**
  - Perbarui keterangan `jenis`: `1` uang muka (DP), `2` pelunasan (termasuk denda), `3` deposit jaminan.
  - Perbarui paragraf pengantar Subbab 3.5 (hal. 85) yang menyebut jenis pembayaran.
- [x] **P1.4 — Gambar ERD (Gambar 3.33 & `docs/erd-diagram/ERD.svg` / `ERD.png`)**
  - Tambahkan 4 kolom baru (`tipe_mobils.nominal_deposit`, `bookings.nominal_deposit`, `bookings.potongan_deposit`, `bookings.status_deposit`) dan perbarui gambar di naskah TA.
- [x] **P1.5 — Aturan Bisnis Utama (Tabel 3.2, hal. 28–30)**
  - Tambah aturan **Jaminan dan Deposit** (per kelas, dibayar lewat aplikasi, dipotong denda lebih dulu, sisanya dikembalikan admin, tidak masuk pendapatan).
  - Perbarui **Pembatalan oleh pengguna**: pelanggan hanya bisa membatalkan bila DP belum dibayar dan deposit belum diajukan/ditahan.
  - Perbarui **Pengambilan kendaraan (jemput)**: wajib DP lunas, deposit lunas (jika opsi deposit), dan sopir sudah ditugaskan (jika sewa dengan sopir).
  - Perbarui **Denda keterlambatan**: memotong deposit ditahan lebih dulu, sisa ditagihkan, dan mengirim surel pemberitahuan denda ke pelanggan.
- [x] **P1.6 — Kebutuhan Nonfungsional (Tabel 3.5, hal. 37)**
  - **Keandalan**: pengiriman surel (invoice PDF, pengingat DP, pembatalan, denda) memakai antrean latar belakang (*Laravel Queue* berbasis basis data).
  - **Kinerja**: batas waktu tunggu aplikasi mobile diperbarui dari 10 detik menjadi **25 detik** (30 detik untuk pembuatan pesanan).
- [x] **P1.7 — Class Diagram & Tanggung Jawab Kelas (Subbab 3.3.3, Gambar 3.7, Tabel 3.14 & 3.15, `docs/class-diagram.md`, `Class-Diagram.png`)**
  - Perbarui entitas `TipeMobil`, `Booking`, `Pembayaran` dan service `BookingService`, `PembayaranService`, `JemputService`, `PengembalianService`, `RekapService` (tambah tren grafik bulanan & pengecualian deposit).
  - Generate ulang `Class-Diagram.png` dan ganti Gambar 3.7 di naskah TA.
- [x] **P1.8 — Jumlah Endpoint RESTful API (Tabel 3.16 hal. 66, Bab V 5.1 hal. 143, `docs/BAHAN_BAB_IV_V.md`)**
  - Perbarui total dari **58 endpoint** (Admin 30) menjadi **59 endpoint** (Admin 31, tambahan pengembalian deposit `PUT /api/admin/bookings/{id}/refund-deposit`).
- [x] **P1.9 — Teknologi yang Digunakan (Tabel 3.7 hal. 40–41 & Tabel 4.2 hal. 93–94)**
  - Tambahkan **Chart.js** (grafik interaktif perbandingan pendapatan bulanan secara offline lewat bundel Vite), **Alpine.js**, serta **Laravel Queue (`database`) & SMTP** pada notifikasi surel.
- [x] **P1.10 — Revisi Bab V 5.2 Saran Poin 6 (hal. 145)**
  - Hapus klaim usang bahwa Laporan PDF masih menghitung pesanan batal dan sistem belum punya grafik; ubah menjadi saran pengembangan yang memang belum ada (filter rentang tanggal pada PDF dan ekspor Excel).

---

## Prioritas 2 — Menengah (Visual, Alur & Pengujian)

- [x] **P2.1 — Kebutuhan Fungsional & Spesifikasi Use Case (Tabel 3.4, Tabel 3.9–3.13, `docs/usecase.md`)**
  - Lengkapi unggah bukti deposit (`KF-08`), grafik perbandingan pendapatan bulanan (`KF-11` & `KF-23`), pemotongan deposit & surel denda (`KF-18`), serta pengembalian deposit oleh admin.
- [x] **P2.2 — Pembaruan Pengujian Black Box (`Abstrak`, `4.1.3`, `4.2`, `5.1`, `docs/PENGUJIAN.md`, `Pengujian_BlackBox.xlsx`)**
  - Tambahkan 8 kasus uji fitur baru (`TC-116`–`TC-123` / `DEP-01..03`, `AUD-01..04`, `GRF-01` → total 178 kasus uji & 29 temuan diperbaiki) dan sinkronkan jumlah tes otomatis (163 tes PHPUnit).
- [x] **P2.3 — Pembaruan Diagram Alur (Flowchart, Sequence & Activity Diagram)**
  - Generate ulang 8 diagram dengan garis ortogonal rapi tanpa tumpang tindih dan pasang langsung ke naskah TA: `Gambar 3.3` (Flowchart Pemesanan), `Gambar 3.4` (Flowchart Pengembalian), `Gambar 3.8` (`SD-7`), `Gambar 3.9` (`SD-13`), `Gambar 3.12` (`SD-18` + lifeline Layanan Surel), `Gambar 3.13` (`AD-7`), `Gambar 3.14` (`AD-13`), dan `Gambar 3.17` (`AD-18`).
- [ ] **P2.4 — Penggantian Tangkapan Layar Bab IV (Sebagian Besar Sudah Terpasang, Tersisa 2 Wajib + 2 Opsional)**
  - **Sudah dipasang (8 gambar)**:
    - Mobile Pelanggan: `Gambar 4.4` (Form Pemesanan dengan jaminan baru + Kalender Visual & Jam), `Gambar 4.5` (Pembayaran Deposit), `Gambar 4.6` kiri (Booking Aktif + tombol Bayar Deposit & Pelunasan).
    - Mobile Sopir: `Gambar 4.18` (Tugas Aktif `Menunggu konfirmasi admin` + kotak petunjuk, disandingkan dengan Riwayat Tugas).
    - Situs Web Admin: `Gambar 4.21` (Dasbor + grafik pendapatan 6 bulan), `Gambar 4.22` (Pesanan Sewa + status deposit & tombol Kembalikan Deposit), `Gambar 4.26` bagian 1 (Unit Mobil + jumlah jadwal booking aktif), `Gambar 4.27` (Rekap Bulanan + grafik pendapatan 12 bulan).
  - **Masih kurang (wajib)**: `Gambar 4.23` (Buat Pesanan Web dengan pilihan jaminan terbaru & aturan sopir), `Gambar 4.24` (Pembayaran Web dengan baris jenis `Deposit`).
  - **Opsional (jika ingin makin lengkap)**: `Gambar 4.3` (Detail Mobil dengan info nominal deposit per kelas), `Gambar 4.9`/`4.12` (Detail Pesanan Admin Mobile dengan tombol `Konfirmasi Berangkat` / status deposit), serta `Gambar 4.25` (Pengembalian Mobil Web dengan pemotongan deposit saat denda).

---

## Sinkronisasi Pembaruan 28 Desember 2026 (Bagian A)

- [x] **A.1 — Aturan Jaminan Sewa Dengan Sopir (`Tabel 3.2`, `Tabel 3.25`, `docs/erd.md`, `docs/usecase.md`)**
  - Disesuaikan: saat opsi **Pakai Sopir** diaktifkan, jaminan otomatis menyisakan 1 pilihan (`KTP, Motor & STNK`, tanpa deposit); kode `3` dicatat sebagai nilai cadangan API yang tetap ditolak untuk lepas kunci.
- [x] **A.2 — Redaksi `Konfirmasi Berangkat` & Petunjuk Tugas Sopir (`Bab IV`)**
  - Disesuaikan pada narasi Pengujian Konfirmasi Jemput, Pesanan Sewa Web Admin, dan Tugas Aktif Sopir: unit dengan sopir berlabel **Konfirmasi Berangkat** (menyebut nama sopir & pelanggan), sedangkan kartu tugas sopir menampilkan status **Menunggu konfirmasi admin** + kotak petunjuk.
- [x] **A.3 — Kalender Visual Jadwal Terisi (`booked_dates`) & Info `X jadwal booking aktif` (`Tabel 3.4 KF-07`, `Bab IV`)**
  - Ditambahkan keterangan pemilih tanggal kalender visual bertanda merah + pilihan jam sederhana (`06:00–22:00`) di Form Pemesanan, serta keterangan jumlah jadwal booking aktif & rinciannya pada Unit Mobil Web Admin.

---

## Prioritas 3 — Editorial Naskah TA

- [ ] **P3.1 — Halaman Cover, Perolehan Gelar & Pengesahan (hal. 1–3)**
  - Periksa NIM `220109` (lengkapi bila masih kurang), perbaiki judul terpotong `N PENGESAHAN` → `HALAMAN PENGESAHAN`, dan lengkapi NIP Pembimbing 1 & 2 (menunggu data NIM/NIP dari penulis).
- [ ] **P3.2 — Subbab 2.5 Flutter (hal. 14)**
  - Perbaiki kalimat *"bagi pelanggan dan sopir"* → *"bagi pelanggan, admin, dan sopir"*.
- [ ] **P3.3 — Penomoran Subbab Bab II & Daftar Isi (hal. 17–18)**
  - Perbaiki `2.10.1 Flowchart` dan `2.10.2 UML` di bawah `2.11 Pemodelan Sistem` menjadi `2.11.1` dan `2.11.2`.
- [ ] **P3.4 — Versi Peramban di Tabel 4.2 (hal. 94)**
  - Cek ulang penulisan `Google Chrome 157` agar sesuai versi yang dipakai.
