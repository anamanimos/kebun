<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/API_Controller.php';

class Jurnal extends API_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Jurnal_model');
    }

    public function index() {
        $start_date  = $this->input->get('start_date');
        $end_date    = $this->input->get('end_date');
        $id_pegawai  = $this->input->get('id_pegawai');
        $id_kebun    = $this->input->get('id_kebun');
        $id_kegiatan = $this->input->get('id_kegiatan');

        $this->db->where('status', 'Aktif');

        if ($start_date) {
            $this->db->where('tanggal >=', $start_date);
        }
        if ($end_date) {
            $this->db->where('tanggal <=', $end_date);
        }
        if ($id_pegawai) {
            $this->db->where('id_pegawai', $id_pegawai);
        }
        if ($id_kebun) {
            $this->db->where('id_kebun', $id_kebun);
        }
        if ($id_kegiatan) {
            $this->db->where('id_kegiatan', $id_kegiatan);
        }

        $data = $this->db->order_by('tanggal', 'DESC')->get('jurnal')->result_array();
        
        $this->respond([
            'status' => 'success',
            'count'  => count($data),
            'data'   => $data
        ]);
    }

    public function detail($id) {
        $data = $this->db->where('id_jurnal', $id)->where('status', 'Aktif')->get('jurnal')->row_array();
        if (!$data) $this->respond_error('Data Jurnal tidak ditemukan', 404);
        
        $this->respond([
            'status' => 'success',
            'data' => $data
        ]);
    }

    public function create() {
        $json = json_decode(file_get_contents('php://input'), true) ?: $this->input->post();
        
        $required = ['id_kebun', 'id_pegawai', 'id_kegiatan', 'tanggal', 'jam_mulai', 'jam_selesai', 'gaji'];
        foreach ($required as $req) {
            if (!isset($json[$req])) {
                $this->respond_error("Kolom '{$req}' wajib diisi.");
            }
        }

        $data = [
            'tanggal'            => $json['tanggal'],
            'id_kebun'           => $json['id_kebun'],
            'id_pegawai'         => $json['id_pegawai'],
            'id_kegiatan'        => $json['id_kegiatan'],
            'jam_mulai'          => $json['jam_mulai'],
            'jam_selesai'        => $json['jam_selesai'],
            'gaji'               => $json['gaji'],
            'bonus'              => isset($json['bonus']) ? $json['bonus'] : 0,
            'keterangan'         => isset($json['keterangan']) ? $json['keterangan'] : null,
            'status_pembayaran'  => isset($json['status_pembayaran']) ? $json['status_pembayaran'] : 'Belum Dibayar',
            'waktu_pembayaran'   => (isset($json['status_pembayaran']) && $json['status_pembayaran'] === 'Sudah Dibayar') ? date('Y-m-d H:i:s') : null,
            'status'             => 'Aktif'
        ];

        $id = $this->Jurnal_model->insert($data);
        $this->respond([
            'status' => 'success',
            'message'=> 'Jurnal berhasil dibuat',
            'data'   => ['id_jurnal' => $id]
        ], 201);
    }

    public function update($id) {
        $json = json_decode(file_get_contents('php://input'), true) ?: $this->input->post();
        
        // Memastikan data valid
        $existing = $this->db->where('id_jurnal', $id)->where('status', 'Aktif')->get('jurnal')->row();
        if (!$existing) $this->respond_error('Data Jurnal tidak ditemukan atau sudah dihapus', 404);

        $data = [];
        $allowed = ['tanggal', 'id_kebun', 'id_pegawai', 'id_kegiatan', 'jam_mulai', 'jam_selesai', 'gaji', 'bonus', 'keterangan', 'status_pembayaran'];
        foreach ($allowed as $f) {
            if (isset($json[$f])) {
                $data[$f] = $json[$f];
            }
        }

        if (isset($data['status_pembayaran']) && $data['status_pembayaran'] === 'Sudah Dibayar' && $existing->status_pembayaran !== 'Sudah Dibayar') {
            $data['waktu_pembayaran'] = date('Y-m-d H:i:s');
        }

        if (!empty($data)) {
            $this->Jurnal_model->update($id, $data);
        }

        $this->respond([
            'status' => 'success',
            'message'=> 'Jurnal berhasil diperbarui'
        ]);
    }

    public function delete($id) {
        $existing = $this->db->where('id_jurnal', $id)->where('status', 'Aktif')->get('jurnal')->row();
        if (!$existing) $this->respond_error('Data Jurnal tidak ditemukan', 404);

        // Soft Delete
        $this->Jurnal_model->update($id, ['status' => 'Nonaktif']);
        
        $this->respond([
            'status' => 'success',
            'message'=> 'Jurnal berhasil dihapus (soft delete)'
        ]);
    }
}
