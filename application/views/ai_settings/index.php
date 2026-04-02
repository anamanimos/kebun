<div class="ts-spreadsheet">
  <!-- Toolbar -->
  <div class="ts-sheet-toolbar">
    <div class="ts-toolbar-left">
      <button class="ts-tb-btn ts-tb-accent" onclick="addNewRow()"><i class="bi bi-plus-lg"></i> Tambah Profil AI</button>
      <button class="ts-tb-btn" onclick="location.reload()"><i class="bi bi-arrow-counterclockwise"></i> Segarkan</button>
    </div>
    <div class="ts-toolbar-right d-none d-md-flex">
        <div class="alert alert-info py-1 px-3 mb-0 border-0 rounded-pill shadow-sm" style="font-size: 0.75rem; background: var(--primary-light); color: var(--primary-dark);">
            <i class="bi bi-info-circle-fill me-1"></i> Profil aktif akan digunakan secara global.
        </div>
    </div>
  </div>

  <!-- Grid -->
  <div class="ts-sheet-grid">
    <table id="aiConfigTable">
      <thead>
        <tr>
          <th class="ts-row-header ts-corner">#</th>
          <th class="ts-col-head ts-resizable" style="min-width:200px"><span class="col-name"><i class="bi bi-tag-fill"></i> Nama Profil</span><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-resizable" style="min-width:140px"><span class="col-name"><i class="bi bi-hdd-network-fill"></i> Provider</span><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-resizable" style="min-width:180px"><span class="col-name"><i class="bi bi-key-fill"></i> API Key</span><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-resizable" style="min-width:260px"><span class="col-name"><i class="bi bi-link-45deg"></i> Base URL</span><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head ts-resizable" style="min-width:280px"><span class="col-name"><i class="bi bi-cpu"></i> Model</span><div class="ts-resize-handle"></div></th>
          <th class="ts-col-head text-center" style="min-width:150px"><span class="col-name"><i class="bi bi-check-circle"></i> Status</span><div class="ts-resize-handle"></div></th>
          <th class="ts-col-action-head" style="min-width:100px"></th>
        </tr>
      </thead>
      <tbody id="aiConfigBody">
        <!-- New Profile Row -->
        <tr data-new="true" class="ts-new-row" style="display:none;">
          <td class="ts-row-header ts-row-new"><i class="bi bi-star-fill" style="font-size:0.55rem"></i></td>
          <td><input type="text" name="profile_name" class="ts-cell-input" placeholder="Nama Profil..."></td>
          <td>
            <select name="provider_type" class="ts-cell-input">
                <option value="openai">OpenAI</option>
                <option value="custom">Custom (Sumopod)</option>
            </select>
          </td>
          <td><input type="password" name="api_key" class="ts-cell-input" placeholder="sk-..."></td>
          <td><input type="text" name="api_base_url" class="ts-cell-input" value="https://api.openai.com/v1"></td>
          <td>
            <input type="text" name="model_name" class="ts-cell-input" placeholder="Contoh: gpt-4o, deepseek-v3, dll">
          </td>
          <td class="text-center"><small class="text-muted">Draft</small></td>
          <td class="ts-col-action">
            <button onclick="saveRow(this)" class="ts-grid-btn ts-grid-btn-save" title="Simpan"><i class="bi bi-check-lg"></i></button>
            <button onclick="cancelNewRow(this)" class="ts-grid-btn ts-grid-btn-del" title="Batal"><i class="bi bi-x-lg"></i></button>
          </td>
        </tr>

        <!-- Existing Profiles -->
        <?php if (empty($profiles)): ?>
            <tr>
                <td colspan="8" class="ts-sheet-empty py-5">
                    <i class="bi bi-robot"></i>
                    <span>Belum ada profil AI. Klik "Tambah Profil AI" untuk memulai.</span>
                </td>
            </tr>
        <?php endif; ?>
        <?php foreach ($profiles as $p): ?>
        <tr data-id="<?= $p->id; ?>">
          <td class="ts-row-header"><?= $p->id; ?></td>
          <td><input type="text" name="profile_name" value="<?= htmlspecialchars($p->profile_name); ?>" class="ts-cell-input ts-cell-bold" disabled></td>
          <td>
            <select name="provider_type" class="ts-cell-input" disabled>
                <option value="openai" <?= ($p->provider_type == 'openai') ? 'selected' : ''; ?>>OpenAI</option>
                <option value="custom" <?= ($p->provider_type == 'custom') ? 'selected' : ''; ?>>Custom (Sumopod)</option>
            </select>
          </td>
          <td><input type="password" name="api_key" value="••••••••••••••••" class="ts-cell-input" disabled></td>
          <td><input type="text" name="api_base_url" value="<?= $p->api_base_url; ?>" class="ts-cell-input" disabled></td>
          <td>
            <input type="text" name="model_name" value="<?= $p->model_name; ?>" class="ts-cell-input" disabled>
          </td>
          <td class="text-center">
            <?php if ($p->is_active): ?>
                <span class="ts-sheet-badge ts-sb-success"><i class="bi bi-check-circle-fill me-1"></i> Aktif</span>
            <?php else: ?>
                <button onclick="activateProfile(<?= $p->id; ?>)" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 btn-activate" style="font-size:0.65rem; height:20px; line-height:1">Aktifkan</button>
            <?php endif; ?>
          </td>
          <td class="ts-col-action">
            <button onclick="editRow(this)" class="ts-grid-btn ts-grid-btn-edit" title="Edit"><i class="bi bi-pencil"></i></button>
            <button onclick="testConnection(<?= $p->id; ?>, this)" class="ts-grid-btn btn-test" title="Tes Koneksi"><i class="bi bi-plug"></i></button>
            <button onclick="deleteProfile(<?= $p->id; ?>)" class="ts-grid-btn ts-grid-btn-del" title="Hapus"><i class="bi bi-trash"></i></button>
            
            <button onclick="updateRow(<?= $p->id; ?>, this)" class="ts-grid-btn ts-grid-btn-save d-none" title="Simpan"><i class="bi bi-check-lg"></i></button>
            <button onclick="cancelEdit(this)" class="ts-grid-btn ts-grid-btn-cancel d-none" title="Batal"><i class="bi bi-x-lg"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Bottom -->
  <div class="ts-sheet-bottom">
    <div class="ts-sheet-tabs">
      <div class="ts-sheet-tab active"><i class="bi bi-robot"></i> Pengaturan AI</div>
      <button class="ts-sheet-tab-add" onclick="addNewRow()"><i class="bi bi-plus"></i></button>
    </div>
    <div class="ts-sheet-statusbar">
      <div class="ts-ss-item"><span class="ts-ss-label">Total Profil:</span><span class="ts-ss-value"><?= count($profiles); ?></span></div>
      <div class="ts-ss-item"><span class="ts-ss-label">Status:</span><span class="ts-ss-value text-success">Sistem Siap</span></div>
    </div>
  </div>
</div>
