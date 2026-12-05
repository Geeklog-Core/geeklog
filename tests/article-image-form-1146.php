<?php
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$source = file_get_contents(__DIR__ . '/../public_html/admin/article.php');
$start = strpos($source, "    \$story_templates->set_var('lang_allowed_html', \$allowed_html);");
$end = strpos($source, "    // Add JavaScript", $start);
if ($start === false || $end === false) {
    throw new RuntimeException('Cannot locate image form block');
}
class ImageFormTemplate {
    public function set_var($name, $value) {}
}
function checkImageFormDisabled($code) {
    $_CONF = array('maximagesperarticle' => 0);
    $story_templates = new ImageFormTemplate();
    $allowed_html = '';
    eval($code);
    if ($image_form !== '') {
        throw new RuntimeException('Disabled image form must be empty');
    }
}
checkImageFormDisabled(substr($source, $start, $end - $start));
echo "PASS: image form disabled\n";
