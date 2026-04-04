$(document).ready(function() {
    const chatMessages = $('#chatMessages');
    const chatInput = $('#chatInput');
    const typingIndicator = $('#typingIndicator');
    const BASE_URL = $('meta[name="base-url"]').attr('content');

    // Hydrate history cards & Scroll down
    hydrateHistoryCards();
    chatMessages.scrollTop(chatMessages[0].scrollHeight);

    function scrollToBottom() {
        chatMessages.animate({ scrollTop: chatMessages[0].scrollHeight }, 300);
    }

    function getCurrentTime() {
        const now = new Date();
        return now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');
    }

    function appendUserMessage(text) {
        const tpl = $('#tpl-msg-user').html();
        const msg = $(tpl);
        msg.find('.text').text(text);
        msg.find('.ts-msg-time').text(getCurrentTime());
        chatMessages.append(msg);
        scrollToBottom();
    }

    function appendAiMessage(text) {
        const tpl = $('#tpl-msg-ai').html();
        const msg = $(tpl);
        msg.find('.text').html(text.replace(/\n/g, '<br>'));
        msg.find('.ts-msg-time').text(getCurrentTime());
        chatMessages.append(msg);
        scrollToBottom();
    }

    function appendPreviewCard(data, display) {
        const tpl = $('#tpl-preview-card').html();
        const card = $(tpl).hide(); // Start hidden for animation
        const rows = card.find('#previewRows');
        
        const items = [
            { label: 'Pegawai', value: display.pegawai || '??' },
            { label: 'Kebun', value: display.kebun || '??' },
            { label: 'Kegiatan', value: display.kegiatan || '??' },
            { label: 'Waktu', value: display.waktu || '??' }
        ];

        items.forEach(item => {
            rows.append(`
                <div class="col-6 mb-2">
                    <div class="preview-item">
                        <span class="preview-label">${item.label}</span>
                        <span class="preview-value">${item.value}</span>
                    </div>
                </div>
            `);
        });

        // Store data in button
        card.find('.btn-confirm-save').data('report', data);
        
        chatMessages.append(card);
        card.fadeIn(400); // Smooth animation
        scrollToBottom();
    }

    function hydrateHistoryCards() {
        $('.historical-report-card').each(function() {
            const container = $(this);
            const data = container.data('report');
            const display = container.data('display');

            if (data && display) {
                const tpl = $('#tpl-preview-card').html();
                const card = $(tpl);
                const rows = card.find('#previewRows');
                
                const items = [
                    { label: 'Pegawai', value: display.pegawai || '??' },
                    { label: 'Kebun', value: display.kebun || '??' },
                    { label: 'Kegiatan', value: display.kegiatan || '??' },
                    { label: 'Waktu', value: display.waktu || '??' }
                ];

                const isSaved = container.data('saved') === true;

                items.forEach(item => {
                    rows.append(`
                        <div class="col-6 mb-2">
                            <div class="preview-item">
                                <span class="preview-label">${item.label}</span>
                                <span class="preview-value">${item.value}</span>
                            </div>
                        </div>
                    `);
                });

                let btn = card.find('.btn-confirm-save');
                if (isSaved) {
                    btn.removeClass('btn-ts-primary').addClass('btn-success').html('<i class="bi bi-check-all"></i> Sudah Tersimpan!').prop('disabled', true);
                } else {
                    btn.data('report', data);
                }
                
                container.append(card);
            }
        });
    }

    window.sendMessage = function() {
        const text = chatInput.val().trim();
        if (!text) return;

        appendUserMessage(text);
        chatInput.val('');
        
        // Show typing
        typingIndicator.removeClass('d-none');
        scrollToBottom();

        $.ajax({
            url: BASE_URL + 'chat/process',
            type: 'POST',
            data: { message: text },
            dataType: 'json',
            success: function(res) {
                typingIndicator.addClass('d-none');
                if (res.status === 'success') {
                    if (res.type === 'report') {
                        appendAiMessage("Baik, laporan terdeteksi. Silakan konfirmasi data berikut:");
                        appendPreviewCard(res.data, res.display);
                    } else {
                        appendAiMessage(res.message);
                    }
                } else {
                    appendAiMessage("Maaf, terjadi kesalahan: " + res.message);
                }
            },
            error: function() {
                typingIndicator.addClass('d-none');
                const errMsg = "Maaf, saya sedang mengalami gangguan koneksi.";
                appendAiMessage(errMsg);
                // Simpan pesan error ke history agar konsisten saat reload
                $.post(BASE_URL + 'chat/save_local', { role: 'assistant', content: JSON.stringify({type:'chat', text: errMsg}) });
            }
        });
    };

    chatInput.on('keypress', function(e) {
        if (e.which == 13) sendMessage();
    });

    $('#btnSend').on('click', sendMessage);

    // Handle Report Confirmation
    $(document).on('click', '.btn-confirm-save', function() {
        const btn = $(this);
        const data = btn.data('report');
        
        if (!data || !data.id_pegawai || !data.id_kebun || !data.id_kegiatan) {
            alert('Data tidak lengkap. Harap gunakan kalimat yang lebih jelas (Nama Pegawai, Kebun, dan Kegiatannya).');
            return;
        }

        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Menyimpan...');

        $.ajax({
            url: BASE_URL + 'jurnal/store_ai',
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    btn.removeClass('btn-ts-primary').addClass('btn-success').html('<i class="bi bi-check-all"></i> Berhasil Disimpan!');
                    const confirmMsg = res.display_message || "Laporan sudah saya catatkan ke Jurnal Harian. Ada lagi yang bisa saya bantu?";
                    appendAiMessage(confirmMsg);
                    // Simpan pesan konfirmasi ke history agar tidak hilang saat reload
                    $.post(BASE_URL + 'chat/save_local', {
                        role: 'assistant',
                        content: res.history_content || JSON.stringify({
                            type: 'chat',
                            text: confirmMsg,
                            meta: { report_state: 'saved' }
                        })
                    });
                } else {
                    alert('Gagal menyimpan: ' + res.message);
                    btn.prop('disabled', false).text('Simpan ke Jurnal Harian');
                }
            }
        });
    });

    window.clearChat = function() {
        if (confirm('Bersihkan seluruh riwayat chat Anda?')) {
            $.post(BASE_URL + 'chat/clear_history', function() {
                location.reload();
            });
        }
    };
});
