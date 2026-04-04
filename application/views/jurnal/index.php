<!-- Jurnal Harian — Inline Spreadsheet -->
<?php
  $sumGaji = 0; $sumBonus = 0; $countData = count($jurnal);
  foreach ($jurnal as $j) { $sumGaji += $j->gaji; $sumBonus += $j->bonus; }
  $sumTotal = $sumGaji + $sumBonus; $no = 1;
?>

<div class="ts-spreadsheet">
  <!-- Toolbar -->
  <div class="ts-sheet-toolbar">
    <div class="ts-toolbar-left">
      <?php if (has_permission('add_jurnal')): ?>
      <button class="ts-tb-btn ts-tb-accent" onclick="addNewRow()"><i class="bi bi-plus-lg"></i> Baris Baru</button>
      <?php endif; ?>
      <button class="ts-tb-btn" onclick="resetFilters()"><i class="bi bi-arrow-counterclockwise"></i> Reset Filter</button>
      <span class="ts-tb-sep"></span>
      <a href="<?= base_url('jurnal/export_excel?' . http_build_query($filters)); ?>" class="ts-tb-btn"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</a>
      <a href="<?= base_url('jurnal/export_pdf?' . http_build_query($filters)); ?>" class="ts-tb-btn"><i class="bi bi-filetype-pdf"></i> PDF</a>
    </div>
  </div>

  <!-- Bulk Action Bar -->
  <?php if (has_permission('delete_jurnal')): ?>
  <div class="ts-bulk-bar d-none" id="bulkBar">
    <div class="ts-bulk-left">
      <span class="ts-bulk-count"><span id="bulkCount">0</span> dipilih</span>
      <button class="ts-bulk-btn ts-bulk-btn-danger" onclick="bulkDelete()" title="Hapus yang dipilih"><i class="bi bi-trash"></i> Hapus</button>
      <?php if (has_permission('edit_jurnal')): ?>
        <button class="ts-bulk-btn" onclick="bulkSetStatus('Sudah Dibayar')" title="Tandai sudah dibayar"><i class="bi bi-check2-all"></i> Sudah Dibayar</button>
        <button class="ts-bulk-btn" onclick="bulkSetStatus('Belum Dibayar')" title="Tandai belum dibayar"><i class="bi bi-clock"></i> Belum Dibayar</button>
      <?php endif; ?>
    </div>
    <button class="ts-bulk-btn ts-bulk-close" onclick="clearSelection()" title="Batal pilih"><i class="bi bi-x-lg"></i></button>
  </div>
  <?php endif; ?>

  <!-- Grid -->
  <div class="ts-sheet-grid">
    <table id="spreadsheetTable">
      <thead>
        <tr>
          <?php if (has_permission('delete_jurnal')): ?>
          <th class="ts-row-header ts-corner"><input type="checkbox" class="ts-checkbox" id="selectAll" title="Pilih Semua"></th>
          <?php else: ?>
          <th class="ts-row-header ts-corner">#</th>
          <?php endif; ?>
          <th class="ts-col-head ts-resizable" data-col="tanggal" style="min-width:115px"><span class="col-letter">A</span><span class="col-name"><i class="bi bi-calendar-event"></i> Tanggal</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-resizable" data-col="pegawai" style="min-width:130px"><span class="col-letter">B</span><span class="col-name"><i class="bi bi-person"></i> Pegawai</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-resizable" data-col="kebun" style="min-width:130px"><span class="col-letter">C</span><span class="col-name"><i class="bi bi-geo-alt"></i> Kebun</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-resizable" data-col="kegiatan" style="min-width:140px"><span class="col-letter">D</span><span class="col-name"><i class="bi bi-clipboard-check"></i> Kegiatan</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-resizable" data-col="mulai" style="min-width:78px"><span class="col-letter">E</span><span class="col-name"><i class="bi bi-clock"></i> Mulai</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-resizable" data-col="selesai" style="min-width:78px"><span class="col-letter">F</span><span class="col-name"><i class="bi bi-clock-history"></i> Selesai</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-col-num ts-resizable" data-col="gaji" style="min-width:100px"><span class="col-letter">G</span><span class="col-name"><i class="bi bi-cash-stack"></i> Gaji</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-col-num ts-resizable" data-col="bonus" style="min-width:90px"><span class="col-letter">H</span><span class="col-name"><i class="bi bi-gift"></i> Bonus</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-col-num ts-resizable" data-col="total" style="min-width:105px"><span class="col-letter">I</span><span class="col-name"><i class="bi bi-calculator"></i> Total</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-resizable" data-col="keterangan" style="min-width:150px"><span class="col-letter">J</span><span class="col-name"><i class="bi bi-card-text"></i> Keterangan</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-resizable" data-col="status" style="min-width:95px"><span class="col-letter">K</span><span class="col-name"><i class="bi bi-check2-circle"></i> Status</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <?php if (has_permission('edit_jurnal') || has_permission('delete_jurnal')): ?>
          <th class="ts-col-action-head" style="min-width:58px"></th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody id="sheetBody">
        <?php if (has_permission('add_jurnal')): ?>
        <!-- Empty row for new entry -->
        <tr data-new="true" class="ts-new-row">
          <td class="ts-row-header ts-row-new"><i class="bi bi-star-fill" style="font-size:0.55rem"></i></td>
          <td><input type="date" name="tanggal" value="<?= date('Y-m-d'); ?>" class="ts-cell-input ts-datepicker"></td>
          <td><select name="id_pegawai" class="ts-cell-input ts-select2"><option value="">— Pilih —</option><?php foreach ($list_pegawai as $p): ?><option value="<?= $p->id_pegawai; ?>"><?= htmlspecialchars($p->nama_pegawai); ?></option><?php endforeach; ?></select></td>
          <td><select name="id_kebun" class="ts-cell-input ts-select2"><option value="">— Pilih —</option><?php foreach ($list_kebun_aktif as $k): ?><option value="<?= $k->id_kebun; ?>"><?= htmlspecialchars($k->nama_kebun); ?></option><?php endforeach; ?></select></td>
          <td><select name="id_kegiatan" class="ts-cell-input ts-select2"><option value="">— Pilih —</option><?php foreach ($list_kegiatan as $kg): ?><option value="<?= $kg->id_kegiatan; ?>" data-upah="<?= $kg->upah_per_jam; ?>"><?= htmlspecialchars($kg->nama_kegiatan); ?></option><?php endforeach; ?></select></td>
          <td><input type="time" name="jam_mulai" class="ts-cell-input ts-timepicker"></td>
          <td><input type="time" name="jam_selesai" class="ts-cell-input ts-timepicker"></td>
          <td><input type="text" inputmode="numeric" name="gaji" value="Rp 0" class="ts-cell-input ts-cell-num ts-currency"></td>
          <td><input type="text" inputmode="numeric" name="bonus" value="Rp 0" class="ts-cell-input ts-cell-num ts-currency"></td>
          <td class="ts-cell-total">Rp 0</td>
          <td><input type="text" name="keterangan" placeholder="—" class="ts-cell-input"></td>
          <td><select name="status_pembayaran" class="ts-cell-input"><option value="Belum Dibayar">Belum</option><option value="Sudah Dibayar">Sudah</option></select></td>
          <td class="ts-col-action">
            <button onclick="saveRow(this)" class="ts-grid-btn ts-grid-btn-save" title="Simpan"><i class="bi bi-check-lg"></i></button>
            <button onclick="deleteRow(this)" class="ts-grid-btn ts-grid-btn-del" title="Hapus baris"><i class="bi bi-x-lg"></i></button>
          </td>
        </tr>
        <?php endif; ?>
        <?php if (!empty($jurnal)): ?>
          <?php foreach ($jurnal as $j): ?>
            <tr data-id="<?= $j->id_jurnal; ?>">
              <td class="ts-row-header">
                <?php if (!is_investor()): ?>
                <input type="checkbox" class="ts-checkbox ts-row-check" data-id="<?= $j->id_jurnal; ?>">
                <?php else: ?>
                <?= $no++; ?>
                <?php endif; ?>
              </td>
              <td><input type="date" name="tanggal" value="<?= $j->tanggal; ?>" class="ts-cell-input ts-datepicker" disabled></td>
              <td><select name="id_pegawai" class="ts-cell-input ts-select2" disabled><?php foreach ($list_pegawai as $p): ?><option value="<?= $p->id_pegawai; ?>" <?= ($p->id_pegawai == $j->id_pegawai) ? 'selected' : ''; ?>><?= htmlspecialchars($p->nama_pegawai); ?></option><?php endforeach; ?></select></td>
              <td><select name="id_kebun" class="ts-cell-input ts-select2" disabled><?php foreach ($list_kebun as $k): ?><option value="<?= $k->id_kebun; ?>" <?= ($k->id_kebun == $j->id_kebun) ? 'selected' : ''; ?>><?= htmlspecialchars($k->nama_kebun); ?></option><?php endforeach; ?></select></td>
              <td><select name="id_kegiatan" class="ts-cell-input ts-select2" disabled><?php foreach ($list_kegiatan as $kg): ?><option value="<?= $kg->id_kegiatan; ?>" data-upah="<?= $kg->upah_per_jam; ?>" <?= ($kg->id_kegiatan == $j->id_kegiatan) ? 'selected' : ''; ?>><?= htmlspecialchars($kg->nama_kegiatan); ?></option><?php endforeach; ?></select></td>
              <td><input type="time" name="jam_mulai" value="<?= substr($j->jam_mulai, 0, 5); ?>" class="ts-cell-input ts-timepicker" disabled></td>
              <td><input type="time" name="jam_selesai" value="<?= substr($j->jam_selesai, 0, 5); ?>" class="ts-cell-input ts-timepicker" disabled></td>
              <td><input type="text" inputmode="numeric" name="gaji" value="<?= $j->gaji == 0 ? '0' : 'Rp ' . number_format($j->gaji, 0, ',', '.'); ?>" class="ts-cell-input ts-cell-num ts-currency" disabled></td>
              <td><input type="text" inputmode="numeric" name="bonus" value="<?= $j->bonus == 0 ? '0' : 'Rp ' . number_format($j->bonus, 0, ',', '.'); ?>" class="ts-cell-input ts-cell-num ts-currency" disabled></td>
              <td class="ts-cell-total">Rp <?= number_format($j->gaji + $j->bonus, 0, ',', '.'); ?></td>
              <td><input type="text" name="keterangan" value="<?= htmlspecialchars($j->keterangan); ?>" class="ts-cell-input" disabled></td>
              <td><select name="status_pembayaran" class="ts-cell-input" disabled><option value="Belum Dibayar" <?= ($j->status_pembayaran == 'Belum Dibayar') ? 'selected' : ''; ?>>Belum</option><option value="Sudah Dibayar" <?= ($j->status_pembayaran == 'Sudah Dibayar') ? 'selected' : ''; ?>>Sudah</option></select></td>
              <?php if (has_permission('edit_jurnal') || has_permission('delete_jurnal')): ?>
              <td class="ts-col-action">
                <?php if (has_permission('edit_jurnal')): ?>
                <button onclick="editRow(this)" class="ts-grid-btn ts-grid-btn-edit" title="Edit"><i class="bi bi-pencil"></i></button>
                <?php endif; ?>
                <?php if (has_permission('delete_jurnal')): ?>
                <button onclick="deleteRow(this)" class="ts-grid-btn ts-grid-btn-del" title="Hapus"><i class="bi bi-trash"></i></button>
                <?php endif; ?>
                <button onclick="saveRow(this)" class="ts-grid-btn ts-grid-btn-save d-none" title="Simpan"><i class="bi bi-check-lg"></i></button>
                <button onclick="cancelEdit(this)" class="ts-grid-btn ts-grid-btn-cancel d-none" title="Batal"><i class="bi bi-x-lg"></i></button>
              </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Bottom -->
  <div class="ts-sheet-bottom">
    <div class="ts-sheet-tabs">
      <div class="ts-sheet-tab active"><i class="bi bi-journal-text"></i> Jurnal Harian</div>
      <?php if (has_permission('add_jurnal')): ?>
      <button class="ts-sheet-tab-add" onclick="addNewRow()"><i class="bi bi-plus"></i></button>
      <?php endif; ?>
    </div>
    <div class="ts-sheet-statusbar">
      <div class="ts-ss-item"><span class="ts-ss-label">Jumlah:</span><span class="ts-ss-value" id="ssCount"><?= $countData; ?></span></div>
      <div class="ts-ss-item"><span class="ts-ss-label">Σ Gaji:</span><span class="ts-ss-value" id="ssGaji">Rp <?= number_format($sumGaji, 0, ',', '.'); ?></span></div>
      <div class="ts-ss-item"><span class="ts-ss-label">Σ Bonus:</span><span class="ts-ss-value" id="ssBonus">Rp <?= number_format($sumBonus, 0, ',', '.'); ?></span></div>
      <div class="ts-ss-item ts-ss-highlight"><span class="ts-ss-label">Σ Total:</span><span class="ts-ss-value" id="ssTotal">Rp <?= number_format($sumTotal, 0, ',', '.'); ?></span></div>
    </div>
  </div>
</div>

<template id="ts-row-template">
  <!-- Clean HTML version of the row for JS cloning -->
  <tr data-new="true" class="ts-new-row">
    <td class="ts-row-header ts-row-new"><i class="bi bi-star-fill" style="font-size:0.55rem"></i></td>
    <td><input type="date" name="tanggal" value="<?= date('Y-m-d'); ?>" class="ts-cell-input ts-datepicker"></td>
    <td><select name="id_pegawai" class="ts-cell-input ts-select2"><option value="">— Pilih —</option><?php foreach ($list_pegawai as $p): ?><option value="<?= $p->id_pegawai; ?>"><?= htmlspecialchars($p->nama_pegawai); ?></option><?php endforeach; ?></select></td>
    <td><select name="id_kebun" class="ts-cell-input ts-select2"><option value="">— Pilih —</option><?php foreach ($list_kebun_aktif as $k): ?><option value="<?= $k->id_kebun; ?>"><?= htmlspecialchars($k->nama_kebun); ?></option><?php endforeach; ?></select></td>
    <td><select name="id_kegiatan" class="ts-cell-input ts-select2"><option value="">— Pilih —</option><?php foreach ($list_kegiatan as $kg): ?><option value="<?= $kg->id_kegiatan; ?>" data-upah="<?= $kg->upah_per_jam; ?>"><?= htmlspecialchars($kg->nama_kegiatan); ?></option><?php endforeach; ?></select></td>
    <td><input type="time" name="jam_mulai" class="ts-cell-input ts-timepicker"></td>
    <td><input type="time" name="jam_selesai" class="ts-cell-input ts-timepicker"></td>
    <td><input type="text" inputmode="numeric" name="gaji" value="Rp 0" class="ts-cell-input ts-cell-num ts-currency"></td>
    <td><input type="text" inputmode="numeric" name="bonus" value="Rp 0" class="ts-cell-input ts-cell-num ts-currency"></td>
    <td class="ts-cell-total">Rp 0</td>
    <td><input type="text" name="keterangan" placeholder="—" class="ts-cell-input"></td>
    <td><select name="status_pembayaran" class="ts-cell-input"><option value="Belum Dibayar">Belum</option><option value="Sudah Dibayar">Sudah</option></select></td>
    <td class="ts-col-action">
      <button onclick="saveRow(this)" class="ts-grid-btn ts-grid-btn-save" title="Simpan"><i class="bi bi-check-lg"></i></button>
      <button onclick="deleteRow(this)" class="ts-grid-btn ts-grid-btn-del" title="Hapus baris"><i class="bi bi-x-lg"></i></button>
    </td>
  </tr>
</template>

<script src="<?= base_url('assets/js/jurnal.js'); ?>"></script>
