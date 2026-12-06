<?php
$source = file_get_contents(__DIR__ . '/../public_html/admin/plugins/staticpages/index.php');
$fields = array('sp_title' => 'title', 'sp_page_title' => 'page_title', 'sp_content' => 'content');
$value = 'Path C:\\folder\\file, quote \\" and <tag> & text';
foreach ($fields as $field => $variable) {
    $pattern = '/^\s*\$' . $variable . ' = htmlspecialchars\([^\r\n]+;/m';
    if (!preg_match($pattern, $source, $match)) {
        throw new RuntimeException('Missing renderer for ' . $field);
    }
    foreach (array(true, false) as $submitted) {
        $A = array($field => $submitted ? $value : addslashes($value));
        eval($match[0]);
        if ($$variable !== htmlspecialchars($value)) {
            throw new RuntimeException('Unexpected rendering for ' . $field);
        }
    }
}
if (strpos($source, '$A = $_POST;' . "\n" . '        $submitted = true;') === false ||
    strpos($source, 'staticpageeditor_form($A, $submitted)') === false) {
    throw new RuntimeException('Missing submitted form wiring');
}
echo "Static page form restoration passed\n";
