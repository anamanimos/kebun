<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Api extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('User_model');
        $this->load->model('Jurnal_model');
        $this->load->model('Pegawai_model');
        $this->load->model('Kebun_model');
        $this->load->model('Kegiatan_model');
    }

    /**
     * Preview API: Parses input and returns a structured object
     * This is intended for confirmation before actual insert.
     */
    public function preview() {
        $user = $this->_authenticate();
        if (!$user) return;

        $id_kebun = $this->input->post('id_kebun');
        
        // Access Control
        if (!$this->_has_kebun_access($user, $id_kebun)) {
            header('HTTP/1.1 403 Forbidden');
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki akses ke kebun ini']);
            return;
        }

        $text = $this->input->post('text');
        
        $data = [
            'tanggal'        => $this->input->post('tanggal') ?: date('Y-m-d'),
            'id_kebun'       => $id_kebun,
            'id_pegawai'     => $this->input->post('id_pegawai'),
            'id_kegiatan'    => $this->input->post('id_kegiatan'),
            'jam_mulai'      => $this->input->post('jam_mulai') ?: '07:00',
            'jam_selesai'    => $this->input->post('jam_selesai') ?: '16:00',
            'gaji'           => $this->input->post('gaji') ?: 0,
            'bonus'          => $this->input->post('bonus') ?: 0,
            'status_pembayaran' => 'Belum Dibayar'
        ];

        // Resolve Names for Display
        $preview = [
            'raw_data' => $data,
            'display'  => [
                'Kebun'    => $this->Kebun_model->get_by_id($data['id_kebun'])->nama_kebun ?? 'Tidak dikenal',
                'Pegawai'  => $this->Pegawai_model->get_by_id($data['id_pegawai'])->nama_pegawai ?? 'Tidak dikenal',
                'Kegiatan' => $this->Kegiatan_model->get_by_id($data['id_kegiatan'])->nama_kegiatan ?? 'Tidak dikenal',
                'Waktu'    => $data['jam_mulai'] . ' - ' . $data['jam_selesai'],
                'Upah'     => 'Rp ' . number_format($data['gaji'], 0, ',', '.')
            ]
        ];

        echo json_encode(['status' => 'success', 'preview' => $preview]);
    }

    /**
     * Submit API: Final insertion
     */
    public function submit() {
        $user = $this->_authenticate();
        if (!$user) return;

        $data = $this->input->post('data');
        if (is_string($data)) $data = json_decode($data, true);

        if (empty($data)) {
            echo json_encode(['status' => 'error', 'message' => 'Data tidak valid']);
            return;
        }

        // Access Control
        if (!$this->_has_kebun_access($user, $data['id_kebun'] ?? null)) {
            header('HTTP/1.1 403 Forbidden');
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki akses ke kebun ini']);
            return;
        }

        $new_id = $this->Jurnal_model->insert($data);
        echo json_encode(['status' => 'success', 'message' => 'Jurnal berhasil disimpan via Bot', 'id' => $new_id]);
    }

    /**
     * Authenticate via Token or Telegram ID
     */
    private function _authenticate() {
        $telegram_username = $this->input->post('telegram_username') ?: $this->input->get_request_header('X-TELEGRAM-USERNAME');
        
        if (!$telegram_username) {
            header('HTTP/1.1 401 Unauthorized');
            echo json_encode(['status' => 'error', 'message' => 'Telegram Username required']);
            return false;
        }

        // Auto-add @ if missing
        if (strpos($telegram_username, '@') !== 0) {
            $telegram_username = '@' . $telegram_username;
        }

        $user = $this->User_model->get_by_telegram_username($telegram_username);

        if (!$user) {
            header('HTTP/1.1 401 Unauthorized');
            echo json_encode(['status' => 'error', 'message' => 'User Telegram tidak terdaftar']);
            return false;
        }

        return $user;
    }

    private function _has_kebun_access($user, $id_kebun) {
        if (!$id_kebun) return false;
        if ($user->role_slug === 'superadmin') return true;
        
        $assigned = $this->User_model->get_assigned_kebun($user->id_user);
        return in_array($id_kebun, $assigned);
    }
}
