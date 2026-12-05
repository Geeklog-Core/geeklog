<?php
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
define('XHTML', ' /');
function COM_getCharset() { return 'UTF-8'; }
$source = file_get_contents(__DIR__ . '/../public_html/lib-common.php');
$start = strpos($source, '    $relLinks = array();', strpos($source, 'function COM_createHTMLPrintableDocument'));
$end = strpos($source, '$loggedInUser = !COM_isAnonUser();', $start);
if ($start === false || $end === false) { throw new RuntimeException('Canonical block unavailable'); }
$code = substr($source, $start, $end - $start);
function canonical($code, $printableURL, $itemURL) {
    eval($code);
    return isset($relLinks['canonical']) ? $relLinks['canonical'] : '';
}
$article = 'https://example.org/article.php?story=test&amp;mode=print';
$page = 'https://example.org/staticpages/index.php?page=test&disp_mode=print';
if (canonical($code, $article, 'https://example.org/article.php?story=test') !== '<link rel="canonical" href="' . $article . '" />') {
    throw new RuntimeException('Article print URL must not be double encoded');
}
if (canonical($code, $page, '') !== '<link rel="canonical" href="https://example.org/staticpages/index.php?page=test&amp;disp_mode=print" />') {
    throw new RuntimeException('Static page print URL not escaped');
}
if (canonical($code, '', 'https://example.org/item') !== '<link rel="canonical" href="https://example.org/item" />' || canonical($code, '', '') !== '') {
    throw new RuntimeException('Invalid fallback');
}
echo "PASS: printable canonical URL, escaping and fallback\n";
