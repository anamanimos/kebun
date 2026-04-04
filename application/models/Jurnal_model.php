<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jurnal_model extends CI_Model {

    protected $table = 'jurnal';

    // ==========================================
    // CRUD
    // ==========================================
    public function get_all($filters = array())
    {
        $this->db->select('j.*, p.nama_pegawai, k.nama_kebun, g.nama_kegiatan, g.upah_per_jam');
        $this->db->from('jurnal j');
        $this->db->join('pegawai p', 'p.id_pegawai = j.id_pegawai');
        $this->db->join('kebun k', 'k.id_kebun = j.id_kebun');
        $this->db->join('kegiatan g', 'g.id_kegiatan = j.id_kegiatan');

        $this->db->where('j.status', 'Aktif');

        if (!empty($filters['tanggal_dari'])) {
            $this->db->where('j.tanggal >=', $filters['tanggal_dari']);
        }
        if (!empty($filters['tanggal_sampai'])) {
            $this->db->where('j.tanggal <=', $filters['tanggal_sampai']);
        }
        if (!empty($filters['id_kebun'])) {
            $this->db->where('j.id_kebun', $filters['id_kebun']);
        }
        if (!empty($filters['status_pembayaran'])) {
            $this->db->where('j.status_pembayaran', $filters['status_pembayaran']);
        }

        // Role-based filtering
        if (!is_superadmin()) {
            $assigned = get_user_kebun();
            if (!empty($assigned)) {
                $this->db->where_in('j.id_kebun', $assigned);
            } else {
                $this->db->where('1=0'); // Force empty result
            }
        }

        $this->db->order_by('j.tanggal', 'DESC');
        $this->db->order_by('j.id_jurnal', 'DESC');
        return $this->db->get()->result();
    }

    public function get_by_id($id)
    {
        $this->db->select('j.*, p.nama_pegawai, k.nama_kebun, g.nama_kegiatan, g.upah_per_jam');
        $this->db->from('jurnal j');
        $this->db->join('pegawai p', 'p.id_pegawai = j.id_pegawai');
        $this->db->join('kebun k', 'k.id_kebun = j.id_kebun');
        $this->db->join('kegiatan g', 'g.id_kegiatan = j.id_kegiatan');
        $this->db->where('j.id_jurnal', $id);
        return $this->db->get()->row();
    }

    public function insert($data)
    {
        $this->db->insert($this->table, $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $this->db->where('id_jurnal', $id);
        return $this->db->update($this->table, $data);
    }

    public function delete($id)
    {
        $this->db->where('id_jurnal', $id);
        return $this->db->delete($this->table);
    }

    public function bulk_delete($ids)
    {
        if (empty($ids)) return false;
        $this->db->where_in('id_jurnal', $ids);
        return $this->db->delete($this->table);
    }

    public function bulk_update_status($ids, $status, $waktu_pembayaran = null)
    {
        if (empty($ids)) return false;
        $data = ['status_pembayaran' => $status];
        if ($waktu_pembayaran) {
            $data['waktu_pembayaran'] = $waktu_pembayaran;
        }
        $this->db->where_in('id_jurnal', $ids);
        return $this->db->update($this->table, $data);
    }

    // ==========================================
    // Dashboard Summaries
    // ==========================================
    public function count_pekerja_hari_ini($tanggal)
    {
        $this->db->distinct();
        $this->db->select('id_pegawai');
        $this->db->from($this->table);
        $this->db->where('tanggal', $tanggal);
        $this->db->where('status', 'Aktif');
        
        if (!is_superadmin()) {
            $assigned = get_user_kebun();
            if (!empty($assigned)) {
                $this->db->where_in('id_kebun', $assigned);
            } else {
                $this->db->where('1=0');
            }
        }

        return $this->db->get()->num_rows();
    }

    public function sum_upah_hari_ini($tanggal)
    {
        $this->db->select_sum('gaji');
        $this->db->select_sum('bonus');
        $this->db->from($this->table);
        $this->db->where('tanggal', $tanggal);
        $this->db->where('status', 'Aktif');

        if (!is_superadmin()) {
            $assigned = get_user_kebun();
            if (!empty($assigned)) {
                $this->db->where_in('id_kebun', $assigned);
            } else {
                $this->db->where('1=0');
            }
        }

        $row = $this->db->get()->row();
        return ($row->gaji ?? 0) + ($row->bonus ?? 0);
    }

    public function sum_upah_by_status($tanggal, $status)
    {
        $this->db->select_sum('gaji');
        $this->db->select_sum('bonus');
        $this->db->from($this->table);
        $this->db->where('tanggal', $tanggal);
        $this->db->where('status_pembayaran', $status);
        $this->db->where('status', 'Aktif');

        if (!is_superadmin()) {
            $assigned = get_user_kebun();
            if (!empty($assigned)) {
                $this->db->where_in('id_kebun', $assigned);
            } else {
                $this->db->where('1=0');
            }
        }

        $row = $this->db->get()->row();
        return ($row->gaji ?? 0) + ($row->bonus ?? 0);
    }

    public function get_jurnal_hari_ini($tanggal, $limit = 5)
    {
        $this->db->select('j.*, p.nama_pegawai, k.nama_kebun, g.nama_kegiatan');
        $this->db->from('jurnal j');
        $this->db->join('pegawai p', 'p.id_pegawai = j.id_pegawai');
        $this->db->join('kebun k', 'k.id_kebun = j.id_kebun');
        $this->db->join('kegiatan g', 'g.id_kegiatan = j.id_kegiatan');
        $this->db->where('j.tanggal', $tanggal);
        $this->db->where('j.status', 'Aktif');

        if (!is_superadmin()) {
            $assigned = get_user_kebun();
            if (!empty($assigned)) {
                $this->db->where_in('j.id_kebun', $assigned);
            } else {
                $this->db->where('1=0');
            }
        }

        $this->db->order_by('j.id_jurnal', 'DESC');
        $this->db->limit($limit);
        return $this->db->get()->result();
    }

    public function get_for_whatsapp_reminder($tanggal, array $allowed_kebun_ids = [], $restrict_to_kebun = false)
    {
        $this->db->select('j.*, p.nama_pegawai, k.nama_kebun, g.nama_kegiatan');
        $this->db->from('jurnal j');
        $this->db->join('pegawai p', 'p.id_pegawai = j.id_pegawai');
        $this->db->join('kebun k', 'k.id_kebun = j.id_kebun');
        $this->db->join('kegiatan g', 'g.id_kegiatan = j.id_kegiatan');
        $this->db->where('j.tanggal', $tanggal);
        $this->db->where('j.status', 'Aktif');

        if ($restrict_to_kebun) {
            if (empty($allowed_kebun_ids)) {
                return [];
            }

            $this->db->where_in('j.id_kebun', array_map('intval', $allowed_kebun_ids));
        }

        $this->db->order_by('k.nama_kebun', 'ASC');
        $this->db->order_by('p.nama_pegawai', 'ASC');
        $this->db->order_by('j.jam_mulai', 'ASC');

        return $this->db->get()->result();
    }
}
