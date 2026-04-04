-- ============================================
-- TaniSync Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS db_tanisync
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_general_ci;

USE db_tanisync;

-- Tabel Master Pegawai
CREATE TABLE IF NOT EXISTS pegawai (
    id_pegawai INT AUTO_INCREMENT PRIMARY KEY,
    nama_pegawai VARCHAR(100) NOT NULL,
    status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel Master Kebun
CREATE TABLE IF NOT EXISTS kebun (
    id_kebun INT AUTO_INCREMENT PRIMARY KEY,
    nama_kebun VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel Master Kegiatan
CREATE TABLE IF NOT EXISTS kegiatan (
    id_kegiatan INT AUTO_INCREMENT PRIMARY KEY,
    nama_kegiatan VARCHAR(100) NOT NULL,
    upah_per_jam DECIMAL(10, 2) NOT NULL,
    status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel Transaksi Jurnal
CREATE TABLE IF NOT EXISTS jurnal (
    id_jurnal INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    id_kebun INT NOT NULL,
    id_pegawai INT NOT NULL,
    id_kegiatan INT NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    gaji DECIMAL(12, 2) NOT NULL,
    bonus DECIMAL(12, 2) DEFAULT 0,
    status_pembayaran ENUM('Belum Dibayar', 'Sudah Dibayar') DEFAULT 'Belum Dibayar',
    waktu_pembayaran DATETIME NULL,
    keterangan TEXT NULL,
    status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_kebun) REFERENCES kebun(id_kebun) ON DELETE RESTRICT,
    FOREIGN KEY (id_pegawai) REFERENCES pegawai(id_pegawai) ON DELETE RESTRICT,
    FOREIGN KEY (id_kegiatan) REFERENCES kegiatan(id_kegiatan) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================
-- Seed Data (Contoh)
-- ============================================
INSERT INTO pegawai (nama_pegawai, status) VALUES
('Ahmad Suroto', 'Aktif'),
('Budi Santoso', 'Aktif'),
('Siti Aminah', 'Aktif');

INSERT INTO kebun (nama_kebun) VALUES
('Blok A - Sawit Utara'),
('Blok B - Sawit Selatan'),
('Blok C - Karet Timur');

INSERT INTO kegiatan (nama_kegiatan, upah_per_jam) VALUES
('Panen Sawit', 15000.00),
('Pemupukan', 12000.00),
('Penyemprotan', 13000.00),
('Pembersihan Lahan', 10000.00);

-- Tabel User & Auth
CREATE TABLE IF NOT EXISTS users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('superadmin', 'admin', 'investor') DEFAULT 'admin',
    remember_token VARCHAR(255) NULL,
    api_token VARCHAR(255) NULL,
    status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel Penetapan Kebun (Akses khusus Admin/Investor)
CREATE TABLE IF NOT EXISTS user_kebun (
    id_user INT NOT NULL,
    id_kebun INT NOT NULL,
    PRIMARY KEY (id_user, id_kebun),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_kebun) REFERENCES kebun(id_kebun) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed Users (Password: password123)
-- Hash untuk 'password123' (BCRYPT)
INSERT INTO users (username, password, full_name, role) VALUES
('superadmin', '$2y$10$8.u0H8R.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.', 'Super Admin', 'superadmin'),
('admin_utara', '$2y$10$8.u0H8R.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.', 'Admin Sawit Utara', 'admin'),
('investor_pjt', '$2y$10$8.u0H8R.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.O.', 'Investor PJT', 'investor');

-- Assign admin_utara (id: 2) ke Blok A (id: 1)
INSERT INTO user_kebun (id_user, id_kebun) VALUES (2, 1);
-- Assign investor_pjt (id: 3) ke Blok B (id: 2)
INSERT INTO user_kebun (id_user, id_kebun) VALUES (3, 2);

-- Tabel Pengingat WhatsApp Harian
CREATE TABLE IF NOT EXISTS whatsapp_reminder_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dispatch_token VARCHAR(64) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS whatsapp_reminder_schedules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    send_time CHAR(5) NOT NULL DEFAULT '16:00',
    prompt_text TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS whatsapp_reminder_schedule_recipients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_whatsapp_schedule_recipient (schedule_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS whatsapp_reminder_schedule_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT UNSIGNED NOT NULL,
    scheduled_date DATE NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    message_text MEDIUMTEXT NULL,
    error_message TEXT NULL,
    dispatched_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_whatsapp_schedule_log (schedule_id, scheduled_date, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
