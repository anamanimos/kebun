<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kegiatan extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        check_login();
        $this->load->model('Kegiatan_model');
    }

    public function index()
    {
        if (!has_permission('view_master')) {
            redirect('dashboard');
        }
        $data['page_title'] = 'Master Kegiatan';
        $data['kegiatan'] = $this->Kegiatan_model->get_all();
        $data['extra_js'] = '<script src="' . base_url('assets/js/kegiatan.js') . '"></script>';

        $this->load->view('templates/header', $data);
        $this->load->view('kegiatan/index', $data);
        $this->load->view('templates/footer', $data);
    }

    public function store()
    {
        if (!has_permission('manage_master')) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak untuk menambah kegiatan']);
            return;
        }

        $this->form_validation->set_rules('nama_kegiatan', 'Nama Kegiatan', 'required|max_length[100]');
        $this->form_validation->set_rules('upah_per_jam', 'Upah per Jam', 'required|numeric');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => strip_tags(validation_errors())]);
            return;
        }

        $data = [
            'nama_kegiatan' => $this->input->post('nama_kegiatan', TRUE),
            'upah_per_jam'   => $this->input->post('upah_per_jam'),
        ];

        $new_id = $this->Kegiatan_model->insert($data);
        echo json_encode(['status' => 'success', 'message' => 'Kegiatan berhasil ditambahkan', 'id' => $new_id]);
    }

    public function get($id)
    {
        $kegiatan = $this->Kegiatan_model->get_by_id($id);
        echo json_encode($kegiatan);
    }

    public function get_upah($id)
    {
        $upah = $this->Kegiatan_model->get_upah($id);
        echo json_encode(['upah_per_jam' => $upah]);
    }

    public function update()
    {
        if (!has_permission('manage_master')) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak untuk mengubah kegiatan']);
            return;
        }

        $id = $this->input->post('id_kegiatan');

        $this->form_validation->set_rules('nama_kegiatan', 'Nama Kegiatan', 'required|max_length[100]');
        $this->form_validation->set_rules('upah_per_jam', 'Upah per Jam', 'required|numeric');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => strip_tags(validation_errors())]);
            return;
        }

        $data = [
            'nama_kegiatan' => $this->input->post('nama_kegiatan', TRUE),
            'upah_per_jam'   => $this->input->post('upah_per_jam'),
        ];

        $this->Kegiatan_model->update($id, $data);
        echo json_encode(['status' => 'success', 'message' => 'Kegiatan berhasil diperbarui']);
    }

    public function delete($id)
    {
        $this->Kegiatan_model->delete($id);
        echo json_encode(['status' => 'success', 'message' => 'Kegiatan berhasil dihapus']);
    }

    public function bulk_delete()
    {
        $ids = $this->input->post('ids');
        if (empty($ids)) {
            echo json_encode(['status' => 'error', 'message' => 'Tidak ada data dipilih']);
            return;
        }

        $this->Kegiatan_model->bulk_delete($ids);
        echo json_encode(['status' => 'success', 'message' => count($ids) . ' data kegiatan berhasil dihapus']);
    }
}
