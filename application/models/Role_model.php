<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Role_model extends CI_Model {

    protected $table = 'roles';

    public function get_all()
    {
        return $this->db->get($this->table)->result();
    }

    public function get_role($id)
    {
        return $this->db->get_where($this->table, ['id_role' => $id])->row();
    }

    public function insert($data)
    {
        $this->db->insert($this->table, $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $this->db->where('id_role', $id);
        return $this->db->update($this->table, $data);
    }

    public function delete($id)
    {
        // Don't allow deleting system roles
        $role = $this->get_role($id);
        if (in_array($role->slug, ['superadmin', 'admin', 'investor'])) return false;

        $this->db->delete('role_permissions', ['id_role' => $id]);
        $this->db->where('id_role', $id);
        return $this->db->delete($this->table);
    }

    // Permissions
    public function get_all_permissions()
    {
        $this->db->order_by('module', 'ASC');
        return $this->db->get('permissions')->result();
    }

    public function get_role_permissions($id_role)
    {
        $this->db->select('p.slug');
        $this->db->from('role_permissions rp');
        $this->db->join('permissions p', 'p.id_permission = rp.id_permission');
        $this->db->where('rp.id_role', $id_role);
        $result = $this->db->get()->result();
        
        $perms = [];
        foreach ($result as $row) {
            $perms[] = $row->slug;
        }
        return $perms;
    }

    public function update_role_permissions($id_role, $permission_ids)
    {
        $this->db->delete('role_permissions', ['id_role' => $id_role]);
        
        if (!empty($permission_ids)) {
            $data = [];
            foreach ($permission_ids as $p_id) {
                $data[] = ['id_role' => $id_role, 'id_permission' => $p_id];
            }
            return $this->db->insert_batch('role_permissions', $data);
        }
        return true;
    }
}
