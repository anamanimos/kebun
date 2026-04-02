<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Role extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        check_login();
        if (!has_permission('manage_roles')) {
            redirect('dashboard');
        }
        $this->load->model('Role_model');
    }

    public function index()
    {
        $data['page_title'] = 'Manajemen Role & Izin';
        $data['roles'] = $this->Role_model->get_all();
        $data['all_permissions'] = $this->Role_model->get_all_permissions();
        $data['extra_js'] = '<script src="' . base_url('assets/js/role.js') . '"></script>';

        $this->load->view('templates/header', $data);
        $this->load->view('role/index', $data);
        $this->load->view('templates/footer', $data);
    }

    public function store()
    {
        $this->form_validation->set_rules('name_role', 'Nama Role', 'required');
        $this->form_validation->set_rules('slug', 'Slug', 'required|is_unique[roles.slug]');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => strip_tags(validation_errors())]);
            return;
        }

        $data = [
            'name_role'   => $this->input->post('name_role', TRUE),
            'slug'        => str_replace(' ', '_', strtolower($this->input->post('slug', TRUE))),
            'description' => $this->input->post('description', TRUE)
        ];

        $new_id = $this->Role_model->insert($data);
        echo json_encode(['status' => 'success', 'message' => 'Role berhasil ditambahkan', 'id' => $new_id]);
    }

    public function update()
    {
        $id = $this->input->post('id_role');
        $this->form_validation->set_rules('name_role', 'Nama Role', 'required');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => strip_tags(validation_errors())]);
            return;
        }

        $data = [
            'name_role'   => $this->input->post('name_role', TRUE),
            'description' => $this->input->post('description', TRUE)
        ];

        $this->Role_model->update($id, $data);
        echo json_encode(['status' => 'success', 'message' => 'Role berhasil diperbarui']);
    }

    public function delete($id)
    {
        if ($this->Role_model->delete($id)) {
            echo json_encode(['status' => 'success', 'message' => 'Role berhasil dihapus']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus role atau role ini adalah sistem (Superadmin/Admin/Investor)']);
        }
    }

    public function get_role_permissions($id)
    {
        $assigned = $this->Role_model->get_role_permissions($id);
        echo json_encode(['assigned' => $assigned]);
    }

    public function update_permissions()
    {
        $id_role = $this->input->post('id_role');
        $permission_ids = $this->input->post('permission_ids'); // Array

        $this->Role_model->update_role_permissions($id_role, $permission_ids);
        echo json_encode(['status' => 'success', 'message' => 'Izin role berhasil diperbarui']);
    }
}
