<?php
$reminder_preview_schedules = array_slice($reminder_overview['schedules'] ?? [], 0, 4);
$page_bootstrap = [
    'gateway' => $gateway,
    'deviceLabel' => $device_label,
    'deviceId' => $device_id,
    'statusInfo' => $status_info,
    'initialError' => $initial_error,
    'qrMeta' => $qr_meta,
    'webhookUrl' => $webhook_url,
];
?>

<div class="row g-3 mb-4">
  <div class="col-xl-3 col-sm-6">
    <div class="ts-stat-card delay-1">
      <div class="ts-stat-icon purple">
        <i class="bi bi-whatsapp"></i>
      </div>
      <div class="ts-stat-info">
        <h6>WA Gateway</h6>
        <p class="ts-stat-value whatsapp-stat-text" id="waGatewayHost"><?= htmlspecialchars($gateway['base_url']); ?></p>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-sm-6">
    <div class="ts-stat-card delay-2">
      <div class="ts-stat-icon cyan">
        <i class="bi bi-phone"></i>
      </div>
      <div class="ts-stat-info">
        <h6>Nama Device</h6>
        <p class="ts-stat-value" id="waDeviceLabelText"><?= htmlspecialchars($device_label); ?></p>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-sm-6">
    <div class="ts-stat-card delay-3">
      <div class="ts-stat-icon green">
        <i class="bi bi-broadcast-pin"></i>
      </div>
      <div class="ts-stat-info">
        <h6>Status Koneksi</h6>
        <p class="ts-stat-value" id="waConnectionText"><?= $status_info['is_connected'] ? 'Online' : 'Offline'; ?></p>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-sm-6">
    <div class="ts-stat-card delay-4">
      <div class="ts-stat-icon amber">
        <i class="bi bi-send-check"></i>
      </div>
      <div class="ts-stat-info">
        <h6>Status Login</h6>
        <p class="ts-stat-value" id="waLoginText"><?= $status_info['is_logged_in'] ? 'Terhubung' : 'Belum'; ?></p>
      </div>
    </div>
  </div>
</div>

<div class="ts-subnav mb-4">
  <a href="<?= site_url('whatsapp'); ?>" class="ts-subnav-link is-active">
    <i class="bi bi-broadcast-pin"></i>
    Koneksi WhatsApp
  </a>
  <a href="<?= site_url('whatsapp/reminders'); ?>" class="ts-subnav-link">
    <i class="bi bi-chat-dots"></i>
    Jadwal Pesan
  </a>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="ts-card h-100">
      <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
        <div>
          <div class="whatsapp-panel-label">Hubungkan WhatsApp</div>
          <h4 class="mb-2">Koneksikan akun WhatsApp ke TaniSync</h4>
          <p class="text-muted mb-0">Halaman ini akan memakai device utama bernama <strong><?= htmlspecialchars($device_label); ?></strong> dengan ID <code><?= htmlspecialchars($device_id); ?></code>. Jika belum ada, sistem akan membuat device baru itu otomatis tanpa harus mengganti device lama yang sudah ada.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <span class="ts-badge <?= !empty($gateway['has_basic_auth']) ? 'warning' : 'success'; ?>">
            <i class="bi bi-key"></i>
            Auth <?= !empty($gateway['has_basic_auth']) ? 'aktif' : 'belum diisi'; ?>
          </span>
          <span class="ts-badge <?= !empty($gateway['verify_ssl']) ? 'success' : 'warning'; ?>">
            <i class="bi bi-lock"></i>
            SSL <?= !empty($gateway['verify_ssl']) ? 'diverifikasi' : 'longgar'; ?>
          </span>
        </div>
      </div>

      <div id="waGatewayAlert" class="<?= $initial_error ? '' : 'd-none'; ?> alert alert-warning mb-3">
        <?= $initial_error ? htmlspecialchars($initial_error) : ''; ?>
      </div>

      <div class="whatsapp-hero-card mb-3">
        <div class="whatsapp-hero-copy">
          <div class="whatsapp-panel-label">Status Saat Ini</div>
          <h5 class="mb-2" id="waDisplayStatus"><?= htmlspecialchars($status_info['display_status']); ?></h5>
          <p class="text-muted mb-0">Klik tombol koneksi, lalu scan QR dari menu <em>Linked Devices</em> di WhatsApp ponsel Anda.</p>
        </div>
        <div id="waInlineStatusBadge"><?= $status_info['is_logged_in'] ? '<span class="ts-badge success"><i class="bi bi-check-circle-fill"></i> Siap digunakan</span>' : '<span class="ts-badge warning"><i class="bi bi-hourglass-split"></i> Menunggu koneksi</span>'; ?></div>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-ts-primary" id="waConnectBtn">
          <i class="bi bi-qr-code-scan me-1"></i>
          Hubungkan WhatsApp
        </button>
        <button type="button" class="btn btn-ts-glass" id="waRefreshBtn">
          <i class="bi bi-arrow-clockwise me-1"></i>
          Cek Status
        </button>
        <button type="button" class="btn btn-ts-glass" id="waReconnectBtn">
          <i class="bi bi-arrow-repeat me-1"></i>
          Reconnect
        </button>
        <button type="button" class="btn btn-ts-glass" id="waLogoutBtn">
          <i class="bi bi-box-arrow-right me-1"></i>
          Logout
        </button>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="ts-card h-100">
      <div class="whatsapp-panel-label">Panduan Cepat</div>
      <div class="whatsapp-guide-grid">
        <div class="whatsapp-guide-step">
          <div class="whatsapp-step-index">1</div>
          <div>
            <strong>Klik Hubungkan WhatsApp</strong>
            <p class="mb-0">Sistem akan memastikan device <code><?= htmlspecialchars($device_id); ?></code> sudah ada lebih dulu, lalu meminta QR dari gateway khusus untuk device itu.</p>
          </div>
        </div>
        <div class="whatsapp-guide-step">
          <div class="whatsapp-step-index">2</div>
          <div>
            <strong>Scan dari ponsel</strong>
            <p class="mb-0">Masuk ke WhatsApp > Linked Devices > Link a Device, lalu scan QR yang tampil.</p>
          </div>
        </div>
        <div class="whatsapp-guide-step">
          <div class="whatsapp-step-index">3</div>
          <div>
            <strong>Tunggu status hijau</strong>
            <p class="mb-0">Halaman akan polling otomatis sampai koneksi berhasil dan siap dipakai.</p>
          </div>
        </div>
      </div>

      <hr class="my-4">

      <div class="small text-muted mb-2">Webhook GoWA</div>
      <p class="small text-muted mb-2">Pasang URL ini di pengaturan webhook gateway. Hanya payload mentah dari <code>device_id</code> WhatsApp yang sedang login di halaman ini yang akan disimpan ke <code>wa_webhook.json</code>.</p>
      <div class="d-flex flex-column gap-2 mb-2">
        <input type="text" class="ts-form-control" id="waWebhookUrl" value="<?= htmlspecialchars($webhook_url); ?>" readonly>
        <div class="d-flex flex-wrap gap-2">
          <button type="button" class="btn btn-ts-glass" id="waCopyWebhookBtn">
            <i class="bi bi-clipboard me-1"></i>
            Copy Link
          </button>
          <a href="<?= htmlspecialchars($webhook_url); ?>" target="_blank" rel="noopener" class="btn btn-ts-glass">
            <i class="bi bi-box-arrow-up-right me-1"></i>
            Buka Link
          </a>
        </div>
      </div>
      <div class="small text-muted mb-3">Saat WhatsApp belum login, webhook akan diabaikan dengan aman. Setelah login, aplikasi akan membaca JID akun aktif langsung dari detail device gateway lalu hanya menerima payload untuk JID itu. File log: <code><?= htmlspecialchars($webhook_file_path); ?></code></div>

      <div class="small text-muted mb-2">Catatan penting</div>
      <div class="small text-muted">
        Nama device yang tampil di aplikasi WhatsApp biasanya mengikuti konfigurasi <code>APP_OS</code> di server gateway. Halaman ini menggunakan label internal <strong><?= htmlspecialchars($device_label); ?></strong> dan mewajibkan ID device <code><?= htmlspecialchars($device_id); ?></code>.
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-6">
    <div class="ts-card whatsapp-reminder-compact-card h-100">
      <div class="whatsapp-panel-label">Jadwal Pesan</div>
      <h4 class="mb-2">Pisahkan pengaturan pesan ke halaman khusus</h4>
      <p class="text-muted mb-3">Halaman koneksi sekarang fokus untuk gateway dan webhook. Semua pesan otomatis, jam kirim, penerima, serta preview dipindahkan ke halaman <strong>Jadwal Pesan</strong> supaya pengaturannya bisa banyak dan tetap rapi.</p>

      <div class="whatsapp-reminder-summary-grid mb-3">
        <div class="whatsapp-reminder-summary-tile">
          <div class="small text-muted mb-1">Total jadwal</div>
          <div class="fw-semibold fs-4"><?= (int) ($reminder_overview['total_schedules'] ?? 0); ?></div>
        </div>
        <div class="whatsapp-reminder-summary-tile">
          <div class="small text-muted mb-1">Jadwal aktif</div>
          <div class="fw-semibold fs-4"><?= (int) ($reminder_overview['active_schedules'] ?? 0); ?></div>
        </div>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('whatsapp/reminders'); ?>" class="btn btn-ts-primary">
          <i class="bi bi-chat-square-text me-1"></i>
          Buka Halaman Jadwal Pesan
        </a>
        <a href="<?= htmlspecialchars($reminder_cron_url); ?>" target="_blank" rel="noopener" class="btn btn-ts-glass">
          <i class="bi bi-box-arrow-up-right me-1"></i>
          Test Endpoint Cron
        </a>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="ts-card whatsapp-reminder-compact-card h-100">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
          <div class="whatsapp-panel-label">Snapshot Jadwal</div>
          <h5 class="mb-1">Beberapa jadwal terdekat</h5>
        </div>
        <span class="ts-badge info"><i class="bi bi-clock-history"></i> Endpoint tetap sama</span>
      </div>

      <?php if (!empty($reminder_preview_schedules)): ?>
        <div class="whatsapp-reminder-mini-list">
          <?php foreach ($reminder_preview_schedules as $schedule): ?>
            <div class="whatsapp-reminder-mini-item">
              <div class="d-flex align-items-start justify-content-between gap-2">
                <div>
                  <div class="fw-semibold"><?= htmlspecialchars($schedule['title']); ?></div>
                  <div class="small text-muted"><?= htmlspecialchars($schedule['send_time']); ?> WIB | <?= (int) ($schedule['recipient_count'] ?? 0); ?> penerima</div>
                </div>
                <span class="ts-badge <?= !empty($schedule['is_enabled']) ? 'success' : 'warning'; ?>">
                  <i class="bi <?= !empty($schedule['is_enabled']) ? 'bi-check-circle-fill' : 'bi-pause-circle'; ?>"></i>
                  <?= !empty($schedule['is_enabled']) ? 'Aktif' : 'Nonaktif'; ?>
                </span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="whatsapp-reminder-empty-state">
          <i class="bi bi-chat-square-dots"></i>
          <div class="fw-semibold mb-1">Belum ada jadwal pesan</div>
          <div class="text-muted small">Buat jadwal pertama Anda di halaman Jadwal Pesan. Setelah itu, cronjob.org cukup memanggil satu endpoint ini saja.</div>
        </div>
      <?php endif; ?>

      <div class="small text-muted mt-3">Endpoint cron yang dipakai semua jadwal: <code><?= htmlspecialchars($reminder_cron_url); ?></code></div>
    </div>
  </div>
</div>

<div class="modal fade" id="waQrModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title mb-1">Hubungkan WhatsApp TaniSync</h5>
          <div class="text-muted small">Scan QR ini dari menu Linked Devices di aplikasi WhatsApp. QR akan diperbarui otomatis bila belum sempat discan.</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-lg-7">
            <div class="whatsapp-qr-shell">
              <div id="waQrLoading" class="text-center">
                <div class="spinner-border text-primary mb-3" role="status"></div>
                <div class="fw-semibold">Meminta QR dari gateway...</div>
              </div>

              <img id="waQrImage" class="img-fluid d-none" alt="QR WhatsApp">
              <canvas id="waQrCanvas" class="d-none"></canvas>

              <div id="waQrEmpty" class="text-center d-none">
                <i class="bi bi-qr-code display-5 d-block mb-3 text-muted"></i>
                <div class="fw-semibold">QR belum tersedia</div>
                <div class="text-muted small">Coba minta ulang QR atau cek koneksi gateway.</div>
              </div>
            </div>
          </div>

          <div class="col-lg-5">
            <div class="whatsapp-side-card">
              <div class="whatsapp-panel-label">Device</div>
              <div class="fw-semibold mb-2"><code id="waQrDeviceId"><?= htmlspecialchars($device_id); ?></code></div>

              <div class="mb-3">
                <div class="text-muted small mb-1">Status koneksi</div>
                <div id="waQrStatusBadge"><span class="ts-badge warning"><i class="bi bi-hourglass-split"></i> Menunggu QR</span></div>
                <div id="waQrRefreshInfo" class="text-muted small mt-2">QR akan diperbarui otomatis sekitar setiap 20 detik sampai tersambung.</div>
              </div>

              <div class="mb-3">
                <div class="text-muted small mb-1">Petunjuk scan</div>
                <ol class="small ps-3 mb-0">
                  <li>Buka WhatsApp di ponsel Anda.</li>
                  <li>Pilih menu Linked Devices.</li>
                  <li>Tekan Link a Device lalu scan QR ini.</li>
                </ol>
              </div>

              <div id="waQrTextWrap" class="d-none">
                <div class="text-muted small mb-1">Payload QR</div>
                <textarea id="waQrText" class="ts-form-control w-100" rows="4" readonly></textarea>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ts-glass" id="waRequestQrBtn">
          <i class="bi bi-arrow-repeat me-1"></i>
          Minta QR Baru
        </button>
        <button type="button" class="btn btn-ts-primary" data-bs-dismiss="modal">
          Tutup
        </button>
      </div>
    </div>
  </div>
</div>

<script>
window.whatsappPageConfig = <?= json_encode($page_bootstrap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>
