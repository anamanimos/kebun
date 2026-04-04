/* ============================================
   TaniSync - Jurnal Inline Spreadsheet Logic
   ============================================ */
document.addEventListener('DOMContentLoaded', function () {
  const BASE = document.querySelector('meta[name="base-url"]')?.content
    || (window.location.origin + '/kebun/');
  const sheetBody = document.getElementById('sheetBody');
  if (!sheetBody) return;

  // ==========================================
  // Plugins (Select2 & Flatpickr)
  // ==========================================
  function initPlugins(tr) {
    if (typeof $ !== 'undefined' && $.fn.select2) {
      $(tr).find('.ts-select2').select2({
        width: '100%',
        dropdownAutoWidth: true,
        dropdownCssClass: 'ts-select2-dropdown'
      });
    }
    if (typeof flatpickr !== 'undefined') {
      tr.querySelectorAll('.ts-datepicker').forEach(el => {
        flatpickr(el, { 
          dateFormat: 'Y-m-d',
          altInput: true,
          altFormat: 'd/m/Y',
          allowInput: true
        });
      });
      tr.querySelectorAll('.ts-timepicker').forEach(el => {
        flatpickr(el, {
          enableTime: true,
          noCalendar: true,
          dateFormat: "H:i",
          time_24hr: true,
          allowInput: true,
          altInput: true,
          altFormat: "H:i"
        });
      });
    }
  }

  function destroyPlugins(tr) {
    if (typeof $ !== 'undefined' && $.fn.select2) {
      $(tr).find('.ts-select2').each(function() {
        if ($(this).data('select2')) {
          $(this).select2('destroy');
        }
      });
    }
    if (typeof flatpickr !== 'undefined') {
      tr.querySelectorAll('.ts-datepicker, .ts-timepicker').forEach(el => {
        if (el._flatpickr) el._flatpickr.destroy();
      });
    }
  }

  // Initialize plugins for the default active new row
  const firstNewRow = sheetBody.querySelector('.ts-new-row');
  if (firstNewRow) initPlugins(firstNewRow);

  // ==========================================
  // Auto-Calculate per Row
  // ==========================================
  sheetBody.addEventListener('change', function (e) {
    const tr = e.target.closest('tr');
    if (!tr) return;
    const name = e.target.name;
    if (['id_kegiatan', 'jam_mulai', 'jam_selesai'].includes(name)) calcGaji(tr);
    if (['gaji', 'bonus'].includes(name)) calcTotal(tr);
    markDirty(tr);
  });

  sheetBody.addEventListener('input', function (e) {
    const tr = e.target.closest('tr');
    if (!tr) return;
    
    // Auto-format currency
    if (e.target.classList.contains('ts-currency')) {
      let rawText = e.target.value.replace(/[^0-9]/g, '');
      if (rawText === '') {
        e.target.value = '0';
      } else {
        let rawNum = parseInt(rawText, 10);
        e.target.value = 'Rp ' + rawNum.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
      }
    }
    
    if (['gaji', 'bonus'].includes(e.target.name)) { calcTotal(tr); markDirty(tr); }
  });

  function calcGaji(tr) {
    const sel = tr.querySelector('[name="id_kegiatan"]');
    const m = tr.querySelector('[name="jam_mulai"]')?.value;
    const s = tr.querySelector('[name="jam_selesai"]')?.value;
    if (!sel || !m || !s) return;
    const upah = parseFloat(sel.options[sel.selectedIndex]?.getAttribute('data-upah')) || 0;
    if (!upah) return;
    const [h1, m1] = m.split(':').map(Number);
    const [h2, m2] = s.split(':').map(Number);
    let dur = (h2 + m2 / 60) - (h1 + m1 / 60);
    if (dur < 0) dur += 24;
    const g = Math.round(dur * upah);
    const gi = tr.querySelector('[name="gaji"]');
    if (gi) gi.value = 'Rp ' + g.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    calcTotal(tr);
  }

  function calcTotal(tr) {
    const gVal = tr.querySelector('[name="gaji"]')?.value || '0';
    const bVal = tr.querySelector('[name="bonus"]')?.value || '0';
    const g = parseInt(gVal.replace(/[^0-9]/g, ''), 10) || 0;
    const b = parseInt(bVal.replace(/[^0-9]/g, ''), 10) || 0;
    const tc = tr.querySelector('.ts-cell-total');
    if (tc) tc.textContent = 'Rp ' + (g + b).toLocaleString('id-ID');
  }

  // ==========================================
  // Dirty / Saved State
  // ==========================================
  function markDirty(tr) { tr.classList.add('ts-row-dirty'); tr.classList.remove('ts-row-saved'); }
  function markSaved(tr) {
    tr.classList.remove('ts-row-dirty');
    tr.classList.add('ts-row-saved');
    setTimeout(() => tr.classList.remove('ts-row-saved'), 2000);
  }

  // ==========================================
  // Edit & Cancel Mode
  // ==========================================
  window.editRow = function (btn) {
    const tr = btn.closest('tr');
    tr.querySelectorAll('.ts-cell-input').forEach(i => {
      i.setAttribute('data-orig', i.value); // Store original value to allow cancellation
      i.disabled = false;
    });
    initPlugins(tr);
    toggleEditButtons(tr, true);
  };

  window.cancelEdit = function (btn) {
    const tr = btn.closest('tr');
    destroyPlugins(tr); // Must destroy first so native inputs are exposed
    tr.querySelectorAll('.ts-cell-input').forEach(i => {
      if (i.hasAttribute('data-orig')) i.value = i.getAttribute('data-orig');
      i.disabled = true;
    });
    calcGaji(tr); // recompute in case they messed with total
    tr.classList.remove('ts-row-dirty');
    toggleEditButtons(tr, false);
  };

  function toggleEditButtons(tr, isEditing) {
    const btnEdit = tr.querySelector('.ts-grid-btn-edit');
    const btnDel = tr.querySelector('.ts-grid-btn-del');
    const btnSave = tr.querySelector('.ts-grid-btn-save');
    const btnCancel = tr.querySelector('.ts-grid-btn-cancel');
    if (btnEdit) btnEdit.classList.toggle('d-none', isEditing);
    if (btnDel) btnDel.classList.toggle('d-none', isEditing);
    if (btnSave) btnSave.classList.toggle('d-none', !isEditing);
    if (btnCancel) btnCancel.classList.toggle('d-none', !isEditing);
  }

  // ==========================================
  // Save Row
  // ==========================================
  window.saveRow = function (btn) {
    const tr = btn.closest('tr');
    const isNew = tr.hasAttribute('data-new');
    const data = {};
    tr.querySelectorAll('[name]').forEach(el => { data[el.name] = el.value; });

    if (!data.tanggal || !data.id_pegawai || !data.id_kebun || !data.id_kegiatan || !data.jam_mulai || !data.jam_selesai) {
      tsToast('Lengkapi semua kolom wajib', 'danger');
      return;
    }
    
    // Strip Rupiah prefix and dots before processing or sending
    if (data.gaji) data.gaji = data.gaji.replace(/[^0-9]/g, '');
    if (data.bonus) data.bonus = data.bonus.replace(/[^0-9]/g, '');

    if (!data.gaji || data.gaji === '0') { 
      calcGaji(tr); 
      let re = tr.querySelector('[name="gaji"]')?.value || '0';
      data.gaji = re.replace(/[^0-9]/g, ''); 
    }

    const id = tr.getAttribute('data-id');
    if (id) data.id_jurnal = id;
    const url = isNew ? BASE + 'jurnal/store' : BASE + 'jurnal/update';

    btn.disabled = true;
    $.post(url, data, function (res) {
      btn.disabled = false;
      const r = JSON.parse(res);
      if (r.status === 'success') {
        tsToast(r.message, 'success');
        markSaved(tr);
        if (isNew && r.id) {
          tr.removeAttribute('data-new');
          tr.classList.remove('ts-new-row');
          tr.setAttribute('data-id', r.id);
          tr.querySelector('.ts-row-new')?.classList.remove('ts-row-new');
          
          // Re-inject edit action buttons
          const actionTd = tr.querySelector('.ts-col-action');
          if (actionTd) {
             actionTd.innerHTML = `
                <button onclick="editRow(this)" class="ts-grid-btn ts-grid-btn-edit" title="Edit"><i class="bi bi-pencil"></i></button>
                <button onclick="deleteRow(this)" class="ts-grid-btn ts-grid-btn-del" title="Hapus"><i class="bi bi-trash"></i></button>
                <button onclick="saveRow(this)" class="ts-grid-btn ts-grid-btn-save d-none" title="Simpan"><i class="bi bi-check-lg"></i></button>
                <button onclick="cancelEdit(this)" class="ts-grid-btn ts-grid-btn-cancel d-none" title="Batal"><i class="bi bi-x-lg"></i></button>
             `;
          }

          renumberRows();
          addNewRow();
        }
        
        // After save (either new or existing), lock it back to text mode
        destroyPlugins(tr);
        tr.querySelectorAll('.ts-cell-input').forEach(i => i.disabled = true);
        toggleEditButtons(tr, false);
        
        updateStatusBar();
      } else { tsToast(r.message, 'danger'); }
    }).fail(function () { btn.disabled = false; tsToast('Gagal menyimpan', 'danger'); });
  };

  // ==========================================
  // Delete Row
  // ==========================================
  window.deleteRow = function (btn) {
    const tr = btn.closest('tr');
    const id = tr.getAttribute('data-id');
    if (!id && tr.hasAttribute('data-new')) {
      tr.remove();
      if (!sheetBody.querySelector('.ts-new-row')) addNewRow();
      return;
    }
    if (!id) return;
    tsConfirmDelete(() => {
      $.post(BASE + 'jurnal/delete/' + id, function (res) {
        const r = JSON.parse(res);
        if (r.status === 'success') { tsToast(r.message, 'success'); tr.remove(); renumberRows(); updateStatusBar(); }
        else { tsToast(r.message, 'danger'); }
      });
    });
  };

  // ==========================================
  // Reset Filters
  // ==========================================
  window.resetFilters = function () {
    window.location.href = BASE + 'jurnal';
  };

  // ==========================================
  // Add New Row
  // ==========================================
  window.addNewRow = function () {
    const tmpl = document.getElementById('ts-row-template');
    if (tmpl) {
      const clone = tmpl.content.cloneNode(true).firstElementChild;
      sheetBody.insertBefore(clone, sheetBody.firstChild);
      initPlugins(clone);
    }
    const grid = document.querySelector('.ts-sheet-grid');
    if (grid) grid.scrollTop = 0;
  };

  // ==========================================
  // Helpers
  // ==========================================
  function renumberRows() {
    let n = 1;
    sheetBody.querySelectorAll('tr').forEach(tr => {
      const h = tr.querySelector('.ts-row-header');
      if (h && !tr.hasAttribute('data-new')) h.textContent = n++;
    });
  }

  function updateStatusBar() {
    let c = 0, sg = 0, sb = 0;
    sheetBody.querySelectorAll('tr[data-id]').forEach(tr => {
      if (tr.style.display === 'none') return; // Skip filtered rows
      c++;
      let gv = tr.querySelector('[name="gaji"]')?.value || '0';
      let bv = tr.querySelector('[name="bonus"]')?.value || '0';
      sg += parseInt(gv.replace(/[^0-9]/g, ''), 10) || 0;
      sb += parseInt(bv.replace(/[^0-9]/g, ''), 10) || 0;
    });
    const f = n => 'Rp ' + n.toLocaleString('id-ID');
    const el = id => document.getElementById(id);
    if (el('ssCount')) el('ssCount').textContent = c;
    if (el('ssGaji')) el('ssGaji').textContent = f(sg);
    if (el('ssBonus')) el('ssBonus').textContent = f(sb);
    if (el('ssTotal')) el('ssTotal').textContent = f(sg + sb);
  }

  // Ctrl+S to save focused row
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
      e.preventDefault();
      const tr = document.activeElement?.closest('tr');
      if (tr && sheetBody.contains(tr)) {
        const btn = tr.querySelector('.ts-grid-btn-save');
        if (btn) btn.click();
      }
    }
  });

  // ==========================================
  // Header Filtering Logic (Excel-like)
  // ==========================================
  const activeFilters = {}; // { colKey: Set(values) }

  document.querySelectorAll('.ts-filter-trigger').forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      const th = btn.closest('th');
      const colKey = th.getAttribute('data-col');
      showFilterMenu(btn, colKey);
    });
  });

  function showFilterMenu(trigger, colKey) {
    // Remove existing menus
    document.querySelectorAll('.ts-filter-menu').forEach(m => m.remove());
    document.querySelectorAll('.ts-filter-trigger').forEach(t => t.classList.remove('active'));
    trigger.classList.add('active');

    const menu = document.createElement('div');
    menu.className = 'ts-filter-menu';
    
    // Position menu relative to trigger
    const rect = trigger.getBoundingClientRect();
    menu.style.top = (rect.bottom + 5) + 'px';
    menu.style.left = Math.min(rect.left, window.innerWidth - 210) + 'px';

    // Get unique values for this column
    const isDate = colKey === 'tanggal';
    let values = [];
    let selected;

    if (isDate) {
      selected = activeFilters[colKey] || null; // Will store [start, end]
    } else {
      values = getUniqueValues(colKey);
      selected = activeFilters[colKey] || new Set(values);
    }

    let html = '';
    if (isDate) {
      html = `
        <div style="font-size: 0.75rem; color: #64748b; margin-bottom: 4px;">Pilih rentang tanggal:</div>
        <input type="text" class="ts-filter-range-input" placeholder="Pilih rentang...">
        <div class="ts-filter-actions">
          <button class="ts-filter-btn ts-btn-clear">Reset</button>
          <button class="ts-filter-btn ts-filter-btn-primary ts-btn-ok">Ok</button>
        </div>
      `;
    } else {
      html = `
        <input type="text" class="ts-filter-search" placeholder="Cari...">
        <div class="ts-filter-list">
          <label class="ts-filter-item">
            <input type="checkbox" class="ts-filter-all" ${selected.size === values.length ? 'checked' : ''}>
            <span>(Pilih Semua)</span>
          </label>
          ${values.map(v => `
            <label class="ts-filter-item">
              <input type="checkbox" value="${v}" class="ts-filter-check" ${selected.has(v) ? 'checked' : ''}>
              <span>${v || '(Kosong)'}</span>
            </label>
          `).join('')}
        </div>
        <div class="ts-filter-actions">
          <button class="ts-filter-btn ts-btn-clear">Reset</button>
          <button class="ts-filter-btn ts-filter-btn-primary ts-btn-ok">Ok</button>
        </div>
      `;
    }

    menu.innerHTML = html;
    document.body.appendChild(menu);

    if (isDate) {
      const rangeInput = menu.querySelector('.ts-filter-range-input');
      const fp = flatpickr(rangeInput, {
        mode: "range",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "d/m/Y",
        defaultDate: selected,
        locale: { rangeSeparator: ' s/d ' }
      });

      menu.querySelector('.ts-btn-ok').addEventListener('click', () => {
        const dates = fp.selectedDates;
        if (dates.length === 2) {
          activeFilters[colKey] = dates;
          trigger.classList.add('active');
        } else {
          delete activeFilters[colKey];
          trigger.classList.remove('active');
        }
        applyAllFilters();
        menu.remove();
      });
    } else {
      // Search logic (only for non-date)
      const search = menu.querySelector('.ts-filter-search');
      if (search) {
        search.focus();
        search.addEventListener('input', function() {
          const q = this.value.toLowerCase();
          menu.querySelectorAll('.ts-filter-item').forEach(item => {
            if (item.querySelector('.ts-filter-all')) return;
            const txt = item.querySelector('span').textContent.toLowerCase();
            item.style.display = txt.includes(q) ? 'flex' : 'none';
          });
        });
      }

      // Select All logic
      const allCb = menu.querySelector('.ts-filter-all');
      if (allCb) {
        allCb.addEventListener('change', function() {
          menu.querySelectorAll('.ts-filter-check').forEach(cb => cb.checked = this.checked);
        });
      }

      // OK logic
      menu.querySelector('.ts-btn-ok').addEventListener('click', () => {
        const newSelected = new Set();
        menu.querySelectorAll('.ts-filter-check:checked').forEach(cb => newSelected.add(cb.value));
        
        if (newSelected.size === values.length) {
          delete activeFilters[colKey];
          trigger.classList.remove('active');
        } else {
          activeFilters[colKey] = newSelected;
          trigger.classList.add('active');
        }
        
        applyAllFilters();
        menu.remove();
      });
    }

    // Reset logic (same for both)
    menu.querySelector('.ts-btn-clear').addEventListener('click', () => {
      delete activeFilters[colKey];
      trigger.classList.remove('active');
      applyAllFilters();
      menu.remove();
    });

    // Close on click outside
    const closeMenu = (ev) => {
      if (!menu.contains(ev.target) && ev.target !== trigger) {
        menu.remove();
        trigger.classList.remove('active');
        document.removeEventListener('click', closeMenu);
      }
    };
    setTimeout(() => document.addEventListener('click', closeMenu), 10);
  }

  function getUniqueValues(colKey) {
    const vals = new Set();
    const rows = sheetBody.querySelectorAll('tr[data-id]');
    rows.forEach(tr => {
      const val = getRowValue(tr, colKey);
      vals.add(val);
    });
    return Array.from(vals).sort();
  }

  function getRowValue(tr, colKey) {
    let el;
    switch(colKey) {
      case 'tanggal': el = tr.querySelector('[name="tanggal"]'); break;
      case 'pegawai': el = tr.querySelector('[name="id_pegawai"]'); break;
      case 'kebun': el = tr.querySelector('[name="id_kebun"]'); break;
      case 'kegiatan': el = tr.querySelector('[name="id_kegiatan"]'); break;
      case 'mulai': el = tr.querySelector('[name="jam_mulai"]'); break;
      case 'selesai': el = tr.querySelector('[name="jam_selesai"]'); break;
      case 'gaji': el = tr.querySelector('[name="gaji"]'); break;
      case 'bonus': el = tr.querySelector('[name="bonus"]'); break;
      case 'keterangan': el = tr.querySelector('[name="keterangan"]'); break;
      case 'total': return tr.querySelector('.ts-cell-total')?.textContent.trim() || '';
      case 'status': el = tr.querySelector('[name="status_pembayaran"]'); break;
    }

    if (!el) return '';
    if (el.tagName === 'SELECT') {
      return el.options[el.selectedIndex]?.text || '';
    }
    return el.value || '';
  }

  function applyAllFilters() {
    const rows = sheetBody.querySelectorAll('tr[data-id]');
    rows.forEach(tr => {
      let isVisible = true;
      for (const colKey in activeFilters) {
        const val = getRowValue(tr, colKey);
        const filter = activeFilters[colKey];

        if (colKey === 'tanggal') {
          // Date range logic
          const d = new Date(val);
          const [start, end] = filter;
          // Set hours to 0 to compare dates accurately
          d.setHours(0,0,0,0);
          start.setHours(0,0,0,0);
          end.setHours(0,0,0,0);
          
          if (d < start || d > end) {
            isVisible = false;
            break;
          }
        } else {
          // Multi-select logic
          if (!filter.has(val)) {
            isVisible = false;
            break;
          }
        }
      }
      tr.style.display = isVisible ? '' : 'none';
    });
    updateStatusBar();
  }

  window.applyFilters = applyAllFilters; // Export if needed

  // ==========================================
  // Column Resize
  // ==========================================
  (function initColumnResize() {
    const table = document.getElementById('spreadsheetTable');
    if (!table) return;
    const handles = table.querySelectorAll('.ts-resize-handle');

    handles.forEach(handle => {
      handle.addEventListener('mousedown', function (e) {
        e.preventDefault();
        const th = handle.closest('th');
        const startX = e.pageX;
        const startW = th.offsetWidth;

        // Switch table to fixed layout to allow explicit widths
        table.classList.add('ts-table-resizing');
        // Set explicit widths on all ths so they don't collapse
        const allThs = table.querySelectorAll('thead th');
        allThs.forEach(t => { t.style.width = t.offsetWidth + 'px'; });

        handle.classList.add('ts-resizing');

        function onMouseMove(ev) {
          const diff = ev.pageX - startX;
          const newW = Math.max(startW + diff, parseInt(th.style.minWidth) || 50);
          th.style.width = newW + 'px';
        }

        function onMouseUp() {
          handle.classList.remove('ts-resizing');
          document.removeEventListener('mousemove', onMouseMove);
          document.removeEventListener('mouseup', onMouseUp);
        }

        document.addEventListener('mousemove', onMouseMove);
        document.addEventListener('mouseup', onMouseUp);
      });
    });
  })();

  // ==========================================
  // Bulk Selection Logic
  // ==========================================
  const selectAll = document.getElementById('selectAll');
  const bulkBar = document.getElementById('bulkBar');
  const bulkCount = document.getElementById('bulkCount');

  if (selectAll) {
    selectAll.addEventListener('change', function () {
      const isChecked = this.checked;
      const checkboxes = sheetBody.querySelectorAll('.ts-row-check');
      checkboxes.forEach(cb => {
        cb.checked = isChecked;
        const tr = cb.closest('tr');
        if (isChecked) tr.classList.add('ts-row-selected');
        else tr.classList.remove('ts-row-selected');
      });
      updateBulkBar();
    });
  }

  sheetBody.addEventListener('change', function (e) {
    if (e.target.classList.contains('ts-row-check')) {
      const tr = e.target.closest('tr');
      if (e.target.checked) tr.classList.add('ts-row-selected');
      else tr.classList.remove('ts-row-selected');
      
      // Update Select All state
      const total = sheetBody.querySelectorAll('.ts-row-check').length;
      const checked = sheetBody.querySelectorAll('.ts-row-check:checked').length;
      if (selectAll) {
        selectAll.checked = total > 0 && total === checked;
        selectAll.indeterminate = checked > 0 && checked < total;
      }
      
      updateBulkBar();
    }
  });

  function updateBulkBar() {
    const checked = sheetBody.querySelectorAll('.ts-row-check:checked');
    const count = checked.length;
    if (count > 0) {
      bulkBar.classList.remove('d-none');
      bulkCount.textContent = count;
    } else {
      bulkBar.classList.add('d-none');
    }
  }

  window.clearSelection = function () {
    const checkboxes = sheetBody.querySelectorAll('.ts-row-check');
    checkboxes.forEach(cb => {
      cb.checked = false;
      cb.closest('tr').classList.remove('ts-row-selected');
    });
    if (selectAll) {
      selectAll.checked = false;
      selectAll.indeterminate = false;
    }
    updateBulkBar();
  };

  window.bulkDelete = function () {
    const checked = sheetBody.querySelectorAll('.ts-row-check:checked');
    const ids = Array.from(checked).map(cb => cb.getAttribute('data-id')).filter(id => id);
    if (ids.length === 0) return;

    if (confirm(`Hapus ${ids.length} data yang dipilih?`)) {
      $.post(BASE + 'jurnal/bulk_delete', { ids: ids }, function (res) {
        const r = JSON.parse(res);
        if (r.status === 'success') {
          tsToast(r.message, 'success');
          checked.forEach(cb => cb.closest('tr').remove());
          clearSelection();
          renumberRows();
          updateStatusBar();
        } else {
          tsToast(r.message, 'danger');
        }
      });
    }
  };

  window.bulkSetStatus = function (status) {
    const checked = sheetBody.querySelectorAll('.ts-row-check:checked');
    const ids = Array.from(checked).map(cb => cb.getAttribute('data-id')).filter(id => id);
    if (ids.length === 0) return;

    $.post(BASE + 'jurnal/bulk_update_status', { ids: ids, status: status }, function (res) {
      const r = JSON.parse(res);
      if (r.status === 'success') {
        tsToast(r.message, 'success');
        checked.forEach(cb => {
          const tr = cb.closest('tr');
          const select = tr.querySelector('[name="status_pembayaran"]');
          if (select) select.value = status;
          markSaved(tr);
        });
        clearSelection();
      } else {
        tsToast(r.message, 'danger');
      }
    });
  };


});
