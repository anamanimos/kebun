<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pegawai extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        check_login();
        $this->load->model('Pegawai_model');
    }

    public function index()
    {
        if (!has_permission('view_master')) {
            redirect('dashboard');
        }
        $data['page_title'] = 'Master Pegawai';
        $data['pegawai'] = $this->Pegawai_model->get_all();
        $data['extra_js'] = '<script src="' . base_url('assets/js/pegawai.js') . '"></script>';

        $this->load->view('templates/header', $data);
        $this->load->view('pegawai/index', $data);
        $this->load->view('templates/footer', $data);
    }

    public function store()
    {
        if (!has_permission('manage_master')) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak untuk menambah pegawai']);
            return;
        }

        $this->form_validation->set_rules('nama_pegawai', 'Nama Pegawai', 'required|max_length[100]');
        $this->form_validation->set_rules('status', 'Status', 'required|in_list[Aktif,Nonaktif]');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => strip_tags(validation_errors())]);
            return;
        }

        $data = [
            'nama_pegawai' => $this->input->post('nama_pegawai', TRUE),
            'status'       => $this->input->post('status', TRUE),
        ];

        $new_id = $this->Pegawai_model->insert($data);
        echo json_encode(['status' => 'success', 'message' => 'Pegawai berhasil ditambahkan', 'id' => $new_id]);
    }

    public function get($id)
    {
        $pegawai = $this->Pegawai_model->get_by_id($id);
        echo json_encode($pegawai);
    }

    public function update()
    {
        if (!has_permission('manage_master')) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak untuk mengubah pegawai']);
            return;
        }

        $id = $this->input->post('id_pegawai');

        $this->form_validation->set_rules('nama_pegawai', 'Nama Pegawai', 'required|max_length[100]');
        $this->form_validation->set_rules('status', 'Status', 'required|in_list[Aktif,Nonaktif]');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => strip_tags(validation_errors())]);
            return;
        }

        $data = [
            'nama_pegawai' => $this->input->post('nama_pegawai', TRUE),
            'status'       => $this->input->post('status', TRUE),
        ];

        $this->Pegawai_model->update($id, $data);
        echo json_encode(['status' => 'success', 'message' => 'Pegawai berhasil diperbarui']);
    }

    public function delete($id)
    {
        $this->Pegawai_model->delete($id);
        echo json_encode(['status' => 'success', 'message' => 'Pegawai berhasil dihapus']);
    }

    public function bulk_delete()
    {
        $ids = $this->input->post('ids');
        if (empty($ids)) {
            echo json_encode(['status' => 'error', 'message' => 'Tidak ada data dipilih']);
            return;
        }

        $this->Pegawai_model->bulk_delete($ids);
        echo json_encode(['status' => 'success', 'message' => count($ids) . ' data pegawai berhasil dihapus']);
    }
}
