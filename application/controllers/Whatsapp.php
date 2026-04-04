<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Whatsapp extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        check_login();

        if (!has_permission('manage_users')) {
            redirect('dashboard');
        }

        $this->load->library('Whatsapp_gateway_client');
        $this->load->library('Whatsapp_reminder_service');
        $this->load->model('Whatsapp_reminder_model');
        $this->load->model('User_model');
    }

    public function index()
    {
        $page_state = $this->build_whatsapp_page_state();
        $reminder_settings = $this->whatsapp_reminder_service->get_settings();
        $reminder_overview = $this->whatsapp_reminder_service->get_overview();

        $data['page_title'] = 'WhatsApp Bot';
        $data['gateway'] = $page_state['gateway'];
        $data['device_label'] = $this->device_label();
        $data['device_id'] = $this->configured_device_id();
        $data['status_info'] = $page_state['status_info'];
        $data['initial_error'] = $page_state['initial_error'];
        $data['webhook_url'] = site_url('whatsapp/webhook');
        $data['webhook_file_path'] = FCPATH . 'wa_webhook.json';
        $data['reminder_overview'] = $reminder_overview;
        $data['reminder_settings'] = $reminder_settings;
        $data['reminder_cron_url'] = site_url('whatsapp/reminder_dispatch') . '?token=' . rawurlencode($reminder_settings['dispatch_token']);
        $data['qr_meta'] = [
            'rotation_interval_ms' => $this->qr_rotation_interval_ms(),
            'refresh_lead_ms' => $this->qr_refresh_lead_ms(),
            'session_timeout_ms' => $this->qr_session_timeout_ms(),
        ];
        $data['extra_js'] =
            '<script src="https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js"></script>' . PHP_EOL .
            '<script src="' . base_url('assets/js/whatsapp.js') . '"></script>';

        $this->load->view('templates/header', $data);
        $this->load->view('whatsapp/index', $data);
        $this->load->view('templates/footer', $data);
    }

    public function reminders()
    {
        $page_state = $this->build_whatsapp_page_state();
        $reminder_settings = $this->whatsapp_reminder_service->get_settings();

        $data['page_title'] = 'Jadwal Pesan WhatsApp';
        $data['gateway'] = $page_state['gateway'];
        $data['device_label'] = $this->device_label();
        $data['device_id'] = $this->configured_device_id();
        $data['status_info'] = $page_state['status_info'];
        $data['initial_error'] = $page_state['initial_error'];
        $data['reminder_settings'] = $reminder_settings;
        $data['reminder_schedules'] = $this->whatsapp_reminder_service->get_schedules();
        $data['reminder_empty_schedule'] = $this->whatsapp_reminder_service->blank_schedule();
        $data['reminder_users'] = $this->get_reminder_users();
        $data['reminder_cron_url'] = site_url('whatsapp/reminder_dispatch') . '?token=' . rawurlencode($reminder_settings['dispatch_token']);
        $data['extra_js'] = '<script src="' . base_url('assets/js/whatsapp_reminders.js') . '"></script>';

        $this->load->view('templates/header', $data);
        $this->load->view('whatsapp/reminders', $data);
        $this->load->view('templates/footer', $data);
    }

    public function reminder_save()
    {
        $result = $this->whatsapp_reminder_service->save_schedule([
            'schedule_id' => $this->input->post('schedule_id'),
            'title' => $this->input->post('title', true),
            'is_enabled' => $this->input->post('is_enabled'),
            'send_time' => $this->input->post('send_time', true),
            'prompt_text' => $this->input->post('prompt_text', false),
            'recipient_ids' => $this->input->post('recipient_ids'),
        ]);

        if (!$result['success']) {
            return $this->respond_json([
                'status' => 'error',
                'message' => $result['message'],
            ], 500);
        }

        return $this->respond_json([
            'status' => 'success',
            'message' => $result['message'],
            'data' => [
                'settings' => $result['data']['settings'],
                'schedule' => $result['data']['schedule'],
                'schedules' => $result['data']['schedules'],
                'cron_url' => site_url('whatsapp/reminder_dispatch') . '?token=' . rawurlencode($result['data']['settings']['dispatch_token']),
            ],
        ]);
    }

    public function reminder_preview()
    {
        $result = $this->whatsapp_reminder_service->preview_message([
            'schedule_id' => $this->input->post('schedule_id'),
            'prompt_text' => $this->input->post('prompt_text', false),
            'recipient_ids' => $this->input->post('recipient_ids'),
            'preview_user_id' => $this->input->post('preview_user_id'),
            'preview_date' => $this->input->post('preview_date', true),
        ]);

        if (!$result['success']) {
            return $this->respond_json([
                'status' => 'error',
                'message' => $result['message'],
            ], 400);
        }

        return $this->respond_json([
            'status' => 'success',
            'message' => $result['message'],
            'data' => $result['data'],
        ]);
    }

    public function reminder_run_now()
    {
        $result = $this->whatsapp_reminder_service->run_schedule_now([
            'schedule_id' => $this->input->post('schedule_id'),
        ]);

        return $this->respond_json([
            'status' => $result['success'] ? 'success' : 'error',
            'message' => $result['message'],
            'data' => $result['data'] ?? [],
        ], $result['success'] ? 200 : 400);
    }

    public function reminder_delete()
    {
        $result = $this->whatsapp_reminder_service->delete_schedule([
            'schedule_id' => $this->input->post('schedule_id'),
        ]);

        return $this->respond_json([
            'status' => $result['success'] ? 'success' : 'error',
            'message' => $result['message'],
            'data' => $result['data'] ?? [],
        ], $result['success'] ? 200 : 400);
    }

    public function login_qr()
    {
        $ensure_device = $this->resolve_primary_device(true);
        if (!$ensure_device['success']) {
            return $this->respond_json([
                'status' => 'error',
                'message' => $ensure_device['message'],
            ], 502);
        }

        $gateway_response = $this->whatsapp_gateway_client->app_login($ensure_device['device_id']);
        if (!$gateway_response['success']) {
            return $this->respond_json([
                'status' => 'error',
                'message' => $gateway_response['message'],
            ], 502);
        }

        $login_data = $this->normalize_login_payload($gateway_response['data'], $ensure_device['device_id']);
        $status_response = $this->whatsapp_gateway_client->app_status($ensure_device['device_id']);
        if ($status_response['success']) {
            $login_data['status'] = $this->normalize_status_payload($status_response['data'], $ensure_device['device_id']);
        }

        return $this->respond_json([
            'status' => 'success',
            'message' => $this->login_ready_message($ensure_device['created']),
            'data' => array_merge($login_data, [
                'device_created' => $ensure_device['created'],
                'rotation_interval_ms' => $this->qr_rotation_interval_ms(),
                'refresh_lead_ms' => $this->qr_refresh_lead_ms(),
                'session_timeout_ms' => $this->qr_session_timeout_ms(),
            ]),
        ]);
    }

    public function status()
    {
        $ensure_device = $this->resolve_primary_device(true);
        if (!$ensure_device['success']) {
            return $this->respond_json([
                'status' => 'error',
                'message' => $ensure_device['message'],
            ], 502);
        }

        $gateway_response = $this->whatsapp_gateway_client->app_status($ensure_device['device_id']);
        if (!$gateway_response['success']) {
            return $this->respond_json([
                'status' => 'error',
                'message' => $gateway_response['message'],
            ], 502);
        }

        return $this->respond_json([
            'status' => 'success',
            'message' => 'Status WhatsApp berhasil diperbarui.',
            'data' => $this->normalize_status_payload($gateway_response['data'], $ensure_device['device_id']),
        ]);
    }

    public function reconnect()
    {
        return $this->handle_gateway_action('app_reconnect', 'Reconnect dikirim ke gateway.');
    }

    public function logout_device()
    {
        return $this->handle_gateway_action('app_logout', 'WhatsApp berhasil logout.');
    }

    protected function handle_gateway_action($method, $success_message)
    {
        $ensure_device = $this->resolve_primary_device(true);
        if (!$ensure_device['success']) {
            return $this->respond_json([
                'status' => 'error',
                'message' => $ensure_device['message'],
            ], 502);
        }

        $gateway_response = $this->whatsapp_gateway_client->{$method}($ensure_device['device_id']);
        if (!$gateway_response['success']) {
            return $this->respond_json([
                'status' => 'error',
                'message' => $gateway_response['message'],
            ], 502);
        }

        $status_info = $this->default_status($ensure_device['device_id']);
        $status_response = $this->whatsapp_gateway_client->app_status($ensure_device['device_id']);
        if ($status_response['success']) {
            $status_info = $this->normalize_status_payload($status_response['data'], $ensure_device['device_id']);
        }

        return $this->respond_json([
            'status' => 'success',
            'message' => $gateway_response['message'] !== 'OK' ? $gateway_response['message'] : $success_message,
            'data' => [
                'status_info' => $status_info,
            ],
        ]);
    }

    protected function respond_json($payload, $status_code = 200)
    {
        $this->output
            ->set_status_header($status_code)
            ->set_content_type('application/json')
            ->set_output(json_encode($payload));

        return;
    }

    protected function login_ready_message($device_created = false)
    {
        if ($device_created) {
            return 'Device `' . $this->configured_device_id() . '` berhasil dibuat. QR siap dipindai dan akan diperbarui otomatis sampai WhatsApp selesai discan.';
        }

        return 'QR siap dipindai. WhatsApp belum terhubung sampai QR selesai discan.';
    }

    protected function device_label()
    {
        return getenv('WA_GATEWAY_DEVICE_LABEL') ?: 'TaniSync';
    }

    protected function configured_device_id()
    {
        $configured = trim((string) (getenv('WA_GATEWAY_DEVICE_ID') ?: ''));
        if ($configured !== '') {
            return $configured;
        }

        $label = strtolower($this->device_label());
        $slug = preg_replace('/[^a-z0-9]+/', '-', $label);
        $slug = trim((string) $slug, '-');

        return $slug !== '' ? $slug : 'tanisync';
    }

    protected function default_status($device_id = '')
    {
        return [
            'device_id' => $device_id,
            'name' => $this->device_label(),
            'is_connected' => false,
            'is_logged_in' => false,
            'status_text' => '',
            'display_status' => 'Device siap dihubungkan',
            'last_seen' => null,
        ];
    }

    protected function qr_rotation_interval_ms()
    {
        return 20000;
    }

    protected function qr_refresh_lead_ms()
    {
        return 1500;
    }

    protected function qr_session_timeout_ms()
    {
        return 160000;
    }

    protected function resolve_primary_device($create_if_missing = true)
    {
        $list_response = $this->whatsapp_gateway_client->list_devices();
        if (!$list_response['success']) {
            return [
                'success' => false,
                'device_id' => '',
                'message' => $list_response['message'],
            ];
        }

        $configured_id = $this->configured_device_id();
        $devices = $this->normalize_device_list($list_response['data']);

        foreach ($devices as $device) {
            if ($device['device_id'] === $configured_id) {
                return [
                    'success' => true,
                    'device_id' => $device['device_id'],
                    'message' => '',
                    'created' => false,
                ];
            }
        }

        if (!$create_if_missing && empty($devices)) {
            return [
                'success' => false,
                'device_id' => '',
                'message' => 'Belum ada device WhatsApp di gateway.',
                'created' => false,
            ];
        }

        $create_response = $this->whatsapp_gateway_client->create_device($configured_id);
        if (!$create_response['success']) {
            $message = $create_response['message'];
            if (!empty($devices)) {
                $message .= ' Device lain yang sudah ada: ' . implode(', ', array_map(function ($device) {
                    return $device['device_id'];
                }, $devices)) . '.';
            }

            return [
                'success' => false,
                'device_id' => '',
                'message' => $message,
                'created' => false,
            ];
        }

        return [
            'success' => true,
            'device_id' => $configured_id,
            'message' => 'Device `' . $configured_id . '` berhasil dibuat.',
            'created' => true,
        ];
    }

    protected function normalize_status_payload($payload, $fallback_device_id = '')
    {
        $results = $this->extract_results($payload);
        if (is_object($results)) {
            $results = (array) $results;
        }

        if (!is_array($results)) {
            $results = [];
        }

        $defaults = $this->default_status($fallback_device_id);
        $normalized = [
            'device_id' => trim((string) ($results['device_id'] ?? $results['deviceId'] ?? $results['id'] ?? $results['jid'] ?? $fallback_device_id)),
            'name' => $defaults['name'],
            'is_connected' => $this->to_boolean($results['is_connected'] ?? $results['isConnected'] ?? $results['connected'] ?? false),
            'is_logged_in' => $this->to_boolean($results['is_logged_in'] ?? $results['isLoggedIn'] ?? $results['logged_in'] ?? false),
            'status_text' => trim((string) ($results['status'] ?? $results['connection_status'] ?? $results['connectionStatus'] ?? '')),
            'last_seen' => $results['last_seen'] ?? $results['updated_at'] ?? null,
        ];

        $normalized['display_status'] = $this->build_display_status($normalized);

        return $normalized;
    }

    protected function normalize_login_payload($payload, $fallback_device_id = '')
    {
        $results = $this->extract_results($payload);
        if (is_object($results)) {
            $results = (array) $results;
        }

        if (!is_array($results)) {
            $results = [];
        }

        $qr_image_url = $this->first_non_empty([
            $results['qr_link'] ?? null,
            $results['qrLink'] ?? null,
            $results['qr_image'] ?? null,
            $results['qr_image_url'] ?? null,
            $results['image'] ?? null,
            $results['url'] ?? null,
        ]);

        $qr_text = $this->first_non_empty([
            $results['qr'] ?? null,
            $results['qr_code'] ?? null,
            $results['qrCode'] ?? null,
            $results['code'] ?? null,
            $results['text'] ?? null,
        ]);

        if ($qr_image_url === '' && $this->looks_like_image_url($qr_text)) {
            $qr_image_url = $qr_text;
            $qr_text = '';
        }

        return [
            'qr_image_url' => $qr_image_url,
            'qr_text' => $qr_text,
            'has_qr' => $qr_image_url !== '' || $qr_text !== '',
            'status' => $this->normalize_status_payload($payload, $fallback_device_id),
        ];
    }

    protected function normalize_device_list($payload)
    {
        $results = $this->extract_results($payload);
        if (is_object($results)) {
            $results = (array) $results;
        }

        if (!is_array($results)) {
            return [];
        }

        if (isset($results['device_id']) || isset($results['deviceId']) || isset($results['id'])) {
            $results = [$results];
        }

        $devices = [];
        foreach ($results as $item) {
            if (is_string($item)) {
                $devices[] = ['device_id' => trim($item)];
                continue;
            }

            if (is_object($item)) {
                $item = (array) $item;
            }

            if (!is_array($item)) {
                continue;
            }

            $device_id = trim((string) ($item['device_id'] ?? $item['deviceId'] ?? $item['id'] ?? $item['jid'] ?? ''));
            if ($device_id === '') {
                continue;
            }

            $devices[] = ['device_id' => $device_id];
        }

        return $devices;
    }

    protected function extract_results($payload)
    {
        if (is_object($payload)) {
            $payload = (array) $payload;
        }

        if (!is_array($payload)) {
            return $payload;
        }

        if (array_key_exists('results', $payload)) {
            return $payload['results'];
        }

        if (array_key_exists('result', $payload)) {
            return $payload['result'];
        }

        if (array_key_exists('data', $payload)) {
            return $payload['data'];
        }

        return $payload;
    }

    protected function to_boolean($value)
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (bool) $value;
        }

        $value = strtolower(trim((string) $value));
        return in_array($value, ['1', 'true', 'yes', 'y', 'online', 'connected'], true);
    }

    protected function build_display_status(array $status_info)
    {
        if ($status_info['is_logged_in']) {
            return 'WhatsApp siap digunakan';
        }

        if ($status_info['is_connected']) {
            return 'Tersambung ke gateway';
        }

        if ($status_info['status_text'] !== '') {
            return $status_info['status_text'];
        }

        return 'Device siap dihubungkan';
    }

    protected function first_non_empty(array $values)
    {
        foreach ($values as $value) {
            if (is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return '';
    }

    protected function looks_like_image_url($value)
    {
        return is_string($value) && preg_match('/^(https?:\/\/|data:image\/)/i', $value) === 1;
    }

    protected function build_whatsapp_page_state()
    {
        $status_info = $this->default_status();
        $initial_error = null;
        $gateway = $this->whatsapp_gateway_client->get_public_config();

        $ensure_device = $this->resolve_primary_device(true);
        if (!$ensure_device['success']) {
            $initial_error = $ensure_device['message'];
        } else {
            $status_response = $this->whatsapp_gateway_client->app_status($ensure_device['device_id']);
            if ($status_response['success']) {
                $status_info = $this->normalize_status_payload($status_response['data'], $ensure_device['device_id']);
            } else {
                $initial_error = $status_response['message'];
                $status_info = $this->default_status($ensure_device['device_id']);
            }
        }

        return [
            'gateway' => $gateway,
            'status_info' => $status_info,
            'initial_error' => $initial_error,
        ];
    }

    protected function get_reminder_users()
    {
        $users = $this->User_model->get_all();

        return array_values(array_filter($users, function ($user) {
            return trim((string) ($user->whatsapp_number ?? '')) !== '';
        }));
    }
}
