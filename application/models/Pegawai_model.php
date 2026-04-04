<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pegawai_model extends CI_Model {

    protected $table = 'pegawai';

    public function get_all()
    {
        $this->db->order_by('nama_pegawai', 'ASC');
        return $this->db->get($this->table)->result();
    }

    public function get_aktif()
    {
        $this->db->where('status', 'Aktif');
        $this->db->order_by('nama_pegawai', 'ASC');
        return $this->db->get($this->table)->result();
    }

    public function get_by_id($id)
    {
        $this->db->where('id_pegawai', $id);
        return $this->db->get($this->table)->row();
    }

    /**
     * Search name for Chatbot parsing
     */
    public function find_by_name($name)
    {
        $this->db->like('nama_pegawai', $name);
        return $this->db->get($this->table)->row();
    }

    public function insert($data)
    {
        $this->db->insert($this->table, $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $this->db->where('id_pegawai', $id);
        return $this->db->update($this->table, $data);
    }

    public function delete($id)
    {
        $this->db->where('id_pegawai', $id);
        return $this->db->delete($this->table);
    }

    public function bulk_delete($ids)
    {
        if (empty($ids)) return false;
        $this->db->where_in('id_pegawai', $ids);
        return $this->db->delete($this->table);
    }

    public function bulk_update_status($ids, $status)
    {
        if (empty($ids)) return false;
        $this->db->where_in('id_pegawai', $ids);
        return $this->db->update($this->table, ['status' => $status]);
    }
}
