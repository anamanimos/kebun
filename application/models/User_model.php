<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends CI_Model {

    protected $table = 'users';

    public function authenticate_debug($username, $password)
    {
        $this->db->select('u.*, r.slug as role_slug, r.name_role');
        $this->db->from($this->table . ' u');
        $this->db->join('roles r', 'r.id_role = u.id_role');
        $this->db->where('u.username', $username);
        $user = $this->db->get()->row();

        if (!$user) {
            return ['status' => 'error', 'message' => 'User "' . $username . '" tidak ditemukan.'];
        }

        if (password_verify($password, $user->password)) {
            return ['status' => 'success', 'user' => $user];
        } else {
            return ['status' => 'error', 'message' => 'Password salah untuk user "' . $username . '".'];
        }
    }

    public function authenticate($username, $password)
    {
        $res = $this->authenticate_debug($username, $password);
        return ($res['status'] === 'success') ? $res['user'] : false;
    }

    public function get_by_id($id)
    {
        $this->db->select('u.*, r.slug as role_slug, r.name_role');
        $this->db->from($this->table . ' u');
        $this->db->join('roles r', 'r.id_role = u.id_role');
        $this->db->where('u.id_user', $id);
        return $this->db->get()->row();
    }

    public function get_assigned_kebun($id_user)
    {
        $this->db->select('id_kebun');
        $this->db->from('user_kebun');
        $this->db->where('id_user', $id_user);
        $result = $this->db->get()->result();
        
        $ids = [];
        foreach ($result as $row) {
            $ids[] = $row->id_kebun;
        }
        return $ids;
    }

    public function update_remember_token($id_user, $token)
    {
        $this->db->where('id_user', $id_user);
        return $this->db->update($this->table, ['remember_token' => $token]);
    }

    public function find_by_token($id_user, $token)
    {
        $this->db->select('u.*, r.slug as role_slug, r.name_role');
        $this->db->from($this->table . ' u');
        $this->db->join('roles r', 'r.id_role = u.id_role');
        $this->db->where('u.id_user', $id_user);
        $this->db->where('u.remember_token', $token);
        return $this->db->get()->row();
    }

    public function get_by_telegram_id($telegram_id)
    {
        $this->db->select('u.*, r.slug as role_slug');
        $this->db->from($this->table . ' u');
        $this->db->join('roles r', 'r.id_role = u.id_role');
        $this->db->where('u.telegram_id', $telegram_id);
        return $this->db->get()->row();
    }

    public function get_by_telegram_username($telegram_username)
    {
        $this->db->select('u.*, r.slug as role_slug');
        $this->db->from($this->table . ' u');
        $this->db->join('roles r', 'r.id_role = u.id_role');
        $this->db->where('u.telegram_username', $telegram_username);
        return $this->db->get()->row();
    }

    public function get_by_whatsapp_number($whatsapp_number)
    {
        $normalized = preg_replace('/[^0-9]/', '', (string) $whatsapp_number);
        if ($normalized === '') {
            return null;
        }

        if (!$this->db->table_exists($this->table) || !$this->db->table_exists('roles')) {
            return null;
        }

        $this->db->select('u.*, r.slug as role_slug, r.name_role');
        $this->db->from($this->table . ' u');
        $this->db->join('roles r', 'r.id_role = u.id_role');
        $this->db->where('u.status', 'Aktif');
        $this->db->where("REPLACE(REPLACE(REPLACE(REPLACE(u.whatsapp_number, '+', ''), '-', ''), ' ', ''), '.', '') =", $normalized, false);

        return $this->db->get()->row();
    }

    public function get_all()
    {
        $this->db->select('u.*, r.name_role, r.slug as role_slug');
        $this->db->from($this->table . ' u');
        $this->db->join('roles r', 'r.id_role = u.id_role');
        $this->db->order_by('u.full_name', 'ASC');
        $this->db->where('u.status', 'Aktif');
        return $this->db->get()->result();
    }

    public function insert($data)
    {
        $this->db->insert($this->table, $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $this->db->where('id_user', $id);
        return $this->db->update($this->table, $data);
    }

    public function delete($id)
    {
        // Don't allow deleting self
        if ($id == $this->session->userdata('user_id')) return false;
        
        $this->db->delete('user_kebun', ['id_user' => $id]);
        $this->db->where('id_user', $id);
        return $this->db->delete($this->table);
    }

    public function update_assignments($id_user, $kebun_ids)
    {
        $this->db->delete('user_kebun', ['id_user' => $id_user]);
        
        if (!empty($kebun_ids)) {
            $data = [];
            foreach ($kebun_ids as $id_kebun) {
                $data[] = [
                    'id_user'  => $id_user,
                    'id_kebun' => $id_kebun
                ];
            }
            return $this->db->insert_batch('user_kebun', $data);
        }
        return true;
    }
}
