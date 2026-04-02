const BASE_URL = $('meta[name="base-url"]').attr('content');

function addNewRow() {
    $('.ts-new-row').show();
    $('.ts-new-row').find('input').first().focus();
}

function cancelNewRow(btn) {
    const tr = $(btn).closest('tr');
    tr.hide();
}

function saveRow(btn) {
    const tr = $(btn).closest('tr');
    const formData = {
        profile_name: tr.find('[name="profile_name"]').val(),
        provider_type: tr.find('[name="provider_type"]').val(),
        api_key: tr.find('[name="api_key"]').val(),
        api_base_url: tr.find('[name="api_base_url"]').val(),
        model_name: tr.find('[name="model_name"]').val()
    };

    if (!formData.profile_name || !formData.api_key || !formData.model_name) {
        alert('Nama Profil, API Key, dan Model wajib diisi!');
        return;
    }

    $(btn).prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

    $.ajax({
        url: BASE_URL + 'ai_settings/store',
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                location.reload();
            } else {
                alert(res.message);
                $(btn).prop('disabled', false).html('<i class="bi bi-check-lg"></i>');
            }
        },
        error: function() { 
            alert('Gagal memproses data'); 
            $(btn).prop('disabled', false).html('<i class="bi bi-check-lg"></i>');
        }
    });
}

function editRow(btn) {
    const tr = $(btn).closest('tr');
    tr.addClass('ts-row-editing');
    tr.find('.ts-cell-input').prop('disabled', false);
    tr.find('.ts-grid-btn-edit, .btn-test, .ts-grid-btn-del, .btn-activate').addClass('d-none');
    tr.find('.ts-grid-btn-save, .ts-grid-btn-cancel').removeClass('d-none');
}

function cancelEdit(btn) {
    location.reload();
}

function updateRow(id, btn) {
    const tr = $(btn).closest('tr');
    const formData = {
        profile_name: tr.find('[name="profile_name"]').val(),
        provider_type: tr.find('[name="provider_type"]').val(),
        api_key: tr.find('[name="api_key"]').val(),
        api_base_url: tr.find('[name="api_base_url"]').val(),
        model_name: tr.find('[name="model_name"]').val()
    };

    if (!formData.model_name) {
        alert('Model wajib diisi!');
        return;
    }

    $(btn).prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

    $.ajax({
        url: BASE_URL + 'ai_settings/update/' + id,
        type: 'POST',
        data: formData,
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                location.reload();
            } else {
                alert(res.message);
                $(btn).prop('disabled', false).html('<i class="bi bi-check-lg"></i>');
            }
        },
        error: function() { 
            alert('Gagal memperbarui data'); 
            $(btn).prop('disabled', false).html('<i class="bi bi-check-lg"></i>');
        }
    });
}

function testConnection(id, btn) {
    const originalHtml = $(btn).html();
    $(btn).prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

    $.ajax({
        url: BASE_URL + 'ai_settings/test_connection/' + id,
        type: 'POST',
        dataType: 'json',
        success: function(res) {
            alert(res.message);
            $(btn).prop('disabled', false).html(originalHtml);
        },
        error: function() {
            alert('Terjadi kesalahan saat mencoba koneksi.');
            $(btn).prop('disabled', false).html(originalHtml);
        }
    });
}

function activateProfile(id) {
    $.ajax({
        url: BASE_URL + 'ai_settings/activate/' + id,
        type: 'POST',
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                location.reload();
            } else {
                alert('Gagal mengaktifkan profil');
            }
        }
    });
}

function deleteProfile(id) {
    if (confirm('Apakah Anda yakin ingin menghapus profil AI ini?')) {
        $.ajax({
            url: BASE_URL + 'ai_settings/delete/' + id,
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    location.reload();
                } else {
                    alert('Gagal menghapus profil');
                }
            }
        });
    }
}
