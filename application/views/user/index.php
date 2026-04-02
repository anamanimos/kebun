<div class="ts-spreadsheet">
  <!-- Toolbar -->
  <div class="ts-sheet-toolbar">
    <div class="ts-toolbar-left">
      <button class="ts-tb-btn ts-tb-accent" onclick="addNewRow()"><i class="bi bi-person-plus-fill"></i> Registrasi User</button>
      <button class="ts-tb-btn" onclick="location.reload()"><i class="bi bi-arrow-counterclockwise"></i> Segarkan</button>
    </div>
  </div>

  <!-- Grid -->
  <div class="ts-sheet-grid">
    <table id="userTable">
      <thead>
        <tr>
          <th class="ts-row-header ts-corner">#</th>
          <th class="ts-col-head ts-resizable" style="min-width:150px"><span class="col-name"><i class="bi bi-person-badge"></i> Nama Lengkap</span></th>
          <th class="ts-col-head ts-resizable" style="min-width:130px"><span class="col-name"><i class="bi bi-at"></i> Username</span></th>
          <th class="ts-col-head ts-resizable" style="min-width:130px"><span class="col-name"><i class="bi bi-key"></i> Password</span></th>
          <th class="ts-col-head ts-resizable" style="min-width:120px"><span class="col-name"><i class="bi bi-shield-lock"></i> Role</span></th>
          <th class="ts-col-head ts-resizable" style="min-width:150px"><span class="col-name"><i class="bi bi-telegram"></i> Telegram ID</span></th>
          <th class="ts-col-head ts-resizable" style="min-width:130px"><span class="col-name"><i class="bi bi-whatsapp"></i> WhatsApp</span></th>
          <th class="ts-col-head ts-resizable" style="min-width:180px"><span class="col-name"><i class="bi bi-at"></i> Telegram Username</span></th>
          <th class="ts-col-head" style="min-width:150px"><span class="col-name"><i class="bi bi-geo-alt"></i> Akses Kebun</span></th>
          <th class="ts-col-action-head" style="min-width:110px"></th>
        </tr>
      </thead>
      <tbody id="userBody">
        <!-- New User Row -->
        <tr data-new="true" class="ts-new-row">
          <td class="ts-row-header ts-row-new"><i class="bi bi-star-fill" style="font-size:0.55rem"></i></td>
          <td><input type="text" name="full_name" class="ts-cell-input" placeholder="Nama Lengkap..."></td>
          <td><input type="text" name="username" class="ts-cell-input" placeholder="Username..."></td>
          <td><input type="password" name="password" class="ts-cell-input" placeholder="Password..."></td>
          <td>
            <select name="id_role" class="ts-cell-input">
              <?php foreach ($roles_list as $rl): ?>
                <option value="<?= $rl->id_role; ?>"><?= htmlspecialchars($rl->name_role); ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><input type="text" name="telegram_id" class="ts-cell-input" placeholder="ID..."></td>
          <td><input type="text" name="whatsapp_number" class="ts-cell-input" placeholder="628..."></td>
          <td><input type="text" name="telegram_username" class="ts-cell-input" placeholder="@username"></td>
          <td class="text-center"><small class="text-muted">Simpan dulu</small></td>
          <td class="ts-col-action">
            <button onclick="saveRow(this)" class="ts-grid-btn ts-grid-btn-save" title="Simpan"><i class="bi bi-check-lg"></i></button>
            <button onclick="deleteRow(this)" class="ts-grid-btn ts-grid-btn-del" title="Hapus"><i class="bi bi-x-lg"></i></button>
          </td>
        </tr>

        <!-- Existing Users -->
        <?php foreach ($users as $u): ?>
        <tr data-id="<?= $u->id_user; ?>" data-role-slug="<?= $u->role_slug; ?>">
          <td class="ts-row-header"><?= $u->id_user; ?></td>
          <td><input type="text" name="full_name" value="<?= htmlspecialchars($u->full_name); ?>" class="ts-cell-input" disabled></td>
          <td><input type="text" value="<?= $u->username; ?>" class="ts-cell-input" disabled readonly></td>
          <td><input type="password" name="password" placeholder="••••••••" class="ts-cell-input" disabled></td>
          <td>
            <select name="id_role" class="ts-cell-input" disabled>
              <?php foreach ($roles_list as $rl): ?>
                <option value="<?= $rl->id_role; ?>" <?= ($u->id_role == $rl->id_role) ? 'selected' : ''; ?>><?= htmlspecialchars($rl->name_role); ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><input type="text" name="telegram_id" value="<?= $u->telegram_id; ?>" class="ts-cell-input" disabled></td>
          <td><input type="text" name="whatsapp_number" value="<?= $u->whatsapp_number; ?>" class="ts-cell-input" disabled></td>
          <td><input type="text" name="telegram_username" value="<?= $u->telegram_username; ?>" class="ts-cell-input" disabled></td>
          <td class="text-center">
            <?php if ($u->role_slug != 'superadmin'): ?>
              <button onclick="openAssignment(<?= $u->id_user; ?>, '<?= htmlspecialchars($u->full_name); ?>')" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-bill" style="font-size:0.75rem">Kelola Akses</button>
            <?php else: ?>
              <span class="badge bg-success-subtle text-success border border-success-subtle rounded-bill" style="font-size:0.7rem">Akses Penuh</span>
            <?php endif; ?>
          </td>
          <td class="ts-col-action">
            <button onclick="editRow(this)" class="ts-grid-btn ts-grid-btn-edit" title="Edit"><i class="bi bi-pencil"></i></button>
            <button onclick="deleteUser(<?= $u->id_user; ?>)" class="ts-grid-btn ts-grid-btn-del" title="Hapus"><i class="bi bi-trash"></i></button>
            <button onclick="saveRow(this)" class="ts-grid-btn ts-grid-btn-save d-none" title="Simpan"><i class="bi bi-check-lg"></i></button>
            <button onclick="cancelEdit(this)" class="ts-grid-btn ts-grid-btn-cancel d-none" title="Batal"><i class="bi bi-x-lg"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Assignment Modal -->
<div class="modal fade" id="assignmentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glass-card">
      <div class="modal-header border-0">
        <h5 class="modal-title"><i class="bi bi-geo-alt-fill me-2 color-primary"></i> Akses Kebun: <span id="assignUserName" class="fw-bold"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="assignUserId">
        <div class="mb-2">
          <label class="form-label text-muted small mb-3">Pilih kebun yang dapat diakses user ini:</label>
          <div class="ts-assign-container" id="kebunCheckboxList">
            <?php foreach ($list_kebun as $k): ?>
              <div class="ts-assign-item">
                <div class="form-check d-flex align-items-center m-0">
                  <input class="form-check-input kebun-check me-3" type="checkbox" value="<?= $k->id_kebun; ?>" id="kebun_<?= $k->id_kebun; ?>">
                  <label class="form-check-label ts-assign-label w-100" for="kebun_<?= $k->id_kebun; ?>">
                    <span class="ts-assign-title"><?= htmlspecialchars($k->nama_kebun); ?></span>
                  </label>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-light rounded-bill" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary rounded-bill px-4" onclick="saveAssignments()">Simpan Akses</button>
      </div>
    </div>
  </div>
</div>

<style>
.hover-bg:hover { background: var(--bg-surface-hover); }
.rounded-bill { border-radius: 50px !important; }
.glass-card { 
  background: var(--glass-bg); 
  backdrop-filter: var(--glass-blur); 
  border: 1px solid var(--glass-border); 
  border-radius: 20px; 
  box-shadow: var(--glass-shadow); 
}
.color-primary { color: var(--primary); }

/* Assignment Design */
.ts-assign-container {
  max-height: 350px;
  overflow-y: auto;
  padding-right: 5px;
}
.ts-assign-item {
  padding: 10px 12px;
  border-radius: 10px;
  transition: all 0.2s;
  margin-bottom: 2px;
}
.ts-assign-item:hover {
  background: var(--bg-surface-hover);
}
.ts-assign-label {
  cursor: pointer;
}
.ts-assign-title {
  font-size: 0.875rem;
  font-weight: 500;
  color: var(--text-primary);
}
.ts-assign-container::-webkit-scrollbar { width: 4px; }
.ts-assign-container::-webkit-scrollbar-thumb { background: var(--glass-border); border-radius: 10px; }
</style>
