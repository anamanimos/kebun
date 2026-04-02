<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/API_Controller.php';

class User extends API_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('User_model');
        // Keamanan ekstra: pastikan user API yang merequest Endpoint ini memiliki hak superadmin/admin API
        if (isset($this->api_user) && !in_array($this->api_user->role, ['superadmin', 'admin'])) {
            $this->respond_error('Izin ditolak. Endpoint User membutuhkan privilese Administrator API.', 403);
        }
    }

    public function index() {
        $data = $this->db->where('status', 'Aktif')->select('id_user, username, full_name, role, created_at')->get('users')->result_array();
        $this->respond(['status' => 'success', 'data' => $data]);
    }

    public function create() {
        $json = json_decode(file_get_contents('php://input'), true) ?: $this->input->post();
        $required = ['username', 'password', 'full_name', 'role'];
        foreach ($required as $req) {
            if (empty($json[$req])) $this->respond_error("Kolom '{$req}' wajib diisi.");
        }

        // Check if username existing (even active or inactive)
        $existing = $this->db->where('username', $json['username'])->get('users')->row();
        if ($existing) $this->respond_error('Username sudah digunakan.', 400);

        $data = [
            'username'   => $json['username'],
            'password'   => password_hash($json['password'], PASSWORD_BCRYPT),
            'full_name'  => $json['full_name'],
            'role'       => $json['role'],
            'status'     => 'Aktif'
        ];

        $this->db->insert('users', $data);
        $id = $this->db->insert_id();

        $this->respond(['status' => 'success', 'message'=> 'User berhasil dibuat', 'data' => ['id_user' => $id]], 201);
    }

    public function update($id) {
        $json = json_decode(file_get_contents('php://input'), true) ?: $this->input->post();
        
        $existing = $this->db->where('id_user', $id)->where('status', 'Aktif')->get('users')->row();
        if (!$existing) $this->respond_error('Data User tidak ditemukan', 404);

        $data = [];
        if (!empty($json['full_name'])) $data['full_name'] = $json['full_name'];
        if (!empty($json['role'])) $data['role'] = $json['role'];
        if (!empty($json['password'])) $data['password'] = password_hash($json['password'], PASSWORD_BCRYPT);
        
        if (!empty($json['username']) && $json['username'] !== $existing->username) {
            $check = $this->db->where('username', $json['username'])->get('users')->row();
            if ($check) $this->respond_error('Username tersebut tidak tersedia.', 400);
            $data['username'] = $json['username'];
        }

        if (!empty($data)) {
            $this->db->where('id_user', $id)->update('users', $data);
        }
        
        $this->respond(['status' => 'success', 'message'=> 'User berhasil diperbarui']);
    }

    public function delete($id) {
        $existing = $this->db->where('id_user', $id)->where('status', 'Aktif')->get('users')->row();
        if (!$existing) $this->respond_error('Data User tidak ditemukan', 404);

        // Jangan izinkan delete diri sendiri melalui API
        if ($id == $this->api_user->id_user) {
            $this->respond_error('Tidak dapat menonaktifkan akun sendiri melalui API.', 400);
        }

        // Soft Delete
        $this->db->where('id_user', $id)->update('users', ['status' => 'Nonaktif']);
        $this->respond(['status' => 'success', 'message'=> 'User berhasil dihapus (soft delete)']);
    }
}
