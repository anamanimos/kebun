<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Chat_history_model extends CI_Model {

    protected $table = 'chat_history';

    public function __construct()
    {
        parent::__construct();

        $this->ensure_schema();
    }

    public function get_user_history($user_id, $limit = 10, $source = null) {
        $this->db->where('user_id', $user_id);
        if ($source !== null && $source !== '') {
            $this->db->where('source', $source);
        }
        $this->db->order_by('id', 'DESC');
        $this->db->limit($limit);
        $result = $this->db->get($this->table)->result();
        return array_reverse($result);
    }

    public function get_global_context($limit = 10, $exclude_user_id = null, $exclude_source = null, $exclude_channel_key = null) {
        if ($exclude_user_id) {
            $this->db->where('user_id !=', $exclude_user_id);
        }

        if ($exclude_source !== null && $exclude_channel_key !== null && $exclude_channel_key !== '') {
            $this->db->group_start();
            $this->db->where('source !=', $exclude_source);
            $this->db->or_group_start();
            $this->db->where('source', $exclude_source);
            $this->db->where('channel_key !=', $exclude_channel_key);
            $this->db->group_end();
            $this->db->group_end();
        }

        $this->db->order_by('created_at', 'DESC');
        $this->db->limit($limit);
        $result = $this->db->get($this->table)->result();
        return array_reverse($result);
    }

    public function add($data) {
        $data['user_id'] = isset($data['user_id']) ? (int) $data['user_id'] : 0;
        $data['source'] = isset($data['source']) ? trim((string) $data['source']) : 'web';
        $data['channel_key'] = isset($data['channel_key']) ? trim((string) $data['channel_key']) : null;
        $data['contact_name'] = isset($data['contact_name']) ? trim((string) $data['contact_name']) : null;
        $data['external_message_id'] = isset($data['external_message_id']) ? trim((string) $data['external_message_id']) : null;

        return $this->db->insert($this->table, $data);
    }

    public function clear($user_id, $source = null) {
        $this->db->where('user_id', $user_id);
        if ($source !== null && $source !== '') {
            $this->db->where('source', $source);
        }

        return $this->db->delete($this->table);
    }

    public function get_thread_history($source, $channel_key, $limit = 12)
    {
        $source = trim((string) $source);
        $channel_key = trim((string) $channel_key);

        if ($source === '' || $channel_key === '') {
            return [];
        }

        $this->db->where('source', $source);
        $this->db->where('channel_key', $channel_key);
        $this->db->order_by('id', 'DESC');
        $this->db->limit($limit);

        $result = $this->db->get($this->table)->result();
        return array_reverse($result);
    }

    public function get_cross_platform_user_history($user_id, $limit = 10, $exclude_source = null, $exclude_channel_key = null)
    {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return [];
        }

        $this->db->where('user_id', $user_id);

        if ($exclude_source !== null && $exclude_channel_key !== null && $exclude_channel_key !== '') {
            $this->db->group_start();
            $this->db->where('source !=', $exclude_source);
            $this->db->or_group_start();
            $this->db->where('source', $exclude_source);
            $this->db->where('channel_key !=', $exclude_channel_key);
            $this->db->group_end();
            $this->db->group_end();
        }

        $this->db->order_by('id', 'DESC');
        $this->db->limit($limit);

        $result = $this->db->get($this->table)->result();
        return array_reverse($result);
    }

    public function get_latest_pending_report($source, $channel_key, $limit = 30)
    {
        $history = array_reverse($this->get_thread_history($source, $channel_key, $limit));

        foreach ($history as $item) {
            if ($item->role !== 'assistant') {
                continue;
            }

            $parsed = json_decode($item->content, true);
            if (!is_array($parsed)) {
                continue;
            }

            $report_state = $parsed['meta']['report_state'] ?? '';
            if (in_array($report_state, ['saved', 'cancelled'], true)) {
                return null;
            }

            if (($parsed['type'] ?? '') === 'report' && isset($parsed['data']) && is_array($parsed['data'])) {
                return $parsed['data'];
            }
        }

        return null;
    }

    public function message_exists($source, $external_message_id)
    {
        $source = trim((string) $source);
        $external_message_id = trim((string) $external_message_id);

        if ($source === '' || $external_message_id === '') {
            return false;
        }

        return $this->db
            ->where('source', $source)
            ->where('external_message_id', $external_message_id)
            ->count_all_results($this->table) > 0;
    }

    protected function ensure_schema()
    {
        if (!$this->db->table_exists($this->table)) {
            return;
        }

        $fields = array_column($this->db->query('SHOW COLUMNS FROM `' . $this->table . '`')->result_array(), 'Field');
        if (!in_array('channel_key', $fields, true)) {
            $this->db->query('ALTER TABLE `' . $this->table . '` ADD COLUMN `channel_key` VARCHAR(191) NULL AFTER `source`');
        }
        if (!in_array('contact_name', $fields, true)) {
            $this->db->query('ALTER TABLE `' . $this->table . '` ADD COLUMN `contact_name` VARCHAR(191) NULL AFTER `channel_key`');
        }
        if (!in_array('external_message_id', $fields, true)) {
            $this->db->query('ALTER TABLE `' . $this->table . '` ADD COLUMN `external_message_id` VARCHAR(191) NULL AFTER `contact_name`');
        }

        $indexes = array_column($this->db->query('SHOW INDEX FROM `' . $this->table . '`')->result_array(), 'Key_name');
        if (!in_array('idx_chat_history_source_channel_created', $indexes, true)) {
            $this->db->query('ALTER TABLE `' . $this->table . '` ADD INDEX `idx_chat_history_source_channel_created` (`source`, `channel_key`, `created_at`)');
        }
        if (!in_array('idx_chat_history_user_created', $indexes, true)) {
            $this->db->query('ALTER TABLE `' . $this->table . '` ADD INDEX `idx_chat_history_user_created` (`user_id`, `created_at`)');
        }
        if (!in_array('idx_chat_history_source_external_message', $indexes, true)) {
            $this->db->query('ALTER TABLE `' . $this->table . '` ADD INDEX `idx_chat_history_source_external_message` (`source`, `external_message_id`)');
        }
    }
}
