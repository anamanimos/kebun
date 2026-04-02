<!-- Dashboard -->
<div class="row g-3 mb-4">
  <!-- Stat: Pekerja Aktif -->
  <div class="col-lg-3 col-sm-6">
    <div class="ts-stat-card delay-1">
      <div class="ts-stat-icon purple">
        <i class="bi bi-people-fill"></i>
      </div>
      <div class="ts-stat-info">
        <h6>Pekerja Aktif Hari Ini</h6>
        <p class="ts-stat-value"><?= $pekerja_aktif; ?></p>
      </div>
    </div>
  </div>

  <!-- Stat: Total Upah -->
  <div class="col-lg-3 col-sm-6">
    <div class="ts-stat-card delay-2">
      <div class="ts-stat-icon cyan">
        <i class="bi bi-cash-stack"></i>
      </div>
      <div class="ts-stat-info">
        <h6>Total Upah Hari Ini</h6>
        <p class="ts-stat-value"><?= 'Rp ' . number_format($total_upah, 0, ',', '.'); ?></p>
      </div>
    </div>
  </div>

  <!-- Stat: Sudah Dibayar -->
  <div class="col-lg-3 col-sm-6">
    <div class="ts-stat-card delay-3">
      <div class="ts-stat-icon green">
        <i class="bi bi-check-circle-fill"></i>
      </div>
      <div class="ts-stat-info">
        <h6>Sudah Dibayar</h6>
        <p class="ts-stat-value"><?= 'Rp ' . number_format($sudah_dibayar, 0, ',', '.'); ?></p>
      </div>
    </div>
  </div>

  <!-- Stat: Belum Dibayar -->
  <div class="col-lg-3 col-sm-6">
    <div class="ts-stat-card delay-4">
      <div class="ts-stat-icon amber">
        <i class="bi bi-clock-fill"></i>
      </div>
      <div class="ts-stat-info">
        <h6>Belum Dibayar</h6>
        <p class="ts-stat-value"><?= 'Rp ' . number_format($belum_dibayar, 0, ',', '.'); ?></p>
      </div>
    </div>
  </div>
</div>

<!-- Jurnal Terbaru Hari Ini -->
<div class="ts-table-container delay-5">
  <div class="ts-table-header">
    <h5><i class="bi bi-journal-text me-2"></i>Jurnal Terbaru Hari Ini</h5>
    <a href="<?= base_url('jurnal'); ?>" class="btn btn-ts-primary btn-sm">
      <i class="bi bi-eye me-1"></i> Lihat Semua
    </a>
  </div>

  <div class="table-responsive">
    <table class="table mb-0">
      <thead>
        <tr>
          <th>Pegawai</th>
          <th>Kebun</th>
          <th>Kegiatan</th>
          <th>Jam Kerja</th>
          <th>Gaji + Bonus</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($jurnal_terbaru)): ?>
          <?php foreach ($jurnal_terbaru as $j): ?>
            <tr>
              <td><strong><?= htmlspecialchars($j->nama_pegawai); ?></strong></td>
              <td><?= htmlspecialchars($j->nama_kebun); ?></td>
              <td><?= htmlspecialchars($j->nama_kegiatan); ?></td>
              <td style="font-family:monospace;"><?= substr($j->jam_mulai, 0, 5) . ' — ' . substr($j->jam_selesai, 0, 5); ?></td>
              <td class="font-weight-bold">Rp <?= number_format($j->gaji + $j->bonus, 0, ',', '.'); ?></td>
              <td>
                <?php if ($j->status_pembayaran === 'Sudah Dibayar'): ?>
                  <span class="ts-badge success"><i class="bi bi-check-circle-fill"></i> Dibayar</span>
                <?php else: ?>
                  <span class="ts-badge warning"><i class="bi bi-clock-fill"></i> Belum</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="6">
              <div class="ts-empty-state">
                <i class="bi bi-journal-x"></i>
                <p>Belum ada jurnal hari ini. <a href="<?= base_url('jurnal'); ?>" class="text-primary text-decoration-none">Buat jurnal baru</a></p>
              </div>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
