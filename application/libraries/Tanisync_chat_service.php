<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Tanisync_chat_service {

    protected $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->model('Ai_config_model');
        $this->CI->load->model('Chat_history_model');
        $this->CI->load->model('Jurnal_model');
        $this->CI->load->model('Kebun_model');
        $this->CI->load->model('Pegawai_model');
        $this->CI->load->model('Kegiatan_model');
        $this->CI->load->model('User_model');
        $this->CI->load->model('Role_model');
    }

    public function process_message(array $conversation)
    {
        $conversation = $this->normalize_conversation($conversation);
        if ($conversation['message'] === '') {
            return [
                'success' => false,
                'message' => 'Pesan kosong.',
            ];
        }

        if ($conversation['source'] === 'whatsapp') {
            $pending = $this->handle_whatsapp_pending_report($conversation);
            if ($pending !== null) {
                return $pending;
            }
        }

        $ai_config = $this->CI->Ai_config_model->get_active();
        if (!$ai_config) {
            return [
                'success' => false,
                'message' => 'AI belum dikonfigurasi. Silakan hubungi admin.',
            ];
        }

        $messages = $this->build_ai_messages($conversation, $ai_config);
        $response = $this->call_ai($ai_config, $messages);

        if (!$response['success']) {
            return [
                'success' => false,
                'message' => $response['message'],
            ];
        }

        $raw_ai_text = trim((string) $response['content']);
        $parsed = json_decode($raw_ai_text, true);
        if (!is_array($parsed) || empty($parsed['type'])) {
            $parsed = [
                'type' => 'chat',
                'text' => $raw_ai_text,
            ];
        }

        switch ($parsed['type']) {
            case 'report':
                if (empty($parsed['data']) || !is_array($parsed['data'])) {
                    return $this->build_text_result($conversation, 'chat', 'Saya belum bisa membaca laporan dengan lengkap. Coba kirim ulang dengan format yang lebih jelas.');
                }

                $display = $this->build_report_display($parsed['data']);
                if ($conversation['source'] === 'whatsapp') {
                    return [
                        'success' => true,
                        'type' => 'chat',
                        'message' => $this->format_whatsapp_report_preview($parsed['data'], $display, $conversation['can_save_report']),
                        'assistant_history_content' => json_encode([
                            'type' => 'report',
                            'data' => $parsed['data'],
                        ]),
                        'user_history_content' => $conversation['message'],
                    ];
                }

                return [
                    'success' => true,
                    'type' => 'report',
                    'data' => $parsed['data'],
                    'display' => $display,
                    'assistant_history_content' => json_encode([
                        'type' => 'report',
                        'data' => $parsed['data'],
                    ]),
                    'user_history_content' => $conversation['message'],
                ];

            case 'action':
                return $this->handle_action_result($conversation, $parsed);

            case 'question':
                return $this->build_text_result($conversation, 'question', $parsed['text'] ?? $raw_ai_text);

            case 'chat':
            default:
                return $this->build_text_result($conversation, 'chat', $parsed['text'] ?? $raw_ai_text);
        }
    }

    public function save_report_to_jurnal(array $report_data, array $conversation)
    {
        $conversation = $this->normalize_conversation($conversation);
        if (!$conversation['can_save_report']) {
            return [
                'success' => false,
                'message' => 'Akun ini tidak punya izin untuk menyimpan jurnal.',
            ];
        }

        $id_kebun = $report_data['id_kebun'] ?? null;
        $id_pegawai = $report_data['id_pegawai'] ?? null;
        $id_kegiatan = $report_data['id_kegiatan'] ?? null;

        if (!$id_kebun || !$id_pegawai || !$id_kegiatan) {
            return [
                'success' => false,
                'message' => 'Data AI tidak lengkap (Missing ID). Silakan coba lagi atau lengkapi kalimat Anda.',
            ];
        }

        if (!$this->CI->Kebun_model->get_by_id($id_kebun)) {
            return [
                'success' => false,
                'message' => 'Kebun tidak ditemukan (ID: ' . $id_kebun . ').',
            ];
        }
        if (!$this->CI->Pegawai_model->get_by_id($id_pegawai)) {
            return [
                'success' => false,
                'message' => 'Pegawai tidak ditemukan (ID: ' . $id_pegawai . ').',
            ];
        }
        if (!$this->CI->Kegiatan_model->get_by_id($id_kegiatan)) {
            return [
                'success' => false,
                'message' => 'Kegiatan tidak ditemukan (ID: ' . $id_kegiatan . ').',
            ];
        }

        $raw_tanggal = trim((string) ($report_data['tanggal'] ?? ''));
        if ($raw_tanggal === '' || strtolower($raw_tanggal) === 'hari ini' || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $raw_tanggal)) {
            $tanggal_valid = date('Y-m-d');
        } else {
            $tanggal_valid = $raw_tanggal;
        }

        $data = [
            'tanggal' => $tanggal_valid,
            'id_kebun' => $id_kebun,
            'id_pegawai' => $id_pegawai,
            'id_kegiatan' => $id_kegiatan,
            'jam_mulai' => trim((string) ($report_data['jam_mulai'] ?? '')) ?: '08:00',
            'jam_selesai' => trim((string) ($report_data['jam_selesai'] ?? '')) ?: '16:00',
            'gaji' => $report_data['gaji'] ?? 0,
            'bonus' => $report_data['bonus'] ?? 0,
            'keterangan' => trim((string) ($report_data['keterangan'] ?? '')),
            'status_pembayaran' => 'Belum Dibayar',
        ];

        $this->CI->db->where([
            'tanggal' => $data['tanggal'],
            'id_pegawai' => $data['id_pegawai'],
            'id_kebun' => $data['id_kebun'],
            'id_kegiatan' => $data['id_kegiatan'],
            'jam_mulai' => $data['jam_mulai'],
        ]);
        $is_duplicate = $this->CI->db->get('jurnal')->num_rows() > 0;

        if ($is_duplicate) {
            return [
                'success' => false,
                'message' => 'Laporan identik ini sudah ada di Jurnal Harian.',
            ];
        }

        $id = $this->CI->Jurnal_model->insert($data);

        return [
            'success' => true,
            'message' => 'Laporan sudah saya catatkan ke Jurnal Harian. Ada lagi yang bisa saya bantu?',
            'id' => $id,
            'history_content' => json_encode([
                'type' => 'chat',
                'text' => 'Laporan sudah saya catatkan ke Jurnal Harian. Ada lagi yang bisa saya bantu?',
                'meta' => [
                    'report_state' => 'saved',
                    'saved_jurnal_id' => $id,
                ],
            ]),
        ];
    }

    public function build_history_row(array $conversation, $role, $content, array $extra = [])
    {
        $conversation = $this->normalize_conversation($conversation);

        return array_merge([
            'user_id' => $conversation['user_id'],
            'role' => $role,
            'content' => $content,
            'source' => $conversation['source'],
            'channel_key' => $conversation['channel_key'],
            'contact_name' => $conversation['contact_name'],
            'external_message_id' => $extra['external_message_id'] ?? null,
        ], $extra);
    }

    protected function normalize_conversation(array $conversation)
    {
        $source = strtolower(trim((string) ($conversation['source'] ?? 'web')));
        if (!in_array($source, ['web', 'whatsapp'], true)) {
            $source = 'web';
        }

        $user_id = isset($conversation['user_id']) ? (int) $conversation['user_id'] : 0;
        $channel_key = trim((string) ($conversation['channel_key'] ?? ''));
        if ($source === 'web' && $channel_key === '' && $user_id > 0) {
            $channel_key = 'web:user:' . $user_id;
        }

        $user = $user_id > 0 ? $this->CI->User_model->get_by_id($user_id) : null;
        $permissions = $this->resolve_permissions($user);

        return [
            'source' => $source,
            'message' => trim((string) ($conversation['message'] ?? '')),
            'user_id' => $user_id > 0 ? $user_id : 0,
            'channel_key' => $channel_key,
            'contact_name' => trim((string) ($conversation['contact_name'] ?? '')),
            'external_message_id' => trim((string) ($conversation['external_message_id'] ?? '')),
            'user' => $user,
            'permissions' => $permissions,
            'can_save_report' => $this->can_save_report($user, $permissions),
            'can_execute_actions' => $this->can_execute_actions($user, $permissions),
        ];
    }

    protected function resolve_permissions($user)
    {
        if (!$user) {
            return [];
        }

        if (($user->role_slug ?? '') === 'superadmin') {
            return ['__all__'];
        }

        return $this->CI->Role_model->get_role_permissions($user->id_role);
    }

    protected function can_save_report($user, array $permissions)
    {
        if (!$user) {
            return false;
        }

        return in_array('__all__', $permissions, true) || in_array('add_jurnal', $permissions, true);
    }

    protected function can_execute_actions($user, array $permissions)
    {
        if (!$user) {
            return false;
        }

        if (in_array('__all__', $permissions, true)) {
            return true;
        }

        $action_permissions = ['manage_master', 'edit_jurnal', 'delete_jurnal'];
        foreach ($action_permissions as $permission) {
            if (in_array($permission, $permissions, true)) {
                return true;
            }
        }

        return false;
    }

    protected function handle_whatsapp_pending_report(array $conversation)
    {
        if ($conversation['channel_key'] === '') {
            return null;
        }

        $pending_report = $this->CI->Chat_history_model->get_latest_pending_report($conversation['source'], $conversation['channel_key']);
        if (!$pending_report) {
            return null;
        }

        if ($this->is_affirmative_message($conversation['message'])) {
            $save_result = $this->save_report_to_jurnal($pending_report, $conversation);
            if (!$save_result['success']) {
                return $this->build_text_result($conversation, 'chat', $save_result['message']);
            }

            return [
                'success' => true,
                'type' => 'chat',
                'message' => $save_result['message'],
                'assistant_history_content' => $save_result['history_content'],
                'user_history_content' => $conversation['message'],
            ];
        }

        if ($this->is_negative_message($conversation['message'])) {
            return [
                'success' => true,
                'type' => 'chat',
                'message' => 'Baik, laporan tidak saya simpan. Kalau mau, kirim ulang laporan yang benar atau lanjutkan pertanyaan lain.',
                'assistant_history_content' => json_encode([
                    'type' => 'chat',
                    'text' => 'Baik, laporan tidak saya simpan. Kalau mau, kirim ulang laporan yang benar atau lanjutkan pertanyaan lain.',
                    'meta' => [
                        'report_state' => 'cancelled',
                    ],
                ]),
                'user_history_content' => $conversation['message'],
            ];
        }

        return null;
    }

    protected function is_affirmative_message($message)
    {
        $message = strtolower(trim((string) $message));
        return in_array($message, ['ya', 'y', 'yes', 'ok', 'oke', 'siap', 'simpan', 'lanjut', 'gas'], true);
    }

    protected function is_negative_message($message)
    {
        $message = strtolower(trim((string) $message));
        return in_array($message, ['tidak', 'ga', 'gak', 'nggak', 'batal', 'cancel', 'jangan'], true);
    }

    protected function handle_action_result(array $conversation, array $parsed)
    {
        if (!$conversation['can_execute_actions']) {
            return $this->build_text_result($conversation, 'chat', 'Maaf, akun ini tidak punya izin untuk menjalankan aksi perubahan data.');
        }

        $action = trim((string) ($parsed['action'] ?? ''));
        $params = $this->normalize_action_params($action, is_array($parsed['params'] ?? null) ? $parsed['params'] : []);
        $parsed['action'] = $action;
        $parsed['params'] = $params;

        $action_result = $this->execute_action($parsed, $conversation);
        $message = $action_result['success']
            ? $this->build_action_success_message($action, $params)
            : $this->build_action_failure_message($action, $action_result['message']);

        return $this->build_text_result($conversation, 'chat', $message);
    }

    protected function execute_action(array $parsed, array $conversation)
    {
        $action = trim((string) ($parsed['action'] ?? ''));
        $params = $this->normalize_action_params($action, is_array($parsed['params'] ?? null) ? $parsed['params'] : []);
        $permissions = $conversation['permissions'];
        $result = [
            'success' => false,
            'message' => '',
        ];

        switch ($action) {
            case 'nonaktifkan_pegawai':
                if (!$this->has_permission($permissions, 'manage_master')) {
                    $result['message'] = 'Izin manage_master dibutuhkan.';
                    break;
                }
                if (empty($params['ids'])) {
                    $result['message'] = 'ID pegawai tidak ditemukan.';
                    break;
                }

                $existing_ids = $this->resolve_existing_pegawai_ids($params['ids']);
                if (empty($existing_ids)) {
                    $result['message'] = 'ID pegawai tidak ditemukan.';
                    break;
                }

                $result['success'] = (bool) $this->CI->Pegawai_model->bulk_update_status($existing_ids, 'Nonaktif');
                if (!$result['success']) {
                    $result['message'] = 'Status pegawai gagal diperbarui.';
                }
                break;

            case 'aktifkan_pegawai':
                if (!$this->has_permission($permissions, 'manage_master')) {
                    $result['message'] = 'Izin manage_master dibutuhkan.';
                    break;
                }
                if (empty($params['ids'])) {
                    $result['message'] = 'ID pegawai tidak ditemukan.';
                    break;
                }

                $existing_ids = $this->resolve_existing_pegawai_ids($params['ids']);
                if (empty($existing_ids)) {
                    $result['message'] = 'ID pegawai tidak ditemukan.';
                    break;
                }

                $result['success'] = (bool) $this->CI->Pegawai_model->bulk_update_status($existing_ids, 'Aktif');
                if (!$result['success']) {
                    $result['message'] = 'Status pegawai gagal diperbarui.';
                }
                break;

            case 'update_pegawai':
                if (!$this->has_permission($permissions, 'manage_master')) {
                    $result['message'] = 'Izin manage_master dibutuhkan.';
                    break;
                }
                $pegawai_id = isset($params['id']) ? (int) $params['id'] : 0;
                $nama_pegawai = trim((string) ($params['nama_pegawai'] ?? ''));
                if ($pegawai_id <= 0 || $nama_pegawai === '') {
                    $result['message'] = 'ID atau nama baru tidak lengkap.';
                    break;
                }

                if (!$this->CI->Pegawai_model->get_by_id($pegawai_id)) {
                    $result['message'] = 'ID pegawai tidak ditemukan.';
                    break;
                }

                $result['success'] = (bool) $this->CI->Pegawai_model->update($pegawai_id, ['nama_pegawai' => $nama_pegawai]);
                if (!$result['success']) {
                    $result['message'] = 'Nama pegawai gagal diperbarui.';
                }
                break;

            case 'hapus_jurnal':
                if (!$this->has_permission($permissions, 'delete_jurnal')) {
                    $result['message'] = 'Izin delete_jurnal dibutuhkan.';
                    break;
                }
                if (!empty($params['ids'])) {
                    $result['success'] = (bool) $this->CI->Jurnal_model->bulk_delete($params['ids']);
                } else {
                    $result['message'] = 'ID jurnal tidak ditemukan.';
                }
                break;

            case 'update_jurnal_status':
                if (!$this->has_permission($permissions, 'edit_jurnal')) {
                    $result['message'] = 'Izin edit_jurnal dibutuhkan.';
                    break;
                }
                if (!empty($params['ids']) && !empty($params['status_pembayaran'])) {
                    $waktu = ($params['status_pembayaran'] === 'Sudah Dibayar') ? date('Y-m-d H:i:s') : null;
                    $result['success'] = (bool) $this->CI->Jurnal_model->bulk_update_status($params['ids'], $params['status_pembayaran'], $waktu);
                } else {
                    $result['message'] = 'Parameter status jurnal tidak lengkap.';
                }
                break;

            default:
                $result['message'] = 'Action tidak dikenal.';
                break;
        }

        return $result;
    }

    protected function normalize_action_params($action, array $params)
    {
        switch ($action) {
            case 'nonaktifkan_pegawai':
            case 'aktifkan_pegawai':
                $params['ids'] = $this->resolve_pegawai_ids_from_params($params);
                break;

            case 'update_pegawai':
                $params['id'] = $this->normalize_single_id($this->first_non_empty_value([
                    $params['id'] ?? null,
                    $params['id_pegawai'] ?? null,
                    $params['pegawai_id'] ?? null,
                    $params['target_id'] ?? null,
                    $params['ids'] ?? null,
                ]));
                $params['nama_pegawai'] = $this->first_non_empty_string([
                    $params['nama_pegawai'] ?? null,
                    $params['nama_baru'] ?? null,
                    $params['new_name'] ?? null,
                    $params['name'] ?? null,
                    $params['nama'] ?? null,
                    $params['target_name'] ?? null,
                ]);
                break;

            case 'hapus_jurnal':
                $params['ids'] = $this->first_non_empty_id_list([
                    $params['ids'] ?? null,
                    $params['id'] ?? null,
                    $params['id_jurnal'] ?? null,
                    $params['jurnal_id'] ?? null,
                ]);
                break;

            case 'update_jurnal_status':
                $params['ids'] = $this->first_non_empty_id_list([
                    $params['ids'] ?? null,
                    $params['id'] ?? null,
                    $params['id_jurnal'] ?? null,
                    $params['jurnal_id'] ?? null,
                ]);
                $params['status_pembayaran'] = $this->normalize_payment_status($this->first_non_empty_string([
                    $params['status_pembayaran'] ?? null,
                    $params['status'] ?? null,
                    $params['payment_status'] ?? null,
                ]));
                break;
        }

        return $params;
    }

    protected function resolve_pegawai_ids_from_params(array $params)
    {
        $ids = $this->first_non_empty_id_list([
            $params['ids'] ?? null,
            $params['id'] ?? null,
            $params['id_pegawai'] ?? null,
            $params['pegawai_id'] ?? null,
            $params['target_id'] ?? null,
        ]);

        if (!empty($ids)) {
            return $ids;
        }

        $name = $this->first_non_empty_string([
            $params['nama_pegawai'] ?? null,
            $params['pegawai_name'] ?? null,
            $params['name'] ?? null,
            $params['nama'] ?? null,
            $params['pegawai'] ?? null,
            $params['target_name'] ?? null,
            $params['nama_target'] ?? null,
        ]);

        if ($name === '') {
            return [];
        }

        $pegawai = $this->CI->Pegawai_model->find_by_name($name);
        if (!$pegawai || empty($pegawai->id_pegawai)) {
            return [];
        }

        return [(int) $pegawai->id_pegawai];
    }

    protected function resolve_existing_pegawai_ids(array $ids)
    {
        $existing_ids = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0) {
                continue;
            }

            if ($this->CI->Pegawai_model->get_by_id($id)) {
                $existing_ids[] = $id;
            }
        }

        return array_values(array_unique($existing_ids));
    }

    protected function build_action_success_message($action, array $params)
    {
        switch ($action) {
            case 'nonaktifkan_pegawai':
                return count($params['ids'] ?? []) === 1
                    ? 'Baik, pegawai ID ' . (int) $params['ids'][0] . ' berhasil dinonaktifkan.'
                    : 'Baik, ' . count($params['ids'] ?? []) . ' pegawai berhasil dinonaktifkan.';

            case 'aktifkan_pegawai':
                return count($params['ids'] ?? []) === 1
                    ? 'Baik, pegawai ID ' . (int) $params['ids'][0] . ' berhasil diaktifkan.'
                    : 'Baik, ' . count($params['ids'] ?? []) . ' pegawai berhasil diaktifkan.';

            case 'update_pegawai':
                return 'Baik, nama pegawai ID ' . (int) ($params['id'] ?? 0) . ' berhasil diubah menjadi ' . ($params['nama_pegawai'] ?? 'nama baru') . '.';

            case 'hapus_jurnal':
                return count($params['ids'] ?? []) === 1
                    ? 'Baik, jurnal ID ' . (int) $params['ids'][0] . ' berhasil dihapus.'
                    : 'Baik, ' . count($params['ids'] ?? []) . ' jurnal berhasil dihapus.';

            case 'update_jurnal_status':
                return count($params['ids'] ?? []) === 1
                    ? 'Baik, status jurnal ID ' . (int) $params['ids'][0] . ' berhasil diubah menjadi ' . ($params['status_pembayaran'] ?? 'status baru') . '.'
                    : 'Baik, status ' . count($params['ids'] ?? []) . ' jurnal berhasil diubah menjadi ' . ($params['status_pembayaran'] ?? 'status baru') . '.';

            default:
                return 'Baik, tindakan berhasil dijalankan.';
        }
    }

    protected function build_action_failure_message($action, $reason = '')
    {
        switch ($action) {
            case 'nonaktifkan_pegawai':
                $message = 'Maaf, pegawai belum berhasil dinonaktifkan.';
                break;

            case 'aktifkan_pegawai':
                $message = 'Maaf, pegawai belum berhasil diaktifkan.';
                break;

            case 'update_pegawai':
                $message = 'Maaf, nama pegawai belum berhasil diubah.';
                break;

            case 'hapus_jurnal':
                $message = 'Maaf, jurnal belum berhasil dihapus.';
                break;

            case 'update_jurnal_status':
                $message = 'Maaf, status jurnal belum berhasil diubah.';
                break;

            default:
                $message = 'Maaf, tindakan belum berhasil dijalankan.';
                break;
        }

        $reason = trim((string) $reason);
        if ($reason !== '') {
            $message .= ' ' . $reason;
        }

        return $message;
    }

    protected function first_non_empty_value(array $values)
    {
        foreach ($values as $value) {
            if (is_array($value)) {
                if (!empty($value)) {
                    return $value;
                }
                continue;
            }

            if (is_scalar($value) && trim((string) $value) !== '') {
                return $value;
            }
        }

        return null;
    }

    protected function first_non_empty_string(array $values)
    {
        foreach ($values as $value) {
            if (is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return '';
    }

    protected function first_non_empty_id_list(array $values)
    {
        foreach ($values as $value) {
            $ids = $this->normalize_id_list($value);
            if (!empty($ids)) {
                return $ids;
            }
        }

        return [];
    }

    protected function normalize_single_id($value)
    {
        $ids = $this->normalize_id_list($value);
        return empty($ids) ? 0 : (int) $ids[0];
    }

    protected function normalize_id_list($value)
    {
        if (is_int($value) || is_float($value)) {
            return [(int) $value];
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return [];
            }

            if (preg_match('/^\d+$/', $trimmed) === 1) {
                return [(int) $trimmed];
            }

            $parts = preg_split('/[^0-9]+/', $trimmed);
            $parts = is_array($parts) ? $parts : [];

            return array_values(array_unique(array_map('intval', array_filter($parts, function ($part) {
                return $part !== '';
            }))));
        }

        if (!is_array($value)) {
            return [];
        }

        $ids = [];
        foreach ($value as $item) {
            foreach ($this->normalize_id_list($item) as $id) {
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    protected function normalize_payment_status($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        $normalized = strtolower($value);
        if (in_array($normalized, ['sudah dibayar', 'dibayar', 'paid', 'lunas'], true)) {
            return 'Sudah Dibayar';
        }

        if (in_array($normalized, ['belum dibayar', 'belum', 'unpaid'], true)) {
            return 'Belum Dibayar';
        }

        return $value;
    }

    protected function has_permission(array $permissions, $required)
    {
        return in_array('__all__', $permissions, true) || in_array($required, $permissions, true);
    }

    protected function build_text_result(array $conversation, $type, $text)
    {
        $payload = [
            'type' => $type,
            'text' => $text,
        ];

        return [
            'success' => true,
            'type' => $type,
            'message' => $text,
            'assistant_history_content' => json_encode($payload),
            'user_history_content' => $conversation['message'],
        ];
    }

    protected function build_ai_messages(array $conversation, $ai_config)
    {
        $messages = [
            [
                'role' => 'system',
                'content' => $this->build_system_prompt($conversation, $ai_config),
            ],
        ];

        $thread_history = $conversation['source'] === 'web'
            ? $this->CI->Chat_history_model->get_user_history($conversation['user_id'], 8, 'web')
            : $this->CI->Chat_history_model->get_thread_history($conversation['source'], $conversation['channel_key'], 12);

        foreach ($thread_history as $item) {
            $messages[] = [
                'role' => $item->role,
                'content' => $item->content,
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $conversation['message'],
        ];

        return $messages;
    }

    protected function build_system_prompt(array $conversation, $ai_config)
    {
        $pegawai = $this->CI->Pegawai_model->get_all();
        $kebun = $this->CI->Kebun_model->get_all(true);
        $kegiatan = $this->CI->Kegiatan_model->get_all();

        $context = "DATA MASTER TANISYNC (gunakan ID ini untuk id_pegawai, id_kebun, id_kegiatan di JSON):\n";
        $context .= "- PEGAWAI: " . implode(', ', array_map(function ($item) {
            return "[ID: {$item->id_pegawai}] {$item->nama_pegawai} ({$item->status})";
        }, $pegawai)) . "\n";
        $context .= "- KEBUN: " . implode(', ', array_map(function ($item) {
            return "[ID: {$item->id_kebun}] {$item->nama_kebun}";
        }, $kebun)) . "\n";
        $context .= "- KEGIATAN: " . implode(', ', array_map(function ($item) {
            return "[ID: {$item->id_kegiatan}] {$item->nama_kegiatan}";
        }, $kegiatan)) . "\n\n";

        $today = date('Y-m-d');
        $jurnal_today = $this->CI->Jurnal_model->get_jurnal_hari_ini($today, 50);
        $context .= "DATA TRANSAKSI HARI INI ($today):\n";
        if (empty($jurnal_today)) {
            $context .= "- Belum ada pekerja yang tercatat bekerja hari ini.\n";
        } else {
            foreach ($jurnal_today as $item) {
                $context .= "- [ID Jurnal: {$item->id_jurnal}] {$item->nama_pegawai} bekerja di {$item->nama_kebun} ({$item->nama_kegiatan}) pukul {$item->jam_mulai}-{$item->jam_selesai}. Status: {$item->status_pembayaran}.\n";
            }
        }

        $cross_platform_history = [];
        if ($conversation['user_id'] > 0) {
            $cross_platform_history = $this->CI->Chat_history_model->get_cross_platform_user_history(
                $conversation['user_id'],
                8,
                $conversation['source'],
                $conversation['channel_key']
            );
        }

        $history_context = '';
        if (!empty($cross_platform_history)) {
            $history_context .= "\nRIWAYAT USER INI DI PLATFORM LAIN (hanya sebagai konteks, jangan balas ke platform lain):\n";
            foreach ($cross_platform_history as $item) {
                $history_context .= "- [" . $item->source . "][" . $item->role . "] " . $this->summarize_history_content($item->content) . "\n";
            }
        }

        $global_history = $this->CI->Chat_history_model->get_global_context(5, $conversation['user_id'], $conversation['source'], $conversation['channel_key']);
        if (!empty($global_history)) {
            $history_context .= "\nAKTIVITAS TERBARU USER LAIN (hanya untuk konteks):\n";
            foreach ($global_history as $item) {
                $history_context .= "- [" . $item->source . "][" . $item->role . "] " . $this->summarize_history_content($item->content) . "\n";
            }
        }

        $platform_note = $conversation['source'] === 'whatsapp'
            ? "Anda sedang membalas di WhatsApp. Jawaban text harus natural, singkat, dan cocok dibaca di chat WhatsApp. Jika Anda membuat type report, aplikasi akan mengubahnya menjadi pesan konfirmasi WhatsApp."
            : "Anda sedang membalas di website TaniSync. Jika Anda membuat type report, aplikasi web akan menampilkannya sebagai kartu konfirmasi.";

        $provider_info = '';
        if (($conversation['user']->role_slug ?? '') === 'superadmin') {
            $provider_info = "Jika user menanyakan provider atau model AI saat ini, beri tahu bahwa Anda berjalan menggunakan provider '{$ai_config->provider_type}' dengan model '{$ai_config->model_name}'.";
        } else {
            $provider_info = "Jika user bertanya tentang teknologi, provider, atau model AI yang digunakan, tolak secara sopan dan beri tahu bahwa informasi ini hanya dapat diakses oleh superadmin.";
        }

        return "IDENTITAS:\n"
            . "Anda adalah Endel, asisten AI cerdas untuk sistem manajemen perkebunan TaniSync.\n\n"
            . "KONTEKS PLATFORM SAAT INI:\n"
            . "- current_platform: {$conversation['source']}\n"
            . "- current_channel_key: " . ($conversation['channel_key'] !== '' ? $conversation['channel_key'] : 'n/a') . "\n"
            . "- current_contact_name: " . ($conversation['contact_name'] !== '' ? $conversation['contact_name'] : 'n/a') . "\n"
            . "- can_save_report: " . ($conversation['can_save_report'] ? 'yes' : 'no') . "\n"
            . "- can_execute_actions: " . ($conversation['can_execute_actions'] ? 'yes' : 'no') . "\n"
            . "- {$platform_note}\n"
            . "- Gunakan riwayat lintas platform hanya untuk memahami konteks. Jangan pernah mengarahkan balasan atau menyebut bahwa Anda sedang membalas di platform lain.\n\n"
            . "ATURAN OUTPUT:\n"
            . "1. Selalu balas dengan JSON valid tanpa markdown.\n"
            . "2. Jika user memberi laporan lengkap, balas: {\"type\":\"report\",\"data\":{...}}.\n"
            . "3. Jika data laporan belum lengkap, balas: {\"type\":\"question\",\"text\":\"...\"}.\n"
            . "4. Jika user bertanya umum, balas: {\"type\":\"chat\",\"text\":\"...\"}.\n"
            . "5. Jika user memberi perintah perubahan data dan memang diizinkan, balas: {\"type\":\"action\",\"action\":\"nama_action\",\"params\":{...},\"text\":\"Konfirmasi singkat yang netral\"}. Jangan mengklaim aksi sudah sukses final sebelum sistem mengeksekusinya.\n"
            . "6. Jika izin tidak ada, jangan keluarkan type action. Gunakan type chat untuk menolak secara sopan.\n"
            . "7. Jika user menyebut nama pegawai, kebun, atau kegiatan, cari ID yang sesuai dari DATA MASTER secara mandiri. Jangan minta user menyebut ID jika nama sudah ditemukan.\n"
            . "8. Action yang didukung hanya: nonaktifkan_pegawai, aktifkan_pegawai, update_pegawai, hapus_jurnal, update_jurnal_status.\n"
            . "9. Untuk type report, field utama yang diharapkan: id_pegawai, id_kebun, id_kegiatan, tanggal, jam_mulai, jam_selesai, gaji, bonus, keterangan.\n"
            . "10. Jangan pernah membalas dengan platform yang salah.\n"
            . "11. {$provider_info}\n\n"
            . $context
            . $history_context;
    }

    protected function summarize_history_content($content)
    {
        $parsed = json_decode((string) $content, true);
        if (!is_array($parsed)) {
            return trim((string) $content);
        }

        $type = $parsed['type'] ?? '';
        if ($type === 'report' && isset($parsed['data']) && is_array($parsed['data'])) {
            $report = $parsed['data'];
            return 'Draft laporan: ' . json_encode($report);
        }

        return trim((string) ($parsed['text'] ?? $content));
    }

    protected function build_report_display(array $data)
    {
        return [
            'pegawai' => isset($data['id_pegawai']) ? ($this->CI->Pegawai_model->get_by_id($data['id_pegawai'])->nama_pegawai ?? null) : null,
            'kebun' => isset($data['id_kebun']) ? ($this->CI->Kebun_model->get_by_id($data['id_kebun'])->nama_kebun ?? null) : null,
            'kegiatan' => isset($data['id_kegiatan']) ? ($this->CI->Kegiatan_model->get_by_id($data['id_kegiatan'])->nama_kegiatan ?? null) : null,
            'waktu' => ($data['jam_mulai'] ?? '??') . ' - ' . ($data['jam_selesai'] ?? '??'),
            'tanggal' => $data['tanggal'] ?? date('Y-m-d'),
        ];
    }

    protected function format_whatsapp_report_preview(array $data, array $display, $can_save)
    {
        $lines = [
            'Baik, saya tangkap laporan berikut:',
            '- Pegawai: ' . ($display['pegawai'] ?: 'Belum jelas'),
            '- Kebun: ' . ($display['kebun'] ?: 'Belum jelas'),
            '- Kegiatan: ' . ($display['kegiatan'] ?: 'Belum jelas'),
            '- Tanggal: ' . ($display['tanggal'] ?: date('Y-m-d')),
            '- Waktu: ' . ($display['waktu'] ?: '?? - ??'),
        ];

        if (!empty($data['keterangan'])) {
            $lines[] = '- Keterangan: ' . $data['keterangan'];
        }

        if ($can_save) {
            $lines[] = '';
            $lines[] = 'Balas SIMPAN untuk mencatat ke Jurnal Harian, atau BATAL untuk membatalkan.';
        } else {
            $lines[] = '';
            $lines[] = 'Saya bisa membantu membaca laporan, tetapi akun ini tidak punya izin untuk menyimpan jurnal.';
        }

        return implode("\n", $lines);
    }

    protected function call_ai($config, array $messages)
    {
        $ch = curl_init(rtrim($config->api_base_url, '/') . '/chat/completions');
        $payload = json_encode([
            'model' => $config->model_name,
            'messages' => $messages,
            'temperature' => 0.4,
        ]);

        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $config->api_key,
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $result = curl_exec($ch);
        $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            return [
                'success' => false,
                'message' => 'Gagal menghubungi AI: ' . $curl_error,
            ];
        }

        $decoded = json_decode((string) $result, true);
        if ($http_code < 200 || $http_code >= 300 || !isset($decoded['choices'][0]['message']['content'])) {
            $message = $decoded['error']['message'] ?? $decoded['message'] ?? 'Gagal menghubungi AI. Cek konfigurasi API Anda.';

            return [
                'success' => false,
                'message' => $message,
            ];
        }

        return [
            'success' => true,
            'content' => $decoded['choices'][0]['message']['content'],
        ];
    }
}
