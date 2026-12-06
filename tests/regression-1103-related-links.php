<?php
class GLText {
    public static function stripTags($text) { return strip_tags($text); }
}
function MBYTE_strlen($text) { return strlen($text); }
function MBYTE_substr($text, $start, $length) { return substr($text, $start, $length); }
$source = file_get_contents(__DIR__ . '/../system/lib-article.php');
$start = strpos($source, 'function STORY_extractLinks(');
$end = strpos($source, "\n}\n", $start);
if ($start === false || $end === false) {
    throw new RuntimeException('Missing link extraction function');
}
eval(substr($source, $start, $end - $start + 2));
$start = strpos($source, '        // Derive related links from the same rendered content as the article.');
$end = strpos($source, '        $readmore =', $start);
if ($start === false || $end === false) {
    throw new RuntimeException('Missing runtime extraction');
}
$code = substr($source, $start, $end - $start);
$_CONF = array('whats_related' => 1, 'whats_related_trim' => 10);
$index = 'n';
$introtext = '<a href="/static">Static</a>';
$bodytext = '<a href="/old">Old link</a>';
eval($code);
if (strpos($relatedLinks, '/old') === false || strpos($relatedLinks, '/static') === false) {
    throw new RuntimeException('Expected article links');
}
$bodytext = '<a href="/new">New dynamic link</a>';
eval($code);
if (strpos($relatedLinks, '/old') !== false || strpos($relatedLinks, '/new') === false || strpos($relatedLinks, 'New dyn...') === false) {
    throw new RuntimeException('Dynamic link not refreshed or trim ignored');
}
$bodytext = '';
eval($code);
if (strpos($relatedLinks, '/new') !== false) {
    throw new RuntimeException('Removed link retained');
}
foreach (array(0, 2, 3) as $setting) {
    $_CONF['whats_related'] = $setting;
    eval($code);
    if (($setting === 3) !== ($relatedLinks !== '')) {
        throw new RuntimeException('Incorrect configuration handling');
    }
}
$_CONF['whats_related'] = 1;
foreach (array('p', 'y') as $index) {
    eval($code);
    if ($relatedLinks !== '') {
        throw new RuntimeException('Unexpected extraction outside full article');
    }
}
if (strpos($source, 'STORY_whatsRelated($relatedLinks,') === false) {
    throw new RuntimeException('Runtime links not passed to block');
}
echo "Related links regression passed\n";
