<?php
// Run with: php misc/tests/company_email_copy.php. No database or SMTP access.
define('BASEPATH', __DIR__);
require __DIR__ . '/../../web_interface/astpp/system/libraries/Email.php';
require __DIR__ . '/../../web_interface/astpp/application/libraries/astpp/email_lib.php';

function copy_check($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
function log_message($level, $message) {}
class Common_model {
    public static $global_config = array('system_config' => array('mail_log' => ''));
}
class Copy_result {
    private $data;
    function __construct($data) { $this->data = $data; }
    function first_row() { return $this->data; }
    function result_array() { return $this->data; }
}
class Copy_db {
    public $profile = 'company@example.test', $enabled = '0', $profile_ids = array();
    function getSelect($select, $table, $where) {
        if ($table === 'invoice_conf') {
            $this->profile_ids[] = $where['accountid'];
            return new Copy_result((object) array('emailaddress' => $this->profile,
                'website_title' => 'Company', 'company_name' => 'Company'));
        }
        return new Copy_result(array(array('name' => 'email', 'value' => $this->enabled),
            array('name' => 'smtp', 'value' => '0')));
    }
}
class Copy_common {
    public $cc = '';
    function get_field_name($field, $table, $where) { return $field === 'cc' ? $this->cc : 1; }
}
class Copy_sender extends CI_Email {
    public $sent = array();
    function __construct() { $this->clear(true); }
    public function send() {
        $this->sent[] = $this->_headers;
        return true;
    }
    public function print_debugger_email($data = '', $log_path = '') {}
    public function sms_body($body) {}
    public function to_number($number) {}
}
class Copy_library extends email_lib {
    function __construct($ci) { $this->CI = $ci; }
    function get_smtp_details() {}
    function update_mail_history($id, $email_status = '', $sms_status = '', $alert_status = '', $type = '') {}
}
$ci = (object) array('email' => new Copy_sender(), 'db_model' => new Copy_db(), 'common' => new Copy_common());
$library = new Copy_library($ci);
$details = array('history_id' => 1, 'reseller_id' => 0, 'template' => 'account_refilled',
    'body' => 'Receipt', 'from' => 'sender@example.test', 'sms_body' => '', 'to_number' => '',
    'to' => 'customer@example.test', 'subject' => 'Receipt', 'accountid' => 42);
foreach (array('notifications', 'legacy') as $path) {
    foreach (array(
        array(' company@example.test ', 'customer@example.test', '', true),
        array('', 'customer@example.test', '', false),
        array('invalid', 'customer@example.test', '', false),
        array("bad@example.test\r\nBcc: other@example.test", 'customer@example.test', '', false),
        array('company@example.test', 'Company <COMPANY@example.test>', '', false),
        array('company@example.test', 'customer@example.test, COMPANY@example.test', '', false),
        array('company@example.test', array('customer@example.test', 'COMPANY@example.test'), '', false),
        array('company@example.test', 'customer@example.test', 'company@example.test', $path === 'legacy')
    ) as $case) {
        list($ci->db_model->profile, $details['to'], $ci->common->cc, $expect_copy) = $case;
        $ci->email->clear(true);
        $before = count($ci->email->sent);
        if ($path === 'notifications') $library->send_notifications_email('', $details, '', '', 1, 0, 1);
        else $library->send_mail('', $details, '', '', 1, 0, 1);
        copy_check(count($ci->email->sent) === $before + 1, 'Customer email must still send');
        $headers = $ci->email->sent[$before];
        copy_check(isset($headers['Bcc']) === $expect_copy, $path . ': incorrect BCC recipients');
        if ($expect_copy) copy_check($headers['Bcc'] === 'company@example.test', 'Use trimmed profile email');
        copy_check(strpos($headers['Subject'], 'Receipt') !== false, 'Preserve customer subject');
    }
    $ci->db_model->enabled = '1';
    $before = count($ci->email->sent);
    if ($path === 'notifications') $library->send_notifications_email('', $details, '', '', 1, 0, 1);
    else $library->send_mail('', $details, '', '', 1, 0, 1);
    copy_check(count($ci->email->sent) === $before, 'Disabled notifications must not send');
    $ci->db_model->enabled = '0';
}
$details['reseller_id'] = 7;
$details['to'] = 'customer@example.test';
$ci->common->cc = '';
$ci->db_model->profile = 'reseller@example.test';
$library->send_notifications_email('', $details, '', '', 1, 0, 1);
copy_check(end($ci->db_model->profile_ids) === 7, 'Use existing reseller profile selection');
$last = end($ci->email->sent);
copy_check($last['Bcc'] === 'reseller@example.test', 'Do not reuse previous company address');
echo "Company email copy checks passed.\n";
