-- ============================================================
-- ALTARKHIS — Database Extension Schema
-- Jalankan di database `db_raport` (Sama dengan Raportku)
-- TIDAK MENGUBAH / MENYENTUH tabel bawaan Raportku (aman 100%)
-- ============================================================

-- 1. Tabel Periode / Jadwal Perpulangan & Penjengukan
CREATE TABLE IF NOT EXISTS `altarkhis_periode` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_kegiatan` VARCHAR(150) NOT NULL, -- Contoh: "Perpulangan Bulanan Oktober", "Penjengukan Weekend"
    `jenis` ENUM('penjengukan', 'bulanan', 'semester', 'khusus') NOT NULL DEFAULT 'bulanan',
    `tanggal_mulai` DATE NOT NULL,       -- Contoh: Sabtu / Jumat
    `tanggal_selesai` DATE NOT NULL,     -- Contoh: Minggu
    `batas_kembali_jam` TIME NOT NULL DEFAULT '17:00:00',
    `status` ENUM('aktif', 'ditutup') DEFAULT 'aktif',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Pengajuan Perizinan / Perpulangan Santri
CREATE TABLE IF NOT EXISTS `altarkhis_perizinan` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `siswa_user_id` INT NOT NULL,        -- Merujuk ke id user/siswa di Raportku
    `periode_id` INT NOT NULL,
    `penjemput_nama` VARCHAR(100) NOT NULL,
    `penjemput_hubungan` VARCHAR(50) NOT NULL, -- Ayah, Ibu, Wali, Keluarga
    `penjemput_telp` VARCHAR(20) NOT NULL,
    `status` ENUM('pending', 'approved_musyrif', 'approved_kesiswaan', 'rejected', 'completed') DEFAULT 'pending',
    `catatan_penolakan` TEXT NULL,
    `qr_token` VARCHAR(255) UNIQUE NOT NULL, -- Token unik untuk QR Code dynamic
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`periode_id`) REFERENCES `altarkhis_periode`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Log Scan Gerbang (Keberangkatan & Kepulangan) dengan Rate Limiting
CREATE TABLE IF NOT EXISTS `altarkhis_log_gerbang` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `perizinan_id` INT NOT NULL,
    `tipe_scan` ENUM('keluar', 'kembali') NOT NULL, -- Keluar asrama atau kembali ke asrama
    `waktu_scan` DATETIME NOT NULL,                -- Tanggal dan Jam presisi
    `status_kedisiplinan` ENUM('tepat_waktu', 'terlambat') DEFAULT 'tepat_waktu',
    `security_user_id` INT NOT NULL,               -- Petugas piket / satpam yang scan
    `catatan` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`perizinan_id`) REFERENCES `altarkhis_perizinan`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
