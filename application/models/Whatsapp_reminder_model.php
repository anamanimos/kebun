<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Whatsapp_reminder_model extends CI_Model {

    protected $settings_table = 'whatsapp_reminder_settings';
    protected $schedules_table = 'whatsapp_reminder_schedules';
    protected $recipients_table = 'whatsapp_reminder_schedule_recipients';
    protected $logs_table = 'whatsapp_reminder_schedule_logs';
    protected $legacy_recipients_table = 'whatsapp_reminder_recipients';
    protected $legacy_logs_table = 'whatsapp_reminder_logs';

    public function __construct()
    {
        parent::__construct();

        $this->ensure_schema();
        $this->ensure_settings_row();
        $this->migrate_legacy_data();
    }

    public function get_settings()
    {
        $row = $this->ensure_settings_row();

        if (empty($row['dispatch_token'])) {
            $row['dispatch_token'] = $this->generate_dispatch_token();
            $this->db->where('id', (int) $row['id'])->update($this->settings_table, [
                'dispatch_token' => $row['dispatch_token'],
            ]);
        }

        return $row;
    }

    public function get_schedules()
    {
        $rows = $this->db
            ->select('s.*, COUNT(r.user_id) AS recipient_count', false)
            ->from($this->schedules_table . ' s')
            ->join($this->recipients_table . ' r', 'r.schedule_id = s.id', 'left')
            ->group_by('s.id')
            ->order_by('s.send_time', 'ASC')
            ->order_by('s.id', 'ASC')
            ->get()
            ->result_array();

        if (empty($rows)) {
            return [];
        }

        $recipient_map = $this->get_recipient_map(array_map(function ($row) {
            return (int) $row['id'];
        }, $rows));

        foreach ($rows as &$row) {
            $row = $this->normalize_schedule_row($row);
            $row['recipient_ids'] = $recipient_map[$row['id']] ?? [];
            $row['preview_user_id'] = (int) ($row['recipient_ids'][0] ?? 0);
        }
        unset($row);

        return $rows;
    }

    public function get_schedule($schedule_id)
    {
        $schedule_id = (int) $schedule_id;
        if ($schedule_id <= 0) {
            return null;
        }

        $schedules = $this->get_schedules_by_ids([$schedule_id]);
        return $schedules ? $schedules[0] : null;
    }

    public function get_schedules_by_ids(array $schedule_ids)
    {
        $schedule_ids = array_values(array_unique(array_map('intval', array_filter($schedule_ids, function ($id) {
            return (int) $id > 0;
        }))));

        if (empty($schedule_ids)) {
            return [];
        }

        $rows = $this->db
            ->select('s.*, COUNT(r.user_id) AS recipient_count', false)
            ->from($this->schedules_table . ' s')
            ->join($this->recipients_table . ' r', 'r.schedule_id = s.id', 'left')
            ->where_in('s.id', $schedule_ids)
            ->group_by('s.id')
            ->order_by('s.send_time', 'ASC')
            ->order_by('s.id', 'ASC')
            ->get()
            ->result_array();

        if (empty($rows)) {
            return [];
        }

        $recipient_map = $this->get_recipient_map($schedule_ids);

        foreach ($rows as &$row) {
            $row = $this->normalize_schedule_row($row);
            $row['recipient_ids'] = $recipient_map[$row['id']] ?? [];
            $row['preview_user_id'] = (int) ($row['recipient_ids'][0] ?? 0);
        }
        unset($row);

        return $rows;
    }

    public function save_schedule(array $schedule, array $recipient_ids)
    {
        $schedule_id = (int) ($schedule['id'] ?? 0);
        $payload = [
            'title' => trim((string) ($schedule['title'] ?? '')),
            'is_enabled' => !empty($schedule['is_enabled']) ? 1 : 0,
            'send_time' => $this->normalize_send_time($schedule['send_time'] ?? ''),
            'prompt_text' => trim((string) ($schedule['prompt_text'] ?? '')),
        ];

        if ($payload['title'] === '') {
            $payload['title'] = $this->default_title_for_time($payload['send_time']);
        }

        if ($payload['prompt_text'] === '') {
            $payload['prompt_text'] = $this->default_prompt_text();
        }

        $recipient_ids = array_values(array_unique(array_map('intval', array_filter($recipient_ids, function ($id) {
            return (int) $id > 0;
        }))));

        $this->db->trans_start();

        if ($schedule_id > 0 && $this->schedule_exists($schedule_id)) {
            $this->db->where('id', $schedule_id)->update($this->schedules_table, $payload);
        } else {
            $this->db->insert($this->schedules_table, $payload);
            $schedule_id = (int) $this->db->insert_id();
        }

        $this->db->where('schedule_id', $schedule_id)->delete($this->recipients_table);

        if (!empty($recipient_ids)) {
            $rows = [];
            foreach ($recipient_ids as $user_id) {
                $rows[] = [
                    'schedule_id' => $schedule_id,
                    'user_id' => $user_id,
                ];
            }

            $this->db->insert_batch($this->recipients_table, $rows);
        }

        $this->db->trans_complete();

        return $this->db->trans_status() ? $schedule_id : false;
    }

    public function delete_schedule($schedule_id)
    {
        $schedule_id = (int) $schedule_id;
        if ($schedule_id <= 0 || !$this->schedule_exists($schedule_id)) {
            return false;
        }

        $this->db->trans_start();
        $this->db->where('schedule_id', $schedule_id)->delete($this->recipients_table);
        $this->db->where('schedule_id', $schedule_id)->delete($this->logs_table);
        $this->db->where('id', $schedule_id)->delete($this->schedules_table);
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    public function get_selected_users($schedule_id)
    {
        $schedule_id = (int) $schedule_id;
        if ($schedule_id <= 0 || !$this->db->table_exists('users') || !$this->db->table_exists('roles')) {
            return [];
        }

        $this->db->select('u.*, r.slug as role_slug, r.name_role');
        $this->db->from($this->recipients_table . ' wr');
        $this->db->join('users u', 'u.id_user = wr.user_id');
        $this->db->join('roles r', 'r.id_role = u.id_role');
        $this->db->where('wr.schedule_id', $schedule_id);
        $this->db->where('u.status', 'Aktif');
        $this->db->where("TRIM(COALESCE(u.whatsapp_number, '')) <> ''", null, false);
        $this->db->order_by('u.full_name', 'ASC');

        return $this->db->get()->result();
    }

    public function get_log($schedule_id, $scheduled_date, $user_id)
    {
        return $this->db
            ->where('schedule_id', (int) $schedule_id)
            ->where('scheduled_date', $scheduled_date)
            ->where('user_id', (int) $user_id)
            ->get($this->logs_table)
            ->row_array();
    }

    public function upsert_log($schedule_id, $scheduled_date, $user_id, array $data)
    {
        $schedule_id = (int) $schedule_id;
        $scheduled_date = trim((string) $scheduled_date);
        $user_id = (int) $user_id;

        if ($schedule_id <= 0 || $scheduled_date === '' || $user_id <= 0) {
            return false;
        }

        $payload = array_merge([
            'schedule_id' => $schedule_id,
            'scheduled_date' => $scheduled_date,
            'user_id' => $user_id,
        ], $data);

        $existing = $this->get_log($schedule_id, $scheduled_date, $user_id);
        if ($existing) {
            return $this->db
                ->where('id', (int) $existing['id'])
                ->update($this->logs_table, $payload);
        }

        return $this->db->insert($this->logs_table, $payload);
    }

    public function default_prompt_text()
    {
        return 'Tulis pesan WhatsApp ringkasan harian dengan bahasa Indonesia yang hangat, natural, dan tidak kaku. Sebut siapa saja pekerja yang tercatat hari ini, mereka mengerjakan apa, dan bila perlu beri penutup singkat yang ramah. Jangan mengada-ada di luar data.';
    }

    protected function ensure_settings_row()
    {
        $row = $this->db->order_by('id', 'ASC')->get($this->settings_table)->row_array();

        if (!$row) {
            $seed = [
                'dispatch_token' => $this->generate_dispatch_token(),
            ];

            $this->db->insert($this->settings_table, $seed);
            $row = $this->db->order_by('id', 'ASC')->get($this->settings_table)->row_array();
        }

        return $row ?: [
            'id' => 0,
            'dispatch_token' => $this->generate_dispatch_token(),
        ];
    }

    protected function get_recipient_map(array $schedule_ids = [])
    {
        $recipient_map = [];

        if (!$this->db->table_exists($this->recipients_table)) {
            return $recipient_map;
        }

        $this->db->select('schedule_id, user_id');
        $this->db->from($this->recipients_table);

        $schedule_ids = array_values(array_unique(array_map('intval', array_filter($schedule_ids, function ($id) {
            return (int) $id > 0;
        }))));

        if (!empty($schedule_ids)) {
            $this->db->where_in('schedule_id', $schedule_ids);
        }

        $rows = $this->db->order_by('schedule_id', 'ASC')->order_by('user_id', 'ASC')->get()->result();
        foreach ($rows as $row) {
            $map_schedule_id = (int) $row->schedule_id;
            if (!isset($recipient_map[$map_schedule_id])) {
                $recipient_map[$map_schedule_id] = [];
            }

            $recipient_map[$map_schedule_id][] = (int) $row->user_id;
        }

        return $recipient_map;
    }

    protected function normalize_schedule_row(array $row)
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'title' => trim((string) ($row['title'] ?? '')),
            'is_enabled' => !empty($row['is_enabled']) ? 1 : 0,
            'send_time' => $this->normalize_send_time($row['send_time'] ?? ''),
            'prompt_text' => trim((string) ($row['prompt_text'] ?? '')) ?: $this->default_prompt_text(),
            'recipient_count' => (int) ($row['recipient_count'] ?? 0),
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }

    protected function default_title_for_time($send_time)
    {
        return 'Pesan ' . $this->normalize_send_time($send_time);
    }

    protected function schedule_exists($schedule_id)
    {
        return $this->db
            ->where('id', (int) $schedule_id)
            ->count_all_results($this->schedules_table) > 0;
    }

    protected function normalize_send_time($value)
    {
        $value = trim((string) $value);
        if (preg_match('/^\d{2}:\d{2}$/', $value) === 1) {
            return $value;
        }

        return '16:00';
    }

    protected function generate_dispatch_token()
    {
        try {
            return bin2hex(random_bytes(24));
        } catch (Exception $e) {
            return sha1(uniqid('wa-reminder-', true));
        }
    }

    protected function ensure_schema()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `{$this->settings_table}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `dispatch_token` VARCHAR(64) NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        if (!$this->db->field_exists('dispatch_token', $this->settings_table)) {
            $this->db->query("ALTER TABLE `{$this->settings_table}` ADD COLUMN `dispatch_token` VARCHAR(64) NULL AFTER `prompt_text`");
        }

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `{$this->schedules_table}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(150) NOT NULL,
                `is_enabled` TINYINT(1) NOT NULL DEFAULT 1,
                `send_time` CHAR(5) NOT NULL DEFAULT '16:00',
                `prompt_text` TEXT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `{$this->recipients_table}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `schedule_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_whatsapp_schedule_recipient` (`schedule_id`, `user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `{$this->logs_table}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `schedule_id` INT UNSIGNED NOT NULL,
                `scheduled_date` DATE NOT NULL,
                `user_id` INT UNSIGNED NOT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
                `message_text` MEDIUMTEXT NULL,
                `error_message` TEXT NULL,
                `dispatched_at` DATETIME NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_whatsapp_schedule_log` (`schedule_id`, `scheduled_date`, `user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
    }

    protected function migrate_legacy_data()
    {
        if ($this->db->count_all($this->schedules_table) > 0) {
            return;
        }

        if (!$this->db->field_exists('send_time', $this->settings_table)) {
            return;
        }

        $legacy_settings = $this->db->order_by('id', 'ASC')->get($this->settings_table)->row_array();
        if (!$legacy_settings) {
            return;
        }

        $legacy_recipients = [];
        if ($this->db->table_exists($this->legacy_recipients_table)) {
            $recipient_rows = $this->db
                ->select('user_id')
                ->order_by('user_id', 'ASC')
                ->get($this->legacy_recipients_table)
                ->result();

            $legacy_recipients = array_values(array_unique(array_map(function ($row) {
                return (int) $row->user_id;
            }, $recipient_rows)));
        }

        $schedule_id = $this->save_schedule([
            'title' => 'Ringkasan Harian ' . $this->normalize_send_time($legacy_settings['send_time'] ?? '16:00'),
            'is_enabled' => !empty($legacy_settings['is_enabled']) ? 1 : 0,
            'send_time' => $legacy_settings['send_time'] ?? '16:00',
            'prompt_text' => $legacy_settings['prompt_text'] ?? '',
        ], $legacy_recipients);

        if (!$schedule_id || !$this->db->table_exists($this->legacy_logs_table)) {
            return;
        }

        $legacy_logs = $this->db->order_by('id', 'ASC')->get($this->legacy_logs_table)->result_array();
        if (empty($legacy_logs)) {
            return;
        }

        $rows = [];
        foreach ($legacy_logs as $log) {
            $rows[] = [
                'schedule_id' => (int) $schedule_id,
                'scheduled_date' => $log['scheduled_date'],
                'user_id' => (int) $log['user_id'],
                'status' => $log['status'] ?? 'pending',
                'message_text' => $log['message_text'] ?? null,
                'error_message' => $log['error_message'] ?? null,
                'dispatched_at' => $log['dispatched_at'] ?? null,
                'created_at' => $log['created_at'] ?? date('Y-m-d H:i:s'),
                'updated_at' => $log['updated_at'] ?? date('Y-m-d H:i:s'),
            ];
        }

        if (!empty($rows)) {
            $this->db->insert_batch($this->logs_table, $rows);
        }
    }
}
