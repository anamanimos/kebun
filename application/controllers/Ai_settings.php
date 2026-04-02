<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ai_settings extends CI_Controller {

    public function __construct() {
        parent::__construct();
        check_login();
        if (!has_permission('manage_users')) { // Assume manage_users is enough for config
            redirect('dashboard');
        }
        $this->load->model('Ai_config_model');
    }

    public function index() {
        $data['page_title'] = 'Pengaturan AI';
        $data['profiles'] = $this->Ai_config_model->get_all();
        $data['extra_js'] = '<script src="' . base_url('assets/js/ai_settings.js') . '"></script>';

        $this->load->view('templates/header', $data);
        $this->load->view('ai_settings/index', $data);
        $this->load->view('templates/footer', $data);
    }

    public function store() {
        $data = [
            'profile_name'   => $this->input->post('profile_name', TRUE),
            'provider_type'  => $this->input->post('provider_type', TRUE),
            'api_key'        => $this->input->post('api_key', TRUE),
            'api_base_url'   => str_replace(' ', '', trim($this->input->post('api_base_url', TRUE), '/ ')),
            'model_name'     => $this->input->post('model_name', TRUE),
            'is_active'      => 0
        ];

        $this->Ai_config_model->insert($data);
        echo json_encode(['status' => 'success', 'message' => 'Profil AI berhasil ditambahkan']);
    }

    public function update($id) {
        $data = [
            'profile_name'   => $this->input->post('profile_name', TRUE),
            'provider_type'  => $this->input->post('provider_type', TRUE),
            'api_key'        => $this->input->post('api_key', TRUE),
            'api_base_url'   => str_replace(' ', '', trim($this->input->post('api_base_url', TRUE), '/ ')),
            'model_name'     => $this->input->post('model_name', TRUE),
        ];

        // Masking password check: if exactly 16 dots, don't update API Key
        if ($data['api_key'] === '••••••••••••••••') {
            unset($data['api_key']);
        }

        $this->Ai_config_model->update($id, $data);
        echo json_encode(['status' => 'success', 'message' => 'Profil AI berhasil diperbarui']);
    }

    public function test_connection($id) {
        $config = $this->db->where('id', $id)->get('ai_configs')->row();
        if (!$config) {
            echo json_encode(['status' => 'error', 'message' => 'Profil tidak ditemukan']);
            return;
        }

        $messages = [
            ["role" => "user", "content" => "Say Only 'READY' if you can hear me."]
        ];

        $ch = curl_init($config->api_base_url . '/chat/completions');
        $payload = json_encode([
            'model'    => $config->model_name,
            'messages' => $messages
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
        curl_close($ch);

        $response = json_decode($result, true);

        if ($http_code === 200 && isset($response['choices'][0]['message']['content'])) {
            echo json_encode(['status' => 'success', 'message' => 'Koneksi Berhasil! Respon AI: ' . $response['choices'][0]['message']['content']]);
        } else {
            $error = $response['error']['message'] ?? 'Gagal menghubungi API (HTTP ' . $http_code . ')';
            echo json_encode(['status' => 'error', 'message' => 'Koneksi Gagal: ' . $error]);
        }
    }

    public function activate($id) {
        $this->Ai_config_model->set_active($id);
        echo json_encode(['status' => 'success', 'message' => 'Profil AI diaktifkan']);
    }

    public function delete($id) {
        $this->Ai_config_model->delete($id);
        echo json_encode(['status' => 'success', 'message' => 'Profil AI dihapus']);
    }
}
