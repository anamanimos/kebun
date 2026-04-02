<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jurnal extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        check_login();
        $this->load->model('Jurnal_model');
        $this->load->model('Pegawai_model');
        $this->load->model('Kebun_model');
        $this->load->model('Kegiatan_model');
    }

    public function index()
    {
        if (!has_permission('view_jurnal')) {
            redirect('dashboard');
        }
        $filters = [
            'tanggal_dari'      => $this->input->get('tanggal_dari'),
            'tanggal_sampai'    => $this->input->get('tanggal_sampai'),
            'id_kebun'          => $this->input->get('id_kebun'),
            'status_pembayaran' => $this->input->get('status_pembayaran'),
        ];

        $data['page_title']  = 'Jurnal Harian';
        $data['jurnal']      = $this->Jurnal_model->get_all($filters);
        $data['list_kebun']  = $this->Kebun_model->get_all();
        $data['list_kebun_aktif']  = $this->Kebun_model->get_all(true);
        $data['list_pegawai'] = $this->Pegawai_model->get_aktif();
        $data['list_kegiatan'] = $this->Kegiatan_model->get_all();
        $data['filters']     = $filters;

        $this->load->view('templates/header', $data);
        $this->load->view('jurnal/index', $data);
        $this->load->view('templates/footer', $data);
    }

    public function store()
    {
        if (!has_permission('add_jurnal')) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak untuk menambah jurnal']);
            return;
        }

        $this->form_validation->set_rules('tanggal', 'Tanggal', 'required');
        $this->form_validation->set_rules('id_kebun', 'Kebun', 'required|integer');
        $this->form_validation->set_rules('id_pegawai', 'Pegawai', 'required|integer');
        $this->form_validation->set_rules('id_kegiatan', 'Kegiatan', 'required|integer');
        $this->form_validation->set_rules('jam_mulai', 'Jam Mulai', 'required');
        $this->form_validation->set_rules('jam_selesai', 'Jam Selesai', 'required');
        $this->form_validation->set_rules('gaji', 'Gaji', 'required|numeric');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => strip_tags(validation_errors())]);
            return;
        }

        $tanggal = $this->input->post('tanggal');
        if (!preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $tanggal)) {
            echo json_encode(['status' => 'error', 'message' => 'Format tanggal tidak valid (YYYY-MM-DD).']);
            return;
        }

        $status = $this->input->post('status_pembayaran', TRUE);

        $data = [
            'tanggal'            => $tanggal,
            'id_kebun'           => $this->input->post('id_kebun'),
            'id_pegawai'         => $this->input->post('id_pegawai'),
            'id_kegiatan'        => $this->input->post('id_kegiatan'),
            'jam_mulai'          => $this->input->post('jam_mulai'),
            'jam_selesai'        => $this->input->post('jam_selesai'),
            'gaji'               => $this->input->post('gaji'),
            'bonus'              => $this->input->post('bonus') ?: 0,
            'status_pembayaran'  => $status ?: 'Belum Dibayar',
            'waktu_pembayaran'   => ($status === 'Sudah Dibayar') ? date('Y-m-d H:i:s') : null,
        ];

        $id = $this->Jurnal_model->insert($data);
        echo json_encode(['status' => 'success', 'message' => 'Jurnal berhasil disimpan', 'id' => $id]);
    }

    public function get($id)
    {
        $jurnal = $this->Jurnal_model->get_by_id($id);
        echo json_encode($jurnal);
    }

    public function update()
    {
        if (!has_permission('edit_jurnal')) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak untuk mengubah jurnal']);
            return;
        }

        $id = $this->input->post('id_jurnal');

        $this->form_validation->set_rules('tanggal', 'Tanggal', 'required');
        $this->form_validation->set_rules('id_kebun', 'Kebun', 'required|integer');
        $this->form_validation->set_rules('id_pegawai', 'Pegawai', 'required|integer');
        $this->form_validation->set_rules('id_kegiatan', 'Kegiatan', 'required|integer');
        $this->form_validation->set_rules('jam_mulai', 'Jam Mulai', 'required');
        $this->form_validation->set_rules('jam_selesai', 'Jam Selesai', 'required');
        $this->form_validation->set_rules('gaji', 'Gaji', 'required|numeric');

        if ($this->form_validation->run() == FALSE) {
            echo json_encode(['status' => 'error', 'message' => strip_tags(validation_errors())]);
            return;
        }

        $tanggal = $this->input->post('tanggal');
        if (!preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $tanggal)) {
            echo json_encode(['status' => 'error', 'message' => 'Format tanggal tidak valid. Harus menggunakan bentuk YYYY-MM-DD.']);
            return;
        }

        $status = $this->input->post('status_pembayaran', TRUE);

        $data = [
            'tanggal'            => $tanggal,
            'id_kebun'           => $this->input->post('id_kebun'),
            'id_pegawai'         => $this->input->post('id_pegawai'),
            'id_kegiatan'        => $this->input->post('id_kegiatan'),
            'jam_mulai'          => $this->input->post('jam_mulai'),
            'jam_selesai'        => $this->input->post('jam_selesai'),
            'gaji'               => $this->input->post('gaji'),
            'bonus'              => $this->input->post('bonus') ?: 0,
            'status_pembayaran'  => $status ?: 'Belum Dibayar',
            'waktu_pembayaran'   => ($status === 'Sudah Dibayar') ? ($this->input->post('waktu_pembayaran') ?: date('Y-m-d H:i:s')) : null,
        ];

        $this->Jurnal_model->update($id, $data);
        echo json_encode(['status' => 'success', 'message' => 'Jurnal berhasil diperbarui']);
    }

    public function delete($id)
    {
        if (!has_permission('delete_jurnal')) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak untuk menghapus jurnal']);
            return;
        }

        $this->Jurnal_model->delete($id);
        echo json_encode(['status' => 'success', 'message' => 'Jurnal berhasil dihapus']);
    }

    public function export_excel()
    {
        $filters = [
            'tanggal_dari'      => $this->input->get('tanggal_dari'),
            'tanggal_sampai'    => $this->input->get('tanggal_sampai'),
            'id_kebun'          => $this->input->get('id_kebun'),
            'status_pembayaran' => $this->input->get('status_pembayaran'),
        ];

        $jurnal = $this->Jurnal_model->get_all($filters);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Jurnal Harian');

        // Header
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K'];
        $headers = ['No', 'Tanggal', 'Pegawai', 'Kebun', 'Kegiatan', 'Jam Mulai', 'Jam Selesai', 'Gaji', 'Bonus', 'Total', 'Status'];
        foreach ($headers as $index => $header) {
            $sheet->setCellValue($cols[$index] . '1', $header);
        }

        // Data
        $row = 2;
        $no = 1;
        foreach ($jurnal as $j) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $j->tanggal);
            $sheet->setCellValue('C' . $row, $j->nama_pegawai);
            $sheet->setCellValue('D' . $row, $j->nama_kebun);
            $sheet->setCellValue('E' . $row, $j->nama_kegiatan);
            $sheet->setCellValue('F' . $row, $j->jam_mulai);
            $sheet->setCellValue('G' . $row, $j->jam_selesai);
            $sheet->setCellValue('H' . $row, $j->gaji);
            $sheet->setCellValue('I' . $row, $j->bonus);
            $sheet->setCellValue('J' . $row, $j->gaji + $j->bonus);
            $sheet->setCellValue('K' . $row, $j->status_pembayaran);
            $row++;
        }

        $filename = 'Jurnal_TaniSync_' . date('Y-m-d') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function export_pdf()
    {
        $filters = [
            'tanggal_dari'      => $this->input->get('tanggal_dari'),
            'tanggal_sampai'    => $this->input->get('tanggal_sampai'),
            'id_kebun'          => $this->input->get('id_kebun'),
            'status_pembayaran' => $this->input->get('status_pembayaran'),
        ];

        $data['jurnal'] = $this->Jurnal_model->get_all($filters);

        $html = $this->load->view('jurnal/pdf', $data, TRUE);

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'Jurnal_TaniSync_' . date('Y-m-d') . '.pdf';
        $dompdf->stream($filename, ['Attachment' => true]);
    }

    public function bulk_delete()
    {
        if (!has_permission('delete_jurnal')) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak untuk menghapus jurnal']);
            return;
        }

        $ids = $this->input->post('ids');
        if (empty($ids)) {
            echo json_encode(['status' => 'error', 'message' => 'Tidak ada data dipilih']);
            return;
        }

        $this->Jurnal_model->bulk_delete($ids);
        echo json_encode(['status' => 'success', 'message' => count($ids) . ' data berhasil dihapus']);
    }

    public function bulk_update_status()
    {
        if (!has_permission('edit_jurnal')) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak untuk mengubah jurnal']);
            return;
        }

        $ids    = $this->input->post('ids');
        $status = $this->input->post('status');

        if (empty($ids)) {
            echo json_encode(['status' => 'error', 'message' => 'Tidak ada data dipilih']);
            return;
        }

        $waktu = ($status === 'Sudah Dibayar') ? date('Y-m-d H:i:s') : null;
        $this->Jurnal_model->bulk_update_status($ids, $status, $waktu);
        
        echo json_encode(['status' => 'success', 'message' => count($ids) . ' data berhasil diperbarui']);
    }

    public function store_ai()
    {
        if (!has_permission('add_jurnal')) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak untuk menambah jurnal']);
            return;
        }

        $id_kebun    = $this->input->post('id_kebun', TRUE);
        $id_pegawai  = $this->input->post('id_pegawai', TRUE);
        $id_kegiatan = $this->input->post('id_kegiatan', TRUE);

        if (!$id_kebun || !$id_pegawai || !$id_kegiatan) {
            echo json_encode(['status' => 'error', 'message' => 'Data AI tidak lengkap (Missing ID). Silakan coba lagi atau lengkapi kalimat Anda.']);
            return;
        }

        // Verify IDs exist
        if (!$this->Kebun_model->get_by_id($id_kebun)) {
            echo json_encode(['status' => 'error', 'message' => 'Kebun tidak ditemukan (ID: '.$id_kebun.').']);
            return;
        }
        if (!$this->Pegawai_model->get_by_id($id_pegawai)) {
            echo json_encode(['status' => 'error', 'message' => 'Pegawai tidak ditemukan (ID: '.$id_pegawai.').']);
            return;
        }
        if (!$this->Kegiatan_model->get_by_id($id_kegiatan)) {
            echo json_encode(['status' => 'error', 'message' => 'Kegiatan tidak ditemukan (ID: '.$id_kegiatan.').']);
            return;
        }

        $raw_tanggal = $this->input->post('tanggal', TRUE);
        // Normalisasi tanggal jika AI menjawab "hari ini" atau format salah
        if (!$raw_tanggal || strtolower(trim($raw_tanggal)) === 'hari ini' || !preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $raw_tanggal)) {
            $tanggal_valid = date('Y-m-d');
        } else {
            $tanggal_valid = $raw_tanggal;
        }

        $data = [
            'tanggal'            => $tanggal_valid,
            'id_kebun'           => $id_kebun,
            'id_pegawai'         => $id_pegawai,
            'id_kegiatan'        => $id_kegiatan,
            'jam_mulai'          => $this->input->post('jam_mulai', TRUE) ?: '08:00',
            'jam_selesai'        => $this->input->post('jam_selesai', TRUE) ?: '16:00',
            'gaji'               => $this->input->post('gaji', TRUE) ?: 0,
            'bonus'              => $this->input->post('bonus', TRUE) ?: 0,
            'status_pembayaran'  => 'Belum Dibayar',
        ];

        // Validasi Duplikat (Backend Level)
        $this->db->where([
            'tanggal'      => $data['tanggal'],
            'id_pegawai'   => $data['id_pegawai'],
            'id_kebun'     => $data['id_kebun'],
            'id_kegiatan'  => $data['id_kegiatan'],
            'jam_mulai'    => $data['jam_mulai']
        ]);
        $is_duplicate = $this->db->get('jurnal')->num_rows() > 0;

        if ($is_duplicate) {
            echo json_encode(['status' => 'error', 'message' => 'Laporan identik ini sudah ada di Jurnal Harian.']);
            return;
        }

        $id = $this->Jurnal_model->insert($data);

        // Rekam balasan konfirmasi ini ke riwayat chat AI
        $this->load->model('Chat_history_model');
        $this->Chat_history_model->add([
            'user_id' => $this->session->userdata('user_id'),
            'role'    => 'assistant',
            'content' => 'Laporan sudah saya catatkan ke Jurnal Harian. Ada lagi yang bisa saya bantu?'
        ]);

        echo json_encode(['status' => 'success', 'message' => 'Jurnal berhasil disimpan via AI', 'id' => $id]);
    }
}
