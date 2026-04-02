<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('check_login')) {
    function check_login() {
        $CI = &get_instance();
        if (!$CI->session->userdata('user_id')) {
            $cookie = get_cookie('remember_me');
            if ($cookie) {
                $parts = explode(':', $cookie);
                if (count($parts) === 2) {
                    $id_user = $parts[0];
                    $token = $parts[1];
                    $CI->load->model('User_model');
                    $user = $CI->User_model->find_by_token($id_user, $token);
                    if ($user) {
                        $CI->load->model('Role_model');
                        $session_data = [
                            'user_id'         => $user->id_user,
                            'username'        => $user->username,
                            'full_name'       => $user->full_name,
                            'role_slug'       => $user->role_slug,
                            'role_name'       => $user->name_role,
                            'permissions'     => $CI->Role_model->get_role_permissions($user->id_role),
                            'assigned_kebun'  => ($user->role_slug === 'superadmin') ? [] : $CI->User_model->get_assigned_kebun($user->id_user)
                        ];
                        $CI->session->set_userdata($session_data);
                        return; // Logged in
                    }
                }
            }
            redirect('auth');
        }
    }
}

if (!function_exists('is_superadmin')) {
    function is_superadmin() {
        $CI = &get_instance();
        return ($CI->session->userdata('role_slug') === 'superadmin');
    }
}

if (!function_exists('is_admin')) {
    function is_admin() {
        $CI = &get_instance();
        return ($CI->session->userdata('role_slug') === 'admin');
    }
}

if (!function_exists('is_investor')) {
    function is_investor() {
        $CI = &get_instance();
        return ($CI->session->userdata('role_slug') === 'investor');
    }
}

if (!function_exists('has_permission')) {
    function has_permission($slug) {
        $CI = &get_instance();
        $permissions = $CI->session->userdata('permissions') ?: [];
        
        // Superadmin always has all permissions
        if (is_superadmin()) return true;
        
        return in_array($slug, $permissions);
    }
}

if (!function_exists('get_user_kebun')) {
    function get_user_kebun() {
        $CI = &get_instance();
        return $CI->session->userdata('assigned_kebun') ?: [];
    }
}
