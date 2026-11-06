<?php
if (! defined('BASEPATH'))
    exit('No direct script access allowed');

class Password_policy {
    // Legacy migrations must retain supplied credentials without strength requirements.
    public function check($password, $personal = array()) {
        if (!is_string($password) || strpos($password, "\0") !== false || preg_match('//u', $password) !== 1) {
            return 'invalid_chars';
        }
        return '';
    }

    public function message($code, $label = 'The password') {
        $text = $label . ' must be valid UTF-8 and must not contain NUL bytes.';
        return function_exists('gettext') ? gettext($text) : $text;
    }

    public function hint() {
        return gettext('Enter a password, or leave blank when editing to keep the existing password.');
    }
}
