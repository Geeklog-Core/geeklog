<?php
require_once __DIR__ . '/../system/classes/url.class.php';
$cases = array(
    array('on', '443', 'example.org:443', '/admin/configuration.php?x=1', 'https://example.org/admin/configuration.php?x=1'),
    array('on', '443', 'example.org', '/admin/configuration.php', 'https://example.org/admin/configuration.php'),
    array('off', '80', 'example.org:80', '/admin/configuration.php', 'http://example.org/admin/configuration.php'),
    array('on', '8443', 'example.org:8443', '/admin/configuration.php', 'https://example.org:8443/admin/configuration.php'),
    array('off', '443', 'example.org:443', '/admin/configuration.php', 'http://example.org:443/admin/configuration.php'),
    array('on', '443', '[2001:db8::1]:443', '/admin/configuration.php', 'https://[2001:db8::1]/admin/configuration.php'),
    array('on', '443', '[2001:db8::443]', '/admin/configuration.php', 'https://[2001:db8::443]/admin/configuration.php'),
    array(null, '443', 'example.org:443', '/admin/configuration.php', 'https://example.org/admin/configuration.php'),
    array(null, '80', 'example.org', '/admin/configuration.php', 'http://example.org/admin/configuration.php')
);
if (isset($argv[1])) {
    list($https, $port, $host, $path, $expected) = $cases[(int) $argv[1]];
    $_SERVER = array('SERVER_PORT' => $port, 'HTTP_HOST' => $host, 'REQUEST_URI' => $path,
        'HTTP_X_FORWARDED_PROTO' => 'https', 'HTTP_X_FORWARDED_PORT' => '443');
    if ($https !== null) {
        $_SERVER['HTTPS'] = $https;
    }
    $actual = Url::getCurrentURL();
    if ($actual !== $expected || Url::getCurrentURL() !== $expected) {
        throw new RuntimeException('Expected ' . $expected . ', got ' . $actual);
    }
    exit(0);
}
foreach ($cases as $i => $case) {
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . $i, $status);
    if ($status !== 0) {
        exit($status);
    }
}
echo "Current URL regression passed\n";
