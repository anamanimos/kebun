# Product Requirements Document (PRD): TaniSync - Aplikasi Pencatatan Pekerja Tani Harian

**Versi:** 1.0  
**Status:** Draf  
**Tanggal:** 30 Maret 2026

---

## 1. Ringkasan Proyek
**TaniSync** adalah aplikasi berbasis web yang dirancang untuk mendigitalisasi proses pencatatan aktivitas harian pekerja tani. Aplikasi ini menggantikan pencatatan manual (Excel) dengan sistem terpusat yang mengelola data pegawai, lokasi kebun, jenis kegiatan, perhitungan jam kerja, upah, bonus, hingga pelacakan status pembayaran secara real-time.

---

## 2. Tujuan & Sasaran
- **Akurasi Penggajian:** Mengotomatiskan perhitungan gaji berdasarkan jam kerja dan tarif kegiatan, dengan tetap memberikan fleksibilitas penyesuaian manual (custom) dan penambahan bonus.
- **Pelacakan Pembayaran:** Memastikan tidak ada pembayaran ganda atau pekerja yang terlewat melalui fitur status dan timestamp pembayaran.
- **Efisiensi UI/UX:** Menyediakan antarmuka dashboard yang modern, cepat, dan responsif agar mudah digunakan oleh admin atau mandor.

---

## 3. Spesifikasi Teknologi
- **Backend Framework:** CodeIgniter 3 (Disesuaikan untuk kompatibilitas PHP 8.x terbaru).
- **Frontend Framework:** Bootstrap 5.
- **Styling (UI/UX):** Kustom CSS dengan gaya Glassmorphism (efek kaca transparan/blur) dan fitur Toggle Light/Dark Mode.
- **Database:** MySQL / MariaDB.
- **Interaktivitas:** JavaScript Vanilla & jQuery (untuk AJAX dan kalkulasi on-the-fly).

---

## 4. Ruang Lingkup & Fitur Utama

### A. Modul Master Data (CRUD)
- **Manajemen Pegawai:** Mengelola data pekerja (Nama, Status Aktif/Nonaktif).
- **Manajemen Kebun:** Mengelola data blok/lokasi area kerja.
- **Manajemen Kegiatan:** Mengelola jenis pekerjaan. Memiliki atribut wajib Upah per Jam sebagai dasar standar perhitungan gaji.

### B. Modul Jurnal Harian (Core Transaction)
Form input transaksi harian dengan field berikut:
- **Tanggal:** Date picker (default hari ini).
- **Kebun, Pegawai, Kegiatan:** Dropdown (relasi ke Master Data).
- **Jam Mulai & Jam Selesai:** Input waktu untuk menghitung durasi kerja.
- **Gaji Dasar:** Angka yang terisi otomatis berdasarkan (`Durasi Kerja * Upah per Jam Kegiatan`), namun bisa diubah (di-override) secara manual.
- **Bonus:** Input nominal tambahan (default: 0).
- **Status Pembayaran:** Dropdown (Belum Dibayar / Sudah Dibayar).
- **Waktu Pembayaran:** Datetime picker yang terisi otomatis dengan waktu saat ini (saat status diubah menjadi Sudah Dibayar).

### C. Modul Laporan & Dashboard
- **Dashboard:** Ringkasan total pekerja aktif hari ini, estimasi total upah (terbayar vs belum terbayar).
- **Laporan Jurnal:** Tabel filterable (berdasarkan tanggal, kebun, status pembayaran).
- **Export Data:** Fitur unduh laporan ke format Excel/PDF.

---

## 5. Struktur Basis Data (Skema SQL)

```sql
-- Tabel Master Pegawai
CREATE TABLE pegawai (
    id_pegawai INT AUTO_INCREMENT PRIMARY KEY,
    nama_pegawai VARCHAR(100) NOT NULL,
    status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif'
);

-- Tabel Master Kebun
CREATE TABLE kebun (
    id_kebun INT AUTO_INCREMENT PRIMARY KEY,
    nama_kebun VARCHAR(100) NOT NULL
);

-- Tabel Master Kegiatan
CREATE TABLE kegiatan (
    id_kegiatan INT AUTO_INCREMENT PRIMARY KEY,
    nama_kegiatan VARCHAR(100) NOT NULL,
    upah_per_jam DECIMAL(10, 2) NOT NULL
);

-- Tabel Transaksi Jurnal
CREATE TABLE jurnal (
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
    FOREIGN KEY (id_kebun) REFERENCES kebun(id_kebun),
    FOREIGN KEY (id_pegawai) REFERENCES pegawai(id_pegawai),
    FOREIGN KEY (id_kegiatan) REFERENCES kegiatan(id_kegiatan)
);
```

---

## 6. Spesifikasi Antarmuka & Logika Bisnis

### A. Konsep Visual (Glassmorphism)
- **Layout Utama:** Terdiri dari Sidebar (kiri), Header (atas, dengan toggle tema), Main Content Area, dan Footer.
- **Elemen Visual:** Menggunakan kombinasi `background: rgba()` semi-transparan dan `backdrop-filter: blur()` pada container (Sidebar, Card Form) yang diletakkan di atas background bergradien.
- **Theming:** Tombol switch (matahari/bulan) yang mengganti atribut `data-bs-theme` pada tag HTML dari `light` ke `dark`.

### B. Logika Form Jurnal (JavaScript)
- **Auto-Calculate Wage:** Saat input Jam Mulai dan Jam Selesai terisi, sistem menghitung selisih jam dan mengalikannya dengan Upah per Jam (diambil via AJAX saat Kegiatan dipilih), lalu menampilkannya di input Gaji.
- **Live Total:** Nilai (Gaji Dasar + Bonus) akan dijumlahkan secara real-time dan ditampilkan di bagian bawah form sebagai Total.
- **Auto-Timestamp Pembayaran:** 
  - Jika dropdown Status Pembayaran dipilih "Sudah Dibayar", input field Waktu Pembayaran otomatis terisi tanggal dan jam saat ini.
  - Jika dikembalikan ke "Belum Dibayar", input field Waktu Pembayaran otomatis dikosongkan (null).

---

## 7. Kebutuhan Non-Fungsional
- **Keamanan:** Implementasi pencegahan SQL Injection dan XSS bawaan dari CodeIgniter 3 Query Builder.
- **Responsivitas:** UI harus dapat beradaptasi saat dibuka melalui perangkat mobile (Sidebar otomatis terlipat/menjadi offcanvas).
