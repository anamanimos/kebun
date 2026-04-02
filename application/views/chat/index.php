<div class="ts-chat-container">
  <!-- Sidebar (Recent / Contacts) -->
  <aside class="ts-chat-sidebar">
    <div class="p-3">
      <h6 class="fw-bold mb-3 text-primary"><i class="bi bi-robot"></i> Asisten AI</h6>
      <div class="ts-chat-contact active">
        <div class="ts-stat-icon purple" style="width:40px;height:40px;font-size:1.1rem">
          <i class="bi bi-stars"></i>
        </div>
        <div class="ts-contact-info">
          <div class="fw-semibold small">Smart Jurnal</div>
          <div class="text-muted" style="font-size:0.7rem">Online</div>
        </div>
      </div>
      <div class="mt-auto p-2">
        <button class="btn btn-outline-danger btn-sm w-100 rounded-pill" onclick="clearChat()">
          <i class="bi bi-trash"></i> Bersihkan Chat
        </button>
      </div>
    </div>
  </aside>

  <!-- Main Chat Area -->
  <main class="ts-chat-main">
    <div class="ts-chat-header border-bottom">
      <div class="d-flex align-items-center gap-3">
        <div class="ts-stat-icon purple shadow-sm" style="width:42px;height:42px;font-size:1.2rem">
          <i class="bi bi-stars"></i>
        </div>
        <div>
          <div class="fw-bold">Smart Jurnal AI</div>
          <div class="text-success small" style="font-size:0.7rem"><i class="bi bi-circle-fill me-1" style="font-size:0.5rem"></i> Siap Melayani</div>
        </div>
      </div>
    </div>

    <!-- Messages -->
    <div class="ts-chat-messages" id="chatMessages">
      <div class="ts-msg-ai">
        Halo! Saya **Smart Jurnal AI**. <br>
        Sebutkan siapa yang bekerja, di kebun mana, dan apa kegiatannya hari ini. Saya akan bantu mencatatkan jurnalnya!
      </div>
      
      <?php if (!empty($history)): ?>
        <?php foreach ($history as $h): ?>
          <?php if ($h->role === 'user'): ?>
            <div class="ts-msg-user">
              <div class="text"><?= htmlspecialchars($h->content); ?></div>
              <span class="ts-msg-time"><?= date('H:i', strtotime($h->created_at)); ?></span>
            </div>
          <?php else: ?>
            <?php if (isset($h->is_report_card) && $h->is_report_card): ?>
                <div class="ts-msg-ai mb-2">
                    <div class="text">Baik, laporan terdeteksi. Silakan konfirmasi data berikut:</div>
                </div>
                <div class="historical-report-card" 
                     data-report='<?= htmlspecialchars($h->report_data, ENT_QUOTES, 'UTF-8'); ?>' 
                     data-display='<?= htmlspecialchars($h->display, ENT_QUOTES, 'UTF-8'); ?>'
                     data-saved='<?= isset($h->already_saved) && $h->already_saved ? "true" : "false" ?>'>
                </div>
            <?php else: ?>
                <?php 
                    $content = $h->content;
                    $parsed = json_decode($content, true);
                    $displayText = $content;
                    if ($parsed) {
                        $displayText = $parsed['text'] ?? $content;
                    }
                ?>
                <div class="ts-msg-ai">
                    <div class="text"><?= nl2br(htmlspecialchars($displayText)); ?></div>
                    <span class="ts-msg-time"><?= date('H:i', strtotime($h->created_at)); ?></span>
                </div>
            <?php endif; ?>
          <?php endif; ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    
    <!-- Typing Indicator -->
    <div id="typingIndicator" class="px-4 py-2 d-none">
        <div class="ts-msg-ai py-2 px-3" style="width:fit-content; border-radius: 20px;">
            <div class="typing-dots">
                <span></span><span></span><span></span>
            </div>
        </div>
    </div>

    <!-- Input Bar -->
    <div class="ts-chat-input-bar">
      <div class="input-group">
        <input type="text" id="chatInput" class="form-control glass-input" placeholder="Ketik laporan di sini... (Contoh: Budi panen di Blok A jam 7 sampai 4 sore)" autocomplete="off">
        <button class="btn btn-primary px-4" id="btnSend"><i class="bi bi-send-fill"></i></button>
      </div>
    </div>
  </main>
</div>

<!-- Template: User Message -->
<template id="tpl-msg-user">
  <div class="ts-msg-user bounce-in">
    <div class="text"></div>
    <span class="ts-msg-time"></span>
  </div>
</template>

<!-- Template: AI Message -->
<template id="tpl-msg-ai">
  <div class="ts-msg-ai bounce-in">
    <div class="text"></div>
    <span class="ts-msg-time"></span>
  </div>
</template>

<!-- Template: Preview Card -->
<template id="tpl-preview-card">
  <div class="ts-preview-card mt-2 shadow-lg">
    <div class="ts-pc-header border-bottom px-3 py-2">
      <i class="bi bi-clipboard-check text-primary"></i> <strong>Konfirmasi Jurnal</strong>
    </div>
    <div class="ts-pc-body p-3">
      <div class="row g-2 mb-3" id="previewRows"></div>
      <button class="btn btn-ts-primary w-100 py-2 rounded-pill shadow-sm mt-2 btn-confirm-save">
        <i class="bi bi-check-lg"></i> Simpan ke Jurnal Harian
      </button>
      <button class="btn btn-link btn-sm w-100 mt-2 text-muted text-decoration-none btn-edit-manual">
        <i class="bi bi-pencil"></i> Edit Manual
      </button>
    </div>
  </div>
</template>

<style>
.ts-chat-container {
  display: flex;
  height: min(700px, 100%);
  background: var(--bg-surface);
  border-radius: 12px;
  overflow: hidden;
  box-shadow: var(--glass-shadow);
  border: 1px solid var(--glass-border);
  margin: 0 auto;
}

/* Sidebar */
.ts-chat-sidebar {
  width: 300px;
  border-right: 1px solid var(--glass-border);
  background: rgba(0,0,0,0.01);
}
.ts-chat-contact {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.2s;
}
.ts-chat-contact.active {
  background: var(--primary-light);
  color: #fff;
}
.ts-chat-contact.active .text-muted { color: rgba(255,255,255,0.7) !important; }

/* Main Chat Area */
.ts-chat-main {
  flex: 1;
  display: flex;
  flex-direction: column;
}
.ts-chat-header {
  padding: 15px 25px;
}
.ts-chat-messages {
  flex: 1;
  overflow-y: auto;
  padding: 25px;
  display: flex;
  flex-direction: column;
  gap: 20px;
  background: url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png'); /* Pattern WhatsApp-like */
  background-size: 400px;
  opacity: 0.95;
}

/* Bubbles */
.ts-msg-ai, .ts-msg-user {
  max-width: 80%;
  padding: 10px 14px 18px 14px; /* Extra bottom padding for time */
  font-size: 0.85rem;
  line-height: 1.5;
  box-shadow: 0 4px 12px rgba(0,0,0,0.05);
  position: relative;
  display: flex;
  flex-direction: column;
}
.ts-msg-time {
  font-size: 0.65rem;
  opacity: 0.6;
  position: absolute;
  bottom: 4px;
  right: 12px;
}
.ts-msg-ai {
  align-self: flex-start;
  background: #ffffff;
  color: #334155;
  border-radius: 4px 20px 20px 20px;
  border: 1px solid var(--glass-border);
}
[data-bs-theme="dark"] .ts-msg-ai {
  background: #1e293b;
  color: #f8fafc;
}
.ts-msg-user {
  align-self: flex-end;
  background: var(--primary);
  color: #ffffff;
  border-radius: 20px 4px 20px 20px;
}
.ts-msg-user .ts-msg-time { color: rgba(255,255,255,0.8); }

/* Preview Card - High Contrast */
.ts-preview-card {
  background: var(--bg-surface); /* Gunakan solid white/navy agar terbaca di atas pattern */
  border: 1px solid var(--glass-border);
  border-radius: 16px;
  overflow: hidden;
  max-width: 400px;
  box-shadow: 0 10px 40px rgba(0,0,0,0.15) !important;
  animation: slideUp 0.4s ease-out;
}
.ts-pc-header { 
    font-size: 0.85rem; 
    background: rgba(0,0,0,0.05); 
    color: var(--text-primary);
    font-weight: 600;
}
.preview-item { 
    font-size: 0.8rem; 
    padding: 8px 10px;
    border: 1px solid rgba(0,0,0,0.03);
    border-radius: 8px;
    background: rgba(0,0,0,0.02);
}
.preview-label { font-weight: 700; color: var(--text-secondary); display: block; margin-bottom: 2px; }
.preview-value { color: var(--text-primary); font-weight: 500; }

@keyframes slideUp {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}

/* Input Bar */
.ts-chat-input-bar {
  padding: 20px 25px;
  background: var(--bg-surface);
  border-top: 1px solid var(--glass-border);
}
.glass-input {
  background: rgba(0,0,0,0.03);
  border: 1px solid var(--glass-border);
  border-radius: 50px !important;
  padding: 12px 20px;
}
[data-bs-theme="dark"] .glass-input { background: rgba(255,255,255,0.05); }

.bounce-in {
  animation: bounceIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
}
@keyframes bounceIn {
  from { opacity: 0; transform: scale(0.95) translateY(10px); }
  to { opacity: 1; transform: scale(1) translateY(0); }
}

/* Typing Animation */
.typing-dots span {
  width: 6px;
  height: 6px;
  background: var(--primary);
  display: inline-block;
  border-radius: 50%;
  margin: 0 2px;
  opacity: 0.4;
  animation: typing 1s infinite;
}
.typing-dots span:nth-child(2) { animation-delay: 0.2s; }
.typing-dots span:nth-child(3) { animation-delay: 0.4s; }

@keyframes typing {
  0%, 100% { transform: translateY(0); opacity: 0.4; }
  50% { transform: translateY(-4px); opacity: 1; }
}

.ts-preview-card {
  max-width: 400px;
}
</style>
