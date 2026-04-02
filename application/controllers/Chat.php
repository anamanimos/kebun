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
    }

    public function index() {
        $data['page_title'] = 'Chat AI';
        $data['extra_js'] = '<script src="' . base_url('assets/js/chat.js') . '"></script>';
        
        $user_id = $this->session->userdata('user_id');
        $raw_history = $this->Chat_history_model->get_user_history($user_id, 20);
        
        // Enrich history with display properties if it's a report
        foreach ($raw_history as $index => &$h) {
            if ($h->role === 'assistant') {
                $parsed = json_decode($h->content, true);
                if ($parsed && isset($parsed['type']) && $parsed['type'] === 'report' && isset($parsed['data'])) {
                    $d = $parsed['data'];
                    $display = [
                        'pegawai'  => isset($d['id_pegawai']) ? ($this->Pegawai_model->get_by_id($d['id_pegawai'])->nama_pegawai ?? null) : null,
                        'kebun'    => isset($d['id_kebun']) ? ($this->Kebun_model->get_by_id($d['id_kebun'])->nama_kebun ?? null) : null,
                        'kegiatan' => isset($d['id_kegiatan']) ? ($this->Kegiatan_model->get_by_id($d['id_kegiatan'])->nama_kegiatan ?? null) : null,
                        'waktu'    => ($d['jam_mulai'] ?? '??') . ' - ' . ($d['jam_selesai'] ?? '??')
                    ];
                    $h->is_report_card = true;
                    $h->display = json_encode($display);
                    $h->report_data = json_encode($d);

                    // Pengecekan apakah jurnal ini sudah disave berdasarkan chat history selanjutnya
                    $already_saved = false;
                    for ($k = $index + 1; $k < count($raw_history); $k++) {
                        if (strpos($raw_history[$k]->content, 'Laporan sudah saya catatkan') !== false) {
                            $already_saved = true;
                            break;
                        }
                    }
                    $h->already_saved = $already_saved;
                }
            }
        }
        
        $data['history'] = $raw_history;

        $this->load->view('templates/header', $data);
        $this->load->view('chat/index', $data);
        $this->load->view('templates/footer', $data);
    }

    public function clear_history() {
        $user_id = $this->session->userdata('user_id');
        $this->Chat_history_model->clear($user_id);
        echo json_encode(['status' => 'success']);
    }

    /**
     * AJAX Endpoint: Simpan pesan lokal (error, konfirmasi) ke history
     * Agar tidak hilang saat reload
     */
    public function save_local() {
        $user_id = $this->session->userdata('user_id');
        $role = $this->input->post('role');
        $content = $this->input->post('content');
        
        if ($user_id && $role && $content) {
            $this->Chat_history_model->add([
                'user_id' => $user_id,
                'role'    => $role,
                'content' => $content
            ]);
        }
        echo json_encode(['status' => 'success']);
    }

    /**
     * AJAX Endpoint: Process message and return structured response
     */
    public function process() {
        $message = $this->input->post('message');
        if (empty($message)) {
            echo json_encode(['status' => 'error', 'message' => 'Pesan kosong']);
            return;
        }

        $user_id = $this->session->userdata('user_id');
        
        // 1. Get Active AI Config
        $ai_config = $this->Ai_config_model->get_active();
        if (!$ai_config) {
            echo json_encode(['status' => 'error', 'message' => 'AI belum dikonfigurasi. Silakan hubungi admin.']);
            return;
        }

        // 2. Prepare Context (Master Data)
        $pegawai  = $this->Pegawai_model->get_aktif();
        $kebun    = $this->Kebun_model->get_all(true);
        $kegiatan = $this->Kegiatan_model->get_all();

        $context = "DATA MASTER TANISYNC (GUNAKAN ID INI UNTUK id_pegawai, id_kebun, id_kegiatan DALAM JSON):\n";
        $context .= "- PEGAWAI: " . implode(', ', array_map(fn($p) => "[ID: {$p->id_pegawai}] {$p->nama_pegawai}", $pegawai)) . "\n";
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

        $system_prompt = "Anda adalah Asisten AI TaniSync, aplikasi pencatatan pekerja tani.
        Tugas Anda:
        1. Parse laporan harian dari user menjadi data terstruktur (JSON).
        2. Jika data tidak lengkap (misal jam tidak ada), TANYAKAN secara manusiawi.
        3. Jawab pertanyaan user tentang data kebun atau pegawai menggunakan KONTEKS yang diberikan.
        4. Jika user memberi laporan lengkap, balas dengan JSON format: {\"type\": \"report\", \"data\": { ... }}
        5. Jika Anda perlu bertanya, balas dengan: {\"type\": \"question\", \"text\": \"Pertanyaan Anda\"}
        6. Jika menjawab pertanyaan umum, balas dengan: {\"type\": \"chat\", \"text\": \"Jawaban Anda\"}
        $provider_info
        
        DAFTAR ENDPOINT API (Gunakan ini jika user bertanya tentang integrasi/API):
        - GET /api/jurnal : List aktivitas. Filter: start_date, end_date, id_pegawai, id_kebun, id_kegiatan.
        - POST /api/jurnal/create : Tambah aktivitas baru.
        - POST /api/jurnal/update/{id} : Edit aktivitas.
        - DELETE /api/jurnal/delete/{id} : Hapus aktivitas.
        - GET /api/pegawai : List pegawai aktif.
        - GET /api/kebun : List kebun aktif.
        - GET /api/user : List user (Hanya Admin).
        - POST /auth/login_api : Mendapatkan Bearer Token (username, password).
        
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
            
            // Save History
            $this->Chat_history_model->add(['user_id' => $user_id, 'role' => 'user', 'content' => $message]);
            $this->Chat_history_model->add(['user_id' => $user_id, 'role' => 'assistant', 'content' => $ai_text]);

            // Try to parse AI response
            $parsed = json_decode($ai_text, true);
            if (!$parsed) {
                // If AI didn't follow JSON format, treat as chat
                $parsed = ['type' => 'chat', 'text' => $ai_text];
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
