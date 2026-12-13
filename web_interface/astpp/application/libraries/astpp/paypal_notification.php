<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

class Paypal_notification_error extends RuntimeException {}

class Paypal_notification
{
    protected $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->library('astpp/common');
        $this->CI->load->library('astpp/email_lib');
    }

    public function send($payment_id)
    {
        $db = $this->CI->db;
        $debug = $db->db_debug;
        $db->db_debug = false;
        $open = false;
        $claimed = false;
        $mail_id = null;
        try {
            // Both the mail and the marker must participate in the same transaction.
            $engines = $this->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('payment_transaction','mail_details','invoice_details')")->result_array();
            if (count($engines) !== 3) $this->fail('transaction_support_required', 503);
            foreach ($engines as $engine) {
                if (strcasecmp($engine['ENGINE'], 'InnoDB') !== 0) $this->fail('transaction_support_required', 503);
            }
            // The legacy driver's trans_* methods ignore database command failures.
            if (!$db->trans_enabled || $db->simple_query('START TRANSACTION') === false) $this->fail('notification_unavailable', 503);
            $open = true;
            $payment = $this->query('SELECT * FROM payment_transaction WHERE id = ? FOR UPDATE', array($payment_id))->row_array();
            if (!$payment) $this->fail('payment_not_found', 404);
            $metadata = $this->metadata($payment);
            if (property_exists($metadata, 'paypal_notification')) {
                $notification = $metadata->paypal_notification;
                if (!is_object($notification) || !isset($notification->state, $notification->mail_id)
                    || !in_array($notification->state, array('sending', 'sent', 'failed'), true)
                    || !is_int($notification->mail_id) || $notification->mail_id < 1) {
                    $this->fail('invalid_notification_state', 409);
                }
                if ($db->simple_query('ROLLBACK') === false) $this->fail('notification_unavailable', 503);
                $open = false;
                return array('http' => 200, 'body' => array('status' => 'already_handled', 'payment_id' => $payment_id,
                    'mail_id' => $notification->mail_id, 'notification_state' => $notification->state));
            }
            $stripe = strcasecmp($payment['payment_method'], 'Stripe') === 0;
            $reference = $stripe ? 'stripe_payment_intent_id' : 'paypal_order_id';
            $mode = $stripe ? 'stripe_mode' : 'paypal_mode';
            if ((!$stripe && strcasecmp($payment['payment_method'], 'Paypal') !== 0) || !isset($metadata->capture_id, $metadata->portal_payment_id, $metadata->$reference, $metadata->$mode)
                || !is_string($metadata->capture_id) || $metadata->capture_id === '' || $metadata->capture_id !== $payment['transaction_id']
                || !is_string($metadata->portal_payment_id) || $metadata->portal_payment_id === ''
                || !is_string($metadata->$reference) || $metadata->$reference === ''
                || ($stripe && (!preg_match('/^pi_[A-Za-z0-9_]{1,250}$/D', $metadata->$reference) || $metadata->$reference !== $metadata->capture_id))
                || !in_array($metadata->$mode, array('live', 'sandbox'), true)
                || !preg_match('/^\d+(?:\.\d{1,5})?$/D', (string) $payment['actual_amount'])) {
                $this->fail($stripe ? 'invalid_stripe_payment' : 'invalid_paypal_payment', 409);
            }
            $account = $this->query('SELECT * FROM accounts WHERE id = ? AND type = 0 AND status = 0 AND deleted = 0', array($payment['accountid']))->row_array();
            if (!$account || (int) $account['reseller_id'] !== (int) $payment['reseller_id']) $this->fail('account_not_eligible', 409);
            $base_currency = Common_model::$global_config['system_config']['base_currency'];
            $ledger = $this->query("SELECT COUNT(*) AS ledger_count,
                COALESCE(SUM(credit), 0) = CAST(? AS DECIMAL(20,5)) AND CAST(? AS DECIMAL(20,5)) > 0 AS amount_matches,
                COALESCE(SUM(CASE WHEN accountid <> ? OR debit <> 0 OR credit <= 0 OR is_tax <> 0
                    OR charge_type NOT IN ('REFILL','INVPAY') OR base_currency <> ?
                    OR account_currency <> ? OR exchange_rate <> ? THEN 1 ELSE 0 END), 0) AS invalid_rows
                FROM invoice_details WHERE payment_id = ?", array($payment['actual_amount'], $payment['actual_amount'],
                $payment['accountid'], $base_currency, $payment['user_currency'], $payment['currency_rate'], $payment_id))->row_array();
            if (!$ledger || (int) $ledger['ledger_count'] < 1 || (int) $ledger['amount_matches'] !== 1 || (int) $ledger['invalid_rows'] !== 0) {
                $this->fail('payment_not_credited', 409);
            }
            $last_credit = $this->query('SELECT after_balance FROM invoice_details WHERE payment_id = ? ORDER BY id DESC LIMIT 1', array($payment_id))->row_array();
            if (!$last_credit || !preg_match('/^-?\d+(?:\.\d{1,5})?$/D', $last_credit['after_balance'])) $this->fail('invalid_ledger_balance', 409);
            // This is the same template selection used by common::mail_to_users().
            $template = $this->query('SELECT * FROM default_templates WHERE name = ?', array('account_refilled'))->row_array();
            if (!$template) $this->fail('notification_template_missing', 409);
            if ((string) $template['is_email_enable'] !== '0') $this->fail('notification_disabled', 409);
            $this->CI->email_lib->get_email_settings((int) $account['reseller_id'], array('template' => 'account_refilled'));
            if ($this->CI->email_lib->email || $this->CI->email_lib->smtp != 0) $this->fail('notification_disabled', 409);

            $brands = array('visa' => 'VISA', 'mastercard' => 'Mastercard', 'amex' => 'American Express', 'discover' => 'Discover', 'diners' => 'Diners Club', 'jcb' => 'JCB', 'unionpay' => 'UnionPay');
            $brand = isset($metadata->stripe_card_brand) && is_string($metadata->stripe_card_brand) ? $metadata->stripe_card_brand : '';
            $metadata->notes = 'Via ' . ($stripe ? (isset($brands[$brand]) ? $brands[$brand] : 'Credit card') : 'Paypal') . ' on ' . $this->payment_date($payment, $account);
            $account['refill_amount'] = $payment['actual_amount'];
            $account['balance'] = $last_credit['after_balance'];
            $account['notes'] = $metadata->notes;
            $mail_id = $this->CI->common->mail_to_users('account_refilled', $account);
            if (is_bool($mail_id) || !ctype_digit((string) $mail_id) || (int) $mail_id < 1 || !$db->trans_status()) $this->fail('notification_unavailable', 503);
            $mail_id = (int) $mail_id;
            $mail = $this->query('SELECT * FROM mail_details WHERE id = ?', array($mail_id))->row_array();
            if (!$mail || (int) $mail['accountid'] !== (int) $payment['accountid'] || $mail['template'] !== 'account_refilled'
                || (string) $mail['status'] !== '1' || !$this->addresses($mail['to']) || !$this->addresses($mail['from'])) {
                $this->fail('invalid_notification_mail', 409);
            }
            // The ordinary worker selects status 1 only; 3 is reserved for this direct attempt.
            $this->query('UPDATE mail_details SET status = 3 WHERE id = ? AND status = 1', array($mail_id));
            if ($db->affected_rows() !== 1) $this->fail('notification_unavailable', 503);
            // Keep the legacy marker for both providers so duplicate protection stays unchanged.
            $metadata->paypal_notification = (object) array('state' => 'sending', 'mail_id' => $mail_id, 'started_at' => gmdate('c'));
            $this->save_metadata($payment, $metadata);
            if (!$db->trans_status() || $db->simple_query('COMMIT') === false) $this->fail('notification_unavailable', 503);
            $open = false;
            $claimed = true;

            $mail['history_id'] = $mail_id;
            try {
                $sent = $this->CI->email_lib->send_notifications_email('', $mail, '', '', 1, 0, 1) === true;
            } catch (Throwable $exception) {
                $sent = false;
            }
            if ($db->simple_query('START TRANSACTION') === false) $this->fail('notification_state_unconfirmed', 503);
            $open = true;
            $payment = $this->query('SELECT * FROM payment_transaction WHERE id = ? FOR UPDATE', array($payment_id))->row_array();
            if (!$payment) $this->fail('notification_state_unconfirmed', 503);
            $metadata = $this->metadata($payment);
            if (!isset($metadata->paypal_notification->state, $metadata->paypal_notification->mail_id)
                || $metadata->paypal_notification->state !== 'sending' || $metadata->paypal_notification->mail_id !== $mail_id) {
                $this->fail('notification_state_unconfirmed', 503);
            }
            $metadata->paypal_notification->state = $sent ? 'sent' : 'failed';
            $metadata->paypal_notification->finished_at = gmdate('c');
            $this->save_metadata($payment, $metadata);
            $this->query('UPDATE mail_details SET status = ? WHERE id = ? AND status = 3', array($sent ? 0 : 2, $mail_id));
            if ($db->affected_rows() !== 1 || !$db->trans_status() || $db->simple_query('COMMIT') === false) $this->fail('notification_state_unconfirmed', 503);
            $open = false;
            if (!$sent) return $this->result(502, 'smtp_failed', $payment_id, $mail_id);
            return array('http' => 200, 'body' => array('status' => 'sent', 'payment_id' => $payment_id, 'mail_id' => $mail_id));
        } catch (Throwable $exception) {
            if ($open) {
                try { $db->simple_query('ROLLBACK'); } catch (Throwable $rollback_error) {}
            }
            if ($claimed) return $this->result(503, 'notification_state_unconfirmed', $payment_id, $mail_id);
            $known = $exception instanceof Paypal_notification_error;
            return $this->result($known ? $exception->getCode() : 503,
                $known ? $exception->getMessage() : 'notification_unavailable', $payment_id, null);
        } finally {
            $db->db_debug = $debug;
        }
    }

    private function query($sql, $bindings = array())
    {
        $result = $this->CI->db->query($sql, $bindings);
        if ($result === false) $this->fail('notification_unavailable', 503);
        return $result;
    }

    private function metadata($payment)
    {
        $metadata = json_decode($payment['transaction_details']);
        if (!is_object($metadata)) $this->fail('invalid_payment_metadata', 409);
        return $metadata;
    }

    private function save_metadata($payment, $metadata)
    {
        $encoded = json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) $this->fail('invalid_payment_metadata', 409);
        // payment_transaction.date has ON UPDATE CURRENT_TIMESTAMP: retain its accounting date.
        $this->query('UPDATE payment_transaction SET transaction_details = ?, date = ? WHERE id = ?', array($encoded, $payment['date'], $payment['id']));
        if ($this->CI->db->affected_rows() !== 1) $this->fail('notification_unavailable', 503);
    }

    private function addresses($value)
    {
        if (!is_string($value) || trim($value) === '' || preg_match('/[\r\n]/', $value)) return false;
        foreach (explode(',', $value) as $address) {
            if (!filter_var(trim($address), FILTER_VALIDATE_EMAIL)) return false;
        }
        return true;
    }

    private function payment_date($payment, $account)
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $payment['date'], new DateTimeZone('UTC'));
        if (!$date || $date->format('Y-m-d H:i:s') !== $payment['date']) $this->fail('invalid_payment_date', 409);
        $timezone = $this->query('SELECT timezone_name FROM timezone WHERE id = ?', array($account['timezone_id']))->row_array();
        $fallback = $this->query("SELECT t.timezone_name FROM `system` s LEFT JOIN timezone t ON t.id = CAST(s.value AS UNSIGNED) WHERE s.name = 'default_timezone' AND s.reseller_id = 0 ORDER BY s.id DESC LIMIT 1")->row_array();
        foreach (array(isset($timezone['timezone_name']) ? $timezone['timezone_name'] : '', isset($fallback['timezone_name']) ? $fallback['timezone_name'] : '', 'UTC') as $name) {
            try {
                if ($name !== '') return $date->setTimezone(new DateTimeZone($name))->format('Y-m-d');
            } catch (Exception $exception) {}
        }
    }

    private function fail($code, $http)
    {
        throw new Paypal_notification_error($code, $http);
    }

    private function result($http, $code, $payment_id, $mail_id)
    {
        $body = array('status' => 'error', 'code' => $code, 'payment_id' => $payment_id);
        if ($mail_id !== null) $body['mail_id'] = $mail_id;
        return array('http' => $http, 'body' => $body);
    }
}
