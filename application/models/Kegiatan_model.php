<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kegiatan_model extends CI_Model {

    protected $table = 'kegiatan';

    public function get_all()
    {
        $this->db->order_by('nama_kegiatan', 'ASC');
        return $this->db->get($this->table)->result();
    }

    public function get_by_id($id)
    {
        $this->db->where('id_kegiatan', $id);
        return $this->db->get($this->table)->row();
    }

    public function get_upah($id)
    {
        $this->db->select('upah_per_jam');
        $this->db->where('id_kegiatan', $id);
        $row = $this->db->get($this->table)->row();
        return $row ? $row->upah_per_jam : 0;
    }

    public function insert($data)
    {
        $this->db->insert($this->table, $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $this->db->where('id_kegiatan', $id);
        return $this->db->update($this->table, $data);
    }

    public function delete($id)
    {
        $this->db->where('id_kegiatan', $id);
        return $this->db->delete($this->table);
    }

    public function bulk_delete($ids)
    {
        if (empty($ids)) return false;
        $this->db->where_in('id_kegiatan', $ids);
        return $this->db->delete($this->table);
    }
}
