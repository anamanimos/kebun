<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        check_login();
        if (!has_permission('manage_users')) {
            redirect('dashboard');
        }
        $this->load->model('User_model');
        $this->load->model('Kebun_model');
        $this->load->model('Role_model');
    }

    public function index()
    {
        $data['page_title'] = 'Manajemen User';
        $data['users'] = $this->User_model->get_all();
        $data['list_kebun'] = $this->Kebun_model->get_all();
        $data['roles_list'] = $this->Role_model->get_all();
        $data['extra_js'] = '<script src="' . base_url('assets/js/user.js') . '"></script>';

        $this->load->view('templates/header', $data);
        $this->load->view('user/index', $data);
        $this->load->view('templates/footer', $data);
    }

    public function store()
    {
        $this->form_validation->set_rules('username', 'Username', 'required|is_unique[users.username]');
        $this->form_validation->set_rules('password', 'Password', 'required|min_length[6]');
        $this->form_validation->set_rules('full_name', 'Nama Lengkap', 'required');
        $this->form_validation->set_rules('id_role', 'Role', 'required|integer');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => strip_tags(validation_errors())]);
            return;
        }

        $data = [
            'username'         => $this->input->post('username', TRUE),
            'password'         => password_hash($this->input->post('password'), PASSWORD_BCRYPT),
            'full_name'        => $this->input->post('full_name', TRUE),
            'id_role'          => $this->input->post('id_role', TRUE),
            'telegram_id'      => $this->input->post('telegram_id', TRUE),
            'whatsapp_number'  => $this->input->post('whatsapp_number', TRUE),
            'telegram_username' => $this->_format_telegram_username($this->input->post('telegram_username', TRUE))
        ];

        $new_id = $this->User_model->insert($data);
        echo json_encode(['status' => 'success', 'message' => 'User berhasil ditambahkan', 'id' => $new_id]);
    }

    public function update()
    {
        $id = $this->input->post('id_user');
        
        $this->form_validation->set_rules('full_name', 'Nama Lengkap', 'required');
        $this->form_validation->set_rules('id_role', 'Role', 'required|integer');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => strip_tags(validation_errors())]);
            return;
        }

        $data = [
            'full_name'        => $this->input->post('full_name', TRUE),
            'id_role'          => $this->input->post('id_role', TRUE),
            'telegram_id'      => $this->input->post('telegram_id', TRUE),
            'whatsapp_number'  => $this->input->post('whatsapp_number', TRUE),
            'telegram_username' => $this->_format_telegram_username($this->input->post('telegram_username', TRUE))
        ];

        $new_password = $this->input->post('password');
        if (!empty($new_password)) {
            $data['password'] = password_hash($new_password, PASSWORD_BCRYPT);
        }

        $this->User_model->update($id, $data);
        echo json_encode(['status' => 'success', 'message' => 'User berhasil diperbarui']);
    }

    public function delete($id)
    {
        if ($this->User_model->delete($id)) {
            echo json_encode(['status' => 'success', 'message' => 'User berhasil dihapus']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus user atau Anda mencoba menghapus diri sendiri']);
        }
    }

    public function reset_password($id)
    {
        $data = ['password' => password_hash('password', PASSWORD_BCRYPT)];
        $this->User_model->update($id, $data);
        echo json_encode(['status' => 'success', 'message' => 'Password user ini telah di-reset ke: "password"']);
    }

    public function get_assignments($id)
    {
        $assigned = $this->User_model->get_assigned_kebun($id);
        echo json_encode(['assigned' => $assigned]);
    }

    public function update_assignments()
    {
        $id_user = $this->input->post('id_user');
        $kebun_ids = $this->input->post('kebun_ids'); // Array

        $this->User_model->update_assignments($id_user, $kebun_ids);
        echo json_encode(['status' => 'success', 'message' => 'Akses kebun berhasil diperbarui']);
    }

    private function _format_telegram_username($username)
    {
        if (empty($username)) return null;
        $username = trim($username);
        if (strpos($username, '@') !== 0) {
            $username = '@' . $username;
        }
        return $username;
    }
}
