<?php
function TOPIC_getTopicSelectionControl($type, $id, $options, $inherit, $default) {
    if ($type !== 'article' || $options || !$inherit || !$default) {
        throw new RuntimeException('Unexpected topic control options');
    }
    return $id === '' ? 'submitted topics' : 'stored topics:' . $id;
}
$source = file_get_contents(__DIR__ . '/../public_html/admin/article.php');
$start = strpos($source, '    // Preview and failed saves must restore the submitted topic selection.');
$end = strpos($source, '    if (empty($tlist))', $start);
if ($start === false || $end === false) {
    throw new RuntimeException('Missing topic selection logic');
}
$code = substr($source, $start, $end - $start);
$oldSid = 'existing-story';
foreach (array('' => 'submitted topics', 'preview' => 'submitted topics', 'edit' => 'stored topics:existing-story', 'clone' => 'stored topics:existing-story', 'editsubmission' => 'stored topics:existing-story') as $mode => $expected) {
    eval($code);
    if ($tlist !== $expected) {
        throw new RuntimeException('Incorrect source of topics for mode ' . $mode);
    }
}
echo "Article topic selection regression passed\n";
