<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Api_docs extends CI_Controller {

    public function __construct() {
        parent::__construct();
        // Hanya izinkan admin/superadmin untuk melihat halaman ini
        if (!has_permission('manage_users') && !has_permission('manage_roles')) {
            show_error('Anda tidak memiliki izin untuk melihat Dokumentasi API internal.', 403, 'Akses Ditolak');
        }
    }

    public function index() {
        $data['page_title'] = 'Dokumentasi API';
        
        $this->load->view('templates/header', $data);
        $this->load->view('api_docs/index', $data);
        $this->load->view('templates/footer', $data);
    }
}
