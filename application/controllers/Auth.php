<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('User_model');
    }

    public function index()
    {
        if ($this->session->userdata('user_id')) {
            redirect('dashboard');
        }
        $this->load->view('auth/login');
    }

    public function login_process()
    {
        $this->form_validation->set_rules('username', 'Username', 'required');
        $this->form_validation->set_rules('password', 'Password', 'required');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => 'Masukkan username dan password.']);
            return;
        }

        $username = trim($this->input->post('username'));
        $password = trim($this->input->post('password'));

        $user = $this->User_model->authenticate_debug($username, $password);

        if ($user['status'] === 'success') {
            $user_data = $user['user'];
            $this->load->model('Role_model');
            $session_data = [
                'user_id'         => $user_data->id_user,
                'username'        => $user_data->username,
                'full_name'       => $user_data->full_name,
                'role_slug'       => $user_data->role_slug,
                'role_name'       => $user_data->name_role,
                'permissions'     => $this->Role_model->get_role_permissions($user_data->id_role),
                'assigned_kebun'  => ($user_data->role_slug === 'superadmin') ? [] : $this->User_model->get_assigned_kebun($user_data->id_user)
            ];
            $this->session->set_userdata($session_data);

            if ($this->input->post('remember')) {
                $token = bin2hex(random_bytes(32));
                $this->User_model->update_remember_token($user_data->id_user, $token);
                set_cookie('remember_me', $user_data->id_user . ':' . $token, 2592000); // 30 days
            }

            echo json_encode(['status' => 'success', 'redirect' => base_url('dashboard')]);
        } else {
            echo json_encode(['status' => 'error', 'message' => $user['message']]);
        }
    }

    public function logout()
    {
        $id_user = $this->session->userdata('user_id');
        if ($id_user) {
            $this->User_model->update_remember_token($id_user, null);
        }
        delete_cookie('remember_me');
        $this->session->sess_destroy();
        redirect('auth');
    }
}
