# Altarkhis - Sistem Informasi Perizinan & Perpulangan Santri

**Altarkhis** (berasal dari bahasa Arab *Tarkhis* / perizinan) adalah aplikasi web berbasis *Progressive Web App (PWA)* dengan pendekatan *mobile-first* yang dikembangkan untuk mengelola alur perizinan keluar-masuk santri (perpulangan bulanan, libur semester, penjengukan, dan izin khusus) di SMA IHBS Boarding School.

Aplikasi ini terintegrasi secara langsung dengan database master siswa dari sistem **Raportku** (*Shared Database*), namun terisolasi dalam direktori khusus (`/altarkhis`) sehingga berjalan harmonis tanpa mengganggu modul akademik raport.

---

## 🚀 Fitur Utama

1. **Portal Santri & Orang Tua**:
   - Pengajuan izin perpulangan (bulanan, semester, penjengukan, khusus) secara online.
   - Menampilkan QR Code Tiket Perizinan yang sah setelah disetujui.
   - Riwayat status perizinan secara real-time.
2. **Multi-Level Approval (Verifikasi Berjenjang)**:
   - **Musyrif / Wali Asrama**: Memeriksa dan menyetujui tahap awal alasan izin santri di asrama.
   - **Bagian Kesiswaan**: Menyetujui final dan menerbitkan QR Code tiket perpulangan.
3. **Gerbang Digital & Petugas Piket (Gate Scanner)**:
   - Pemindaian QR Code santri saat keluar gerbang (mencatat waktu keluar & validasi anti-double scan per hari).
   - Pemindaian QR Code santri saat kembali ke asrama (mencatat kedatangan tepat waktu / terlambat).
4. **Geofencing Radius Sekolah**:
   - Validasi GPS otomatis saat petugas memindai QR code, memastikan proses scan dilakukan di dalam area lingkungan sekolah.
5. **PWA (Progressive Web App)**:
   - Dapat diinstal di layar utama perangkat mobile (Android/iOS) sebagai aplikasi native yang ringan.

---

## 👥 Peran Pengguna (Roles) & Hak Akses

- **Siswa / Orang Tua (`siswa`)**: Mengajukan izin, melihat status, dan menampilkan QR code tiket.
- **Musyrif / Wali Asrama (`musyrif` / `wali_asrama`)**: Memverifikasi pengajuan izin tahap awal di asrama.
- **Kesiswaan (`kesiswaan`)**: Mengelola periode perizinan, memantau rekap, dan memberikan approval final.
- **Security / Petugas Piket (`security` / `piket`)**: Melakukan pemindaian QR code di gerbang sekolah (keluar dan kembali).
- **Admin / Super Admin (`admin` / `super_admin`)**: Konfigurasi sistem, pengaturan geofencing, manajemen data master.

---

## 🔄 Alur Kerja (Workflow) Perizinan

1. **Pengajuan (Request)**:
   - Santri atau Orang Tua login ke Portal Santri, memilih jenis perizinan (misal: Perpulangan Bulanan), memilih periode yang aktif, mengisi data penjemput dan alasan.
2. **Verifikasi Musyrif**:
   - Musyrif / Wali Asrama memeriksa permohonan santri di bawah bimbingannya dan memberikan persetujuan (*Approved Musyrif*).
3. **Approval Kesiswaan**:
   - Bagian Kesiswaan melakukan review akhir dan menyetujui izin (*Approved Kesiswaan*). Sistem otomatis menghasilkan `qr_token` unik.
4. **Checkout (Keluar Gerbang)**:
   - Saat santri meninggalkan sekolah, petugas Satpam/Piket memindai QR code santri menggunakan kamera perangkat di halaman Scanner Gerbang. Sistem memvalidasi GPS (Geofencing) dan mencatat waktu keluar.
5. **Check-in (Kembali ke Asrama)**:
   - Saat santri kembali ke asrama setelah masa libur/izin selesai, petugas piket memindai kembali QR code untuk mencatat status kedatangan (*Tepat Waktu* / *Terlambat*).

---

## 🛠️ Stack Teknologi

- **Backend**: PHP 8 Native dengan PDO (Prepared Statements aman dari SQL Injection).
- **Frontend**: Tailwind CSS (Custom Soft Pastel Theme & Glassmorphism), Vanilla JavaScript, QR Code Library (`qrcode.min.js`).
- **Database**: MySQL (Berbagi database `db_raport` dengan aplikasi Raportku, dengan tabel tambahan berprefiks `altarkhis_`).
- **Environment**: Laragon / Local Web Server (Apache/Nginx).

---

## ⚙️ Instalasi & Konfigurasi

1. **Clone Repository**:
   Simpan proyek di root web server (misal `d:\laragon\www\raportku23102026`).
2. **Konfigurasi Database**:
   - Pastikan database Raportku (`db_raport`) sudah diimpor.
   - Konfigurasikan file koneksi utama di root `config.php` dan file konfigurasi khusus Altarkhis di `altarkhis/config/db.php`.
   - Tabel `altarkhis_*` akan dibuat otomatis secara idempotent melalui mekanisme migrasi otomatis saat pertama kali diakses.
3. **Akses Aplikasi**:
   - Buka browser dan akses URL: `http://localhost/raportku23102026/altarkhis/`
