<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Whatsapp_gateway_client {

    protected $base_url;
    protected $basic_auth;
    protected $verify_ssl;

    public function __construct()
    {
        $this->base_url = rtrim(getenv('WA_GATEWAY_BASE_URL') ?: 'https://wag.anam.ch', '/');
        $this->basic_auth = trim((string) (getenv('WA_GATEWAY_BASIC_AUTH') ?: ''));

        $verify_ssl = strtolower((string) (getenv('WA_GATEWAY_VERIFY_SSL') ?: 'true'));
        $this->verify_ssl = !in_array($verify_ssl, ['0', 'false', 'no', 'off'], true);
    }

    public function get_public_config()
    {
        return [
            'base_url' => $this->base_url,
            'has_basic_auth' => $this->basic_auth !== '',
            'verify_ssl' => $this->verify_ssl,
        ];
    }

    public function list_devices()
    {
        return $this->request('GET', '/devices');
    }

    public function app_login($device_id = '')
    {
        return $this->request('GET', '/app/login', null, $this->device_scope_query($device_id), $this->device_scope_headers($device_id));
    }

    public function app_status($device_id = '')
    {
        return $this->request('GET', '/app/status', null, $this->device_scope_query($device_id), $this->device_scope_headers($device_id));
    }

    public function app_reconnect($device_id = '')
    {
        return $this->request('GET', '/app/reconnect', null, $this->device_scope_query($device_id), $this->device_scope_headers($device_id));
    }

    public function app_logout($device_id = '')
    {
        return $this->request('GET', '/app/logout', null, $this->device_scope_query($device_id), $this->device_scope_headers($device_id));
    }

    public function user_info($device_id = '')
    {
        return $this->request('GET', '/user/info', null, $this->device_scope_query($device_id), $this->device_scope_headers($device_id));
    }

    public function create_device($device_id = '')
    {
        $payload = $device_id !== '' ? ['device_id' => $device_id] : new stdClass();
        return $this->request('POST', '/devices', $payload);
    }

    public function get_device($device_id)
    {
        return $this->request('GET', '/devices/' . rawurlencode($device_id));
    }

    public function login_device($device_id)
    {
        return $this->request('GET', '/devices/' . rawurlencode($device_id) . '/login');
    }

    public function get_device_status($device_id)
    {
        return $this->request('GET', '/devices/' . rawurlencode($device_id) . '/status');
    }

    public function reconnect_device($device_id)
    {
        return $this->request('POST', '/devices/' . rawurlencode($device_id) . '/reconnect');
    }

    public function logout_device($device_id)
    {
        return $this->request('POST', '/devices/' . rawurlencode($device_id) . '/logout');
    }

    public function send_message($phone, $message, $device_id = '', $reply_message_id = '')
    {
        $payload = [
            'phone' => trim((string) $phone),
            'message' => (string) $message,
        ];

        $reply_message_id = trim((string) $reply_message_id);
        if ($reply_message_id !== '') {
            $payload['reply_message_id'] = $reply_message_id;
        }

        return $this->request(
            'POST',
            '/send/message',
            $payload,
            $this->device_scope_query($device_id),
            $this->device_scope_headers($device_id)
        );
    }

    public function delete_device($device_id)
    {
        return $this->request('DELETE', '/devices/' . rawurlencode($device_id));
    }

    protected function request($method, $path, $payload = null, array $query = [], array $extra_headers = [])
    {
        $url = $this->base_url . $path;
        if (!empty($query)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }

        $headers = array_merge(['Accept: application/json'], $extra_headers);
        $body = null;

        if ($payload !== null) {
            $body = json_encode($payload);
            $headers[] = 'Content-Type: application/json';
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        if (!$this->verify_ssl) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        }

        if ($this->basic_auth !== '') {
            curl_setopt($ch, CURLOPT_USERPWD, $this->basic_auth);
        }

        $response = curl_exec($ch);
        $curl_error = curl_error($ch);
        $status_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $content_type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if ($response === false) {
            return [
                'success' => false,
                'status_code' => 0,
                'message' => $curl_error ?: 'Gagal menghubungi WA Gateway.',
                'data' => null,
                'body' => '',
                'content_type' => $content_type,
            ];
        }

        $decoded = json_decode($response, true);
        $decoded = json_last_error() === JSON_ERROR_NONE ? $decoded : null;
        $success = $status_code >= 200 && $status_code < 300;

        $message = '';
        if (is_array($decoded)) {
            if (!empty($decoded['message']) && is_string($decoded['message'])) {
                $message = $decoded['message'];
            } elseif (!empty($decoded['error']) && is_string($decoded['error'])) {
                $message = $decoded['error'];
            } elseif (!empty($decoded['errors']) && is_array($decoded['errors'])) {
                $message = implode('; ', array_map('strval', $decoded['errors']));
            }
        }

        if ($status_code === 401) {
            if ($this->basic_auth === '') {
                $message = 'Gateway menolak akses (HTTP 401). Kemungkinan Basic Auth aktif di server GoWA. Isi WA_GATEWAY_BASIC_AUTH di file .env dengan format username:password.';
            } else {
                $message = 'Gateway menolak akses (HTTP 401). Periksa kembali nilai WA_GATEWAY_BASIC_AUTH di file .env.';
            }
        } elseif ($message === '') {
            $message = $success ? 'OK' : 'Gateway mengembalikan HTTP ' . $status_code;
        }

        return [
            'success' => $success,
            'status_code' => $status_code,
            'message' => $message,
            'data' => $decoded,
            'body' => $response,
            'content_type' => $content_type,
        ];
    }

    protected function device_scope_query($device_id)
    {
        $device_id = trim((string) $device_id);
        return $device_id !== '' ? ['device_id' => $device_id] : [];
    }

    protected function device_scope_headers($device_id)
    {
        $device_id = trim((string) $device_id);
        return $device_id !== '' ? ['X-Device-Id: ' . $device_id] : [];
    }
}
