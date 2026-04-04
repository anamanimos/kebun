<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Whatsapp_reminder extends CI_Controller {

    public function __construct()
    {
        parent::__construct();

        $this->load->library('Whatsapp_reminder_service');
    }

    public function dispatch()
    {
        $settings = $this->whatsapp_reminder_service->get_settings();
        $token = trim((string) ($this->input->get('token', true) ?: $this->input->post('token', true)));

        if ($token === '' || !hash_equals((string) ($settings['dispatch_token'] ?? ''), $token)) {
            return $this->respond_json([
                'status' => 'error',
                'message' => 'Token pengingat WhatsApp tidak valid.',
            ], 403);
        }

        $result = $this->whatsapp_reminder_service->dispatch_due();

        return $this->respond_json([
            'status' => $result['success'] ? 'success' : 'error',
            'dispatch_status' => $result['status'] ?? 'processed',
            'message' => $result['message'],
            'data' => $result['data'] ?? [],
        ], $result['success'] ? 200 : 500);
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
