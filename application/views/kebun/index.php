<div class="ts-spreadsheet">
  <!-- Toolbar -->
  <div class="ts-sheet-toolbar">
    <div class="ts-toolbar-left">
      <?php if (has_permission('manage_master')): ?>
      <button class="ts-tb-btn ts-tb-accent" onclick="addNewRow()"><i class="bi bi-plus-lg"></i> Baris Baru</button>
      <?php endif; ?>
      <button class="ts-tb-btn" onclick="resetFilters()"><i class="bi bi-arrow-counterclockwise"></i> Reset Filter</button>
    </div>
  </div>

  <!-- Bulk Action Bar -->
  <?php if (has_permission('manage_master')): ?>
  <div class="ts-bulk-bar d-none" id="bulkBar">
    <div class="ts-bulk-left">
      <span class="ts-bulk-count"><span id="bulkCount">0</span> dipilih</span>
      <button class="ts-bulk-btn ts-bulk-btn-danger" onclick="bulkDelete()" title="Hapus yang dipilih"><i class="bi bi-trash"></i> Hapus</button>
    </div>
    <button class="ts-bulk-btn ts-bulk-close" onclick="clearSelection()" title="Batal pilih"><i class="bi bi-x-lg"></i></button>
  </div>
  <?php endif; ?>

  <!-- Spreadsheet Grid -->
  <div class="ts-sheet-grid">
    <table id="spreadsheetTable">
      <thead>
        <tr>
          <?php if (has_permission('manage_master')): ?>
          <th class="ts-row-header ts-corner"><input type="checkbox" class="ts-checkbox" id="selectAll" title="Pilih Semua"></th>
          <?php else: ?>
          <th class="ts-row-header ts-corner">#</th>
          <?php endif; ?>
          <th class="ts-col-head ts-resizable" data-col="nama" style="min-width:300px"><span class="col-letter">A</span><span class="col-name"><i class="bi bi-geo-alt"></i> Nama Kebun</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-resizable text-center" data-col="status" style="min-width:150px"><span class="col-letter">B</span><span class="col-name"><i class="bi bi-check-circle"></i> Status</span><button class="ts-filter-trigger"><i class="bi bi-caret-down-fill"></i></button><div class="ts-resize-handle"></div></th>
          <?php if (has_permission('manage_master')): ?>
          <th class="ts-col-action-head" style="min-width:70px"></th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody id="sheetBody">
        <?php foreach ($kebun as $k): ?>
          <tr data-id="<?= $k->id_kebun; ?>">
            <?php if (has_permission('manage_master')): ?>
            <td class="ts-row-header"><input type="checkbox" class="ts-checkbox ts-row-check" data-id="<?= $k->id_kebun; ?>"></td>
            <?php else: ?>
            <td class="ts-row-header"><?= $k->id_kebun; ?></td>
            <?php endif; ?>
            <td><input type="text" name="nama_kebun" value="<?= htmlspecialchars($k->nama_kebun); ?>" class="ts-cell-input" disabled></td>
            <td class="text-center">
              <div class="ts-status-badge <?= ($k->status == 'Aktif') ? 'ts-sb-success' : 'ts-sb-danger'; ?>">
                <i class="bi <?= ($k->status == 'Aktif') ? 'bi-check-circle-fill' : 'bi-x-circle-fill'; ?> me-1"></i>
                <span class="status-text"><?= $k->status; ?></span>
              </div>
              <select name="status" class="ts-cell-input d-none" disabled>
                <option value="Aktif" <?= ($k->status == 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                <option value="Nonaktif" <?= ($k->status == 'Nonaktif') ? 'selected' : ''; ?>>Nonaktif</option>
              </select>
            </td>
            <?php if (has_permission('manage_master')): ?>
            <td class="ts-col-action">
              <button onclick="editRow(this)" class="ts-grid-btn ts-grid-btn-edit" title="Edit"><i class="bi bi-pencil"></i></button>
              <button onclick="deleteRow(this)" class="ts-grid-btn ts-grid-btn-del" title="Hapus"><i class="bi bi-trash"></i></button>
              <button onclick="saveRow(this)" class="ts-grid-btn ts-grid-btn-save d-none" title="Simpan"><i class="bi bi-check-lg"></i></button>
              <button onclick="cancelEdit(this)" class="ts-grid-btn ts-grid-btn-cancel d-none" title="Batal"><i class="bi bi-x-lg"></i></button>
            </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Bottom -->
  <div class="ts-sheet-bottom">
    <div class="ts-sheet-tabs">
      <div class="ts-sheet-tab active"><i class="bi bi-geo-alt"></i> Data Kebun</div>
    </div>
    <div class="ts-sheet-statusbar">
      <div class="ts-ss-item"><span class="ts-ss-label">Jumlah Kebun:</span><span class="ts-ss-value" id="ssCount"><?= count($kebun); ?></span></div>
    </div>
  </div>
</div>

<!-- Template for New Row -->
<template id="ts-row-template">
  <tr data-new="true" class="ts-new-row">
    <td class="ts-row-header ts-row-new"><i class="bi bi-star-fill" style="font-size:0.55rem"></i></td>
    <td><input type="text" name="nama_kebun" class="ts-cell-input" placeholder="Nama Kebun..."></td>
    <td>
      <select name="status" class="ts-cell-input">
        <option value="Aktif">Aktif</option>
        <option value="Nonaktif">Nonaktif</option>
      </select>
    </td>
    <td class="ts-col-action">
      <button onclick="saveRow(this)" class="ts-grid-btn ts-grid-btn-save" title="Simpan"><i class="bi bi-check-lg"></i></button>
      <button onclick="deleteRow(this)" class="ts-grid-btn ts-grid-btn-del" title="Hapus baris"><i class="bi bi-x-lg"></i></button>
    </td>
  </tr>
</template>


