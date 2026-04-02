<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller {
    
    public function __construct() {
        parent::__construct();
        $this->output->set_content_type('application/json');
    }

    public function login() {
        // Mendukung POST / x-www-form-urlencoded maupun JSON Raw Payload
        $input_json = json_decode(file_get_contents('php://input'), true);
        $username = isset($input_json['username']) ? $input_json['username'] : $this->input->post('username');
        $password = isset($input_json['password']) ? $input_json['password'] : $this->input->post('password');

        if (!$username || !$password) {
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Username dan Password wajib diisi.']);
            return;
        }

        $this->db->where('username', $username);
        $user = $this->db->get('users')->row();

        if ($user && $user->status === 'Aktif' && password_verify($password, $user->password)) {
            // Pembuatan Token Berbasis Acak
            $token = bin2hex(random_bytes(32));
            
            // Record Token
            $this->db->where('id_user', $user->id_user);
            $this->db->update('users', ['api_token' => $token]);

            echo json_encode([
                'status' => 'success',
                'message' => 'Authentikasi berhasil.',
                'data' => [
                    'id_user' => $user->id_user,
                    'full_name' => $user->full_name,
                    'role' => $user->role,
                    'token' => $token,
                    'type'  => 'Bearer'
                ]
            ]);
        } else {
            $this->output->set_status_header(401);
            echo json_encode(['status' => 'error', 'message' => 'Autentikasi gagal. Kredensial tidak tepat atau akun Anda tidak aktif.']);
        }
    }
}
