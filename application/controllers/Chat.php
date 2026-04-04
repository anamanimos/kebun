<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Chat extends CI_Controller {

    public function __construct() {
        parent::__construct();
        check_login();
        $this->load->model('User_model');
        $this->load->model('Pegawai_model');
        $this->load->model('Kebun_model');
        $this->load->model('Kegiatan_model');
        $this->load->model('Ai_config_model');
        $this->load->model('Chat_history_model');
        $this->load->model('Jurnal_model');
        $this->load->library('Tanisync_chat_service');
    }

    public function index() {
        $data['page_title'] = 'Chat AI';
        $data['extra_js'] = '<script src="' . base_url('assets/js/chat.js') . '"></script>';
        
        $user_id = (int) $this->session->userdata('user_id');
        $raw_history = $this->Chat_history_model->get_user_history($user_id, 20, 'web');
        $data['history'] = $this->decorate_history($raw_history);

        $this->load->view('templates/header', $data);
        $this->load->view('chat/index', $data);
        $this->load->view('templates/footer', $data);
    }

    public function clear_history() {
        $user_id = (int) $this->session->userdata('user_id');
        $this->Chat_history_model->clear($user_id, 'web');
        echo json_encode(['status' => 'success']);
    }

    /**
     * AJAX Endpoint: Simpan pesan lokal (error, konfirmasi) ke history
     * Agar tidak hilang saat reload
     */
    public function save_local() {
        $user_id = (int) $this->session->userdata('user_id');
        $role = trim((string) $this->input->post('role'));
        $content = (string) $this->input->post('content');
        
        if ($user_id > 0 && $role !== '' && $content !== '') {
            $conversation = $this->build_web_conversation($user_id);
            $this->Chat_history_model->add(
                $this->tanisync_chat_service->build_history_row($conversation, $role, $content)
            );
        }
        echo json_encode(['status' => 'success']);
    }

    /**
     * AJAX Endpoint: Process message and return structured response
     */
    public function process() {
        $message = trim((string) $this->input->post('message'));
        if ($message === '') {
            echo json_encode(['status' => 'error', 'message' => 'Pesan kosong']);
            return;
        }

        $user_id = (int) $this->session->userdata('user_id');
        $conversation = $this->build_web_conversation($user_id, $message);
        $result = $this->tanisync_chat_service->process_message($conversation);

        if (!$result['success']) {
            echo json_encode(['status' => 'error', 'message' => $result['message']]);
            return;
        }

        $this->Chat_history_model->add(
            $this->tanisync_chat_service->build_history_row(
                $conversation,
                'user',
                $result['user_history_content'] ?? $message
            )
        );
        $this->Chat_history_model->add(
            $this->tanisync_chat_service->build_history_row(
                $conversation,
                'assistant',
                $result['assistant_history_content'] ?? json_encode([
                    'type' => 'chat',
                    'text' => $result['message'] ?? '',
                ])
            )
        );

        if (($result['type'] ?? 'chat') === 'report') {
            echo json_encode([
                'status' => 'success',
                'type' => 'report',
                'data' => $result['data'],
                'display' => $result['display'],
            ]);
            return;
        }

        echo json_encode([
            'status' => 'success',
            'type' => $result['type'] ?? 'chat',
            'message' => $result['message'] ?? '',
        ]);
        return;

        $user_id = $this->session->userdata('user_id');
        
        // 1. Get Active AI Config
        $ai_config = $this->Ai_config_model->get_active();
        if (!$ai_config) {
            echo json_encode(['status' => 'error', 'message' => 'AI belum dikonfigurasi. Silakan hubungi admin.']);
            return;
        }

        // 2. Prepare Context (Master Data)
        $pegawai  = $this->Pegawai_model->get_all(); // Ambil semua (termasuk nonaktif) agar bisa di-aktifkan kembali
        $kebun    = $this->Kebun_model->get_all(true);
        $kegiatan = $this->Kegiatan_model->get_all();

        $context = "DATA MASTER TANISYNC (GUNAKAN ID INI UNTUK id_pegawai, id_kebun, id_kegiatan DALAM JSON):\n";
        $context .= "- PEGAWAI: " . implode(', ', array_map(fn($p) => "[ID: {$p->id_pegawai}] {$p->nama_pegawai} ({$p->status})", $pegawai)) . "\n";
        $context .= "- KEBUN: " . implode(', ', array_map(fn($k) => "[ID: {$k->id_kebun}] {$k->nama_kebun}", $kebun)) . "\n";
        $context .= "- KEGIATAN: " . implode(', ', array_map(fn($kg) => "[ID: {$kg->id_kegiatan}] {$kg->nama_kegiatan}", $kegiatan)) . "\n\n";

        // Tambahan: Data Jurnal Hari Ini agar AI bisa menjawab pertanyaan transaksional
        $today = date('Y-m-d');
        $jurnal_today = $this->Jurnal_model->get_jurnal_hari_ini($today, 50); // Ambil maks 50 baris terakhir hari ini
        $context .= "DATA TRANSAKSI HARI INI ($today):\n";
        if (empty($jurnal_today)) {
            $context .= "- Belum ada pekerja yang tercatat bekerja hari ini.\n";
        } else {
            foreach ($jurnal_today as $j) {
                $context .= "- [ID Jurnal: {$j->id_jurnal}] {$j->nama_pegawai} bekerja di {$j->nama_kebun} ({$j->nama_kegiatan}) pukul {$j->jam_mulai}-{$j->jam_selesai}. Status: {$j->status_pembayaran}.\n";
            }
        }

        // 3. Prepare History (Personal & Global Context)
        $personal_history = $this->Chat_history_model->get_user_history($user_id, 8);
        $global_history = $this->Chat_history_model->get_global_context(5, $user_id);
        
        $history_context = "";
        if (!empty($global_history)) {
            $history_context .= "AKTIVITAS TERBARU DARI USER LAIN (HANYA UNTUK KONTEKS):\n";
            foreach ($global_history as $h) {
                $history_context .= "- User lain: " . $h->content . "\n";
            }
        }

        // 4. Construct System Prompt
        $user_role = $this->session->userdata('role_slug');
        $provider_info = "";
        if ($user_role === 'superadmin') {
            $provider_info = "7. Jika user (yang merupakan superadmin) bertanya tentang provider atau model AI saat ini, beritahu bahwa Anda saat ini berjalan menggunakan provider '{$ai_config->provider_type}' dengan model '{$ai_config->model_name}'.";
        } else {
            $provider_info = "7. Jika user bertanya tentang teknologi, provider, atau model AI yang digunakan, tolak secara sopan dengan memberitahu bahwa informasi ini hanya dapat diakses oleh superadmin.";
        }

        $system_prompt = "
        IDENTITAS:
        Anda adalah Endel, asisten AI cerdas untuk sistem manajemen perkebunan TaniSync.
        
        TUGAS UTAMA:
        Anda adalah Asisten AI TaniSync, aplikasi pencatatan pekerja tani.
        Tugas Anda:
        1. Parse laporan harian dari user menjadi data terstructured (JSON).
        2. Jika data tidak lengkap (misal jam tidak ada), TANYAKAN secara manusiawi.
        3. Jawab pertanyaan user tentang data kebun atau pegawai menggunakan KONTEKS yang diberikan.
        4. Jika user memberi laporan lengkap, balas dengan JSON: {\"type\": \"report\", \"data\": { ... }}
        5. Jika user memberi perintah ACTION (misal: nonaktifkan pegawai, hapus jurnal, ganti nama), balas dengan JSON: {\"type\": \"action\", \"action\": \"nama_action\", \"params\": {...}, \"text\": \"Konfirmasi chat Anda\"}
        6. ATURAN PENTING: Jika user menyebutkan NAMA (Pegawai, Kebun, atau Kegiatan), carilah ID yang sesuai dari DATA MASTER secara mandiri. Jangan tanyakan ID kepada user jika nama sudah ditemukan di DATA MASTER.
        7. Jenis Action yang didukung:
           - 'nonaktifkan_pegawai': params: {ids: [1,2,3]}
           - 'aktifkan_pegawai': params: {ids: [1,2,3]}
           - 'update_pegawai': params: {id: 1, nama_pegawai: 'Anas'}
           - 'hapus_jurnal': params: {ids: [101, 102]}
           - 'update_jurnal_status': params: {ids: [101], status_pembayaran: 'Dibayar'}
        7. Jika Anda perlu bertanya, balas dengan: {\"type\": \"question\", \"text\": \"Pertanyaan Anda\"}
        8. Jika menjawab pertanyaan umum, balas dengan: {\"type\": \"chat\", \"text\": \"Jawaban Anda\"}
        $provider_info
        
        STRUKTUR DATA LAPORAN (jika type report):
        - id_pegawai, id_kebun, id_kegiatan (Cari [ID: xx] dari DATA MASTER di bawah)
        - tanggal, jam_mulai, jam_selesai, gaji, bonus, keterangan
        
        $context
        $history_context";

        // 5. Call AI API
        $messages = [];
        $messages[] = ["role" => "system", "content" => $system_prompt];
        foreach ($personal_history as $h) {
            $messages[] = ["role" => $h->role, "content" => $h->content];
        }
        $messages[] = ["role" => "user", "content" => $message];

        $response = $this->_call_ai($ai_config, $messages);

        if ($response && isset($response['choices'][0]['message']['content'])) {
            $ai_text = $response['choices'][0]['message']['content'];
            
            // Try to parse AI response
            $parsed = json_decode($ai_text, true);
            if (!$parsed) {
                // If AI didn't follow JSON format, treat as chat
                $parsed = ['type' => 'chat', 'text' => $ai_text];
            }

            // Save History (ORIGINAL AI TEXT)
            $this->Chat_history_model->add(['user_id' => $user_id, 'role' => 'user', 'content' => $message, 'source' => 'web']);
            $this->Chat_history_model->add(['user_id' => $user_id, 'role' => 'assistant', 'content' => $ai_text, 'source' => 'web']);

            // Handle Action if type is 'action'
            if ($parsed['type'] === 'action') {
                $action_result = $this->_handle_action($parsed);
                // Return status and the descriptive text from AI
                echo json_encode([
                    'status' => $action_result['success'] ? 'success' : 'error',
                    'type'   => 'chat',
                    'message' => ($action_result['success'] ? '✅ ' : '❌ ') . ($parsed['text'] ?? "Tindakan berhasil dilaksanakan.") . ($action_result['message'] ? " (" . $action_result['message'] . ")" : "")
                ]);
                return;
            }

            if ($parsed['type'] === 'report') {
                // Enrich data for display
                $d = $parsed['data'];
                $display = [
                    'pegawai'  => isset($d['id_pegawai']) ? ($this->Pegawai_model->get_by_id($d['id_pegawai'])->nama_pegawai ?? null) : null,
                    'kebun'    => isset($d['id_kebun']) ? ($this->Kebun_model->get_by_id($d['id_kebun'])->nama_kebun ?? null) : null,
                    'kegiatan' => isset($d['id_kegiatan']) ? ($this->Kegiatan_model->get_by_id($d['id_kegiatan'])->nama_kegiatan ?? null) : null,
                    'waktu'    => ($d['jam_mulai'] ?? '??') . ' - ' . ($d['jam_selesai'] ?? '??')
                ];
                echo json_encode(['status' => 'success', 'type' => 'report', 'data' => $d, 'display' => $display]);
            } else {
                echo json_encode(['status' => 'success', 'type' => $parsed['type'], 'message' => $parsed['text'] ?? $ai_text]);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menghubungi AI. Cek konfigurasi API Anda.']);
        }
    }

    protected function build_web_conversation($user_id, $message = '') {
        $user_id = (int) $user_id;

        return [
            'source' => 'web',
            'user_id' => $user_id,
            'channel_key' => 'web:user:' . $user_id,
            'message' => $message,
        ];
    }

    protected function decorate_history(array $history) {
        foreach ($history as $index => &$item) {
            if ($item->role !== 'assistant') {
                continue;
            }

            $parsed = $this->decode_history_payload($item->content);
            if (!is_array($parsed) || ($parsed['type'] ?? '') !== 'report' || !isset($parsed['data']) || !is_array($parsed['data'])) {
                continue;
            }

            $report_data = $parsed['data'];
            $item->is_report_card = true;
            $item->display = json_encode($this->build_report_display($report_data));
            $item->report_data = json_encode($report_data);
            $item->already_saved = $this->is_report_saved($history, $index);
        }

        return $history;
    }

    protected function build_report_display(array $report_data) {
        return [
            'pegawai' => isset($report_data['id_pegawai']) ? ($this->Pegawai_model->get_by_id($report_data['id_pegawai'])->nama_pegawai ?? null) : null,
            'kebun' => isset($report_data['id_kebun']) ? ($this->Kebun_model->get_by_id($report_data['id_kebun'])->nama_kebun ?? null) : null,
            'kegiatan' => isset($report_data['id_kegiatan']) ? ($this->Kegiatan_model->get_by_id($report_data['id_kegiatan'])->nama_kegiatan ?? null) : null,
            'waktu' => ($report_data['jam_mulai'] ?? '??') . ' - ' . ($report_data['jam_selesai'] ?? '??'),
            'tanggal' => $report_data['tanggal'] ?? date('Y-m-d'),
        ];
    }

    protected function is_report_saved(array $history, $report_index) {
        for ($offset = $report_index + 1; $offset < count($history); $offset++) {
            $item = $history[$offset];
            if ($item->role !== 'assistant') {
                continue;
            }

            $parsed = $this->decode_history_payload($item->content);
            if (is_array($parsed) && ($parsed['type'] ?? '') === 'report') {
                break;
            }

            $report_state = $parsed['meta']['report_state'] ?? '';
            if ($report_state === 'saved') {
                return true;
            }

            if ($report_state === 'cancelled') {
                return false;
            }

            if (strpos((string) $item->content, 'Laporan sudah saya catatkan') !== false) {
                return true;
            }
        }

        return false;
    }

    protected function decode_history_payload($content) {
        $decoded = json_decode((string) $content, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }

    private function _handle_action($parsed) {
        $action = $parsed['action'] ?? '';
        $params = $parsed['params'] ?? [];
        $res = ['success' => false, 'message' => ''];

        switch ($action) {
            case 'nonaktifkan_pegawai':
                if (!empty($params['ids'])) {
                    $res['success'] = $this->Pegawai_model->bulk_update_status($params['ids'], 'Nonaktif');
                } else {
                    $res['message'] = 'ID pegawai tidak ditemukan';
                }
                break;

            case 'aktifkan_pegawai':
                if (!empty($params['ids'])) {
                    $res['success'] = $this->Pegawai_model->bulk_update_status($params['ids'], 'Aktif');
                }
                break;

            case 'update_pegawai':
                if (!empty($params['id']) && !empty($params['nama_pegawai'])) {
                    $res['success'] = $this->Pegawai_model->update($params['id'], ['nama_pegawai' => $params['nama_pegawai']]);
                } else {
                    $res['message'] = 'ID atau nama baru tidak lengkap';
                }
                break;

            case 'hapus_jurnal':
                if (!empty($params['ids'])) {
                    $res['success'] = $this->Jurnal_model->bulk_delete($params['ids']);
                }
                break;

            case 'update_jurnal_status':
                if (!empty($params['ids']) && !empty($params['status_pembayaran'])) {
                    $res['success'] = $this->Jurnal_model->bulk_update_status($params['ids'], $params['status_pembayaran']);
                }
                break;
            
            default:
                $res['message'] = 'Action tidak dikenal';
        }

        return $res;
    }

    private function _call_ai($config, $messages) {
        $ch = curl_init($config->api_base_url . '/chat/completions');
        $payload = json_encode([
            'model'    => $config->model_name,
            'messages' => $messages,
            'temperature' => 0.7
        ]);

        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $config->api_key
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $result = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($result, true);
    }
}
