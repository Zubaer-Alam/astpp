<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

class Payment_notifications extends CI_Controller
{
    public function _remap($method, $params = array())
    {
        ini_set('display_errors', '0');
        if ($method !== 'paypal' || $params) return $this->reply(404, array('status' => 'error', 'code' => 'not_found'));
        if (!in_array(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', array('127.0.0.1', '::1'), true)
            || !empty($_SERVER['HTTP_FORWARDED']) || !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $this->reply(403, array('status' => 'error', 'code' => 'localhost_only'));
        }
        if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->output->set_header('Allow: POST');
            return $this->reply(405, array('status' => 'error', 'code' => 'post_required'));
        }
        $secret = $this->config->item('paypal_notification_secret');
        if (!is_string($secret) || strlen($secret) < 32) {
            return $this->reply(503, array('status' => 'error', 'code' => 'notification_not_configured'));
        }
        $authorization = isset($_SERVER['HTTP_AUTHORIZATION']) ? $_SERVER['HTTP_AUTHORIZATION'] :
            (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) ? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] : '');
        if (!is_string($authorization) || !preg_match('/^Bearer[ \t]+(\S+)$/iD', trim($authorization), $match)
            || !hash_equals($secret, $match[1])) {
            $this->output->set_header('WWW-Authenticate: Bearer');
            return $this->reply(401, array('status' => 'error', 'code' => 'unauthorized'));
        }
        $content_type = isset($_SERVER['CONTENT_TYPE']) ? strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'])[0])) : '';
        if ($content_type !== 'application/json') return $this->reply(415, array('status' => 'error', 'code' => 'json_required'));
        $raw = file_get_contents('php://input', false, null, 0, 4097);
        if ($raw === false || strlen($raw) > 4096) return $this->reply(413, array('status' => 'error', 'code' => 'request_too_large'));
        $body = json_decode($raw);
        if (!is_object($body) || count(get_object_vars($body)) !== 1 || !isset($body->payment_id)
            || !is_int($body->payment_id) || $body->payment_id < 1 || $body->payment_id > 2147483647) {
            return $this->reply(400, array('status' => 'error', 'code' => 'invalid_request'));
        }
        $level = ob_get_level();
        ob_start();
        try {
            $this->load->library('astpp/paypal_notification');
            $result = $this->paypal_notification->send($body->payment_id);
            return $this->reply($result['http'], $result['body']);
        } catch (Throwable $exception) {
            return $this->reply(503, array('status' => 'error', 'code' => 'notification_unavailable', 'payment_id' => $body->payment_id));
        } finally {
            while (ob_get_level() > $level) ob_end_clean();
        }
    }

    private function reply($status, $body)
    {
        $this->output->set_status_header($status)->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store')->set_output(json_encode($body));
    }
}
