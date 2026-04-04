<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Whatsapp_webhook extends CI_Controller {

    protected $webhook_file;
    protected $legacy_webhook_file;
    protected $identity_cache_file;
    protected $message_lock_dir;

    public function __construct()
    {
        parent::__construct();

        $this->load->library('Whatsapp_gateway_client');
        $this->load->library('Tanisync_chat_service');
        $this->load->model('Chat_history_model');
        $this->load->model('User_model');

        $this->webhook_file = FCPATH . 'wa_webhook.json';
        $this->legacy_webhook_file = APPPATH . 'cache' . DIRECTORY_SEPARATOR . 'wa_webhook.json';
        $this->identity_cache_file = APPPATH . 'cache' . DIRECTORY_SEPARATOR . 'wa_logged_in_device_id.txt';
        $this->message_lock_dir = APPPATH . 'cache' . DIRECTORY_SEPARATOR . 'wa_message_locks';
    }

    public function index()
    {
        $raw_body = (string) $this->input->raw_input_stream;
        $payload = $this->decode_json_body($raw_body);
        if (!is_array($payload)) {
            return $this->respond_json([
                'status' => 'ignored',
                'message' => 'Webhook diabaikan karena payload bukan JSON.',
            ]);
        }

        $incoming_device_id = $this->extract_payload_device_id($payload);
        if ($incoming_device_id === '') {
            return $this->respond_json([
                'status' => 'ignored',
                'message' => 'Webhook diabaikan karena payload tidak memiliki device_id.',
            ]);
        }

        $allowed_device_id = $this->resolve_allowed_device_id();
        if ($allowed_device_id === '') {
            return $this->respond_json([
                'status' => 'ignored',
                'message' => 'Webhook diabaikan karena JID device WhatsApp utama belum bisa dibaca dari gateway.',
            ]);
        }

        if (strcasecmp($incoming_device_id, $allowed_device_id) !== 0) {
            return $this->respond_json([
                'status' => 'ignored',
                'message' => 'Webhook diabaikan karena device_id tidak cocok.',
            ]);
        }

        $store_result = $this->append_payload($payload);

        if (!$store_result['success']) {
            return $this->respond_json([
                'status' => 'error',
                'message' => $store_result['message'],
            ], 500);
        }

        $bot_result = $this->handle_incoming_message($payload);

        return $this->respond_json([
            'status' => 'success',
            'message' => 'Webhook diterima.',
            'data' => [
                'stored_events' => $store_result['stored_events'],
                'bot' => $bot_result,
            ],
        ]);
    }

    protected function decode_json_body($raw_body)
    {
        if (!is_string($raw_body) || trim($raw_body) === '') {
            return null;
        }

        $decoded = json_decode($raw_body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        return $decoded;
    }

    protected function append_payload(array $payload)
    {
        $this->migrate_legacy_log_if_needed();

        $directory = dirname($this->webhook_file);
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            log_message('error', 'WhatsApp webhook log directory could not be created: ' . $directory);

            return [
                'success' => false,
                'message' => 'Direktori penyimpanan webhook tidak bisa dibuat.',
            ];
        }

        $handle = @fopen($this->webhook_file, 'c+');
        if ($handle === false) {
            log_message('error', 'WhatsApp webhook log file could not be opened: ' . $this->webhook_file);

            return [
                'success' => false,
                'message' => 'File webhook tidak bisa dibuka untuk ditulis.',
            ];
        }

        if (!flock($handle, LOCK_EX)) {
            fclose($handle);
            log_message('error', 'WhatsApp webhook log file could not be locked: ' . $this->webhook_file);

            return [
                'success' => false,
                'message' => 'File webhook tidak bisa dikunci untuk penulisan.',
            ];
        }

        rewind($handle);
        $existing_content = stream_get_contents($handle);
        $stored_payloads = $this->normalize_existing_payload($existing_content);
        $stored_payloads[] = $payload;

        $json_flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $json_flags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }

        $encoded = json_encode($stored_payloads, $json_flags);
        if ($encoded === false) {
            flock($handle, LOCK_UN);
            fclose($handle);
            log_message('error', 'WhatsApp webhook log file could not be encoded to JSON.');

            return [
                'success' => false,
                'message' => 'Payload webhook gagal diubah ke JSON.',
            ];
        }

        rewind($handle);
        ftruncate($handle, 0);
        $write_result = fwrite($handle, $encoded);
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);

        if ($write_result === false) {
            log_message('error', 'WhatsApp webhook log file could not be written: ' . $this->webhook_file);

            return [
                'success' => false,
                'message' => 'Payload webhook gagal disimpan.',
            ];
        }

        return [
            'success' => true,
            'stored_events' => count($stored_payloads),
        ];
    }

    protected function migrate_legacy_log_if_needed()
    {
        if (is_file($this->webhook_file) || !is_file($this->legacy_webhook_file)) {
            return;
        }

        $legacy_content = @file_get_contents($this->legacy_webhook_file);
        if (!is_string($legacy_content) || trim($legacy_content) === '') {
            return;
        }

        $payloads = $this->normalize_existing_payload($legacy_content);
        $json_flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $json_flags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }

        @file_put_contents($this->webhook_file, json_encode($payloads, $json_flags), LOCK_EX);
    }

    protected function normalize_existing_payload($content)
    {
        if (!is_string($content) || trim($content) === '') {
            return [];
        }

        $decoded = json_decode($content, true);
        if (!is_array($decoded)) {
            return [];
        }

        if ($this->is_webhook_payload($decoded)) {
            return [$decoded];
        }

        if ($this->is_list_array($decoded)) {
            $payloads = [];
            foreach ($decoded as $item) {
                if (is_array($item) && $this->is_webhook_payload($item)) {
                    $payloads[] = $item;
                }
            }

            return $payloads;
        }

        if (isset($decoded['events']) && is_array($decoded['events'])) {
            $payloads = [];
            foreach ($decoded['events'] as $event) {
                if (!is_array($event) || !isset($event['json_body']) || !is_array($event['json_body'])) {
                    continue;
                }

                if ($this->is_webhook_payload($event['json_body'])) {
                    $payloads[] = $event['json_body'];
                }
            }

            return $payloads;
        }

        return [];
    }

    protected function is_list_array(array $value)
    {
        $expected_key = 0;
        foreach ($value as $key => $item) {
            if ($key !== $expected_key) {
                return false;
            }

            $expected_key++;
        }

        return true;
    }

    protected function is_webhook_payload(array $payload)
    {
        return $this->extract_payload_device_id($payload) !== '';
    }

    protected function extract_payload_device_id(array $payload)
    {
        return $this->normalize_whatsapp_device_id($payload['device_id'] ?? $payload['deviceId'] ?? '');
    }

    protected function resolve_allowed_device_id()
    {
        $override = $this->normalize_whatsapp_device_id(getenv('WA_WEBHOOK_ALLOWED_DEVICE_ID') ?: '');
        if ($override !== '') {
            $this->write_cached_allowed_device_id($override);
            return $override;
        }

        $session_device_id = $this->configured_session_device_id();
        $status_response = $this->whatsapp_gateway_client->app_status($session_device_id);
        if (!$status_response['success']) {
            return '';
        }

        if (!$this->extract_logged_in_flag($status_response['data'])) {
            $this->clear_cached_allowed_device_id();
            return '';
        }

        $device_response = $this->whatsapp_gateway_client->get_device($session_device_id);
        if ($device_response['success']) {
            $device_id = $this->extract_device_jid($device_response['data']);
            if ($device_id !== '') {
                $this->write_cached_allowed_device_id($device_id);
                return $device_id;
            }
        }

        $cached_device_id = $this->read_cached_allowed_device_id();
        if ($cached_device_id !== '') {
            return $cached_device_id;
        }

        return '';
    }

    protected function extract_device_jid($payload)
    {
        $results = $this->extract_results($payload);
        if (is_object($results)) {
            $results = (array) $results;
        }

        if (!is_array($results)) {
            return '';
        }

        return $this->normalize_whatsapp_device_id($results['jid'] ?? $results['device_jid'] ?? $results['deviceJid'] ?? '');
    }

    protected function configured_session_device_id()
    {
        $configured = trim((string) (getenv('WA_GATEWAY_DEVICE_ID') ?: ''));
        return $configured !== '' ? $configured : 'tanisync';
    }

    protected function extract_logged_in_flag($payload)
    {
        $results = $this->extract_results($payload);
        if (is_object($results)) {
            $results = (array) $results;
        }

        if (!is_array($results)) {
            return false;
        }

        $value = $results['is_logged_in'] ?? $results['isLoggedIn'] ?? $results['logged_in'] ?? false;
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (bool) $value;
        }

        $value = strtolower(trim((string) $value));
        return in_array($value, ['1', 'true', 'yes', 'y'], true);
    }

    protected function normalize_whatsapp_device_id($value)
    {
        if (!is_scalar($value)) {
            return '';
        }

        $value = strtolower(trim((string) $value));
        if ($value === '') {
            return '';
        }

        if (strpos($value, '@') !== false) {
            return $value;
        }

        $digits = preg_replace('/[^0-9]/', '', $value);
        if ($digits === '') {
            return '';
        }

        return $digits . '@s.whatsapp.net';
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

    protected function read_cached_allowed_device_id()
    {
        if (!is_file($this->identity_cache_file)) {
            return '';
        }

        $value = @file_get_contents($this->identity_cache_file);
        return $this->normalize_whatsapp_device_id($value);
    }

    protected function write_cached_allowed_device_id($device_id)
    {
        $device_id = $this->normalize_whatsapp_device_id($device_id);
        if ($device_id === '') {
            return;
        }

        $directory = dirname($this->identity_cache_file);
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            return;
        }

        @file_put_contents($this->identity_cache_file, $device_id, LOCK_EX);
    }

    protected function clear_cached_allowed_device_id()
    {
        if (is_file($this->identity_cache_file)) {
            @unlink($this->identity_cache_file);
        }
    }

    protected function handle_incoming_message(array $payload)
    {
        if (strtolower(trim((string) ($payload['event'] ?? ''))) !== 'message') {
            return [
                'status' => 'ignored',
                'message' => 'Event bukan message.',
            ];
        }

        $message_payload = $this->extract_message_payload($payload);
        if (empty($message_payload)) {
            return [
                'status' => 'ignored',
                'message' => 'Payload message kosong.',
            ];
        }

        if (!empty($message_payload['is_from_me'])) {
            return [
                'status' => 'ignored',
                'message' => 'Pesan dari device sendiri diabaikan.',
            ];
        }

        $body = trim((string) ($message_payload['body'] ?? ''));
        if ($body === '') {
            return [
                'status' => 'ignored',
                'message' => 'Pesan tanpa body diabaikan.',
            ];
        }

        $chat_id = $this->normalize_chat_identifier($message_payload['chat_id'] ?? '');
        if ($chat_id === '') {
            return [
                'status' => 'ignored',
                'message' => 'chat_id tidak valid.',
            ];
        }

        if ($this->is_group_chat($chat_id)) {
            return [
                'status' => 'ignored',
                'message' => 'Pesan grup belum dibalas otomatis.',
            ];
        }

        $external_message_id = $this->extract_incoming_message_id($message_payload);
        $dedupe_message_id = $this->build_incoming_message_key($message_payload);
        if ($dedupe_message_id === '') {
            return [
                'status' => 'error',
                'message' => 'Pesan tidak memiliki kunci deduplikasi yang valid.',
            ];
        }

        $lock = $this->acquire_message_lock($dedupe_message_id);
        if (!$lock['success']) {
            log_message('error', 'WhatsApp bot failed to lock incoming message: ' . $lock['message']);

            return [
                'status' => 'error',
                'message' => 'Pesan WhatsApp tidak bisa dikunci untuk diproses.',
            ];
        }

        try {
            if ($this->Chat_history_model->message_exists('whatsapp', $dedupe_message_id)) {
                return [
                    'status' => 'ignored',
                    'message' => 'Pesan duplikat diabaikan.',
                ];
            }

            $linked_user = $this->resolve_user_from_message($message_payload);
            if (!$linked_user || empty($linked_user->id_user)) {
                return [
                    'status' => 'ignored',
                    'message' => 'Nomor WhatsApp tidak terdaftar, pesan diabaikan.',
                ];
            }

            $conversation = [
                'source' => 'whatsapp',
                'user_id' => (int) $linked_user->id_user,
                'channel_key' => $chat_id,
                'contact_name' => trim((string) ($message_payload['from_name'] ?? '')),
                'external_message_id' => $dedupe_message_id,
                'message' => $body,
            ];

            $result = $this->tanisync_chat_service->process_message($conversation);
            if (!$result['success']) {
                log_message('error', 'WhatsApp bot failed to process message: ' . ($result['message'] ?? 'Unknown error'));

                return [
                    'status' => 'error',
                    'message' => $result['message'] ?? 'Pesan gagal diproses AI.',
                ];
            }

            $reply_text = trim((string) ($result['message'] ?? ''));
            if ($reply_text === '') {
                return [
                    'status' => 'ignored',
                    'message' => 'AI tidak menghasilkan balasan teks.',
                ];
            }

            $send_response = $this->whatsapp_gateway_client->send_message(
                $chat_id,
                $reply_text,
                $this->configured_session_device_id(),
                $external_message_id
            );

            if (!$send_response['success']) {
                log_message('error', 'WhatsApp bot failed to send reply: ' . ($send_response['message'] ?? 'Unknown error'));

                return [
                    'status' => 'error',
                    'message' => $send_response['message'] ?? 'Balasan WhatsApp gagal dikirim.',
                ];
            }

            $this->persist_conversation_history(
                $conversation,
                $result,
                $this->extract_sent_message_id($send_response['data'])
            );

            return [
                'status' => 'processed',
                'message' => 'Balasan WhatsApp terkirim.',
                'linked_user_id' => $conversation['user_id'] ?: null,
            ];
        } finally {
            $this->release_message_lock($lock);
        }
    }

    protected function extract_incoming_message_id(array $message_payload)
    {
        $candidates = [
            $message_payload['id'] ?? '',
            $message_payload['message_id'] ?? '',
            $message_payload['msg_id'] ?? '',
        ];

        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }

    protected function build_incoming_message_key(array $message_payload)
    {
        $message_id = $this->extract_incoming_message_id($message_payload);
        if ($message_id !== '') {
            return $message_id;
        }

        $fingerprint_payload = [
            'chat_id' => $this->normalize_chat_identifier($message_payload['chat_id'] ?? ''),
            'from' => $this->normalize_chat_identifier($message_payload['from'] ?? ''),
            'body' => trim((string) ($message_payload['body'] ?? '')),
            'timestamp' => trim((string) ($message_payload['timestamp'] ?? '')),
            'quoted_body' => trim((string) ($message_payload['quoted_body'] ?? '')),
            'replied_to_id' => trim((string) ($message_payload['replied_to_id'] ?? '')),
        ];

        $encoded = json_encode($fingerprint_payload);
        if (!is_string($encoded) || $encoded === '') {
            return '';
        }

        return 'fallback:' . sha1($encoded);
    }

    protected function acquire_message_lock($message_key)
    {
        $message_key = trim((string) $message_key);
        if ($message_key === '') {
            return [
                'success' => false,
                'message' => 'Message key kosong.',
            ];
        }

        if (!is_dir($this->message_lock_dir) && !@mkdir($this->message_lock_dir, 0755, true) && !is_dir($this->message_lock_dir)) {
            return [
                'success' => false,
                'message' => 'Direktori lock tidak bisa dibuat.',
            ];
        }

        $lock_path = $this->message_lock_dir . DIRECTORY_SEPARATOR . md5($message_key) . '.lock';
        $handle = @fopen($lock_path, 'c');
        if ($handle === false) {
            return [
                'success' => false,
                'message' => 'File lock tidak bisa dibuka.',
            ];
        }

        if (!flock($handle, LOCK_EX)) {
            fclose($handle);

            return [
                'success' => false,
                'message' => 'File lock tidak bisa dikunci.',
            ];
        }

        return [
            'success' => true,
            'handle' => $handle,
        ];
    }

    protected function release_message_lock(array $lock)
    {
        if (empty($lock['handle']) || !is_resource($lock['handle'])) {
            return;
        }

        @flock($lock['handle'], LOCK_UN);
        @fclose($lock['handle']);
    }

    protected function extract_message_payload(array $payload)
    {
        $message_payload = $payload['payload'] ?? [];
        return is_array($message_payload) ? $message_payload : [];
    }

    protected function normalize_chat_identifier($value)
    {
        if (!is_scalar($value)) {
            return '';
        }

        $value = strtolower(trim((string) $value));
        if ($value === '') {
            return '';
        }

        if (strpos($value, '@') !== false) {
            return $value;
        }

        $digits = preg_replace('/[^0-9]/', '', $value);
        if ($digits === '') {
            return '';
        }

        return $digits . '@s.whatsapp.net';
    }

    protected function is_group_chat($chat_id)
    {
        $chat_id = strtolower(trim((string) $chat_id));
        return substr($chat_id, -5) === '@g.us';
    }

    protected function resolve_user_from_message(array $message_payload)
    {
        $candidates = [
            $message_payload['from'] ?? '',
            $message_payload['chat_id'] ?? '',
        ];

        foreach ($candidates as $candidate) {
            $digits = preg_replace('/[^0-9]/', '', (string) $candidate);
            if ($digits === '') {
                continue;
            }

            $user = $this->User_model->get_by_whatsapp_number($digits);
            if ($user) {
                return $user;
            }
        }

        return null;
    }

    protected function persist_conversation_history(array $conversation, array $result, $assistant_external_message_id = '')
    {
        $this->Chat_history_model->add(
            $this->tanisync_chat_service->build_history_row(
                $conversation,
                'user',
                $result['user_history_content'] ?? $conversation['message'],
                ['external_message_id' => $conversation['external_message_id']]
            )
        );

        $assistant_extra = [];
        if ($assistant_external_message_id !== '') {
            $assistant_extra['external_message_id'] = $assistant_external_message_id;
        }

        $this->Chat_history_model->add(
            $this->tanisync_chat_service->build_history_row(
                $conversation,
                'assistant',
                $result['assistant_history_content'] ?? json_encode([
                    'type' => 'chat',
                    'text' => $result['message'] ?? '',
                ]),
                $assistant_extra
            )
        );
    }

    protected function extract_sent_message_id($payload)
    {
        $results = $this->extract_results($payload);
        if (is_object($results)) {
            $results = (array) $results;
        }

        if (!is_array($results)) {
            return '';
        }

        $candidates = [
            $results['message_id'] ?? '',
            $results['id'] ?? '',
            $results['msg_id'] ?? '',
        ];

        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }

    protected function respond_json($payload, $status_code = 200)
    {
        $this->output
            ->set_status_header($status_code)
            ->set_content_type('application/json')
            ->set_output(json_encode($payload));

        return;
    }
}
