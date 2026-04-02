const BASE_URL = $('meta[name="base-url"]').attr('content');

function addNewRole() {
     $('.ts-new-role').show();
     $('.ts-new-role').find('input').first().focus();
}

function deleteRow(btn) {
    const tr = $(btn).closest('tr');
    if (tr.data('new')) {
        tr.hide();
        tr.find('input').val('');
    }
}

function editRow(btn) {
    const tr = $(btn).closest('tr');
    tr.find('.ts-cell-input').prop('disabled', false);
    tr.find('.ts-grid-btn-edit, .ts-grid-btn-del').addClass('d-none');
    tr.find('.ts-grid-btn-save, .ts-grid-btn-cancel').removeClass('d-none');
}

function cancelEdit(btn) {
    const tr = $(btn).closest('tr');
    tr.find('.ts-cell-input').prop('disabled', true);
    tr.find('.ts-grid-btn-edit, .ts-grid-btn-del').removeClass('d-none');
    tr.find('.ts-grid-btn-save, .ts-grid-btn-cancel').addClass('d-none');
}

function saveRole(btn) {
    const tr = $(btn).closest('tr');
    const isNew = tr.data('new');
    const id = tr.data('id');
    
    const formData = {
        name_role: tr.find('[name="name_role"]').val(),
        slug: tr.find('[name="slug"]').val(),
        description: tr.find('[name="description"]').val()
    };

    if (id) formData.id_role = id;

    const url = isNew ? BASE_URL + 'role/store' : BASE_URL + 'role/update';

    $.ajax({
        url: url,
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                location.reload();
            } else {
                alert(res.message);
            }
        },
        error: function() { alert('Gagal memproses data'); }
    });
}

function deleteRole(id) {
    if (confirm('Apakah Anda yakin ingin menghapus role ini? User yang menggunakan role ini mungkin akan mengalami masalah akses.')) {
        $.ajax({
            url: BASE_URL + 'role/delete/' + id,
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    location.reload();
                } else {
                    alert(res.message);
                }
            }
        });
    }
}

// Permission Logic
function openPermission(id, name) {
    $('#permRoleId').val(id);
    $('#permRoleName').text(name);
    
    // Reset checks
    $('.perm-check').prop('checked', false);
    
    // Fetch assigned
    $.ajax({
        url: BASE_URL + 'role/get_role_permissions/' + id,
        type: 'GET',
        dataType: 'json',
        success: function(res) {
            if (res.assigned) {
                // If superadmin, disable all because they already have total access
                const isSuper = ($('[data-id="' + id + '"]').data('slug') === 'superadmin');
                if (isSuper) {
                    $('.perm-check').prop('checked', true).prop('disabled', true);
                } else {
                    $('.perm-check').prop('disabled', false);
                    res.assigned.forEach(permSlug => {
                        $('.perm-check[data-slug="' + permSlug + '"]').prop('checked', true);
                    });
                }
            }
            $('#permissionModal').modal('show');
        }
    });
}

function savePermissions() {
    const id_role = $('#permRoleId').val();
    const permission_ids = [];
    $('.perm-check:checked').each(function() {
        permission_ids.push($(this).val());
    });

    $.ajax({
        url: BASE_URL + 'role/update_permissions',
        type: 'POST',
        data: { id_role, permission_ids },
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                alert(res.message);
                $('#permissionModal').modal('hide');
            } else {
                alert(res.message);
            }
        }
    });
}
