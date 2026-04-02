<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/API_Controller.php';

class Kebun extends API_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Kebun_model');
    }

    public function index() {
        $data = $this->db->where('status', 'Aktif')->order_by('nama_kebun', 'ASC')->get('kebun')->result_array();
        $this->respond(['status' => 'success', 'data' => $data]);
    }

    public function create() {
        $json = json_decode(file_get_contents('php://input'), true) ?: $this->input->post();
        if (empty($json['nama_kebun'])) $this->respond_error("Kolom 'nama_kebun' wajib diisi.");

        $this->db->insert('kebun', [
            'nama_kebun' => $json['nama_kebun'],
            'status'     => 'Aktif'
        ]);
        $id = $this->db->insert_id();

        $this->respond(['status' => 'success', 'message'=> 'Kebun berhasil dibuat', 'data' => ['id_kebun' => $id]], 201);
    }

    public function update($id) {
        $json = json_decode(file_get_contents('php://input'), true) ?: $this->input->post();
        if (empty($json['nama_kebun'])) $this->respond_error("Kolom 'nama_kebun' wajib diisi.");

        $existing = $this->db->where('id_kebun', $id)->where('status', 'Aktif')->get('kebun')->row();
        if (!$existing) $this->respond_error('Data Kebun tidak ditemukan', 404);

        $this->db->where('id_kebun', $id)->update('kebun', ['nama_kebun' => $json['nama_kebun']]);
        
        $this->respond(['status' => 'success', 'message'=> 'Kebun berhasil diperbarui']);
    }

    public function delete($id) {
        $existing = $this->db->where('id_kebun', $id)->where('status', 'Aktif')->get('kebun')->row();
        if (!$existing) $this->respond_error('Data Kebun tidak ditemukan', 404);

        // Soft Delete
        $this->db->where('id_kebun', $id)->update('kebun', ['status' => 'Nonaktif']);
        $this->respond(['status' => 'success', 'message'=> 'Kebun berhasil dihapus (soft delete)']);
    }
}
