<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ai_config_model extends CI_Model {

    protected $table = 'ai_configs';

    public function get_all() {
        return $this->db->get($this->table)->result();
    }

    public function get_active() {
        return $this->db->where('is_active', 1)->get($this->table)->row();
    }

    public function insert($data) {
        return $this->db->insert($this->table, $data);
    }

    public function update($id, $data) {
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }

    public function delete($id) {
        $this->db->where('id', $id);
        return $this->db->delete($this->table);
    }

    public function set_active($id) {
        $this->db->trans_start();
        $this->db->update($this->table, ['is_active' => 0]);
        $this->db->where('id', $id)->update($this->table, ['is_active' => 1]);
        $this->db->trans_complete();
        return $this->db->trans_status();
    }
}
