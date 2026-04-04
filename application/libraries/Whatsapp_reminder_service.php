<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Whatsapp_reminder_service {

    protected $CI;
    protected $lock_dir;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->model('Whatsapp_reminder_model');
        $this->CI->load->model('User_model');
        $this->CI->load->model('Jurnal_model');
        $this->CI->load->model('Ai_config_model');
        $this->CI->load->library('Whatsapp_gateway_client');

        $this->lock_dir = APPPATH . 'cache' . DIRECTORY_SEPARATOR . 'wa_reminder_locks';
    }

    public function get_settings()
    {
        return $this->CI->Whatsapp_reminder_model->get_settings();
    }

    public function get_schedules()
    {
        return $this->CI->Whatsapp_reminder_model->get_schedules();
    }

    public function blank_schedule()
    {
        return [
            'id' => 0,
            'title' => '',
            'is_enabled' => 1,
            'send_time' => '16:00',
            'prompt_text' => $this->CI->Whatsapp_reminder_model->default_prompt_text(),
            'recipient_ids' => [],
            'recipient_count' => 0,
            'preview_user_id' => 0,
        ];
    }

    public function get_overview()
    {
        $schedules = $this->get_schedules();
        $active_count = 0;

        foreach ($schedules as $schedule) {
            if (!empty($schedule['is_enabled'])) {
                $active_count++;
            }
        }

        return [
            'total_schedules' => count($schedules),
            'active_schedules' => $active_count,
            'schedules' => $schedules,
        ];
    }

    public function save_schedule(array $input)
    {
        $schedule = [
            'id' => (int) ($input['schedule_id'] ?? $input['id'] ?? 0),
            'title' => trim((string) ($input['title'] ?? '')),
            'is_enabled' => !empty($input['is_enabled']) ? 1 : 0,
            'send_time' => $this->normalize_send_time($input['send_time'] ?? ''),
            'prompt_text' => trim((string) ($input['prompt_text'] ?? '')),
        ];

        if ($schedule['prompt_text'] === '') {
            $schedule['prompt_text'] = $this->CI->Whatsapp_reminder_model->default_prompt_text();
        }

        $recipient_ids = $this->normalize_id_list($input['recipient_ids'] ?? []);
        $saved_id = $this->CI->Whatsapp_reminder_model->save_schedule($schedule, $recipient_ids);

        if (!$saved_id) {
            return [
                'success' => false,
                'message' => 'Jadwal pesan WhatsApp gagal disimpan.',
            ];
        }

        return [
            'success' => true,
            'message' => 'Jadwal pesan WhatsApp berhasil disimpan.',
            'data' => [
                'settings' => $this->get_settings(),
                'schedule' => $this->CI->Whatsapp_reminder_model->get_schedule($saved_id),
                'schedules' => $this->get_schedules(),
            ],
        ];
    }

    public function delete_schedule(array $input)
    {
        $schedule_id = (int) ($input['schedule_id'] ?? 0);
        if ($schedule_id <= 0) {
            return [
                'success' => false,
                'message' => 'Jadwal pesan yang ingin dihapus tidak valid.',
            ];
        }

        $schedule = $this->CI->Whatsapp_reminder_model->get_schedule($schedule_id);
        if (!$schedule) {
            return [
                'success' => false,
                'message' => 'Jadwal pesan tidak ditemukan.',
            ];
        }

        if (!$this->CI->Whatsapp_reminder_model->delete_schedule($schedule_id)) {
            return [
                'success' => false,
                'message' => 'Jadwal pesan WhatsApp gagal dihapus.',
            ];
        }

        return [
            'success' => true,
            'message' => 'Jadwal "' . $schedule['title'] . '" berhasil dihapus.',
            'data' => [
                'settings' => $this->get_settings(),
                'schedules' => $this->get_schedules(),
            ],
        ];
    }

    public function preview_message(array $input)
    {
        $schedule_id = (int) ($input['schedule_id'] ?? 0);
        $schedule = $schedule_id > 0 ? $this->CI->Whatsapp_reminder_model->get_schedule($schedule_id) : null;
        $prompt_text = trim((string) ($input['prompt_text'] ?? ''));
        if ($prompt_text === '') {
            $prompt_text = $schedule['prompt_text'] ?? $this->CI->Whatsapp_reminder_model->default_prompt_text();
        }

        $preview_date = $this->normalize_date($input['preview_date'] ?? date('Y-m-d'));
        $recipient_ids = $this->normalize_id_list($input['recipient_ids'] ?? ($schedule['recipient_ids'] ?? []));
        $preview_user_id = (int) ($input['preview_user_id'] ?? 0);
        if ($preview_user_id <= 0 && !empty($recipient_ids)) {
            $preview_user_id = (int) $recipient_ids[0];
        }

        if ($preview_user_id <= 0) {
            return [
                'success' => false,
                'message' => 'Pilih minimal satu user penerima untuk preview.',
            ];
        }

        $user = $this->CI->User_model->get_by_id($preview_user_id);
        if (!$user) {
            return [
                'success' => false,
                'message' => 'User preview tidak ditemukan.',
            ];
        }

        $prepared = $this->prepare_message_for_user($user, $preview_date, $prompt_text);
        if (!$prepared['success']) {
            return $prepared;
        }

        return [
            'success' => true,
            'message' => 'Preview pesan berhasil dibuat.',
            'data' => [
                'schedule_id' => $schedule_id,
                'schedule_title' => $schedule['title'] ?? '',
                'recipient_name' => $user->full_name ?? ('User #' . $user->id_user),
                'recipient_phone' => $user->whatsapp_number ?? '',
                'preview_text' => $prepared['message_text'],
                'summary' => $prepared['summary'],
            ],
        ];
    }

    public function run_schedule_now(array $input)
    {
        $schedule_id = (int) ($input['schedule_id'] ?? 0);
        if ($schedule_id <= 0) {
            return [
                'success' => false,
                'message' => 'Simpan jadwal pesan terlebih dahulu sebelum dijalankan.',
            ];
        }

        return $this->dispatch_due([
            'force' => true,
            'schedule_ids' => [$schedule_id],
        ]);
    }

    public function dispatch_due(array $options = [])
    {
        $force = !empty($options['force']);
        $scheduled_date = $this->normalize_date($options['scheduled_date'] ?? date('Y-m-d'));
        $schedule_ids = $this->normalize_id_list($options['schedule_ids'] ?? []);
        $schedules = empty($schedule_ids)
            ? $this->get_schedules()
            : $this->CI->Whatsapp_reminder_model->get_schedules_by_ids($schedule_ids);

        if (empty($schedules)) {
            return [
                'success' => true,
                'status' => 'empty',
                'message' => 'Belum ada jadwal pesan WhatsApp.',
                'data' => [
                    'matched_schedules' => 0,
                    'processed_schedules' => 0,
                    'empty_schedules' => 0,
                    'sent' => 0,
                    'failed' => 0,
                    'skipped' => 0,
                ],
            ];
        }

        $due_schedules = [];
        $active_found = false;

        foreach ($schedules as $schedule) {
            if ($force) {
                $due_schedules[] = $schedule;
                continue;
            }

            if (empty($schedule['is_enabled'])) {
                continue;
            }

            $active_found = true;
            if ($this->is_due_to_send($schedule['send_time'] ?? '16:00', $scheduled_date)) {
                $due_schedules[] = $schedule;
            }
        }

        if (empty($due_schedules)) {
            return [
                'success' => true,
                'status' => $active_found ? 'waiting' : 'disabled',
                'message' => $active_found
                    ? 'Belum ada jadwal pesan yang masuk waktu kirim.'
                    : 'Semua jadwal pesan WhatsApp sedang nonaktif.',
                'data' => [
                    'matched_schedules' => 0,
                    'processed_schedules' => 0,
                    'empty_schedules' => 0,
                    'sent' => 0,
                    'failed' => 0,
                    'skipped' => 0,
                ],
            ];
        }

        $gateway_status = $this->CI->whatsapp_gateway_client->app_status($this->configured_session_device_id());
        if (!$gateway_status['success']) {
            return [
                'success' => false,
                'status' => 'gateway_error',
                'message' => $gateway_status['message'] ?? 'Gagal memeriksa status gateway WhatsApp.',
            ];
        }

        if (!$this->extract_logged_in_flag($gateway_status['data'])) {
            return [
                'success' => false,
                'status' => 'not_logged_in',
                'message' => 'WhatsApp belum login. Pengingat belum bisa dikirim.',
            ];
        }

        $counts = [
            'matched_schedules' => count($due_schedules),
            'processed_schedules' => 0,
            'empty_schedules' => 0,
            'sent' => 0,
            'failed' => 0,
            'skipped' => 0,
        ];

        foreach ($due_schedules as $schedule) {
            $recipients = $this->CI->Whatsapp_reminder_model->get_selected_users((int) $schedule['id']);
            if (empty($recipients)) {
                $counts['empty_schedules']++;
                continue;
            }

            $lock = $this->acquire_dispatch_lock($scheduled_date . '|' . (int) $schedule['id'] . '|' . ($schedule['send_time'] ?? '16:00'));
            if (!$lock['success']) {
                return [
                    'success' => false,
                    'status' => 'lock_error',
                    'message' => $lock['message'],
                ];
            }

            $counts['processed_schedules']++;

            try {
                foreach ($recipients as $recipient) {
                    $existing_log = $this->CI->Whatsapp_reminder_model->get_log((int) $schedule['id'], $scheduled_date, (int) $recipient->id_user);
                    if (!$force && is_array($existing_log) && ($existing_log['status'] ?? '') === 'sent') {
                        $counts['skipped']++;
                        continue;
                    }

                    $target_phone = $this->normalize_target_phone($recipient->whatsapp_number ?? '');
                    if ($target_phone === '') {
                        $counts['failed']++;
                        $this->CI->Whatsapp_reminder_model->upsert_log((int) $schedule['id'], $scheduled_date, (int) $recipient->id_user, [
                            'status' => 'failed',
                            'error_message' => 'Nomor WhatsApp user kosong atau tidak valid.',
                            'message_text' => null,
                            'dispatched_at' => null,
                        ]);
                        continue;
                    }

                    $prepared = $this->prepare_message_for_user($recipient, $scheduled_date, $schedule['prompt_text'] ?? '');
                    if (!$prepared['success']) {
                        $counts['failed']++;
                        $this->CI->Whatsapp_reminder_model->upsert_log((int) $schedule['id'], $scheduled_date, (int) $recipient->id_user, [
                            'status' => 'failed',
                            'error_message' => $prepared['message'],
                            'message_text' => null,
                            'dispatched_at' => null,
                        ]);
                        continue;
                    }

                    $send_response = $this->CI->whatsapp_gateway_client->send_message(
                        $target_phone,
                        $prepared['message_text'],
                        $this->configured_session_device_id()
                    );

                    if ($send_response['success']) {
                        $counts['sent']++;
                        $this->CI->Whatsapp_reminder_model->upsert_log((int) $schedule['id'], $scheduled_date, (int) $recipient->id_user, [
                            'status' => 'sent',
                            'message_text' => $prepared['message_text'],
                            'error_message' => null,
                            'dispatched_at' => date('Y-m-d H:i:s'),
                        ]);
                    } else {
                        $counts['failed']++;
                        $this->CI->Whatsapp_reminder_model->upsert_log((int) $schedule['id'], $scheduled_date, (int) $recipient->id_user, [
                            'status' => 'failed',
                            'message_text' => $prepared['message_text'],
                            'error_message' => $send_response['message'] ?? 'Pengiriman ke gateway gagal.',
                            'dispatched_at' => null,
                        ]);
                    }
                }
            } finally {
                $this->release_dispatch_lock($lock);
            }
        }

        $status = $counts['failed'] > 0 ? 'partial' : 'processed';
        if ($counts['processed_schedules'] === 0 && $counts['empty_schedules'] > 0) {
            $status = 'empty_recipients';
        } elseif ($counts['sent'] === 0 && $counts['failed'] === 0) {
            $status = 'already_sent';
        }

        return [
            'success' => $counts['failed'] === 0,
            'status' => $status,
            'message' => $this->build_dispatch_message($counts),
            'data' => $counts,
        ];
    }

    protected function prepare_message_for_user($user, $scheduled_date, $prompt_text)
    {
        $summary = $this->build_summary_payload($user, $scheduled_date);
        $message_text = $this->generate_ai_message($user, $summary, $prompt_text);
        if ($message_text === '') {
            $message_text = $this->build_fallback_message($summary, $user);
        }

        $message_text = trim((string) $message_text);
        if ($message_text === '') {
            return [
                'success' => false,
                'message' => 'Pesan pengingat gagal dibuat.',
            ];
        }

        return [
            'success' => true,
            'message_text' => $message_text,
            'summary' => $summary,
        ];
    }

    protected function build_summary_payload($user, $scheduled_date)
    {
        $role_slug = trim((string) ($user->role_slug ?? ''));
        $restrict_to_kebun = $role_slug !== 'superadmin';
        $assigned_kebun = $restrict_to_kebun ? $this->CI->User_model->get_assigned_kebun((int) $user->id_user) : [];
        $rows = $this->CI->Jurnal_model->get_for_whatsapp_reminder($scheduled_date, $assigned_kebun, $restrict_to_kebun);

        $workers = [];
        foreach ($rows as $row) {
            $worker_id = (int) $row->id_pegawai;
            if (!isset($workers[$worker_id])) {
                $workers[$worker_id] = [
                    'id_pegawai' => $worker_id,
                    'nama_pegawai' => $row->nama_pegawai,
                    'aktivitas' => [],
                ];
            }

            $workers[$worker_id]['aktivitas'][] = [
                'kegiatan' => $row->nama_kegiatan,
                'kebun' => $row->nama_kebun,
                'jam_mulai' => substr((string) $row->jam_mulai, 0, 5),
                'jam_selesai' => substr((string) $row->jam_selesai, 0, 5),
                'keterangan' => trim((string) ($row->keterangan ?? '')),
                'status_pembayaran' => $row->status_pembayaran ?? '',
            ];
        }

        return [
            'tanggal' => $scheduled_date,
            'tanggal_label' => $this->format_indonesian_date($scheduled_date),
            'target_user' => [
                'id_user' => (int) $user->id_user,
                'full_name' => $user->full_name ?? '',
                'role_slug' => $role_slug,
            ],
            'scope' => [
                'restrict_to_kebun' => $restrict_to_kebun,
                'assigned_kebun_ids' => array_values(array_map('intval', $assigned_kebun)),
            ],
            'total_pekerja' => count($workers),
            'total_entri' => count($rows),
            'pekerja' => array_values($workers),
        ];
    }

    protected function generate_ai_message($user, array $summary, $prompt_text)
    {
        $ai_config = $this->CI->Ai_config_model->get_active();
        if (!$ai_config) {
            return '';
        }

        $system_prompt = "Anda menulis satu pesan WhatsApp ringkasan harian untuk pengguna internal TaniSync. "
            . "Gunakan bahasa Indonesia yang natural, hangat, ringkas, dan tidak kaku. "
            . "Jangan mengada-ada di luar data yang diberikan. "
            . "Output harus plain text saja tanpa markdown code fence.";

        $user_prompt = "Arahan gaya dari admin:\n"
            . trim((string) $prompt_text) . "\n\n"
            . "Konteks penerima:\n"
            . "- Nama penerima: " . trim((string) ($user->full_name ?? 'User TaniSync')) . "\n"
            . "- Role: " . trim((string) ($user->role_slug ?? 'user')) . "\n\n"
            . "Data faktual ringkasan hari ini:\n"
            . json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n"
            . "Tulis satu pesan WhatsApp yang menjawab siapa saja pekerja hari ini dan melakukan apa saja. "
            . "Kalau datanya kosong, sampaikan dengan santai bahwa belum ada pekerja tercatat hari ini.";

        $messages = [
            [
                'role' => 'system',
                'content' => $system_prompt,
            ],
            [
                'role' => 'user',
                'content' => $user_prompt,
            ],
        ];

        $response = $this->call_ai($ai_config, $messages);
        if (!$response['success']) {
            log_message('error', 'WhatsApp reminder AI generation failed: ' . ($response['message'] ?? 'Unknown error'));
            return '';
        }

        return $this->sanitize_ai_text($response['content']);
    }

    protected function build_fallback_message(array $summary, $user)
    {
        $date_label = $summary['tanggal_label'] ?? $summary['tanggal'];
        if (empty($summary['pekerja'])) {
            return 'Ringkasan pekerja hari ini, ' . $date_label . ': belum ada pekerja yang tercatat bekerja hari ini.';
        }

        $lines = [
            'Ringkasan pekerja hari ini, ' . $date_label . ':',
        ];

        foreach ($summary['pekerja'] as $worker) {
            $activities = [];
            foreach ($worker['aktivitas'] as $activity) {
                $activity_line = $activity['kegiatan'] . ' di ' . $activity['kebun'] . ' (' . $activity['jam_mulai'] . '-' . $activity['jam_selesai'] . ')';
                if ($activity['keterangan'] !== '') {
                    $activity_line .= ' - ' . $activity['keterangan'];
                }

                $activities[] = $activity_line;
            }

            $lines[] = '- ' . $worker['nama_pegawai'] . ': ' . implode('; ', $activities);
        }

        $lines[] = 'Total pekerja tercatat: ' . (int) $summary['total_pekerja'] . ' orang.';

        return implode("\n", $lines);
    }

    protected function build_dispatch_message(array $counts)
    {
        if (($counts['matched_schedules'] ?? 0) === 0) {
            return 'Belum ada jadwal pesan yang perlu diproses.';
        }

        if (($counts['processed_schedules'] ?? 0) === 0 && ($counts['empty_schedules'] ?? 0) > 0) {
            return 'Jadwal yang dipilih belum punya user penerima aktif.';
        }

        if ($counts['sent'] === 0 && $counts['failed'] === 0) {
            return 'Semua pesan pada jadwal yang dipilih sudah pernah terkirim hari ini.';
        }

        return 'Jadwal diproses: ' . (int) ($counts['processed_schedules'] ?? 0)
            . ', terkirim: ' . (int) $counts['sent']
            . ', gagal: ' . (int) $counts['failed']
            . ', dilewati: ' . (int) $counts['skipped']
            . ', tanpa penerima: ' . (int) ($counts['empty_schedules'] ?? 0) . '.';
    }

    protected function normalize_id_list($value)
    {
        if (is_int($value) || is_float($value)) {
            return [(int) $value];
        }

        if (is_string($value)) {
            $value = trim($value);
            if ($value === '') {
                return [];
            }

            $parts = preg_split('/[^0-9]+/', $value);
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

    protected function normalize_send_time($value)
    {
        $value = trim((string) $value);
        return preg_match('/^\d{2}:\d{2}$/', $value) === 1 ? $value : '16:00';
    }

    protected function normalize_date($value)
    {
        $value = trim((string) $value);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : date('Y-m-d');
    }

    protected function normalize_target_phone($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        if (strpos($value, '@') !== false) {
            return strtolower($value);
        }

        return preg_replace('/[^0-9]/', '', $value);
    }

    protected function is_due_to_send($send_time, $scheduled_date)
    {
        $scheduled_timestamp = strtotime($scheduled_date . ' ' . $this->normalize_send_time($send_time) . ':00');
        if ($scheduled_timestamp === false) {
            return false;
        }

        return time() >= $scheduled_timestamp;
    }

    protected function configured_session_device_id()
    {
        $configured = trim((string) (getenv('WA_GATEWAY_DEVICE_ID') ?: ''));
        return $configured !== '' ? $configured : 'tanisync';
    }

    protected function acquire_dispatch_lock($key)
    {
        $key = trim((string) $key);
        if ($key === '') {
            return [
                'success' => false,
                'message' => 'Key lock pengingat kosong.',
            ];
        }

        if (!is_dir($this->lock_dir) && !@mkdir($this->lock_dir, 0755, true) && !is_dir($this->lock_dir)) {
            return [
                'success' => false,
                'message' => 'Direktori lock pengingat tidak bisa dibuat.',
            ];
        }

        $path = $this->lock_dir . DIRECTORY_SEPARATOR . md5($key) . '.lock';
        $handle = @fopen($path, 'c');
        if ($handle === false) {
            return [
                'success' => false,
                'message' => 'File lock pengingat tidak bisa dibuka.',
            ];
        }

        if (!flock($handle, LOCK_EX)) {
            fclose($handle);

            return [
                'success' => false,
                'message' => 'File lock pengingat tidak bisa dikunci.',
            ];
        }

        return [
            'success' => true,
            'handle' => $handle,
        ];
    }

    protected function release_dispatch_lock(array $lock)
    {
        if (empty($lock['handle']) || !is_resource($lock['handle'])) {
            return;
        }

        @flock($lock['handle'], LOCK_UN);
        @fclose($lock['handle']);
    }

    protected function format_indonesian_date($date)
    {
        $timestamp = strtotime((string) $date);
        if ($timestamp === false) {
            return (string) $date;
        }

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $day = (int) date('j', $timestamp);
        $month = $months[(int) date('n', $timestamp)] ?? date('F', $timestamp);
        $year = date('Y', $timestamp);

        return $day . ' ' . $month . ' ' . $year;
    }

    protected function sanitize_ai_text($text)
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }

        $text = preg_replace('/^```(?:text)?\s*/i', '', $text);
        $text = preg_replace('/\s*```$/', '', $text);

        return trim((string) $text);
    }

    protected function call_ai($config, array $messages)
    {
        $base_url = rtrim((string) ($config->api_base_url ?? ''), '/');
        if ($base_url === '' || empty($config->model_name) || empty($config->api_key)) {
            return [
                'success' => false,
                'message' => 'Konfigurasi AI belum lengkap.',
            ];
        }

        $ch = curl_init($base_url . '/chat/completions');
        $payload = json_encode([
            'model' => $config->model_name,
            'messages' => $messages,
            'temperature' => 0.7,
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
            $message = $decoded['error']['message'] ?? $decoded['message'] ?? 'AI tidak mengembalikan pesan yang valid.';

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
}
