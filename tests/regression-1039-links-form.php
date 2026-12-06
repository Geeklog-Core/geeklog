<?php
class RegressionTemplate {
    public $values = array();
    public function set_var($name, $value) {
        $this->values[$name] = $value;
    }
}
function COM_getCharset() { return 'UTF-8'; }
$source = file_get_contents(__DIR__ . '/../public_html/admin/plugins/links/index.php');
$start = strpos($source, '    // Restore submitted content only after the existing access checks.');
$end = strpos($source, '    $allowed = COM_allowedHTML', $start);
if ($start === false || $end === false) {
    throw new RuntimeException('Missing restoration code');
}
$code = substr($source, $start, $end - $start);
$link_templates = new RegressionTemplate();
$submitted = array('title' => '', 'url' => 'https://example.org/?a=1&b="x"', 'description' => '</textarea><script>alert(1)</script> & \\ test', 'group_id' => 99);
eval($code);
foreach (array('title', 'url', 'description') as $field) {
    if (html_entity_decode($link_templates->values['link_' . $field], ENT_QUOTES, 'UTF-8') !== $submitted[$field]) {
        throw new RuntimeException('Content not preserved: ' . $field);
    }
}
if (count($link_templates->values) !== 3 || strpos($link_templates->values['link_description'], '</textarea>') !== false || strpos($link_templates->values['link_url'], '"') !== false) {
    throw new RuntimeException('Unsafe or unexpected template values');
}
$link_templates = new RegressionTemplate();
$submitted = array('title' => array('invalid'));
eval($code);
if ($link_templates->values !== array()) {
    throw new RuntimeException('Invalid field type restored');
}
echo "Link form restoration passed\n";
