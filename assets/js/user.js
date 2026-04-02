const BASE_URL = $('meta[name="base-url"]').attr('content');

$(document).ready(function() {
    // Initial hide new row
    $('.ts-new-row').hide();
});

function addNewRow() {
     $('.ts-new-row').show();
     $('.ts-new-row').find('input').first().focus();
}

function deleteRow(btn) {
    const tr = $(btn).closest('tr');
    if (tr.data('new')) {
        tr.hide();
        tr.find('input, select').val('');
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

function saveRow(btn) {
    const tr = $(btn).closest('tr');
    const isNew = tr.data('new');
    const id = tr.data('id');
    
    const formData = {
        full_name: tr.find('[name="full_name"]').val(),
        username: tr.find('[name="username"]').val(),
        password: tr.find('[name="password"]').val(),
        id_role: tr.find('[name="id_role"]').val(),
        telegram_id: tr.find('[name="telegram_id"]').val(),
        whatsapp_number: tr.find('[name="whatsapp_number"]').val(),
        telegram_username: tr.find('[name="telegram_username"]').val()
    };

    if (id) formData.id_user = id;

    const url = isNew ? BASE_URL + 'user/store' : BASE_URL + 'user/update';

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

function deleteUser(id) {
    if (confirm('Apakah Anda yakin ingin menghapus user ini?')) {
        $.ajax({
            url: BASE_URL + 'user/delete/' + id,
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

// Assignment Logic
function openAssignment(id, name) {
    $('#assignUserId').val(id);
    $('#assignUserName').text(name);
    
    // Reset checks
    $('.kebun-check').prop('checked', false);
    
    // Fetch assigned
    $.ajax({
        url: BASE_URL + 'user/get_assignments/' + id,
        type: 'GET',
        dataType: 'json',
        success: function(res) {
            if (res.assigned) {
                res.assigned.forEach(kebunId => {
                    $('#kebun_' + kebunId).prop('checked', true);
                });
            }
            $('#assignmentModal').modal('show');
        }
    });
}

function saveAssignments() {
    const id_user = $('#assignUserId').val();
    const kebun_ids = [];
    $('.kebun-check:checked').each(function() {
        kebun_ids.push($(this).val());
    });

    $.ajax({
        url: BASE_URL + 'user/update_assignments',
        type: 'POST',
        data: { id_user, kebun_ids },
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                alert(res.message);
                $('#assignmentModal').modal('hide');
            } else {
                alert(res.message);
            }
        }
    });
}
