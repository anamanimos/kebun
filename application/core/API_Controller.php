<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class API_Controller extends CI_Controller {

    protected $api_user = null;

    public function __construct()
    {
        parent::__construct();
        $this->output->set_content_type('application/json');
        
        $this->verify_token();
    }

    private function verify_token()
    {
        $headers = $this->input->request_headers();
        $auth_header = isset($headers['Authorization']) ? $headers['Authorization'] : (isset($headers['authorization']) ? $headers['authorization'] : null);

        if (!$auth_header || !preg_match('/Bearer\s(\S+)/', $auth_header, $matches)) {
            $this->respond_error('Token Bearer tidak ditemukan atau format salah. Silakan login terlebih dahulu.', 401);
        }

        $token = $matches[1];

        // Cari user yang memiliki token ini dan status masih aktif
        $this->db->where('api_token', $token);
        $this->db->where('status', 'Aktif');
        $user = $this->db->get('users')->row();

        if (!$user) {
            $this->respond_error('Token tidak valid, kadaluarsa, atau akun Anda dinonaktifkan.', 401);
        }

        $this->api_user = $user;
    }

    protected function respond($data, $status_code = 200)
    {
        $this->output->set_status_header($status_code);
        echo json_encode($data);
        exit;
    }

    protected function respond_error($message, $status_code = 400)
    {
        $this->output->set_status_header($status_code);
        echo json_encode(['status' => 'error', 'message' => $message]);
        exit;
    }
}
