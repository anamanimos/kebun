<div class="ts-spreadsheet">
  <!-- Toolbar -->
  <div class="ts-sheet-toolbar">
    <div class="ts-toolbar-left">
      <button class="ts-tb-btn ts-tb-accent" onclick="addNewRole()"><i class="bi bi-shield-plus-fill"></i> Tambah Role</button>
      <button class="ts-tb-btn" onclick="location.reload()"><i class="bi bi-arrow-counterclockwise"></i> Segarkan</button>
    </div>
  </div>

  <!-- Grid -->
  <div class="ts-sheet-grid">
    <table id="roleTable">
      <thead>
        <tr>
          <th class="ts-row-header ts-corner">#</th>
          <th class="ts-col-head ts-resizable" style="min-width:150px"><span class="col-name"><i class="bi bi-tag"></i> Nama Role</span></th>
          <th class="ts-col-head ts-resizable" style="min-width:130px"><span class="col-name"><i class="bi bi-code-slash"></i> Slug</span></th>
          <th class="ts-col-head ts-resizable" style="min-width:250px"><span class="col-name"><i class="bi bi-info-circle"></i> Deskripsi</span></th>
          <th class="ts-col-head" style="min-width:180px"><span class="col-name"><i class="bi bi-shield-check"></i> Izin (Permissions)</span></th>
          <th class="ts-col-action-head" style="min-width:110px"></th>
        </tr>
      </thead>
      <tbody id="roleBody">
        <!-- New Role Row -->
        <tr data-new="true" class="ts-new-role">
          <td class="ts-row-header ts-row-new"><i class="bi bi-star-fill" style="font-size:0.55rem"></i></td>
          <td><input type="text" name="name_role" class="ts-cell-input" placeholder="Nama Role..."></td>
          <td><input type="text" name="slug" class="ts-cell-input" placeholder="slug_role..."></td>
          <td><input type="text" name="description" class="ts-cell-input" placeholder="Deskripsi role..."></td>
          <td class="text-center"><small class="text-muted">Simpan dulu</small></td>
          <td class="ts-col-action">
            <button onclick="saveRole(this)" class="ts-grid-btn ts-grid-btn-save" title="Simpan"><i class="bi bi-check-lg"></i></button>
            <button onclick="deleteRow(this)" class="ts-grid-btn ts-grid-btn-del" title="Hapus"><i class="bi bi-x-lg"></i></button>
          </td>
        </tr>

        <!-- Existing Roles -->
        <?php foreach ($roles as $r): ?>
        <tr data-id="<?= $r->id_role; ?>" data-slug="<?= $r->slug; ?>">
          <td class="ts-row-header"><?= $r->id_role; ?></td>
          <td><input type="text" name="name_role" value="<?= htmlspecialchars($r->name_role); ?>" class="ts-cell-input" disabled></td>
          <td><input type="text" value="<?= $r->slug; ?>" class="ts-cell-input" disabled readonly></td>
          <td><input type="text" name="description" value="<?= htmlspecialchars($r->description); ?>" class="ts-cell-input" disabled></td>
          <td class="text-center">
            <button onclick="openPermission(<?= $r->id_role; ?>, '<?= htmlspecialchars($r->name_role); ?>')" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-bill" style="font-size:0.75rem">Atur Izin</button>
          </td>
          <td class="ts-col-action">
            <?php if (!in_array($r->slug, ['superadmin'])): ?>
            <button onclick="editRow(this)" class="ts-grid-btn ts-grid-btn-edit" title="Edit"><i class="bi bi-pencil"></i></button>
            <?php if (!in_array($r->slug, ['superadmin', 'admin', 'investor'])): ?>
            <button onclick="deleteRole(<?= $r->id_role; ?>)" class="ts-grid-btn ts-grid-btn-del" title="Hapus"><i class="bi bi-trash"></i></button>
            <?php endif; ?>
            <button onclick="saveRole(this)" class="ts-grid-btn ts-grid-btn-save d-none" title="Simpan"><i class="bi bi-check-lg"></i></button>
            <button onclick="cancelEdit(this)" class="ts-grid-btn ts-grid-btn-cancel d-none" title="Batal"><i class="bi bi-x-lg"></i></button>
            <?php else: ?>
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-bill" style="font-size:0.7rem">System Locked</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Permission Modal -->
<div class="modal fade" id="permissionModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glass-card">
      <div class="modal-header border-0">
        <h5 class="modal-title"><i class="bi bi-shield-check me-2 color-primary"></i> Atur Izin: <span id="permRoleName" class="fw-bold"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="permRoleId">
        <div class="mb-2">
          <div class="ts-perm-container" id="permsGrid">
            <?php 
              $current_module = '';
              foreach ($all_permissions as $p): 
                if ($current_module != $p->module):
                  $current_module = $p->module;
                  echo '<div class="ts-perm-section">' . $p->module . '</div>';
                endif;
            ?>
              <div class="ts-perm-item">
                <div class="form-check d-flex align-items-center m-0">
                  <input class="form-check-input perm-check me-3" type="checkbox" value="<?= $p->id_permission; ?>" id="perm_<?= $p->id_permission; ?>" data-slug="<?= $p->slug; ?>">
                  <label class="form-check-label ts-perm-label" for="perm_<?= $p->id_permission; ?>">
                    <span class="ts-perm-title"><?= $p->name_permission; ?></span>
                    <span class="ts-perm-desc"><?= $p->description; ?></span>
                  </label>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-light rounded-bill" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary rounded-bill px-4" onclick="savePermissions()">Simpan Izin</button>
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
.ts-new-role { display: none; }

/* Permission Design */
.ts-perm-container {
  max-height: 400px;
  overflow-y: auto;
  padding-right: 5px;
}
.ts-perm-section {
  font-size: 0.7rem;
  font-weight: 800;
  text-transform: uppercase;
  color: var(--primary);
  letter-spacing: 0.05em;
  padding: 12px 0 8px;
  border-bottom: 1px solid var(--glass-border);
  margin-bottom: 8px;
}
.ts-perm-item {
  padding: 8px 12px;
  border-radius: 10px;
  transition: all 0.2s;
  margin-bottom: 2px;
}
.ts-perm-item:hover {
  background: var(--bg-surface-hover);
}
.ts-perm-label {
  display: flex;
  flex-direction: column;
  cursor: pointer;
}
.ts-perm-title {
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--text-primary);
}
.ts-perm-desc {
  font-size: 0.7rem;
  color: var(--text-muted);
}
.ts-perm-container::-webkit-scrollbar { width: 4px; }
.ts-perm-container::-webkit-scrollbar-thumb { background: var(--glass-border); border-radius: 10px; }
</style>
