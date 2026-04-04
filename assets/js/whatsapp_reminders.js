const REMINDER_BASE_URL = $('meta[name="base-url"]').attr('content');
const reminderPageConfig = window.whatsappReminderPageConfig || {};

const reminderState = {
    schedules: normalizeSchedules(reminderPageConfig.schedules || []),
    emptySchedule: normalizeSchedule(reminderPageConfig.emptySchedule || {}),
    currentScheduleId: parseInt(reminderPageConfig.selectedScheduleId || 0, 10) || 0,
    users: normalizeUsers(reminderPageConfig.users || []),
    cronUrl: reminderPageConfig.cronUrl || '',
    previewDate: reminderPageConfig.previewDate || new Date().toISOString().slice(0, 10)
};

$(function () {
    initializeReminderRecipients();

    $('#waAddScheduleBtn').on('click', function () {
        startNewSchedule();
    });
    $('#waScheduleSaveBtn').on('click', function () {
        saveSchedule();
    });
    $('#waSchedulePreviewBtn').on('click', function () {
        previewSchedule();
    });
    $('#waScheduleRunNowBtn').on('click', function () {
        runScheduleNow();
    });
    $('#waScheduleDeleteBtn').on('click', function () {
        deleteSchedule();
    });
    $('#waCopyReminderCronBtn').on('click', function () {
        copyReminderCronUrl();
    });
    $('#waScheduleRecipients').on('change', function () {
        refreshPreviewUserOptions($('#waSchedulePreviewUser').val() || '');
        resetReminderPreview();
    });
    $('#waSchedulePreviewUser, #waSchedulePreviewDate').on('change', function () {
        resetReminderPreview();
    });
    $('#waScheduleTitle, #waScheduleTime, #waSchedulePrompt, #waScheduleEnabled').on('input change', function () {
        resetReminderPreview();
    });

    if ($('#waSchedulePreviewDate').length && !$('#waSchedulePreviewDate').val()) {
        $('#waSchedulePreviewDate').val(reminderState.previewDate);
    }

    renderScheduleList();

    if (reminderState.currentScheduleId > 0 && findSchedule(reminderState.currentScheduleId)) {
        loadScheduleIntoForm(findSchedule(reminderState.currentScheduleId));
    } else {
        startNewSchedule();
    }
});

function initializeReminderRecipients() {
    const $recipients = $('#waScheduleRecipients');

    if ($recipients.length && $.fn.select2) {
        $recipients.select2({
            width: '100%',
            placeholder: 'Pilih user penerima'
        });
    }
}

function normalizeSchedules(schedules) {
    return $.map(schedules || [], function (schedule) {
        return normalizeSchedule(schedule);
    });
}

function normalizeSchedule(schedule) {
    const normalized = $.extend({
        id: 0,
        title: '',
        is_enabled: 1,
        send_time: '16:00',
        prompt_text: '',
        recipient_ids: [],
        recipient_count: 0,
        preview_user_id: 0
    }, schedule || {});

    normalized.id = parseInt(normalized.id, 10) || 0;
    normalized.is_enabled = normalized.is_enabled === true || String(normalized.is_enabled) === '1' ? 1 : 0;
    normalized.send_time = /^\d{2}:\d{2}$/.test(String(normalized.send_time || '')) ? String(normalized.send_time) : '16:00';
    normalized.prompt_text = String(normalized.prompt_text || '');
    normalized.recipient_ids = $.map(normalized.recipient_ids || [], function (id) {
        return String(parseInt(id, 10) || 0);
    }).filter(function (id) {
        return id !== '0';
    });
    normalized.recipient_count = parseInt(normalized.recipient_count, 10) || normalized.recipient_ids.length;
    normalized.preview_user_id = parseInt(normalized.preview_user_id, 10) || parseInt(normalized.recipient_ids[0] || 0, 10) || 0;

    return normalized;
}

function normalizeUsers(users) {
    return $.map(users || [], function (user) {
        return {
            id: parseInt(user.id, 10) || 0,
            full_name: String(user.full_name || ''),
            role_slug: String(user.role_slug || ''),
            whatsapp_number: String(user.whatsapp_number || '')
        };
    }).filter(function (user) {
        return user.id > 0;
    });
}

function renderScheduleList() {
    const $list = $('#waScheduleList');

    if (!$list.length) {
        return;
    }

    if (!reminderState.schedules.length) {
        $list.html(
            '<div class="whatsapp-schedule-empty">' +
                '<i class="bi bi-calendar-plus"></i>' +
                '<div class="fw-semibold mb-1">Belum ada jadwal pesan</div>' +
                '<div class="text-muted small">Klik tombol "Tambah Pesan" untuk membuat jadwal pertama.</div>' +
            '</div>'
        );
        return;
    }

    const html = reminderState.schedules.map(function (schedule) {
        const isActive = schedule.id === reminderState.currentScheduleId;
        const recipientLabel = schedule.recipient_count + ' penerima';

        return '' +
            '<button type="button" class="whatsapp-schedule-item' + (isActive ? ' is-active' : '') + '" data-schedule-id="' + schedule.id + '">' +
                '<div class="d-flex align-items-start justify-content-between gap-2">' +
                    '<div>' +
                        '<div class="whatsapp-schedule-item-title">' + escapeHtml(schedule.title || defaultScheduleTitle(schedule.send_time)) + '</div>' +
                        '<div class="whatsapp-schedule-item-meta">' + escapeHtml(schedule.send_time) + ' WIB | ' + escapeHtml(recipientLabel) + '</div>' +
                    '</div>' +
                    '<span class="ts-badge ' + (schedule.is_enabled ? 'success' : 'warning') + '">' +
                        '<i class="bi ' + (schedule.is_enabled ? 'bi-check-circle-fill' : 'bi-pause-circle') + '"></i>' +
                        (schedule.is_enabled ? 'Aktif' : 'Nonaktif') +
                    '</span>' +
                '</div>' +
            '</button>';
    }).join('');

    $list.html(html);
    $list.find('[data-schedule-id]').on('click', function () {
        const scheduleId = parseInt($(this).attr('data-schedule-id'), 10) || 0;
        const schedule = findSchedule(scheduleId);

        if (schedule) {
            reminderState.currentScheduleId = schedule.id;
            renderScheduleList();
            loadScheduleIntoForm(schedule);
        }
    });
}

function startNewSchedule() {
    reminderState.currentScheduleId = 0;
    renderScheduleList();
    loadScheduleIntoForm($.extend({}, reminderState.emptySchedule));
}

function loadScheduleIntoForm(schedule) {
    const normalized = normalizeSchedule(schedule);
    const isSavedSchedule = normalized.id > 0;

    $('#waScheduleId').val(normalized.id || 0);
    $('#waScheduleTitle').val(normalized.title || '');
    $('#waScheduleTime').val(normalized.send_time || '16:00');
    $('#waScheduleEnabled').prop('checked', normalized.is_enabled === 1);
    $('#waSchedulePrompt').val(normalized.prompt_text || reminderState.emptySchedule.prompt_text || '');

    $('#waScheduleRecipients').val(normalized.recipient_ids).trigger('change');
    refreshPreviewUserOptions(String(normalized.preview_user_id || normalized.recipient_ids[0] || ''));

    $('#waScheduleEditorHeading').text(isSavedSchedule ? (normalized.title || defaultScheduleTitle(normalized.send_time)) : 'Tambah jadwal pesan baru');
    $('#waScheduleEditorBadge').html(
        isSavedSchedule
            ? '<span class="ts-badge ' + (normalized.is_enabled ? 'success' : 'warning') + '"><i class="bi ' + (normalized.is_enabled ? 'bi-check-circle-fill' : 'bi-pause-circle') + '"></i> ' + (normalized.is_enabled ? 'Jadwal aktif' : 'Jadwal nonaktif') + '</span>'
            : '<span class="ts-badge info"><i class="bi bi-pencil-square"></i> Draft baru</span>'
    );

    $('#waScheduleRunNowBtn').prop('disabled', !isSavedSchedule);
    $('#waScheduleDeleteBtn').prop('disabled', !isSavedSchedule);

    resetReminderPreview();
}

function saveSchedule() {
    const payload = buildSchedulePayload();

    $.ajax({
        url: REMINDER_BASE_URL + 'whatsapp/reminder_save',
        type: 'POST',
        dataType: 'json',
        data: payload,
        success: function (response) {
            const data = response.data || {};
            reminderState.schedules = normalizeSchedules(data.schedules || []);
            reminderState.currentScheduleId = parseInt((data.schedule || {}).id, 10) || 0;
            renderScheduleList();

            if (data.schedule) {
                loadScheduleIntoForm(data.schedule);
            }

            tsToast(response.message || 'Jadwal pesan berhasil disimpan.', 'success');
        },
        error: function (xhr) {
            handleReminderAjaxError(xhr, 'Gagal menyimpan jadwal pesan WhatsApp.');
        }
    });
}

function previewSchedule() {
    const payload = buildSchedulePayload();

    $.ajax({
        url: REMINDER_BASE_URL + 'whatsapp/reminder_preview',
        type: 'POST',
        dataType: 'json',
        data: payload,
        success: function (response) {
            const data = response.data || {};
            renderReminderPreview(
                data.preview_text || '',
                data.recipient_name || getReminderPreviewUserName(),
                payload.preview_date,
                payload.title || data.schedule_title || defaultScheduleTitle(payload.send_time)
            );
            tsToast(response.message || 'Preview pesan berhasil dibuat.', 'info');
        },
        error: function (xhr) {
            handleReminderAjaxError(xhr, 'Gagal membuat preview pesan WhatsApp.');
        }
    });
}

function runScheduleNow() {
    const scheduleId = parseInt($('#waScheduleId').val() || 0, 10) || 0;

    if (scheduleId <= 0) {
        tsToast('Simpan jadwal terlebih dahulu sebelum dijalankan.', 'warning');
        return;
    }

    if (!confirm('Jalankan jadwal ini sekarang juga? Pesan akan dikirim ke semua penerima yang terdaftar di jadwal ini.')) {
        return;
    }

    $.ajax({
        url: REMINDER_BASE_URL + 'whatsapp/reminder_run_now',
        type: 'POST',
        dataType: 'json',
        data: {
            schedule_id: scheduleId
        },
        success: function (response) {
            tsToast(response.message || 'Jadwal pesan berhasil dijalankan.', 'success');
        },
        error: function (xhr) {
            handleReminderAjaxError(xhr, 'Gagal menjalankan jadwal pesan WhatsApp.');
        }
    });
}

function deleteSchedule() {
    const scheduleId = parseInt($('#waScheduleId').val() || 0, 10) || 0;

    if (scheduleId <= 0) {
        tsToast('Pilih jadwal yang sudah tersimpan untuk dihapus.', 'warning');
        return;
    }

    if (!confirm('Hapus jadwal ini? Aksi ini tidak bisa dibatalkan.')) {
        return;
    }

    $.ajax({
        url: REMINDER_BASE_URL + 'whatsapp/reminder_delete',
        type: 'POST',
        dataType: 'json',
        data: {
            schedule_id: scheduleId
        },
        success: function (response) {
            const data = response.data || {};
            reminderState.schedules = normalizeSchedules(data.schedules || []);
            reminderState.currentScheduleId = parseInt((reminderState.schedules[0] || {}).id || 0, 10) || 0;
            renderScheduleList();

            if (reminderState.currentScheduleId > 0) {
                loadScheduleIntoForm(findSchedule(reminderState.currentScheduleId));
            } else {
                startNewSchedule();
            }

            tsToast(response.message || 'Jadwal pesan berhasil dihapus.', 'success');
        },
        error: function (xhr) {
            handleReminderAjaxError(xhr, 'Gagal menghapus jadwal pesan WhatsApp.');
        }
    });
}

function refreshPreviewUserOptions(preferredUserId) {
    const recipientIds = ($('#waScheduleRecipients').val() || []).map(String);
    const $preview = $('#waSchedulePreviewUser');

    if (!$preview.length) {
        return;
    }

    let options = '<option value="">Pilih user preview</option>';

    reminderState.users.forEach(function (user) {
        const userId = String(user.id);
        if (recipientIds.indexOf(userId) === -1) {
            return;
        }

        options += '<option value="' + userId + '">' + escapeHtml(user.full_name + ' | ' + user.whatsapp_number) + '</option>';
    });

    $preview.html(options);

    if (preferredUserId && recipientIds.indexOf(String(preferredUserId)) !== -1) {
        $preview.val(String(preferredUserId));
    } else if (recipientIds.length > 0) {
        $preview.val(recipientIds[0]);
    } else {
        $preview.val('');
    }
}

function renderReminderPreview(text, recipientName, previewDate, scheduleTitle) {
    const normalizedText = $.trim(String(text || ''));
    const $box = $('#waReminderPreviewBox');
    const $meta = $('#waReminderPreviewMeta');
    let metaText = recipientName ? 'Preview untuk ' + recipientName : 'Preview chat reminder';
    const formattedDate = formatReminderPreviewDate(previewDate || $('#waSchedulePreviewDate').val() || '');

    if (scheduleTitle) {
        metaText = scheduleTitle + ' | ' + metaText;
    }

    if (formattedDate) {
        metaText += ' | ' + formattedDate;
    }

    $meta.text(metaText);

    if (normalizedText) {
        $box.text(normalizedText).removeClass('is-empty');
        return;
    }

    $box.text('Belum ada isi preview untuk ditampilkan.').addClass('is-empty');
}

function resetReminderPreview(emptyMessage) {
    const currentScheduleId = parseInt($('#waScheduleId').val() || 0, 10) || 0;
    let scheduleTitle = $.trim($('#waScheduleTitle').val() || '');

    if (!scheduleTitle) {
        scheduleTitle = currentScheduleId > 0 ? defaultScheduleTitle($('#waScheduleTime').val() || '16:00') : 'Draft baru';
    }

    const recipientName = getReminderPreviewUserName();
    const previewDate = formatReminderPreviewDate($('#waSchedulePreviewDate').val() || '');
    const $meta = $('#waReminderPreviewMeta');
    const $box = $('#waReminderPreviewBox');
    let metaText = scheduleTitle;

    if (recipientName) {
        metaText += ' | ' + recipientName;
    }

    if (previewDate) {
        metaText += ' | ' + previewDate;
    }

    $meta.text(metaText);
    $box.text(emptyMessage || 'Klik tombol Preview Pesan untuk melihat hasil reminder harian.').addClass('is-empty');
}

function buildSchedulePayload() {
    return {
        schedule_id: $('#waScheduleId').val() || 0,
        title: $('#waScheduleTitle').val() || '',
        is_enabled: $('#waScheduleEnabled').is(':checked') ? 1 : 0,
        send_time: $('#waScheduleTime').val() || '16:00',
        prompt_text: $('#waSchedulePrompt').val() || '',
        recipient_ids: $('#waScheduleRecipients').val() || [],
        preview_user_id: $('#waSchedulePreviewUser').val() || '',
        preview_date: $('#waSchedulePreviewDate').val() || new Date().toISOString().slice(0, 10)
    };
}

function findSchedule(scheduleId) {
    scheduleId = parseInt(scheduleId, 10) || 0;

    for (let i = 0; i < reminderState.schedules.length; i++) {
        if (reminderState.schedules[i].id === scheduleId) {
            return reminderState.schedules[i];
        }
    }

    return null;
}

function getReminderPreviewUserName() {
    const selectedText = $('#waSchedulePreviewUser option:selected').text() || '';
    return $.trim(selectedText.split('|')[0] || '');
}

function defaultScheduleTitle(sendTime) {
    const normalizedTime = /^\d{2}:\d{2}$/.test(String(sendTime || '')) ? String(sendTime) : '16:00';
    return 'Pesan ' + normalizedTime;
}

function handleReminderAjaxError(xhr, fallbackMessage) {
    let message = fallbackMessage;

    if (xhr.responseJSON && xhr.responseJSON.message) {
        message = xhr.responseJSON.message;
    }

    tsToast(message, 'danger');
}

function copyReminderCronUrl() {
    const input = document.getElementById('waReminderCronUrl');
    if (!input || !(input.value || '')) {
        tsToast('Endpoint cron belum tersedia.', 'warning');
        return;
    }

    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        navigator.clipboard.writeText(input.value).then(function () {
            tsToast('Endpoint cron berhasil disalin.', 'info');
        }).catch(function () {
            fallbackCopyInput(input);
        });
        return;
    }

    fallbackCopyInput(input);
}

function fallbackCopyInput(input) {
    input.focus();
    input.select();
    input.setSelectionRange(0, input.value.length);

    const copied = document.execCommand('copy');
    tsToast(copied ? 'Endpoint cron berhasil disalin.' : 'Gagal menyalin endpoint cron.', copied ? 'info' : 'danger');
}

function formatReminderPreviewDate(value) {
    const normalizedValue = $.trim(String(value || ''));
    let dateObject = null;

    if (!normalizedValue) {
        return '';
    }

    if (/^\d{4}-\d{2}-\d{2}$/.test(normalizedValue)) {
        dateObject = new Date(normalizedValue + 'T00:00:00');
    } else if (/^\d{2}\/\d{2}\/\d{4}$/.test(normalizedValue)) {
        const parts = normalizedValue.split('/');
        dateObject = new Date(parts[2] + '-' + parts[1] + '-' + parts[0] + 'T00:00:00');
    } else {
        dateObject = new Date(normalizedValue);
    }

    if (Number.isNaN(dateObject.getTime())) {
        return normalizedValue;
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    }).format(dateObject);
}

function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
