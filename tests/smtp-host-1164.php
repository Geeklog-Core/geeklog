<?php
require_once __DIR__ . '/../system/classes/validator.class.php';
$v = Validator::getInstance();
$valid = array('smtp.example.com', 'SMTP.EXAMPLE.COM', 'tls://smtp.example.com', 'ssl://smtp.example.com', 'tls://smtp.example.com:587', 'ssl://127.0.0.1', 'tls://[::1]');
$invalid = array('', 'https://smtp.example.com', 'tls://', 'tls://smtp.example.com/path', 'tls://user@smtp.example.com', 'tls://smtp.example.com?x=1', "smtp.example.com\n", array());
foreach ($valid as $host) {
    if (!$v->smtpHost($host)) { throw new RuntimeException('Expected valid: ' . $host); }
}
foreach ($invalid as $host) {
    if ($v->smtpHost($host)) { throw new RuntimeException('Expected invalid: ' . var_export($host, true)); }
}
if ($v->url('tls://smtp.example.com')) {
    throw new RuntimeException('Generic URL rule must remain unchanged');
}
echo "PASS: SMTP endpoints and unchanged URL validation\n";
