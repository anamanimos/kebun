<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        check_login();
        $this->load->model('Jurnal_model');
    }

    public function index()
    {
        if (!has_permission('view_dashboard')) {
            // If they can't see dashboard, they might be able to see Jurnal
            if (has_permission('view_jurnal')) {
                redirect('jurnal');
            } else {
                redirect('auth/logout'); // No access at all
            }
        }
        $today = date('Y-m-d');

        $data['page_title'] = 'Dashboard';
        $data['pekerja_aktif']   = $this->Jurnal_model->count_pekerja_hari_ini($today);
        $data['total_upah']      = $this->Jurnal_model->sum_upah_hari_ini($today);
        $data['sudah_dibayar']   = $this->Jurnal_model->sum_upah_by_status($today, 'Sudah Dibayar');
        $data['belum_dibayar']   = $this->Jurnal_model->sum_upah_by_status($today, 'Belum Dibayar');
        $data['jurnal_terbaru']  = $this->Jurnal_model->get_jurnal_hari_ini($today, 5);

        $this->load->view('templates/header', $data);
        $this->load->view('dashboard/index', $data);
        $this->load->view('templates/footer', $data);
    }
}
