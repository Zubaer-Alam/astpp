<?php
// Run with: php misc/tests/company_email_copy.php. No database or SMTP access.
define('BASEPATH', __DIR__);
define('FCPATH', realpath(__DIR__ . '/../../web_interface/astpp') . '/');
define('FOPEN_READ', 'rb');
require __DIR__ . '/../../web_interface/astpp/system/libraries/Email.php';
require __DIR__ . '/../../web_interface/astpp/application/libraries/astpp/email_lib.php';

function copy_check($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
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
class Copy_loader {
    function view($view, $variables, $return) {
        copy_check($view === 'emails/wrapper' && $return === true, 'Render the shared wrapper as a string');
        extract($variables);
        ob_start();
        require FCPATH . 'application/views/' . $view . '.php';
        return ob_get_clean();
    }
}
class Copy_sender extends CI_Email {
    public $sent = array(), $bodies = array(), $mime = array();
    function __construct() { $this->clear(true); }
    public function send() {
        $this->sent[] = $this->_headers;
        $this->bodies[] = $this->_body;
        $this->_build_message();
        $this->mime[] = $this->_finalbody;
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
$ci = (object) array('email' => new Copy_sender(), 'db_model' => new Copy_db(), 'common' => new Copy_common(), 'load' => new Copy_loader());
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
        $body = $ci->email->bodies[$before];
        $mime = $ci->email->mime[$before];
        copy_check(substr_count($body, '<!doctype html>') === 1 && substr_count($body, '<h1') === 1, 'Frame each email once');
        copy_check(strpos($body, 'cid:mail-logo.png@astpp.local') !== false && strpos($body, 'src="https:') === false, 'Use an embedded logo, not a remote image');
        copy_check(strpos($mime, 'Content-ID: <mail-logo.png@astpp.local>') !== false, 'Emit the matching image Content-ID');
        copy_check(strpos($mime, 'Content-Disposition: inline;') !== false, 'Send the logo inline');
        copy_check(strpos(preg_replace('/\s+/', '', $mime), base64_encode(file_get_contents(FCPATH . 'assets/images/mail-logo.png'))) !== false, 'Embed the exact PNG bytes');
        $contact = trim($ci->db_model->profile);
        copy_check((strpos($body, 'mailto:' . $contact) !== false) === (bool) filter_var($contact, FILTER_VALIDATE_EMAIL), 'Footer uses only a valid invoice company address');
        copy_check($library->message === 'Receipt', 'Do not store the wrapper in the original message');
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
copy_check(strpos(end($ci->email->bodies), 'mailto:reseller@example.test') !== false, 'Footer uses the selected reseller profile');

$details['subject'] = 'Receipt <unsafe>';
$details['body'] = "<table><tr><td>Via UBS on 2026-12-22</td></tr></table>\nNext line";
$ci->email->attach(__FILE__);
$library->send_notifications_email('', $details, '', '', 1, 0, 1);
$body = end($ci->email->bodies);
$mime = end($ci->email->mime);
copy_check(strpos($body, 'Receipt &lt;unsafe&gt;') !== false, 'Escape the heading');
copy_check(strpos($body, '<table><tr><td>Via UBS on 2026-12-22</td></tr></table>') !== false && strpos($body, '<br />') !== false, 'Preserve body HTML, booking notes and line breaks');
copy_check(substr_count($mime, 'Content-ID:') === 1 && strpos($mime, 'Content-Disposition: attachment;') !== false, 'Ordinary attachments do not get an inline Content-ID');
copy_check(strpos(preg_replace('/\s+/', '', $mime), base64_encode(file_get_contents(__FILE__))) !== false, 'Preserve ordinary attachment bytes');
copy_check(!$ci->email->_attach_name, 'Clear attachments after sending');

$details['body'] = '<!doctype html><html><body>Custom full-page template</body></html>';
$library->send_notifications_email('', $details, '', '', 1, 0, 1);
copy_check(end($ci->email->bodies) === $details['body'], 'Do not double-wrap full-page templates');
copy_check(strpos(end($ci->email->mime), 'Content-ID:') === false, 'Do not leak the logo into the next custom email');

$fallback = $ci->load->view('emails/wrapper', array('subject' => 'Receipt', 'body' => 'Received',
    'company_name' => 'Company & name', 'logo_cid' => '', 'contact_email' => ''), true);
copy_check(strpos($fallback, '<img') === false && strpos($fallback, 'Company &amp; name') !== false, 'Missing logo falls back to escaped company text');

echo "PASS: company copies, framed emails, invoice footer, embedded PNG, ordinary attachments and full-page templates.\n";
