<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kebun_model extends CI_Model {

    protected $table = 'kebun';

    public function get_all($active_only = false)
    {
        if (!is_superadmin()) {
            $assigned = get_user_kebun();
            if (!empty($assigned)) {
                $this->db->where_in('id_kebun', $assigned);
            } else {
                $this->db->where('1=0');
            }
        }
        
        if ($active_only) {
            $this->db->where('status', 'Aktif');
        }

        $this->db->order_by('nama_kebun', 'ASC');
        return $this->db->get($this->table)->result();
    }

    public function get_by_id($id)
    {
        $this->db->where('id_kebun', $id);
        return $this->db->get($this->table)->row();
    }

    public function find_by_name($name)
    {
        $this->db->where('nama_kebun', $name);
        return $this->db->get($this->table)->row();
    }

    public function is_name_duplicate($name, $exclude_id = null)
    {
        $this->db->where('nama_kebun', $name);
        if ($exclude_id !== null) {
            $this->db->where('id_kebun !=', $exclude_id);
        }
        return $this->db->count_all_results($this->table) > 0;
    }

    public function insert($data)
    {
        $this->db->insert($this->table, $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $this->db->where('id_kebun', $id);
        return $this->db->update($this->table, $data);
    }

    public function delete($id)
    {
        $this->db->where('id_kebun', $id);
        return $this->db->delete($this->table);
    }

    public function bulk_delete($ids)
    {
        if (empty($ids)) return false;
        $this->db->where_in('id_kebun', $ids);
        return $this->db->delete($this->table);
    }
}
