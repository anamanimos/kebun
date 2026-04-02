<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/API_Controller.php';

class Pegawai extends API_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Pegawai_model');
    }

    public function index() {
        $data = $this->db->where('status', 'Aktif')->order_by('nama_pegawai', 'ASC')->get('pegawai')->result_array();
        $this->respond(['status' => 'success', 'data' => $data]);
    }

    public function create() {
        $json = json_decode(file_get_contents('php://input'), true) ?: $this->input->post();
        if (empty($json['nama_pegawai'])) $this->respond_error("Kolom 'nama_pegawai' wajib diisi.");

        $this->db->insert('pegawai', [
            'nama_pegawai' => $json['nama_pegawai'],
            'status'       => 'Aktif'
        ]);
        $id = $this->db->insert_id();

        $this->respond(['status' => 'success', 'message'=> 'Pegawai berhasil dibuat', 'data' => ['id_pegawai' => $id]], 201);
    }

    public function update($id) {
        $json = json_decode(file_get_contents('php://input'), true) ?: $this->input->post();
        if (empty($json['nama_pegawai'])) $this->respond_error("Kolom 'nama_pegawai' wajib diisi.");

        $existing = $this->db->where('id_pegawai', $id)->where('status', 'Aktif')->get('pegawai')->row();
        if (!$existing) $this->respond_error('Data Pegawai tidak ditemukan', 404);

        $this->db->where('id_pegawai', $id)->update('pegawai', ['nama_pegawai' => $json['nama_pegawai']]);
        
        $this->respond(['status' => 'success', 'message'=> 'Pegawai berhasil diperbarui']);
    }

    public function delete($id) {
        $existing = $this->db->where('id_pegawai', $id)->where('status', 'Aktif')->get('pegawai')->row();
        if (!$existing) $this->respond_error('Data Pegawai tidak ditemukan', 404);

        // Soft Delete
        $this->db->where('id_pegawai', $id)->update('pegawai', ['status' => 'Nonaktif']);
        $this->respond(['status' => 'success', 'message'=> 'Pegawai berhasil dihapus (soft delete)']);
    }
}
