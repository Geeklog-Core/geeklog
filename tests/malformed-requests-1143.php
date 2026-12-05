<?php
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
require_once __DIR__ . '/../system/classes/url.class.php';
$_CONF = array('site_url' => 'https://example.org:8443/geeklog');
$_SERVER = array('REQUEST_URI' => '/geeklog/comment.php?sid=test', 'SERVER_PORT' => '80');
if (isset($argv[1]) && $argv[1] === 'host') {
    $_SERVER['HTTP_HOST'] = 'normal.example.org';
    $expected = 'http://normal.example.org/geeklog/comment.php?sid=test';
} else {
    $expected = 'https://example.org:8443/geeklog/comment.php?sid=test';
}
if (Url::getCurrentURL() !== $expected) {
    throw new RuntimeException('Unexpected request URL');
}
$source = file_get_contents(__DIR__ . '/../system/lib-comment.php');
$start = strpos($source, '        // Check the item before displaying its comments');
$end = strpos($source, '        if (($pid > 0) && empty($title))', $start);
if ($start === false || $end === false) { throw new RuntimeException('Missing early access check'); }
$guard = substr($source, $start, $end - $start);
function PLG_getItemInfo($type, $sid, $field) { return $GLOBALS['testItemTitle']; }
function COM_handle404($url) { $GLOBALS['notFound'] = true; }
function runGuard($guard, $itemTitle, $title) {
    global $_CONF;
    $type = 'article'; $sid = 'test';
    $GLOBALS['testItemTitle'] = $itemTitle;
    $GLOBALS['notFound'] = false;
    eval($guard);
    return $GLOBALS['notFound'];
}
foreach (array(false, array(), array('title' => 'private'), '') as $value) {
    if (!runGuard($guard, $value, 'supplied title')) { throw new RuntimeException('Inaccessible item accepted'); }
}
if (!runGuard($guard, 'Accessible title', array()) || runGuard($guard, 'Accessible title', '')) {
    throw new RuntimeException('Unexpected title validation result');
}
echo "PASS: missing Host fallback and early comment access check\n";
