<?php
$_CONF = array('allow_user_photo'=>false, 'comment_on_same_page'=>true);
$_SERVER['PHP_SELF'] = '/article.php';
function COM_isEnableDeveloperModeLog($name) { return false; }
function COM_applyBasicFilter($value) { return $value; }
require __DIR__ . '/../system/classes/Input.php';
require __DIR__ . '/../system/lib-comment.php';

function check($actual, $expected) {
    if ($actual !== $expected) {
        throw new RuntimeException(var_export(array($actual, $expected), true));
    }
}
foreach (array('article', 'staticpages', 'polls') as $type) {
    check(CMT_pageParameter($type), 'cmt_page');
}
check(CMT_pageParameter('forum'), 'cpage');
check(CMT_pageParameter('custom'), 'cpage');
check(CMT_pageParameter('custom', true), 'cmt_page');

// Exercise the actual page-reading expressions in each core entry point.
$files = array('public_html/article.php'=>0, 'public_html/staticpages/index.php'=>1,
    'public_html/polls/index.php'=>1, 'system/lib-comment.php'=>1);
foreach ($files as $file => $default) {
    $source = file_get_contents(__DIR__ . '/../' . $file);
    $found = preg_match_all('/Geeklog\\\\Input::f(?:Get|Request)\(\'cmt_page\', Geeklog\\\\Input::f(?:Get|Request)\(\'cpage\', \d+\)\)/', $source, $matches);
    if (!$found) { throw new RuntimeException('Missing page reader: ' . $file); }
    foreach ($matches[0] as $expression) {
        $_GET = $_REQUEST = array('page'=>'7', 'cpage'=>'3');
        check((int) eval('return ' . $expression . ';'), 3);
        $_GET = $_REQUEST = array('page'=>'7', 'cmt_page'=>'4');
        check((int) eval('return ' . $expression . ';'), 4);
        $_GET = $_REQUEST = array('page'=>'7', 'cpage'=>'3', 'cmt_page'=>'4');
        check((int) eval('return ' . $expression . ';'), 4);
        $_GET = $_REQUEST = array('page'=>'7');
        $expectedDefault = strpos($expression, "'cpage', 0") !== false ? 0 : 1;
        check((int) eval('return ' . $expression . ';'), $expectedDefault);
        check($_GET['page'], '7');
    }
}
echo "Comment page parameter regression passed\n";
