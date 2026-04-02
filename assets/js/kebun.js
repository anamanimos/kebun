/* ============================================
   TaniSync - Kebun Inline Spreadsheet Logic
   ============================================ */

window.resetFilters = function () {
  const BASE = document.querySelector('meta[name="base-url"]')?.content || (window.location.origin + '/kebun/');
  window.location.href = BASE + 'kebun';
};

window.addNewRow = function () {
  const sheetBody = document.getElementById('sheetBody');
  const tmpl = document.getElementById('ts-row-template');
  if (tmpl && sheetBody) {
    const clone = tmpl.content.cloneNode(true).firstElementChild;
    sheetBody.insertBefore(clone, sheetBody.firstChild);
  }
};

window.editRow = function (btn) {
  const tr = btn.closest('tr');
  tr.querySelectorAll('.ts-cell-input').forEach(i => { i.setAttribute('data-orig', i.value); i.disabled = false; i.classList.remove('d-none'); });
  tr.querySelector('.ts-status-badge')?.classList.add('d-none');
  tr.querySelector('.ts-grid-btn-edit')?.classList.add('d-none');
  tr.querySelector('.ts-grid-btn-del')?.classList.add('d-none');
  tr.querySelector('.ts-grid-btn-save')?.classList.remove('d-none');
  tr.querySelector('.ts-grid-btn-cancel')?.classList.remove('d-none');
};

window.cancelEdit = function (btn) {
  const tr = btn.closest('tr');
  tr.querySelectorAll('.ts-cell-input').forEach(i => { 
    if (i.hasAttribute('data-orig')) i.value = i.getAttribute('data-orig'); 
    i.disabled = true; 
    if (i.name === 'status') i.classList.add('d-none');
  });
  tr.querySelector('.ts-status-badge')?.classList.remove('d-none');
  tr.querySelector('.ts-grid-btn-edit')?.classList.remove('d-none');
  tr.querySelector('.ts-grid-btn-del')?.classList.remove('d-none');
  tr.querySelector('.ts-grid-btn-save')?.classList.add('d-none');
  tr.querySelector('.ts-grid-btn-cancel')?.classList.add('d-none');
};

window.saveRow = function (btn) {
  const tr = btn.closest('tr');
  const BASE = document.querySelector('meta[name="base-url"]')?.content || (window.location.origin + '/kebun/');
  const isNew = tr.hasAttribute('data-new');
  const data = {};
  tr.querySelectorAll('[name]').forEach(el => { data[el.name] = el.value; });

  if (!data.nama_kebun) { 
    if (typeof tsToast !== 'undefined') tsToast('Nama kebun wajib diisi', 'danger');
    else alert('Nama kebun wajib diisi');
    return; 
  }

  const id = tr.getAttribute('data-id');
  if (id) data.id_kebun = id;
  const url = isNew ? BASE + 'kebun/store' : BASE + 'kebun/update';

  btn.disabled = true;
  $.post(url, data, function (res) {
    btn.disabled = false;
    const r = JSON.parse(res);
    if (r.status === 'success') {
      if (typeof tsToast !== 'undefined') tsToast(r.message, 'success');
      tr.classList.remove('ts-row-dirty');
      tr.classList.add('ts-row-saved');
      setTimeout(() => tr.classList.remove('ts-row-saved'), 2000);
      
      // Update UI Badge
      const badge = tr.querySelector('.ts-status-badge');
      if (badge && data.status) {
          badge.className = `ts-status-badge ${data.status === 'Aktif' ? 'ts-sb-success' : 'ts-sb-danger'}`;
          badge.innerHTML = `<i class="bi ${data.status === 'Aktif' ? 'bi-check-circle-fill' : 'bi-x-circle-fill'} me-1"></i><span class="status-text">${data.status}</span>`;
      }

      if (isNew && r.id) {
        tr.removeAttribute('data-new');
        tr.classList.remove('ts-new-row');
        tr.setAttribute('data-id', r.id);
        tr.querySelector('.ts-row-new')?.classList.remove('ts-row-new');
        const actionTd = tr.querySelector('.ts-col-action');
        if (actionTd) {
           actionTd.innerHTML = `
              <button onclick="editRow(this)" class="ts-grid-btn ts-grid-btn-edit" title="Edit"><i class="bi bi-pencil"></i></button>
              <button onclick="deleteRow(this)" class="ts-grid-btn ts-grid-btn-del" title="Hapus"><i class="bi bi-trash"></i></button>
              <button onclick="saveRow(this)" class="ts-grid-btn ts-grid-btn-save d-none" title="Simpan"><i class="bi bi-check-lg"></i></button>
              <button onclick="cancelEdit(this)" class="ts-grid-btn ts-grid-btn-cancel d-none" title="Batal"><i class="bi bi-x-lg"></i></button>
           `;
        }

        // Add the badge column content to the new row if it was just matched
        const nameTd = tr.querySelector('td:nth-child(2)');
        if (nameTd) {
            const statusCell = document.createElement('td');
            statusCell.className = 'text-center';
            statusCell.innerHTML = `
              <div class="ts-status-badge ${data.status === 'Aktif' ? 'ts-sb-success' : 'ts-sb-danger'}">
                <i class="bi ${data.status === 'Aktif' ? 'bi-check-circle-fill' : 'bi-x-circle-fill'} me-1"></i>
                <span class="status-text">${data.status}</span>
              </div>
              <select name="status" class="ts-cell-input d-none" disabled>
                <option value="Aktif" ${data.status === 'Aktif' ? 'selected' : ''}>Aktif</option>
                <option value="Nonaktif" ${data.status === 'Nonaktif' ? 'selected' : ''}>Nonaktif</option>
              </select>
            `;
            tr.insertBefore(statusCell, tr.querySelector('.ts-col-action'));
        }

        addNewRow();
      }
      tr.querySelectorAll('.ts-cell-input').forEach(i => {
          i.disabled = true;
          if (i.name === 'status') i.classList.add('d-none');
      });
      tr.querySelector('.ts-status-badge')?.classList.remove('d-none');
      tr.querySelector('.ts-grid-btn-edit')?.classList.remove('d-none');
      tr.querySelector('.ts-grid-btn-del')?.classList.remove('d-none');
      tr.querySelector('.ts-grid-btn-save')?.classList.add('d-none');
      tr.querySelector('.ts-grid-btn-cancel')?.classList.add('d-none');
      updateStatusBar();
    } else { if (typeof tsToast !== 'undefined') tsToast(r.message, 'danger'); }
  }).fail(function () { btn.disabled = false; if (typeof tsToast !== 'undefined') tsToast('Gagal menyimpan', 'danger'); });
};

window.deleteRow = function (btn) {
  const tr = btn.closest('tr');
  const id = tr.getAttribute('data-id');
  const BASE = document.querySelector('meta[name="base-url"]')?.content || (window.location.origin + '/kebun/');
  const sheetBody = document.getElementById('sheetBody');

  if (!id && tr.hasAttribute('data-new')) { tr.remove(); if (sheetBody && !sheetBody.querySelector('.ts-new-row')) addNewRow(); return; }
  if (!id) return;

  const performDelete = () => {
    $.post(BASE + 'kebun/delete/' + id, function (res) {
      const r = JSON.parse(res);
      if (r.status === 'success') {
        if (typeof tsToast !== 'undefined') tsToast(r.message, 'success');
        tr.remove();
        updateStatusBar();
      } else { if (typeof tsToast !== 'undefined') tsToast(r.message, 'danger'); }
    });
  };

  if (typeof tsConfirmDelete !== 'undefined') tsConfirmDelete(performDelete);
  else if (confirm('Hapus data ini?')) performDelete();
};

window.clearSelection = function () {
  const sheetBody = document.getElementById('sheetBody');
  const selectAll = document.getElementById('selectAll');
  if (sheetBody) {
    sheetBody.querySelectorAll('.ts-row-check').forEach(cb => { cb.checked = false; cb.closest('tr').classList.remove('ts-row-selected'); });
  }
  if (selectAll) { selectAll.checked = false; selectAll.indeterminate = false; }
  updateBulkBar();
};

window.bulkDelete = function () {
  const sheetBody = document.getElementById('sheetBody');
  const BASE = document.querySelector('meta[name="base-url"]')?.content || (window.location.origin + '/kebun/');
  if (!sheetBody) return;
  const checked = sheetBody.querySelectorAll('.ts-row-check:checked');
  const ids = Array.from(checked).map(cb => cb.getAttribute('data-id')).filter(id => id);
  if (ids.length === 0) return;

  const performBulkDelete = () => {
    $.post(BASE + 'kebun/bulk_delete', { ids: ids }, function (res) {
      if (JSON.parse(res).status === 'success') {
        if (typeof tsToast !== 'undefined') tsToast(JSON.parse(res).message, 'success');
        checked.forEach(cb => cb.closest('tr').remove());
        clearSelection();
        updateStatusBar();
      } else { if (typeof tsToast !== 'undefined') tsToast(JSON.parse(res).message, 'danger'); }
    });
  };

  if (typeof tsConfirmDelete !== 'undefined') tsConfirmDelete(performBulkDelete);
  else if (confirm(`Hapus ${ids.length} data?`)) performBulkDelete();
};

function updateStatusBar() {
  const sheetBody = document.getElementById('sheetBody');
  if (sheetBody) {
    let c = sheetBody.querySelectorAll('tr[data-id]').length;
    if (document.getElementById('ssCount')) document.getElementById('ssCount').textContent = c;
  }
}

function updateBulkBar() {
  const sheetBody = document.getElementById('sheetBody');
  const bulkBar = document.getElementById('bulkBar');
  const bulkCount = document.getElementById('bulkCount');
  if (!sheetBody || !bulkBar) return;
  const checked = sheetBody.querySelectorAll('.ts-row-check:checked').length;
  if (checked > 0) { bulkBar.classList.remove('d-none'); if (bulkCount) bulkCount.textContent = checked; }
  else { bulkBar.classList.add('d-none'); }
}

document.addEventListener('DOMContentLoaded', function () {
  const sheetBody = document.getElementById('sheetBody');
  if (!sheetBody) return;

  // Header Filtering Logic
  const activeFilters = {}; 
  document.querySelectorAll('.ts-filter-trigger').forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      const th = btn.closest('th');
      showFilterMenu(btn, th.getAttribute('data-col'));
    });
  });

  function showFilterMenu(trigger, colKey) {
    document.querySelectorAll('.ts-filter-menu').forEach(m => m.remove());
    document.querySelectorAll('.ts-filter-trigger').forEach(t => t.classList.remove('active'));
    trigger.classList.add('active');
    const menu = document.createElement('div');
    menu.className = 'ts-filter-menu';
    const rect = trigger.getBoundingClientRect();
    menu.style.top = (rect.bottom + 5) + 'px';
    menu.style.left = Math.min(rect.left, window.innerWidth - 210) + 'px';
    
    // Values extraction
    const vals = new Set();
    sheetBody.querySelectorAll('tr[data-id]').forEach(tr => {
      let el = tr.querySelector('[name="nama_kebun"]');
      vals.add(el ? el.value : '');
    });
    const values = Array.from(vals).sort();
    const selected = activeFilters[colKey] || new Set(values);

    menu.innerHTML = `
      <input type="text" class="ts-filter-search" placeholder="Cari...">
      <div class="ts-filter-list">
        <label class="ts-filter-item"><input type="checkbox" class="ts-filter-all" ${selected.size === values.length ? 'checked' : ''}><span>(Pilih Semua)</span></label>
        ${values.map(v => `<label class="ts-filter-item"><input type="checkbox" value="${v}" class="ts-filter-check" ${selected.has(v) ? 'checked' : ''}><span>${v || '(Kosong)'}</span></label>`).join('')}
      </div>
      <div class="ts-filter-actions">
        <button class="ts-filter-btn ts-btn-clear">Reset</button>
        <button class="ts-filter-btn ts-filter-btn-primary ts-btn-ok">Ok</button>
      </div>
    `;
    document.body.appendChild(menu);

    menu.querySelector('.ts-filter-search')?.addEventListener('input', function() {
      const q = this.value.toLowerCase();
      menu.querySelectorAll('.ts-filter-item').forEach(item => {
        if (item.querySelector('.ts-filter-all')) return;
        item.style.display = item.querySelector('span').textContent.toLowerCase().includes(q) ? 'flex' : 'none';
      });
    });

    menu.querySelector('.ts-filter-all')?.addEventListener('change', function() {
      menu.querySelectorAll('.ts-filter-check').forEach(cb => cb.checked = this.checked);
    });

    menu.querySelector('.ts-btn-ok').addEventListener('click', () => {
      const newSelected = new Set();
      menu.querySelectorAll('.ts-filter-check:checked').forEach(cb => newSelected.add(cb.value));
      if (newSelected.size === values.length) { delete activeFilters[colKey]; trigger.classList.remove('active'); }
      else { activeFilters[colKey] = newSelected; trigger.classList.add('active'); }
      
      // Apply filters
      sheetBody.querySelectorAll('tr[data-id]').forEach(tr => {
        let isVisible = true;
        for (const ck in activeFilters) {
          let el = tr.querySelector('[name="nama_kebun"]');
          if (!activeFilters[ck].has(el ? el.value : '')) { isVisible = false; break; }
        }
        tr.style.display = isVisible ? '' : 'none';
      });
      updateStatusBar();
      menu.remove();
    });

    menu.querySelector('.ts-btn-clear').addEventListener('click', () => {
      delete activeFilters[colKey]; trigger.classList.remove('active'); 
      sheetBody.querySelectorAll('tr[data-id]').forEach(tr => { tr.style.display = ''; });
      updateStatusBar();
      menu.remove();
    });

    const closeMenu = (ev) => { if (!menu.contains(ev.target) && ev.target !== trigger) { menu.remove(); trigger.classList.remove('active'); document.removeEventListener('click', closeMenu); } };
    setTimeout(() => document.addEventListener('click', closeMenu), 10);
  }

  // Column Resize
  (function initColumnResize() {
    const table = document.getElementById('spreadsheetTable');
    if (!table) return;
    table.querySelectorAll('.ts-resize-handle').forEach(handle => {
      handle.addEventListener('mousedown', function (e) {
        e.preventDefault();
        const th = handle.closest('th'); const startX = e.pageX; const startW = th.offsetWidth;
        table.classList.add('ts-table-resizing');
        table.querySelectorAll('thead th').forEach(t => { t.style.width = t.offsetWidth + 'px'; });
        handle.classList.add('ts-resizing');
        const onMouseMove = (ev) => { th.style.width = Math.max(startW + ev.pageX - startX, 50) + 'px'; };
        const onMouseUp = () => { handle.classList.remove('ts-resizing'); document.removeEventListener('mousemove', onMouseMove); document.removeEventListener('mouseup', onMouseUp); };
        document.addEventListener('mousemove', onMouseMove); document.addEventListener('mouseup', onMouseUp);
      });
    });
  })();

  const selectAll = document.getElementById('selectAll');
  if (selectAll) {
    selectAll.addEventListener('change', function () {
      sheetBody.querySelectorAll('.ts-row-check').forEach(cb => { cb.checked = this.checked; cb.closest('tr').classList.toggle('ts-row-selected', this.checked); });
      updateBulkBar();
    });
  }

  sheetBody.addEventListener('change', function (e) {
    if (e.target.classList.contains('ts-row-check')) {
      e.target.closest('tr').classList.toggle('ts-row-selected', e.target.checked);
      const total = sheetBody.querySelectorAll('.ts-row-check').length;
      const checked = sheetBody.querySelectorAll('.ts-row-check:checked').length;
      if (selectAll) { selectAll.checked = total > 0 && total === checked; selectAll.indeterminate = checked > 0 && checked < total; }
      updateBulkBar();
    }
  });
});
