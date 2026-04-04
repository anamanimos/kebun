<?php
$reminder_users_payload = array_map(function ($user) {
    return [
        'id' => (int) $user->id_user,
        'full_name' => $user->full_name ?? '',
        'role_slug' => $user->role_slug ?? '',
        'whatsapp_number' => $user->whatsapp_number ?? '',
    ];
}, $reminder_users);

$page_bootstrap = [
    'cronUrl' => $reminder_cron_url,
    'previewDate' => date('Y-m-d'),
    'selectedScheduleId' => (int) ($reminder_schedules[0]['id'] ?? 0),
    'emptySchedule' => $reminder_empty_schedule,
    'schedules' => $reminder_schedules,
    'users' => $reminder_users_payload,
    'statusInfo' => $status_info,
];
?>

<div class="ts-subnav mb-4">
  <a href="<?= site_url('whatsapp'); ?>" class="ts-subnav-link">
    <i class="bi bi-broadcast-pin"></i>
    Koneksi WhatsApp
  </a>
  <a href="<?= site_url('whatsapp/reminders'); ?>" class="ts-subnav-link is-active">
    <i class="bi bi-chat-dots"></i>
    Jadwal Pesan
  </a>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="ts-card whatsapp-schedule-hero-card h-100">
      <div class="whatsapp-panel-label">Jadwal Pesan</div>
      <h3 class="mb-2">Kelola banyak pesan otomatis via WhatsApp</h3>
      <p class="text-muted mb-0">Tambahkan jadwal sebanyak yang Anda perlukan, tentukan jam kirim yang berbeda-beda, pilih penerima per jadwal, lalu atur gaya bahasa pesan dengan prompt yang natural.</p>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="ts-card whatsapp-schedule-status-card h-100">
      <div class="whatsapp-panel-label">Status Gateway</div>
      <div class="fw-semibold mb-1"><?= htmlspecialchars($status_info['display_status'] ?? 'Belum terhubung'); ?></div>
      <div class="small text-muted mb-3">Pastikan WhatsApp sudah login supaya jadwal aktif bisa terkirim saat endpoint cron dipanggil.</div>
      <a href="<?= site_url('whatsapp'); ?>" class="btn btn-ts-glass w-100">
        <i class="bi bi-arrow-left-right me-1"></i>
        Buka Halaman Koneksi
      </a>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-xl-4">
    <div class="ts-card whatsapp-schedule-list-card mb-3">
      <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
        <div>
          <div class="whatsapp-panel-label">Daftar Jadwal</div>
          <h5 class="mb-1">Semua pesan terjadwal</h5>
        </div>
        <button type="button" class="btn btn-ts-primary btn-sm" id="waAddScheduleBtn">
          <i class="bi bi-plus-lg me-1"></i>
          Tambah Pesan
        </button>
      </div>
      <div class="small text-muted mb-3">Setiap item di sini adalah satu pesan otomatis dengan jam dan penerimanya sendiri.</div>
      <div id="waScheduleList" class="whatsapp-schedule-list"></div>
    </div>

    <div class="ts-card whatsapp-cron-endpoint-card">
      <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
        <div>
          <div class="whatsapp-panel-label">Endpoint Cron</div>
          <h5 class="mb-1">Satu endpoint untuk semua jadwal</h5>
        </div>
        <span class="ts-badge info"><i class="bi bi-link-45deg"></i> Siap dipanggil</span>
      </div>

      <p class="text-muted small mb-3">Nanti cronjob.org cukup memanggil endpoint ini secara berkala. Sistem akan memeriksa semua jadwal aktif dan hanya mengirim yang sudah masuk waktunya.</p>

      <textarea id="waReminderCronUrl" class="ts-form-control whatsapp-reminder-url mb-3" rows="3" readonly><?= htmlspecialchars($reminder_cron_url); ?></textarea>

      <div class="d-flex flex-wrap gap-2 mb-2">
        <button type="button" class="btn btn-ts-glass" id="waCopyReminderCronBtn">
          <i class="bi bi-clipboard me-1"></i>
          Copy Endpoint
        </button>
        <a href="<?= htmlspecialchars($reminder_cron_url); ?>" target="_blank" rel="noopener" class="btn btn-ts-glass">
          <i class="bi bi-box-arrow-up-right me-1"></i>
          Test Endpoint
        </a>
      </div>

      <div class="small text-muted">Integrasi API cronjob.org nanti bisa ditambahkan di atas struktur ini tanpa mengubah jadwal yang sudah Anda simpan.</div>
    </div>
  </div>

  <div class="col-xl-8">
    <div class="ts-card whatsapp-schedule-editor-card">
      <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
        <div>
          <div class="whatsapp-panel-label">Editor Jadwal</div>
          <h4 class="mb-1" id="waScheduleEditorHeading">Tambah jadwal pesan baru</h4>
          <p class="text-muted mb-0">Atur isi pesan, jam kirim, dan penerima tanpa bercampur dengan jadwal lain.</p>
        </div>
        <div id="waScheduleEditorBadge">
          <span class="ts-badge info"><i class="bi bi-pencil-square"></i> Draft baru</span>
        </div>
      </div>

      <form id="waReminderScheduleForm" class="whatsapp-reminder-form">
        <input type="hidden" id="waScheduleId" value="0">

        <div class="row g-3 whatsapp-reminder-meta">
          <div class="col-lg-6">
            <label class="form-label" for="waScheduleTitle">Nama Jadwal</label>
            <input type="text" class="ts-form-control" id="waScheduleTitle" placeholder="Contoh: Ringkasan pagi supervisor">
          </div>

          <div class="col-sm-6 col-lg-3">
            <label class="form-label" for="waScheduleTime">Jam Kirim</label>
            <input type="time" class="ts-form-control" id="waScheduleTime" value="16:00">
          </div>

          <div class="col-sm-6 col-lg-3">
            <label class="form-label" for="waScheduleEnabled">Status</label>
            <div class="form-check form-switch whatsapp-reminder-switch mt-2">
              <input class="form-check-input" type="checkbox" role="switch" id="waScheduleEnabled" checked>
              <label class="form-check-label" for="waScheduleEnabled">Aktifkan jadwal ini</label>
            </div>
          </div>

          <div class="col-12 whatsapp-reminder-block">
            <label class="form-label" for="waScheduleRecipients">User Penerima</label>
            <select id="waScheduleRecipients" class="ts-form-control" multiple>
              <?php foreach ($reminder_users as $user): ?>
                <option value="<?= (int) $user->id_user; ?>">
                  <?= htmlspecialchars($user->full_name . ' | ' . $user->role_slug . ' | ' . $user->whatsapp_number); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="small text-muted mt-2">Anda bisa memilih penerima yang berbeda di tiap jadwal pesan.</div>
          </div>

          <div class="col-12 whatsapp-reminder-block">
            <label class="form-label" for="waSchedulePrompt">Prompt Gaya Pesan</label>
            <div class="whatsapp-reminder-editor">
              <div class="whatsapp-reminder-editor-head">
                <div>
                  <div class="whatsapp-reminder-editor-title">Arahan gaya untuk AI</div>
                  <div class="small text-muted">Jelaskan nada, cara menyapa, dan tingkat formalitas yang Anda inginkan.</div>
                </div>
                <span class="ts-badge info"><i class="bi bi-magic"></i> Natural</span>
              </div>
              <textarea id="waSchedulePrompt" class="ts-form-control whatsapp-reminder-prompt" rows="8" placeholder="Contoh: Sapa dengan hangat, lalu rangkum siapa saja pekerja hari ini dan pekerjaan mereka dengan bahasa santai profesional."><?= htmlspecialchars($reminder_empty_schedule['prompt_text'] ?? ''); ?></textarea>
            </div>
            <div class="small text-muted mt-2">Prompt hanya mengatur cara penyampaian. Data faktual tetap diambil dari jurnal harian.</div>
          </div>

          <div class="col-md-6">
            <label class="form-label" for="waSchedulePreviewDate">Tanggal Preview</label>
            <input type="date" class="ts-form-control" id="waSchedulePreviewDate" value="<?= date('Y-m-d'); ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label" for="waSchedulePreviewUser">Preview untuk User</label>
            <select id="waSchedulePreviewUser" class="ts-form-control">
              <option value="">Pilih user preview</option>
            </select>
          </div>

          <div class="col-12">
            <div class="form-label mb-2">Hasil Preview Pesan</div>
            <div class="whatsapp-reminder-preview-shell" aria-live="polite">
              <div class="whatsapp-reminder-preview-meta" id="waReminderPreviewMeta">
                Preview chat akan muncul di sini setelah Anda klik tombol Preview Pesan.
              </div>
              <div class="whatsapp-reminder-preview-chat">
                <div class="whatsapp-reminder-preview-bubble is-empty" id="waReminderPreviewBox">Klik tombol Preview Pesan untuk melihat hasil reminder harian.</div>
              </div>
            </div>
          </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-3 whatsapp-reminder-actions">
          <button type="button" class="btn btn-ts-primary" id="waScheduleSaveBtn">
            <i class="bi bi-save me-1"></i>
            Simpan Jadwal
          </button>
          <button type="button" class="btn btn-ts-glass" id="waSchedulePreviewBtn">
            <i class="bi bi-chat-left-text me-1"></i>
            Preview Pesan
          </button>
          <button type="button" class="btn btn-ts-glass" id="waScheduleRunNowBtn">
            <i class="bi bi-send-check me-1"></i>
            Jalankan Sekarang
          </button>
          <button type="button" class="btn btn-ts-danger" id="waScheduleDeleteBtn">
            <i class="bi bi-trash3 me-1"></i>
            Hapus Jadwal
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
window.whatsappReminderPageConfig = <?= json_encode($page_bootstrap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>
