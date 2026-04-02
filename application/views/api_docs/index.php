<div class="row">
    <div class="col-12">
        <div class="ts-card mb-4" style="border-top: 4px solid var(--primary);">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="ts-stat-icon purple shadow-sm">
                    <i class="bi bi-file-earmark-code"></i>
                </div>
                <div>
                    <h2 class="mb-1" style="font-weight: 800; font-size: 1.8rem; letter-spacing: -0.03em;">TaniSync API <span class="badge bg-primary-subtle text-primary border rounded-pill" style="font-size:0.8rem; font-weight:700;">v1.0.0</span></h2>
                    <p class="text-secondary mb-0">Dokumentasi integrasi endpoint internal yang disediakan oleh sistem TaniSync untuk pengolahan data otomatis (AI) maupun manual.</p>
                </div>
            </div>
            <div class="alert alert-warning border text-warning d-flex align-items-center gap-2" style="background: rgba(245, 158, 11, 0.05); font-size: 0.85rem;">
                <i class="bi bi-shield-lock-fill"></i>
                <span><strong>Catatan Autentikasi:</strong> Seluruh API saat ini bersifat internal dan menggunakan autentikasi Sesi (Cookies) CodeIgniter. Tidak dibutuhkan Bearer Token tambahan selama Anda mengakses ini dari antarmuka Web TaniSync.</span>
            </div>
        </div>

        <h5 class="fw-bold mb-3 ms-1" style="color: var(--text-primary);">Jurnal Transaksi</h5>
        
        <!-- Accordion untuk Endpoint -->
        <div class="accordion ts-accordion-glass" id="apiAccordion">
            <!-- Endpoint 1: store_ai -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseStoreAi" aria-expanded="false" aria-controls="collapseStoreAi">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge success rounded-pill px-3 py-1 text-uppercase" style="font-size: 0.75rem; letter-spacing:1px;">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/jurnal/store_ai</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Simpan jurnal terdeteksi secara otomatis via AI</span>
                        </div>
                    </button>
                </h2>
                <div id="collapseStoreAi" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Proses injeksi data cepat (Quick-Save) hasil konfirmasi AI ke dalam log Jurnal Harian. Endpoint ini membutuhkan Data ID yang otentik.
                        </div>

                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters (Form Data / POST)</h6>
                        <div class="ts-table-container">
                            <table class="table table-borderless table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th width="20%">Parameter</th>
                                        <th width="15%">Data Type</th>
                                        <th width="65%">Deskripsi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><span class="fw-bold font-monospace">id_pegawai</span><span class="text-danger ms-1">*</span></td>
                                        <td><span class="badge bg-secondary-subtle text-secondary border">integer</span></td>
                                        <td>ID unik Karyawan yang melakukan kegiatan. <br><small class="text-muted">Harus valid dengan referensi master pegawai.</small></td>
                                    </tr>
                                    <tr>
                                        <td><span class="fw-bold font-monospace">id_kebun</span><span class="text-danger ms-1">*</span></td>
                                        <td><span class="badge bg-secondary-subtle text-secondary border">integer</span></td>
                                        <td>ID lokasi kebun atau blok pekerjaaan.</td>
                                    </tr>
                                    <tr>
                                        <td><span class="fw-bold font-monospace">id_kegiatan</span><span class="text-danger ms-1">*</span></td>
                                        <td><span class="badge bg-secondary-subtle text-secondary border">integer</span></td>
                                        <td>ID referensi aktivitas (contoh: Panen, Pemupukan).</td>
                                    </tr>
                                    <tr>
                                        <td><span class="fw-bold font-monospace">tanggal</span></td>
                                        <td><span class="badge bg-secondary-subtle text-secondary border">string (date)</span></td>
                                        <td>Tanggal aktivitas dengan format standar <code>YYYY-MM-DD</code>. <br><small class="text-muted">Nilai Default: <code>Hari ini (waktu server)</code></small></td>
                                    </tr>
                                    <tr>
                                        <td><span class="fw-bold font-monospace">jam_mulai</span></td>
                                        <td><span class="badge bg-secondary-subtle text-secondary border">string (time)</span></td>
                                        <td>Waktu dimulainya pekerjaan format <code>HH:MM</code>. (Default <code>08:00</code>)</td>
                                    </tr>
                                    <tr>
                                        <td><span class="fw-bold font-monospace">jam_selesai</span></td>
                                        <td><span class="badge bg-secondary-subtle text-secondary border">string (time)</span></td>
                                        <td>Waktu selesainya pekerjaan format <code>HH:MM</code>. (Default <code>16:00</code>)</td>
                                    </tr>
                                    <tr>
                                        <td><span class="fw-bold font-monospace">gaji</span></td>
                                        <td><span class="badge bg-secondary-subtle text-secondary border">numeric</span></td>
                                        <td>Pemberian upah dasar pekerjaan. (Default <code>0</code>)</td>
                                    </tr>
                                    <tr>
                                        <td><span class="fw-bold font-monospace">bonus</span></td>
                                        <td><span class="badge bg-secondary-subtle text-secondary border">numeric</span></td>
                                        <td>Penambahan insentif lembur/target. (Default <code>0</code>)</td>
                                    </tr>
                                    <tr>
                                        <td><span class="fw-bold font-monospace">keterangan</span></td>
                                        <td><span class="badge bg-secondary-subtle text-secondary border">string (text)</span></td>
                                        <td>Catatan tambahan atau deskripsi aktivitas. (Opsional)</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="row mt-4">
                            <div class="col-md-6">
                                <h6 class="fw-bold mb-3 text-success">Example JSON Response (Code 200)</h6>
                                <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{
  "status": "success",
  "message": "Jurnal berhasil disimpan via AI",
  "id": 142
}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="fw-bold mb-3 text-danger mt-4 mt-md-0">Example Error Response (Code 400 Validation)</h6>
                                <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--danger); overflow-x: auto;">
{
  "status": "error",
  "message": "Kebun tidak ditemukan (ID: 99)."
}
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Endpoint: Auth Login -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAuth" aria-expanded="false" aria-controls="collapseAuth">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge success rounded-pill px-3 py-1 text-uppercase" style="font-size: 0.75rem; letter-spacing:1px;">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/auth/login</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Mendapatkan Bearer Token Access</span>
                        </div>
                    </button>
                </h2>
                <div id="collapseAuth" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Autentikasi kredensial pengguna (email/username & password) untuk mendapatkan Token Bearer yang akan digunakan di header <code>Authorization: Bearer <token></code> pada request API berikutnya.
                        </div>
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters</h6>
                        <div class="ts-table-container">
                            <table class="table table-borderless table-hover mb-0">
                                <thead>
                                    <tr><th width="20%">Parameter</th><th width="15%">Type</th><th width="65%">Deskripsi</th></tr>
                                </thead>
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">username</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Username login.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">password</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Kata sandi.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Jurnal berhasil diperbarui" }</div>
                    </div>
                </div>
            </div>

            <hr class="my-4" style="border-color: var(--glass-border);">
            <h5 class="fw-bold mb-3 ms-1" style="color: var(--text-primary);">Manajemen Eksternal</h5>

            <!-- BATCH: Jurnal Harian -->
            
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colJurnalGet">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge rounded-pill px-3 py-1 text-uppercase bg-primary text-white border-0" style="font-size: 0.75rem; letter-spacing:1px;">GET</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/jurnal</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Melihat seluruh aktivitas tercatat dengan filter</span>
                        </div>
                    </button>
                </h2>
                <div id="colJurnalGet" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Menampilkan daftar jurnal aktif. Anda dapat menggunakan parameter berikut untuk melakukan filter data.
                        </div>
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Query Parameters (Filter Opsional)</h6>
                        <div class="ts-table-container mb-4">
                            <table class="table table-borderless table-hover mb-0">
                                <thead><tr><th width="20%">Parameter</th><th width="15%">Type</th><th width="65%">Deskripsi</th></tr></thead>
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">start_date</span></td><td><span class="badge bg-secondary-subtle text-secondary border">date</span></td><td>Tanggal mulai (YYYY-MM-DD).</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">end_date</span></td><td><span class="badge bg-secondary-subtle text-secondary border">date</span></td><td>Tanggal akhir (YYYY-MM-DD).</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">id_pegawai</span></td><td><span class="badge bg-secondary-subtle text-secondary border">number</span></td><td>ID pegawai spesifik.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">id_kebun</span></td><td><span class="badge bg-secondary-subtle text-secondary border">number</span></td><td>ID kebun spesifik.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">id_kegiatan</span></td><td><span class="badge bg-secondary-subtle text-secondary border">number</span></td><td>ID kegiatan spesifik.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Example JSON Response (Code 200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{
  "status": "success",
  "count": 1,
  "data": [
    { "id_jurnal": "1", "tanggal": "2024-04-02", "id_kebun": "1", "id_pegawai": "1", "id_kegiatan": "1", "gaji": "150000", "bonus": "0", "status": "Aktif" }
  ]
}</div>
                    </div>
                </div>
            </div>

            <!-- Endpoint: Jurnal Create -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colJurnalCreate">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge success rounded-pill px-3 py-1 text-uppercase" style="font-size: 0.75rem; letter-spacing:1px;">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/jurnal/create</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Membuat data jurnal baru</span>
                        </div>
                    </button>
                </h2>
                <div id="colJurnalCreate" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters</h6>
                        <div class="ts-table-container mb-4">
                            <table class="table table-borderless table-hover mb-0">
                                <thead><tr><th width="20%">Parameter</th><th width="15%">Type</th><th width="65%">Deskripsi</th></tr></thead>
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">tanggal</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">date</span></td><td>Format YYYY-MM-DD.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">id_kebun</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">number</span></td><td>ID Kebun Terkait.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">id_pegawai</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">number</span></td><td>ID Pegawai Eksekutor.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">id_kegiatan</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">number</span></td><td>ID Jenis Pekerjaan.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">jam_mulai</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">time</span></td><td>Waktu Mulai Kerja (contoh 08:00).</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">jam_selesai</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">time</span></td><td>Waktu Akhir Kerja (contoh 16:00).</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">gaji</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">number</span></td><td>Nominal gaji yang diberikan.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">bonus</span></td><td><span class="badge bg-secondary-subtle text-secondary border">number</span></td><td>Bonus tambahan jika ada. Default 0.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">keterangan</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td><span class="badge bg-primary me-1">NEW</span> Laporan detail/catatan tambahan.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Jurnal berhasil diperbarui" }</div>
                    </div>
                </div>
            </div>

            <!-- Endpoint: Jurnal Update -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colJurnalUpdate">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge warning rounded-pill px-3 py-1 text-uppercase bg-warning text-dark border-0" style="font-size: 0.75rem; letter-spacing:1px;">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/jurnal/update/{id}</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Mengubah data log harian</span>
                        </div>
                    </button>
                </h2>
                <div id="colJurnalUpdate" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Proses <i>PATCH</i>/<i>PUT</i> parameter parsial. Semua elemen dari <code>jam_mulai</code>, <code>id_kebun</code>, <code>gaji</code>, hingga <code>keterangan</code> dapat dimutakhirkan.
                        </div>
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters (Opsional)</h6>
                        <div class="ts-table-container mb-4">
                            <table class="table table-borderless table-hover mb-0">
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">id_kebun</span></td><td><span class="badge bg-secondary-subtle text-secondary border">number</span></td><td>Pindah lokasi lahan.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">jam_mulai</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Contoh <code>10:00</code>.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">keterangan</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Komentar baru.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">status_pembayaran</span></td><td><span class="badge bg-secondary-subtle text-secondary border">enum</span></td><td><code>Sudah Dibayar</code> atau <code>Belum Dibayar</code>. Transisi ke "Sudah Dibayar" secara otomatis menset kolom <code>waktu_pembayaran</code> ke <i>timestamp</i> saat ini.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Jurnal berhasil diperbarui" }</div>
                    </div>
                </div>
            </div>

            <!-- DELETE /api/jurnal/delete/{id} -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colJurnalDelete">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge danger rounded-pill px-3 py-1 text-uppercase bg-danger text-white border-0" style="font-size: 0.75rem; letter-spacing:1px;">DELETE</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/jurnal/delete/{id}</span>
                        </div>
                    </button>
                </h2>
                <div id="colJurnalDelete" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Pembatalan laporan jurnal secara aman (*Soft-Delete*). Menyebabkan Jurnal ini menghilang dari laporan pengeluaran Dashboard.
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Jurnal berhasil dihapus (soft delete)" }</div>
                    </div>
                </div>
            </div>

            <!-- BATCH: Master Pegawai -->
            <h5 class="fw-bold mb-3 mt-4 ms-1" style="color: var(--text-primary);">Master Pegawai</h5>
            
            <!-- GET /api/pegawai -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colPegawaiGet">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge rounded-pill px-3 py-1 text-uppercase bg-primary text-white border-0" style="font-size: 0.75rem; letter-spacing:1px;">GET</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/pegawai</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Daftar seluruh pegawai aktif</span>
                        </div>
                    </button>
                </h2>
                <div id="colPegawaiGet" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Menarik semua entitas pegawai yang memiliki status <code>Aktif</code>. Membutuhkan Bearer Token.
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Example JSON Response (Code 200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{
  "status": "success",
  "data": [
    { "id_pegawai": "1", "nama_pegawai": "Sutanto", "status": "Aktif" },
    { "id_pegawai": "2", "nama_pegawai": "Budi", "status": "Aktif" }
  ]
}</div>
                    </div>
                </div>
            </div>

            <!-- POST /api/pegawai/create -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colPegawaiCreate">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge success rounded-pill px-3 py-1 text-uppercase" style="font-size: 0.75rem; letter-spacing:1px;">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/pegawai/create</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Tambah data pegawai baru</span>
                        </div>
                    </button>
                </h2>
                <div id="colPegawaiCreate" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters</h6>
                        <div class="ts-table-container mb-4">
                            <table class="table table-borderless table-hover mb-0">
                                <thead><tr><th width="20%">Parameter</th><th width="15%">Type</th><th width="65%">Deskripsi</th></tr></thead>
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">nama_pegawai</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Nama lengkap pekerja.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (201)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Pegawai berhasil dibuat", "data": {"id_pegawai": 15} }</div>
                    </div>
                </div>
            </div>

            <!-- POST /api/pegawai/update/{id} -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colPegawaiUpdate">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge warning rounded-pill px-3 py-1 text-uppercase bg-warning text-dark border-0" style="font-size: 0.75rem; letter-spacing:1px;">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/pegawai/update/{id}</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Edit nama pegawai</span>
                        </div>
                    </button>
                </h2>
                <div id="colPegawaiUpdate" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters</h6>
                        <div class="ts-table-container mb-4">
                            <table class="table table-borderless table-hover mb-0">
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">nama_pegawai</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Nama lengkap pekerja yang baru.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Jurnal berhasil diperbarui" }</div>
                    </div>
                </div>
            </div>

            <!-- DELETE /api/pegawai/delete/{id} -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colPegawaiDelete">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge danger rounded-pill px-3 py-1 text-uppercase bg-danger text-white border-0" style="font-size: 0.75rem; letter-spacing:1px;">DELETE</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/pegawai/delete/{id}</span>
                        </div>
                    </button>
                </h2>
                <div id="colPegawaiDelete" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Merubah kolom status entitas tersebut menjadi "Nonaktif". Parameter <code>id</code> disisipkan langsung di URL eksekusi.
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Pegawai berhasil dihapus (soft delete)" }</div>
                    </div>
                </div>
            </div>

            <!-- BATCH: Master Kebun -->
            <h5 class="fw-bold mb-3 mt-4 ms-1" style="color: var(--text-primary);">Master Kebun</h5>
            
            <!-- GET /api/kebun -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colKebunGet">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge rounded-pill px-3 py-1 text-uppercase bg-primary text-white border-0" style="font-size: 0.75rem; letter-spacing:1px;">GET</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/kebun</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Daftar lahan aktif</span>
                        </div>
                    </button>
                </h2>
                <div id="colKebunGet" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Menarik semua entitas kebun yang memiliki status <code>Aktif</code>. Membutuhkan Bearer Token.
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Example JSON Response (Code 200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{  "status": "success",  "data": [ { "id_kebun": "1", "nama_kebun": "Blok A", "status": "Aktif" } ] }</div>
                    </div>
                </div>
            </div>

            <!-- POST /api/kebun/create -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colKebunCreate">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge success rounded-pill px-3 py-1 text-uppercase" style="font-size: 0.75rem; letter-spacing:1px;">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/kebun/create</span>
                        </div>
                    </button>
                </h2>
                <div id="colKebunCreate" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters</h6>
                        <div class="ts-table-container mb-4">
                            <table class="table table-borderless table-hover mb-0">
                                <thead><tr><th width="20%">Parameter</th><th width="15%">Type</th><th width="65%">Deskripsi</th></tr></thead>
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">nama_kebun</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Nama lahan / blok.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Jurnal berhasil diperbarui" }</div>
                    </div>
                </div>
            </div>

            <!-- POST /api/kebun/update/{id} -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colKebunUpdate">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge warning rounded-pill px-3 py-1 text-uppercase bg-warning text-dark border-0" style="font-size: 0.75rem; letter-spacing:1px;">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/kebun/update/{id}</span>
                        </div>
                    </button>
                </h2>
                <div id="colKebunUpdate" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters</h6>
                        <div class="ts-table-container mb-4">
                            <table class="table table-borderless table-hover mb-0">
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">nama_kebun</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Nama Lahan yang baru.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Jurnal berhasil diperbarui" }</div>
                    </div>
                </div>
            </div>

            <!-- DELETE /api/kebun/delete/{id} -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colKebunDelete">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge danger rounded-pill px-3 py-1 text-uppercase bg-danger text-white border-0" style="font-size: 0.75rem; letter-spacing:1px;">DELETE</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/kebun/delete/{id}</span>
                        </div>
                    </button>
                </h2>
                <div id="colKebunDelete" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Merubah status kebun tersebut menjadi "Nonaktif". Parameter <code>id</code> disisipkan langsung di URL eksekusi.
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Kebun berhasil dihapus (soft delete)" }</div>
                    </div>
                </div>
            </div>

            <!-- BATCH: Master User -->
            <h5 class="fw-bold mb-3 mt-4 ms-1" style="color: var(--text-primary);">Master User</h5>
            <div class="alert alert-danger px-3 py-2 mb-3" style="font-size: 0.85rem;"><i class="bi bi-shield-x"></i> Memerlukan Token dengan hak akses Superadmin atau Admin.</div>
            
            <!-- GET /api/user -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colUserGet">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge rounded-pill px-3 py-1 text-uppercase bg-primary text-white border-0" style="font-size: 0.75rem; letter-spacing:1px;">GET</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/user</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Daftar seluruh user aktif</span>
                        </div>
                    </button>
                </h2>
                <div id="colUserGet" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Menarik entitas pengguna aktif di dalam sistem.
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Example JSON Response (Code 200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{
  "status": "success",
  "data": [
    { "id_user": "1", "username": "admin1", "full_name": "Dimas", "role": "admin", "created_at": "2024-03-24 10:20:00" },
    { "id_user": "2", "username": "sugeng.h", "full_name": "Sugeng Haryo", "role": "investor", "created_at": "2024-05-18 12:15:00" }
  ]
}</div>
                    </div>
                </div>
            </div>

            <!-- POST /api/user/create -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colUserCreate">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge success rounded-pill px-3 py-1 text-uppercase" style="font-size: 0.75rem; letter-spacing:1px;">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/user/create</span>
                        </div>
                    </button>
                </h2>
                <div id="colUserCreate" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters</h6>
                        <div class="ts-table-container mb-4">
                            <table class="table table-borderless table-hover mb-0">
                                <thead><tr><th width="20%">Parameter</th><th width="15%">Type</th><th width="65%">Deskripsi</th></tr></thead>
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">username</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Username login. Harus unik.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">password</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Kata sandi baru pengguna.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">full_name</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Nama lengkap pengguna.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">role</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Peran akses: <code>superadmin</code>, <code>admin</code>, atau <code>investor</code>.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Jurnal berhasil diperbarui" }</div>
                    </div>
                </div>
            </div>

            <!-- POST /api/user/update/{id} -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colUserUpdate">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge warning rounded-pill px-3 py-1 text-uppercase bg-warning text-dark border-0" style="font-size: 0.75rem; letter-spacing:1px;">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/user/update/{id}</span>
                        </div>
                    </button>
                </h2>
                <div id="colUserUpdate" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Semua parameter bersifat opsional saat proses update.
                        </div>
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters (Opsional)</h6>
                        <div class="ts-table-container mb-4">
                            <table class="table table-borderless table-hover mb-0">
                                <thead><tr><th width="20%">Parameter</th><th width="15%">Type</th><th width="65%">Deskripsi</th></tr></thead>
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">username</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Perubahan username (Wajib unik).</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">password</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Ganti kata sandi. Kosongkan jika tidak diganti.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">full_name</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Nama lengkap pengguna baru.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">role</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Peran otorisasi baru pengguna.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Jurnal berhasil diperbarui" }</div>
                    </div>
                </div>
            </div>

            <!-- DELETE /api/user/delete/{id} -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colUserDelete">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge danger rounded-pill px-3 py-1 text-uppercase bg-danger text-white border-0" style="font-size: 0.75rem; letter-spacing:1px;">DELETE</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/user/delete/{id}</span>
                        </div>
                    </button>
                </h2>
                <div id="colUserDelete" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Membekukan dan me<em>-logout</em>-kan paksa akun tersebut. Akun yang digunakan sebagai token eksekutor (diri sendiri) tidak dapat dihancurkan dengan perintah ini.
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "User berhasil dihapus (soft delete)" }</div>
                    </div>
                </div>
            </div>

            <hr class="my-4" style="border-color: var(--glass-border);">
            <!-- BATCH: Konfigurasi AI -->
            <h5 class="fw-bold mb-3 mt-4 ms-1" style="color: var(--text-primary);">Konfigurasi AI</h5>
            <div class="alert alert-danger px-3 py-2 mb-3" style="font-size: 0.85rem;"><i class="bi bi-shield-x"></i> Khusus Superadmin. Endpoint ini mengelola profil provider dan model AI.</div>
            
            <!-- GET /api/ai -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colAiGet">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge rounded-pill px-3 py-1 text-uppercase bg-primary text-white border-0" style="font-size: 0.75rem; letter-spacing:1px;">GET</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/ai</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Daftar semua profil AI</span>
                        </div>
                    </button>
                </h2>
                <div id="colAiGet" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Menampilkan semua profil konfigurasi AI yang terdaftar. Kolom <code>api_key</code> disembunyikan dari response untuk keamanan.
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Example JSON Response (Code 200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{
  "status": "success",
  "data": [
    { "id": "1", "profile_name": "Groq LLaMA", "provider_type": "groq", "api_base_url": "https://api.groq.com/openai/v1", "model_name": "llama3-70b-8192", "is_active": "1" },
    { "id": "2", "profile_name": "OpenAI GPT-4", "provider_type": "openai", "api_base_url": "https://api.openai.com/v1", "model_name": "gpt-4o", "is_active": "0" }
  ]
}</div>
                    </div>
                </div>
            </div>

            <!-- POST /api/ai/create -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colAiCreate">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge success rounded-pill px-3 py-1 text-uppercase" style="font-size: 0.75rem; letter-spacing:1px;">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/ai/create</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Tambah profil AI baru</span>
                        </div>
                    </button>
                </h2>
                <div id="colAiCreate" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters</h6>
                        <div class="ts-table-container mb-4">
                            <table class="table table-borderless table-hover mb-0">
                                <thead><tr><th width="20%">Parameter</th><th width="15%">Type</th><th width="65%">Deskripsi</th></tr></thead>
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">profile_name</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Nama profil (contoh: "Groq LLaMA 3").</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">provider_type</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Nama vendor AI (contoh: "groq", "openai").</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">api_base_url</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string (url)</span></td><td>Base URL endpoint AI. Contoh: <code>https://api.groq.com/openai/v1</code></td></tr>
                                    <tr><td><span class="fw-bold font-monospace">api_key</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>API Key rahasia autentikasi provider.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">model_name</span><span class="text-danger ms-1">*</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Nama model (contoh: "llama3-70b-8192").</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">is_active</span></td><td><span class="badge bg-secondary-subtle text-secondary border">boolean</span></td><td>Jika <code>1</code>, profil lain akan otomatis dinonaktifkan. Default <code>0</code>.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (201)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Konfigurasi AI berhasil dibuat", "data": {"id": 3} }</div>
                    </div>
                </div>
            </div>

            <!-- POST /api/ai/update/{id} -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colAiUpdate">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge warning rounded-pill px-3 py-1 text-uppercase bg-warning text-dark border-0" style="font-size: 0.75rem; letter-spacing:1px;">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/ai/update/{id}</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Edit profil AI</span>
                        </div>
                    </button>
                </h2>
                <div id="colAiUpdate" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Semua parameter bersifat opsional. Jika <code>is_active</code> dikirim dengan nilai <code>1</code>, profil lain akan otomatis di-nonaktifkan.
                        </div>
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters (Opsional)</h6>
                        <div class="ts-table-container mb-4">
                            <table class="table table-borderless table-hover mb-0">
                                <thead><tr><th width="20%">Parameter</th><th width="15%">Type</th><th width="65%">Deskripsi</th></tr></thead>
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">profile_name</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Nama profil baru.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">provider_type</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Vendor AI baru.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">api_base_url</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Base URL baru.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">api_key</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>API Key baru.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">model_name</span></td><td><span class="badge bg-secondary-subtle text-secondary border">string</span></td><td>Model baru.</td></tr>
                                    <tr><td><span class="fw-bold font-monospace">is_active</span></td><td><span class="badge bg-secondary-subtle text-secondary border">boolean</span></td><td>Aktifkan (<code>1</code>) atau nonaktifkan (<code>0</code>) profil.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Konfigurasi AI berhasil diperbarui" }</div>
                    </div>
                </div>
            </div>

            <!-- DELETE /api/ai/delete/{id} -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colAiDelete">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge danger rounded-pill px-3 py-1 text-uppercase bg-danger text-white border-0" style="font-size: 0.75rem; letter-spacing:1px;">DELETE</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/ai/delete/{id}</span>
                        </div>
                    </button>
                </h2>
                <div id="colAiDelete" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Menghapus profil AI secara permanen. <strong class="text-danger">Profil yang sedang aktif (<code>is_active = 1</code>) tidak dapat dihapus</strong> — Anda harus mengaktifkan profil lain terlebih dahulu.
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response (200)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{ "status": "success", "message": "Konfigurasi AI berhasil dihapus" }</div>
                    </div>
                </div>
            </div>

            <!-- POST /api/ai/test -->
            <div class="accordion-item mb-3 ts-api-card">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed px-3 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#colAiTest">
                        <div class="d-flex align-items-center w-100 gap-3">
                            <span class="ts-badge rounded-pill px-3 py-1 text-uppercase text-white border-0" style="font-size: 0.75rem; letter-spacing:1px; background: linear-gradient(135deg, #6366f1, #8b5cf6);">POST</span>
                            <span class="fw-bold fs-6 font-monospace" style="color: var(--text-primary);">/api/ai/test</span>
                            <span class="text-muted small ms-2 d-none d-md-block">- Test koneksi ke provider AI</span>
                        </div>
                    </button>
                </h2>
                <div id="colAiTest" class="accordion-collapse collapse" data-bs-parent="#apiAccordion">
                    <div class="accordion-body px-4 py-4 pt-1">
                        <div class="mb-4 text-secondary" style="font-size: 0.9rem;">
                            Mengirim pesan tes sederhana ke provider AI untuk memverifikasi bahwa API Key, Base URL, dan Model yang dikonfigurasi dapat merespons dengan benar.
                        </div>
                        <h6 class="fw-bold mb-3" style="color: var(--text-primary);">Request Parameters (Opsional)</h6>
                        <div class="ts-table-container mb-4">
                            <table class="table table-borderless table-hover mb-0">
                                <thead><tr><th width="20%">Parameter</th><th width="15%">Type</th><th width="65%">Deskripsi</th></tr></thead>
                                <tbody>
                                    <tr><td><span class="fw-bold font-monospace">id</span></td><td><span class="badge bg-secondary-subtle text-secondary border">number</span></td><td>ID profil AI yang ingin diuji. Jika kosong, akan menggunakan profil yang sedang aktif.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <h6 class="fw-bold mb-3 text-success">Response Sukses (200)</h6>
                        <div class="p-3 rounded ts-code-block mb-3" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--success); overflow-x: auto;">
{
  "status": "success",
  "message": "Koneksi berhasil!",
  "profile": "Groq LLaMA",
  "provider": "groq",
  "model": "llama3-70b-8192",
  "ai_reply": "Koneksi berhasil!"
}</div>
                        <h6 class="fw-bold mb-3 text-danger">Response Gagal (502)</h6>
                        <div class="p-3 rounded ts-code-block" style="background: var(--bg-body); border: 1px solid var(--glass-border); font-family: monospace; font-size: 0.85rem; color: var(--danger); overflow-x: auto;">
{ "status": "error", "message": "Provider merespons dengan error (HTTP 401): Invalid API Key" }</div>
                    </div>
                </div>
            </div>

        </div> <!-- /.accordion -->

    </div>
</div>

<style>
/* Glassmorphism Swagger Overrides */
.ts-api-card {
    background: var(--glass-bg);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border: 1px solid var(--glass-border);
    border-radius: var(--radius-md) !important;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
}

.ts-accordion-glass .accordion-button {
    background: transparent !important;
    border: none;
    box-shadow: none;
    color: var(--text-primary);
}

.ts-accordion-glass .accordion-button:not(.collapsed) {
    background: rgba(0,0,0,0.02) !important;
    border-bottom: 1px solid var(--glass-border);
}

[data-bs-theme="dark"] .ts-accordion-glass .accordion-button:not(.collapsed) {
    background: rgba(255,255,255,0.02) !important;
}

.ts-code-block {
    white-space: pre-wrap;
    word-break: break-all;
}

.ts-accordion-glass .accordion-body {
    background: transparent;
}
</style>
