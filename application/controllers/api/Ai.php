<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/API_Controller.php';

class Ai extends API_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Ai_config_model');
        // Hanya superadmin yang boleh mengelola konfigurasi AI
        if (isset($this->api_user) && $this->api_user->role !== 'superadmin') {
            $this->respond_error('Izin ditolak. Endpoint AI membutuhkan privilese Superadmin.', 403);
        }
    }

    /**
     * GET /api/ai
     * Daftar semua konfigurasi AI (aktif & nonaktif)
     */
    public function index() {
        $data = $this->db->select('id, profile_name, provider_type, api_base_url, model_name, is_active, created_at')
                         ->get('ai_configs')
                         ->result_array();

        $this->respond(['status' => 'success', 'data' => $data]);
    }

    /**
     * POST /api/ai/create
     * Tambah profil AI baru
     */
    public function create() {
        $json = json_decode(file_get_contents('php://input'), true) ?: $this->input->post();
        $required = ['profile_name', 'provider_type', 'api_base_url', 'api_key', 'model_name'];
        foreach ($required as $req) {
            if (empty($json[$req])) $this->respond_error("Kolom '{$req}' wajib diisi.");
        }

        $data = [
            'profile_name' => $json['profile_name'],
            'provider_type' => $json['provider_type'],
            'api_base_url' => $json['api_base_url'],
            'api_key'      => $json['api_key'],
            'model_name'   => $json['model_name'],
            'is_active'    => isset($json['is_active']) ? (int)$json['is_active'] : 0
        ];

        if ($data['is_active'] === 1) {
            $this->db->update('ai_configs', ['is_active' => 0]);
        }

        $this->db->insert('ai_configs', $data);
        $id = $this->db->insert_id();

        $this->respond(['status' => 'success', 'message' => 'Konfigurasi AI berhasil dibuat', 'data' => ['id' => $id]], 201);
    }

    /**
     * POST /api/ai/update/{id}
     * Edit konfigurasi AI yang sudah ada
     */
    public function update($id) {
        $json = json_decode(file_get_contents('php://input'), true) ?: $this->input->post();

        $existing = $this->db->where('id', $id)->get('ai_configs')->row();
        if (!$existing) $this->respond_error('Konfigurasi AI tidak ditemukan', 404);

        $data = [];
        if (!empty($json['profile_name'])) $data['profile_name'] = $json['profile_name'];
        if (!empty($json['provider_type'])) $data['provider_type'] = $json['provider_type'];
        if (!empty($json['api_base_url'])) $data['api_base_url'] = $json['api_base_url'];
        if (!empty($json['api_key']))      $data['api_key'] = $json['api_key'];
        if (!empty($json['model_name']))   $data['model_name'] = $json['model_name'];

        if (isset($json['is_active'])) {
            $activate = (int)$json['is_active'];
            if ($activate === 1) {
                $this->db->update('ai_configs', ['is_active' => 0]);
            }
            $data['is_active'] = $activate;
        }

        if (!empty($data)) {
            $this->db->where('id', $id)->update('ai_configs', $data);
        }

        $this->respond(['status' => 'success', 'message' => 'Konfigurasi AI berhasil diperbarui']);
    }

    /**
     * DELETE /api/ai/delete/{id}
     * Hapus profil AI (yang tidak aktif)
     */
    public function delete($id) {
        $existing = $this->db->where('id', $id)->get('ai_configs')->row();
        if (!$existing) $this->respond_error('Konfigurasi AI tidak ditemukan', 404);

        if ((int)$existing->is_active === 1) {
            $this->respond_error('Tidak dapat menghapus konfigurasi AI yang sedang aktif. Silakan aktifkan profil lain terlebih dahulu.', 400);
        }

        $this->db->where('id', $id)->delete('ai_configs');
        $this->respond(['status' => 'success', 'message' => 'Konfigurasi AI berhasil dihapus']);
    }

    /**
     * POST /api/ai/test
     * Test koneksi ke provider AI yang sedang aktif atau ke profil spesifik
     */
    public function test() {
        $json = json_decode(file_get_contents('php://input'), true) ?: $this->input->post();

        // Jika id dikirim, test profil spesifik; kalau tidak, test yang aktif
        if (!empty($json['id'])) {
            $config = $this->db->where('id', $json['id'])->get('ai_configs')->row();
            if (!$config) $this->respond_error('Profil AI tidak ditemukan', 404);
        } else {
            $config = $this->Ai_config_model->get_active();
            if (!$config) $this->respond_error('Tidak ada profil AI yang aktif saat ini.', 404);
        }

        // Kirim pesan sederhana ke AI untuk test koneksi
        $ch = curl_init($config->api_base_url . '/chat/completions');
        $payload = json_encode([
            'model'    => $config->model_name,
            'messages' => [
                ['role' => 'user', 'content' => 'Halo, balas singkat saja dengan "Koneksi berhasil!" untuk test.']
            ],
            'temperature' => 0.1,
            'max_tokens'  => 30
        ]);

        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $config->api_key
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            $this->respond_error('Gagal terhubung ke provider AI: ' . $curl_error, 502);
        }

        $decoded = json_decode($result, true);

        if ($http_code >= 200 && $http_code < 300 && isset($decoded['choices'][0]['message']['content'])) {
            $this->respond([
                'status'   => 'success',
                'message'  => 'Koneksi berhasil!',
                'profile'  => $config->profile_name,
                'provider' => $config->provider_type,
                'model'    => $config->model_name,
                'ai_reply' => $decoded['choices'][0]['message']['content']
            ]);
        } else {
            $error_msg = $decoded['error']['message'] ?? ($decoded['message'] ?? 'Respons tidak valid dari provider.');
            $this->respond_error("Provider merespons dengan error (HTTP {$http_code}): {$error_msg}", 502);
        }
    }
}
