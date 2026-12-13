<?php
// Run with: php misc/tests/payment_customer_notification.php. No database or SMTP access.
define('BASEPATH', __DIR__);
require __DIR__ . '/../../web_interface/astpp/application/libraries/astpp/paypal_notification.php';

function receipt_check($condition, $message)
{
    if (!$condition) throw new RuntimeException($message);
}

class Common_model
{
    public static $global_config = array('system_config' => array('base_currency' => 'CHF'));
}
class Receipt_result
{
    private $rows;
    public function __construct($rows) { $this->rows = $rows; }
    public function result_array() { return $this->rows; }
    public function row_array() { return $this->rows ? $this->rows[0] : array(); }
}
class Receipt_db
{
    public $db_debug = true, $trans_enabled = true, $payment, $mail = array(), $credited = true, $account_reads = 0;
    private $snapshot;
    public function __construct($method, $mode)
    {
        $stripe = $method === 'Stripe';
        $metadata = array('capture_id' => $stripe ? 'pi_fixture' : 'CAPTURE123', 'portal_payment_id' => 'portal-reference');
        $metadata[$stripe ? 'stripe_payment_intent_id' : 'paypal_order_id'] = $stripe ? 'pi_fixture' : 'ORDER123';
        $metadata[$stripe ? 'stripe_mode' : 'paypal_mode'] = $mode;
        $this->payment = array('id' => 123, 'payment_method' => $method, 'transaction_id' => $metadata['capture_id'],
            'transaction_details' => json_encode($metadata), 'accountid' => 42, 'reseller_id' => 0,
            'actual_amount' => '20.00000', 'user_currency' => 'CHF', 'currency_rate' => '1.00000', 'date' => '2026-12-11 23:30:00');
    }
    public function simple_query($sql)
    {
        if ($sql === 'START TRANSACTION') $this->snapshot = array($this->payment, $this->mail);
        elseif ($sql === 'ROLLBACK') list($this->payment, $this->mail) = $this->snapshot;
        elseif ($sql !== 'COMMIT') throw new RuntimeException('Unexpected transaction SQL');
        return true;
    }
    public function trans_status() { return true; }
    public function affected_rows() { return 1; }
    public function query($sql, $bindings)
    {
        if (strpos($sql, 'information_schema.TABLES') !== false) return new Receipt_result(array_fill(0, 3, array('ENGINE' => 'InnoDB')));
        if (strpos($sql, 'SELECT * FROM payment_transaction') === 0) return new Receipt_result(array($this->payment));
        if (strpos($sql, 'SELECT * FROM accounts') === 0) {
            $this->account_reads++;
            return new Receipt_result(array(array('id' => 42, 'reseller_id' => 0, 'timezone_id' => 1, 'email' => 'customer@example.test')));
        }
        if (strpos($sql, 'SELECT COUNT(*) AS ledger_count') === 0) return new Receipt_result(array(array('ledger_count' => 1, 'amount_matches' => $this->credited ? 1 : 0, 'invalid_rows' => 0)));
        if (strpos($sql, 'SELECT after_balance') === 0) return new Receipt_result(array(array('after_balance' => '70.00000')));
        if (strpos($sql, 'SELECT * FROM default_templates') === 0) return new Receipt_result(array(array('is_email_enable' => '0')));
        if (strpos($sql, 'SELECT timezone_name') === 0 || strpos($sql, 'SELECT t.timezone_name') === 0) return new Receipt_result(array(array('timezone_name' => 'Europe/Zurich')));
        if (strpos($sql, 'SELECT * FROM mail_details') === 0) return new Receipt_result(array($this->mail));
        if (strpos($sql, 'UPDATE mail_details SET status = 3') === 0) $this->mail['status'] = 3;
        elseif (strpos($sql, 'UPDATE mail_details SET status = ?') === 0) $this->mail['status'] = $bindings[0];
        elseif (strpos($sql, 'UPDATE payment_transaction SET transaction_details') === 0) {
            $this->payment['transaction_details'] = $bindings[0];
            $this->payment['date'] = $bindings[1];
        } else throw new RuntimeException('Unexpected SQL: ' . $sql);
        return new Receipt_result(array());
    }
}
class Receipt_loader
{
    public function library($name) {}
}
class Receipt_common
{
    public $rendered = array();
    private $db;
    public function __construct($db) { $this->db = $db; }
    public function mail_to_users($template, $account)
    {
        $this->rendered[] = array('template' => $template, 'account' => $account);
        $this->db->mail = array('id' => 678, 'accountid' => 42, 'template' => $template, 'status' => '1', 'to' => $account['email'], 'from' => 'billing@example.test');
        return 678;
    }
}
class Receipt_email
{
    public $email = false, $smtp = 0, $sends = 0, $succeed = true;
    public function get_email_settings($reseller, $options) {}
    public function send_notifications_email($unused, $mail, $a, $b, $c, $d, $e) { $this->sends++; return $this->succeed; }
}
function &get_instance() { global $receipt_ci; return $receipt_ci; }
function receipt_fixture($method = 'Stripe', $mode = 'live')
{
    global $receipt_ci;
    $db = new Receipt_db($method, $mode);
    $receipt_ci = (object) array('db' => $db, 'load' => new Receipt_loader(), 'common' => new Receipt_common($db), 'email_lib' => new Receipt_email());
    return array(new Paypal_notification(), $receipt_ci);
}

foreach (array('Paypal', 'Stripe') as $method) foreach (array('live', 'sandbox') as $mode) {
    list($sender, $ci) = receipt_fixture($method, $mode);
    $result = $sender->send(123);
    receipt_check($result['body']['status'] === 'sent', $method . ' receipt failed');
    receipt_check($ci->common->rendered[0]['template'] === 'account_refilled', 'Wrong template');
    $account = $ci->common->rendered[0]['account'];
    receipt_check($account['notes'] === 'Via ' . ($method === 'Stripe' ? 'Credit card' : $method) . ' on 2026-12-12', 'Wrong provider or customer-local date');
    receipt_check($account['refill_amount'] === '20.00000' && $account['balance'] === '70.00000', 'Wrong receipt amounts');
    receipt_check($ci->db->mail['to'] === 'customer@example.test', 'Recipient must come from the account');
    receipt_check($ci->db->payment['date'] === '2026-12-11 23:30:00', 'Accounting date changed');
    receipt_check($sender->send(123)['body']['status'] === 'already_handled' && $ci->email_lib->sends === 1, 'Duplicate send');
}

foreach (array('visa' => 'VISA', 'amex' => 'American Express', 'unknown' => 'Credit card', '<script>' => 'Credit card') as $brand => $label) {
    list($sender, $ci) = receipt_fixture();
    $metadata = json_decode($ci->db->payment['transaction_details']);
    $metadata->stripe_card_brand = $brand;
    $ci->db->payment['transaction_details'] = json_encode($metadata);
    receipt_check($sender->send(123)['body']['status'] === 'sent', 'Branded receipt failed');
    receipt_check($ci->common->rendered[0]['account']['notes'] === 'Via ' . $label . ' on 2026-12-12', 'Wrong card label');
    receipt_check(json_decode($ci->db->payment['transaction_details'])->notes === 'Via ' . $label . ' on 2026-12-12', 'Stored note lost card label');
    receipt_check($ci->db->payment['payment_method'] === 'Stripe', 'Accounting method changed');
}

foreach (array('transaction', 'intent', 'mode', 'missing', 'uncredited', 'unsupported') as $failure) {
    list($sender, $ci) = receipt_fixture();
    $metadata = json_decode($ci->db->payment['transaction_details']);
    if ($failure === 'transaction') $ci->db->payment['transaction_id'] = 'pi_other';
    if ($failure === 'intent') $metadata->stripe_payment_intent_id = 'pi_other';
    if ($failure === 'mode') $metadata->stripe_mode = 'invalid';
    if ($failure === 'missing') unset($metadata->stripe_payment_intent_id);
    if ($failure === 'uncredited') $ci->db->credited = false;
    if ($failure === 'unsupported') $ci->db->payment['payment_method'] = 'Bank';
    $ci->db->payment['transaction_details'] = json_encode($metadata);
    receipt_check($sender->send(123)['body']['code'] === ($failure === 'uncredited' ? 'payment_not_credited' : ($failure === 'unsupported' ? 'invalid_paypal_payment' : 'invalid_stripe_payment')), 'Invalid payment accepted: ' . $failure);
    receipt_check($ci->email_lib->sends === 0 && !$ci->common->rendered, 'Invalid payment generated mail');
    if ($failure !== 'uncredited') receipt_check($ci->db->account_reads === 0, 'Invalid provider terms reached account lookup');
}

foreach (array('sending', 'sent', 'failed') as $state) {
    list($sender, $ci) = receipt_fixture();
    $metadata = json_decode($ci->db->payment['transaction_details']);
    $metadata->paypal_notification = (object) array('state' => $state, 'mail_id' => 678);
    $ci->db->payment['transaction_details'] = json_encode($metadata);
    receipt_check($sender->send(123)['body']['status'] === 'already_handled' && $ci->email_lib->sends === 0, 'Terminal marker resent');
}
list($sender, $ci) = receipt_fixture();
$ci->email_lib->succeed = false;
receipt_check($sender->send(123)['body']['code'] === 'smtp_failed', 'SMTP failure missing');
receipt_check($sender->send(123)['body']['notification_state'] === 'failed' && $ci->email_lib->sends === 1, 'Failed send retried');
receipt_check($ci->db->payment['actual_amount'] === '20.00000', 'SMTP failure altered payment');
echo "PASS: PayPal and Stripe customer receipts, validation, account recipient, local date, duplicate and SMTP-failure protection.\n";
