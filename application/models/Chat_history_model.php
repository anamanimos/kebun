<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Chat_history_model extends CI_Model {

    protected $table = 'chat_history';

    public function get_user_history($user_id, $limit = 10) {
        $this->db->where('user_id', $user_id);
        $this->db->order_by('id', 'DESC');
        $this->db->limit($limit);
        $result = $this->db->get($this->table)->result();
        return array_reverse($result);
    }

    public function get_global_context($limit = 10, $exclude_user_id = null) {
        if ($exclude_user_id) {
            $this->db->where('user_id !=', $exclude_user_id);
        }
        $this->db->order_by('created_at', 'DESC');
        $this->db->limit($limit);
        $result = $this->db->get($this->table)->result();
        return array_reverse($result);
    }

    public function add($data) {
        return $this->db->insert($this->table, $data);
    }

    public function clear($user_id) {
        return $this->db->delete($this->table, ['user_id' => $user_id]);
    }
}
