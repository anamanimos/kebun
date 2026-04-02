<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kebun extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        check_login();
        $this->load->model('Kebun_model');
    }

    public function index()
    {
        if (!has_permission('view_master')) {
            redirect('dashboard');
        }
        $data['page_title'] = 'Master Kebun';
        $data['kebun'] = $this->Kebun_model->get_all();
        $data['extra_js'] = '<script src="' . base_url('assets/js/kebun.js') . '"></script>';

        $this->load->view('templates/header', $data);
        $this->load->view('kebun/index', $data);
        $this->load->view('templates/footer', $data);
    }

    public function store()
    {
        if (!has_permission('manage_master')) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak untuk menambah kebun']);
            return;
        }

        $this->form_validation->set_rules('nama_kebun', 'Nama Kebun', 'required|max_length[100]|is_unique[kebun.nama_kebun]', [
            'is_unique' => 'Nama kebun sudah terdaftar dalam sistem.'
        ]);

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => strip_tags(validation_errors())]);
            return;
        }

        $data = [
            'nama_kebun' => $this->input->post('nama_kebun', TRUE),
            'status'     => $this->input->post('status', TRUE) ?: 'Aktif',
        ];

        $new_id = $this->Kebun_model->insert($data);
        echo json_encode(['status' => 'success', 'message' => 'Kebun berhasil ditambahkan', 'id' => $new_id]);
    }

    public function get($id)
    {
        $kebun = $this->Kebun_model->get_by_id($id);
        echo json_encode($kebun);
    }

    public function update()
    {
        if (!has_permission('manage_master')) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak untuk mengubah kebun']);
            return;
        }

        $id = $this->input->post('id_kebun');
        $nama_kebun = $this->input->post('nama_kebun', TRUE);

        $this->form_validation->set_rules('nama_kebun', 'Nama Kebun', 'required|max_length[100]');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => strip_tags(validation_errors())]);
            return;
        }

        // Manual uniqueness check for update
        if ($this->Kebun_model->is_name_duplicate($nama_kebun, $id)) {
            echo json_encode(['status' => 'error', 'message' => 'Nama kebun sudah digunakan oleh data lain.']);
            return;
        }

        $data = [
            'nama_kebun' => $nama_kebun,
            'status'     => $this->input->post('status', TRUE) ?: 'Aktif',
        ];

        $this->Kebun_model->update($id, $data);
        echo json_encode(['status' => 'success', 'message' => 'Kebun berhasil diperbarui']);
    }

    public function delete($id)
    {
        $this->Kebun_model->delete($id);
        echo json_encode(['status' => 'success', 'message' => 'Kebun berhasil dihapus']);
    }

    public function bulk_delete()
    {
        $ids = $this->input->post('ids');
        if (empty($ids)) {
            echo json_encode(['status' => 'error', 'message' => 'Tidak ada data dipilih']);
            return;
        }

        $this->Kebun_model->bulk_delete($ids);
        echo json_encode(['status' => 'success', 'message' => count($ids) . ' data kebun berhasil dihapus']);
    }
}
