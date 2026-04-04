const BASE_URL = $('meta[name="base-url"]').attr('content');
const pageConfig = window.whatsappPageConfig || {};

const whatsappState = {
    deviceLabel: pageConfig.deviceLabel || 'TaniSync',
    deviceId: pageConfig.deviceId || ((pageConfig.statusInfo || {}).device_id) || 'tanisync',
    statusInfo: pageConfig.statusInfo || {
        is_connected: false,
        is_logged_in: false,
        display_status: 'Belum terhubung'
    },
    reminder: pageConfig.reminder || {
        settings: {
            is_enabled: false,
            send_time: '16:00',
            prompt_text: '',
            recipient_ids: []
        },
        cronUrl: '',
        previewDate: new Date().toISOString().slice(0, 10)
    },
    qrMeta: normalizeQrMeta(pageConfig.qrMeta || {}),
    qrModal: null,
    qrPollTimer: null,
    qrRefreshTimer: null,
    qrSessionStartedAt: null,
    hasActiveQr: false,
    qrCanvas: null
};

$(function () {
    whatsappState.qrModal = new bootstrap.Modal(document.getElementById('waQrModal'));
    whatsappState.qrCanvas = document.getElementById('waQrCanvas');

    $('#waConnectBtn').on('click', function () {
        requestQr();
    });
    $('#waRefreshBtn').on('click', function () {
        loadStatus(true);
    });
    $('#waReconnectBtn').on('click', function () {
        runGatewayAction('reconnect', 'Reconnect dikirim ke gateway.');
    });
    $('#waLogoutBtn').on('click', function () {
        if (confirm('Logout akun WhatsApp yang sedang terhubung?')) {
            runGatewayAction('logout_device', 'WhatsApp berhasil logout.');
        }
    });
    $('#waRequestQrBtn').on('click', function () {
        requestQr();
    });
    $('#waCopyWebhookBtn').on('click', function () {
        copyWebhookUrl();
    });
    $('#waReminderSaveBtn').on('click', function () {
        saveReminderSettings();
    });
    $('#waReminderPreviewBtn').on('click', function () {
        previewReminderMessage();
    });
    $('#waReminderRunNowBtn').on('click', function () {
        runReminderNow();
    });
    $('#waCopyReminderCronBtn').on('click', function () {
        copyReminderCronUrl();
    });
    $('#waReminderRecipients').on('change', function () {
        syncPreviewUserWithRecipients();
    });
    $('#waReminderPreviewUser, #waReminderPreviewDate').on('change', function () {
        resetReminderPreview();
    });

    $('#waQrModal').on('hidden.bs.modal', function () {
        resetQrSession();
    });

    applyStatus(whatsappState.statusInfo);
    initializeReminderPanel();
    loadStatus(false);
});

function initializeReminderPanel() {
    const $recipients = $('#waReminderRecipients');
    if ($recipients.length && $.fn.select2) {
        $recipients.select2({
            width: '100%',
            placeholder: 'Pilih user penerima'
        });
    }

    applyReminderState(whatsappState.reminder.settings || {}, whatsappState.reminder.cronUrl || '');

    if ($('#waReminderPreviewDate').length && !$('#waReminderPreviewDate').val()) {
        $('#waReminderPreviewDate').val(whatsappState.reminder.previewDate || new Date().toISOString().slice(0, 10));
    }

    syncPreviewUserWithRecipients();
    resetReminderPreview();
}

function normalizeQrMeta(meta) {
    const rotationIntervalMs = toPositiveInteger(meta.rotation_interval_ms || meta.rotationIntervalMs, 20000);
    const refreshLeadMs = toPositiveInteger(meta.refresh_lead_ms || meta.refreshLeadMs, 1500);
    const sessionTimeoutMs = toPositiveInteger(meta.session_timeout_ms || meta.sessionTimeoutMs, 160000);

    return {
        rotationIntervalMs: Math.max(rotationIntervalMs, 5000),
        refreshLeadMs: Math.min(Math.max(refreshLeadMs, 1000), Math.max(rotationIntervalMs - 1000, 1000)),
        sessionTimeoutMs: Math.max(sessionTimeoutMs, rotationIntervalMs)
    };
}

function toPositiveInteger(value, fallback) {
    const parsed = parseInt(value, 10);
    return Number.isFinite(parsed) && parsed > 0 ? parsed : fallback;
}

function updateQrMeta(data) {
    if (!data || typeof data !== 'object') {
        return;
    }

    whatsappState.qrMeta = normalizeQrMeta({
        rotation_interval_ms: data.rotation_interval_ms || whatsappState.qrMeta.rotationIntervalMs,
        refresh_lead_ms: data.refresh_lead_ms || whatsappState.qrMeta.refreshLeadMs,
        session_timeout_ms: data.session_timeout_ms || whatsappState.qrMeta.sessionTimeoutMs
    });
}

function loadStatus(showToast) {
    $.ajax({
        url: BASE_URL + 'whatsapp/status',
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            applyStatus(response.data || {});
            renderGatewayAlert('', 'warning');

            if (showToast) {
                tsToast(response.message || 'Status WhatsApp diperbarui.', 'info');
            }
        },
        error: function (xhr) {
            handleAjaxError(xhr, 'Gagal memuat status WhatsApp.');
        }
    });
}

function saveReminderSettings() {
    const payload = buildReminderPayload();

    $.ajax({
        url: BASE_URL + 'whatsapp/reminder_save',
        type: 'POST',
        dataType: 'json',
        data: payload,
        success: function (response) {
            const data = response.data || {};
            applyReminderState(data.settings || {}, data.cron_url || '');
            tsToast(response.message || 'Pengaturan reminder berhasil disimpan.', 'success');
        },
        error: function (xhr) {
            handleAjaxError(xhr, 'Gagal menyimpan pengaturan reminder WhatsApp.');
        }
    });
}

function previewReminderMessage() {
    const payload = buildReminderPayload();

    $.ajax({
        url: BASE_URL + 'whatsapp/reminder_preview',
        type: 'POST',
        dataType: 'json',
        data: payload,
        success: function (response) {
            const data = response.data || {};
            renderReminderPreview(
                data.preview_text || '',
                data.recipient_name || getReminderPreviewUserName(),
                payload.preview_date
            );
            if (data.recipient_name) {
                tsToast('Preview berhasil dibuat untuk ' + data.recipient_name + '.', 'info');
            } else {
                tsToast(response.message || 'Preview reminder berhasil dibuat.', 'info');
            }
        },
        error: function (xhr) {
            handleAjaxError(xhr, 'Gagal membuat preview reminder WhatsApp.');
        }
    });
}

function runReminderNow() {
    if (!confirm('Jalankan reminder sekarang untuk semua user penerima yang tersimpan?')) {
        return;
    }

    $.ajax({
        url: BASE_URL + 'whatsapp/reminder_run_now',
        type: 'POST',
        dataType: 'json',
        success: function (response) {
            tsToast(response.message || 'Reminder WhatsApp berhasil dijalankan.', 'success');
        },
        error: function (xhr) {
            handleAjaxError(xhr, 'Gagal menjalankan reminder WhatsApp.');
        }
    });
}

function applyReminderState(settings, cronUrl) {
    const normalizedSettings = $.extend({
        is_enabled: false,
        send_time: '16:00',
        prompt_text: '',
        recipient_ids: []
    }, settings || {});

    whatsappState.reminder.settings = normalizedSettings;
    whatsappState.reminder.cronUrl = cronUrl || whatsappState.reminder.cronUrl || '';

    $('#waReminderEnabled').prop('checked', normalizedSettings.is_enabled === true || String(normalizedSettings.is_enabled) === '1');
    $('#waReminderTime').val(normalizedSettings.send_time || '16:00');
    $('#waReminderPrompt').val(normalizedSettings.prompt_text || '');
    $('#waReminderCronUrl').val(whatsappState.reminder.cronUrl || '');

    const recipientValues = (normalizedSettings.recipient_ids || []).map(function (id) {
        return String(id);
    });

    const $recipients = $('#waReminderRecipients');
    if ($recipients.length) {
        $recipients.val(recipientValues).trigger('change');
    }

    updateReminderBadge(normalizedSettings);
    syncPreviewUserWithRecipients();
    resetReminderPreview();
}

function updateReminderBadge(settings) {
    const enabled = settings && (settings.is_enabled === true || String(settings.is_enabled) === '1');
    const badgeHtml = enabled
        ? '<span class="ts-badge success"><i class="bi bi-check-circle-fill"></i> Reminder aktif</span>'
        : '<span class="ts-badge warning"><i class="bi bi-hourglass-split"></i> Reminder nonaktif</span>';

    $('#waReminderStateBadge').html(badgeHtml);
}

function syncPreviewUserWithRecipients() {
    const selectedRecipients = ($('#waReminderRecipients').val() || []).map(String);
    const currentPreviewUser = String($('#waReminderPreviewUser').val() || '');

    if (selectedRecipients.length === 0) {
        resetReminderPreview('Pilih user penerima terlebih dahulu untuk membuat preview pesan.');
        return;
    }

    if (!currentPreviewUser || selectedRecipients.indexOf(currentPreviewUser) === -1) {
        $('#waReminderPreviewUser').val(selectedRecipients[0]);
    }

    resetReminderPreview();
}

function renderReminderPreview(text, recipientName, previewDate) {
    const normalizedText = $.trim(String(text || ''));
    const $box = $('#waReminderPreviewBox');
    const $meta = $('#waReminderPreviewMeta');
    let metaText = recipientName ? 'Preview untuk ' + recipientName : 'Preview chat reminder';
    const formattedDate = formatReminderPreviewDate(previewDate || $('#waReminderPreviewDate').val() || '');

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
    const recipientName = getReminderPreviewUserName();
    const previewDate = formatReminderPreviewDate($('#waReminderPreviewDate').val() || '');
    const $meta = $('#waReminderPreviewMeta');
    const $box = $('#waReminderPreviewBox');
    let metaText = recipientName
        ? 'Siap membuat preview untuk ' + recipientName
        : 'Pilih user preview untuk melihat contoh chat reminder.';

    if (previewDate) {
        metaText += ' | ' + previewDate;
    }

    $meta.text(metaText);
    $box.text(emptyMessage || 'Klik tombol Preview Pesan untuk melihat hasil reminder harian.').addClass('is-empty');
}

function getReminderPreviewUserName() {
    const selectedText = $('#waReminderPreviewUser option:selected').text() || '';
    return $.trim(selectedText.split('|')[0] || '');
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

function buildReminderPayload() {
    const recipientIds = $('#waReminderRecipients').val() || [];

    return {
        is_enabled: $('#waReminderEnabled').is(':checked') ? 1 : 0,
        send_time: $('#waReminderTime').val() || '16:00',
        prompt_text: $('#waReminderPrompt').val() || '',
        recipient_ids: recipientIds,
        preview_user_id: $('#waReminderPreviewUser').val() || '',
        preview_date: $('#waReminderPreviewDate').val() || new Date().toISOString().slice(0, 10)
    };
}

function requestQr(options) {
    const requestOptions = $.extend({
        keepModalOpen: true,
        showToast: true,
        showLoading: true,
        isAutoRefresh: false,
        resetSession: false
    }, options || {});

    stopQrRefresh();

    if (requestOptions.showLoading) {
        setQrLoadingState();
    }

    if (requestOptions.keepModalOpen) {
        whatsappState.qrModal.show();
    }

    if (!whatsappState.qrSessionStartedAt || requestOptions.resetSession) {
        whatsappState.qrSessionStartedAt = Date.now();
    }

    $.ajax({
        url: BASE_URL + 'whatsapp/login_qr',
        type: 'POST',
        dataType: 'json',
        success: function (response) {
            const data = response.data || {};
            renderQrResponse(data, {
                isAutoRefresh: requestOptions.isAutoRefresh,
                message: response.message || '',
                showToast: requestOptions.showToast
            });
            startQrPolling();
            scheduleQrRefresh(data);
            loadStatus(false);
        },
        error: function (xhr) {
            if (!requestOptions.isAutoRefresh) {
                whatsappState.hasActiveQr = false;
                renderQrEmpty();
                updateQrStatus(whatsappState.statusInfo);
            }

            handleAjaxError(xhr, 'Gagal mengambil QR WhatsApp.', {
                showToast: !requestOptions.isAutoRefresh
            });

            if (requestOptions.isAutoRefresh && isQrSessionActive()) {
                scheduleQrRetry();
            }
        }
    });
}

function runGatewayAction(endpoint, fallbackMessage) {
    $.ajax({
        url: BASE_URL + 'whatsapp/' + endpoint,
        type: 'POST',
        dataType: 'json',
        success: function (response) {
            if (response.data && response.data.status_info) {
                applyStatus(response.data.status_info);
            }

            if (endpoint === 'logout_device') {
                resetQrSession();
                renderQrEmpty();
            }

            tsToast(response.message || fallbackMessage, 'success');
            loadStatus(false);
        },
        error: function (xhr) {
            handleAjaxError(xhr, 'Aksi ke gateway gagal diproses.');
        }
    });
}

function startQrPolling() {
    stopQrPolling();

    whatsappState.qrPollTimer = setInterval(function () {
        $.ajax({
            url: BASE_URL + 'whatsapp/status',
            type: 'GET',
            dataType: 'json',
            success: function (response) {
                const status = response.data || {};
                applyStatus(status);

                if (status.is_logged_in === true) {
                    whatsappState.hasActiveQr = false;
                    stopQrPolling();
                    stopQrRefresh();
                    tsToast('WhatsApp berhasil terhubung ke TaniSync.', 'success');
                    setTimeout(function () {
                        whatsappState.qrModal.hide();
                    }, 1200);
                }
            }
        });
    }, 5000);
}

function stopQrPolling() {
    if (whatsappState.qrPollTimer) {
        clearInterval(whatsappState.qrPollTimer);
        whatsappState.qrPollTimer = null;
    }
}

function stopQrRefresh() {
    if (whatsappState.qrRefreshTimer) {
        clearTimeout(whatsappState.qrRefreshTimer);
        whatsappState.qrRefreshTimer = null;
    }
}

function resetQrSession() {
    stopQrPolling();
    stopQrRefresh();
    whatsappState.qrSessionStartedAt = null;
    whatsappState.hasActiveQr = false;
    updateQrStatus(whatsappState.statusInfo);
}

function scheduleQrRefresh(data) {
    stopQrRefresh();
    updateQrMeta(data);

    if (!isQrSessionActive()) {
        updateQrRefreshInfo();
        return;
    }

    const rotationDelayMs = Math.max(whatsappState.qrMeta.rotationIntervalMs - whatsappState.qrMeta.refreshLeadMs, 1000);
    const elapsedMs = getQrSessionElapsedMs();
    const remainingSessionMs = Math.max(whatsappState.qrMeta.sessionTimeoutMs - elapsedMs, 0);
    const shouldResetSession = remainingSessionMs === 0 || remainingSessionMs <= rotationDelayMs;
    const delayMs = shouldResetSession ? Math.max(remainingSessionMs, 1000) : rotationDelayMs;

    whatsappState.qrRefreshTimer = setTimeout(function () {
        requestQr({
            keepModalOpen: false,
            showToast: false,
            showLoading: false,
            isAutoRefresh: true,
            resetSession: shouldResetSession
        });
    }, delayMs);

    updateQrRefreshInfo();
}

function scheduleQrRetry() {
    stopQrRefresh();

    if (!isQrSessionActive()) {
        updateQrRefreshInfo();
        return;
    }

    whatsappState.qrRefreshTimer = setTimeout(function () {
        requestQr({
            keepModalOpen: false,
            showToast: false,
            showLoading: false,
            isAutoRefresh: true
        });
    }, 5000);

    updateQrRefreshInfo('Mencoba meminta QR baru lagi dalam beberapa detik...');
}

function isQrSessionActive() {
    return isQrModalOpen() && whatsappState.hasActiveQr && whatsappState.statusInfo.is_logged_in !== true;
}

function isQrModalOpen() {
    return $('#waQrModal').hasClass('show');
}

function getQrSessionElapsedMs() {
    if (!whatsappState.qrSessionStartedAt) {
        return 0;
    }

    return Math.max(Date.now() - whatsappState.qrSessionStartedAt, 0);
}

function applyStatus(status) {
    whatsappState.statusInfo = $.extend({}, whatsappState.statusInfo, status);

    if (whatsappState.statusInfo.device_id) {
        whatsappState.deviceId = whatsappState.statusInfo.device_id;
    }

    if (whatsappState.statusInfo.is_logged_in === true) {
        whatsappState.hasActiveQr = false;
    }

    $('#waConnectionText').text(whatsappState.statusInfo.is_connected ? 'Online' : 'Offline');
    $('#waLoginText').text(whatsappState.statusInfo.is_logged_in ? 'Terhubung' : 'Belum');
    $('#waDisplayStatus').text(whatsappState.statusInfo.display_status || 'Belum terhubung');
    $('#waInlineStatusBadge').html(buildStatusBadge(whatsappState.statusInfo));
    updateQrStatus(whatsappState.statusInfo);
}

function renderQrResponse(data, options) {
    const renderOptions = $.extend({
        isAutoRefresh: false,
        message: '',
        showToast: true
    }, options || {});

    updateQrMeta(data);
    applyStatus(data.status || {});

    const imageUrl = String(data.qr_image_url || '').trim();
    const qrText = String(data.qr_text || '').trim();
    const hasQr = imageUrl !== '' || qrText !== '';

    if (hasQr) {
        whatsappState.hasActiveQr = true;
        renderQrVisual(imageUrl, qrText);
        renderQrText(qrText);
    } else if (!renderOptions.isAutoRefresh || whatsappState.statusInfo.is_logged_in === true) {
        whatsappState.hasActiveQr = false;
        renderQrEmpty();
        renderQrText('');
    }

    updateQrStatus(whatsappState.statusInfo);
    renderGatewayAlert('', 'warning');

    if (renderOptions.showToast && renderOptions.message) {
        tsToast(renderOptions.message, 'warning');
    }
}

function renderQrVisual(imageUrl, qrText) {
    $('#waQrLoading').addClass('d-none');
    $('#waQrEmpty').addClass('d-none');
    $('#waQrImage').addClass('d-none').attr('src', '');
    $('#waQrCanvas').addClass('d-none');

    if (imageUrl) {
        $('#waQrImage').attr('src', imageUrl).removeClass('d-none');
        return;
    }

    if (qrText) {
        renderQrCanvas(qrText);
        return;
    }

    renderQrEmpty();
}

function renderQrText(qrText) {
    if (qrText) {
        $('#waQrTextWrap').removeClass('d-none');
        $('#waQrText').val(qrText);
        return;
    }

    $('#waQrTextWrap').addClass('d-none');
    $('#waQrText').val('');
}

function renderQrCanvas(qrText) {
    if (window.QRious && whatsappState.qrCanvas) {
        const qr = new QRious({
            element: whatsappState.qrCanvas,
            value: qrText,
            size: 320,
            level: 'H',
            background: '#ffffff',
            foreground: '#111827'
        });

        if (qr) {
            $('#waQrCanvas').removeClass('d-none');
            return;
        }
    }

    renderQrEmpty();
}

function renderQrEmpty() {
    $('#waQrLoading').addClass('d-none');
    $('#waQrImage').addClass('d-none').attr('src', '');
    $('#waQrCanvas').addClass('d-none');
    $('#waQrEmpty').removeClass('d-none');
}

function setQrLoadingState() {
    $('#waQrLoading').removeClass('d-none');
    $('#waQrEmpty').addClass('d-none');
    $('#waQrImage').addClass('d-none').attr('src', '');
    $('#waQrCanvas').addClass('d-none');
    $('#waQrTextWrap').addClass('d-none');
    $('#waQrText').val('');
    whatsappState.hasActiveQr = false;
    $('#waQrDeviceId').text(whatsappState.deviceId);
    $('#waQrStatusBadge').html('<span class="ts-badge warning"><i class="bi bi-hourglass-split"></i> Menunggu QR</span>');
    updateQrRefreshInfo();
}

function updateQrStatus(status) {
    $('#waQrDeviceId').text(whatsappState.deviceId);
    $('#waQrStatusBadge').html(buildQrStatusBadge(status));
    updateQrRefreshInfo();
}

function buildStatusBadge(status) {
    if (status.is_logged_in === true) {
        return '<span class="ts-badge success"><i class="bi bi-check-circle-fill"></i> Siap digunakan</span>';
    }

    if (status.is_connected === true) {
        return '<span class="ts-badge info"><i class="bi bi-broadcast-pin"></i> Tersambung ke gateway</span>';
    }

    if (status.display_status) {
        return '<span class="ts-badge warning"><i class="bi bi-hourglass-split"></i> ' + escapeHtml(status.display_status) + '</span>';
    }

    return '<span class="ts-badge warning"><i class="bi bi-hourglass-split"></i> Menunggu koneksi</span>';
}

function buildQrStatusBadge(status) {
    if (status.is_logged_in === true) {
        return '<span class="ts-badge success"><i class="bi bi-check-circle-fill"></i> WhatsApp siap digunakan</span>';
    }

    if (whatsappState.hasActiveQr) {
        return '<span class="ts-badge warning"><i class="bi bi-qr-code-scan"></i> QR aktif, menunggu scan</span>';
    }

    if (status.is_connected === true) {
        return '<span class="ts-badge info"><i class="bi bi-broadcast-pin"></i> Tersambung ke gateway</span>';
    }

    if (status.display_status) {
        return '<span class="ts-badge warning"><i class="bi bi-hourglass-split"></i> ' + escapeHtml(status.display_status) + '</span>';
    }

    return '<span class="ts-badge warning"><i class="bi bi-hourglass-split"></i> Menunggu QR</span>';
}

function updateQrRefreshInfo(customMessage) {
    const infoBox = $('#waQrRefreshInfo');
    if (!infoBox.length) {
        return;
    }

    if (customMessage) {
        infoBox.text(customMessage);
        return;
    }

    if (whatsappState.statusInfo.is_logged_in === true) {
        infoBox.text('WhatsApp sudah terhubung. QR tidak perlu diperbarui lagi.');
        return;
    }

    const rotationSeconds = Math.max(1, Math.round(whatsappState.qrMeta.rotationIntervalMs / 1000));
    const refreshSeconds = Math.max(1, Math.round((whatsappState.qrMeta.rotationIntervalMs - whatsappState.qrMeta.refreshLeadMs) / 1000));

    if (whatsappState.hasActiveQr) {
        infoBox.text('QR akan diperbarui otomatis sekitar tiap ' + rotationSeconds + ' detik, dengan permintaan ulang sekitar ' + refreshSeconds + ' detik bila belum discan.');
        return;
    }

    infoBox.text('QR akan diperbarui otomatis sekitar tiap ' + rotationSeconds + ' detik sampai tersambung.');
}

function renderGatewayAlert(message, type) {
    const alertBox = $('#waGatewayAlert');

    if (!message) {
        alertBox.addClass('d-none').text('');
        return;
    }

    alertBox.removeClass('d-none alert-warning alert-danger alert-info')
        .addClass('alert-' + (type || 'warning'))
        .text(message);
}

function handleAjaxError(xhr, fallbackMessage, options) {
    const errorOptions = $.extend({
        showToast: true
    }, options || {});

    let message = fallbackMessage;

    if (xhr.responseJSON && xhr.responseJSON.message) {
        message = xhr.responseJSON.message;
    }

    renderGatewayAlert(message, 'danger');

    if (errorOptions.showToast) {
        tsToast(message, 'danger');
    }
}

function copyWebhookUrl() {
    copyInputValue('waWebhookUrl', 'Link webhook belum tersedia.', 'Link webhook berhasil disalin.');
}

function copyReminderCronUrl() {
    copyInputValue('waReminderCronUrl', 'Link cron reminder belum tersedia.', 'Link cron reminder berhasil disalin.');
}

function copyInputValue(inputId, emptyMessage, successMessage) {
    const input = document.getElementById(inputId);
    if (!input) {
        return;
    }

    const value = input.value || '';
    if (!value) {
        tsToast(emptyMessage, 'warning');
        return;
    }

    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        navigator.clipboard.writeText(value).then(function () {
            tsToast(successMessage, 'info');
        }).catch(function () {
            fallbackCopyWebhookUrl(input, successMessage);
        });
        return;
    }

    fallbackCopyWebhookUrl(input, successMessage);
}

function fallbackCopyWebhookUrl(input, successMessage) {
    input.focus();
    input.select();
    input.setSelectionRange(0, input.value.length);

    const copied = document.execCommand('copy');
    tsToast(copied ? (successMessage || 'Link berhasil disalin.') : 'Gagal menyalin link.', copied ? 'info' : 'danger');
}

function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
