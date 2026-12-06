<?php
namespace Geeklog {
    class Input {
        public static function post($name, $default = null) {
            return isset($_POST[$name]) ? $_POST[$name] : $default;
        }
    }
}
namespace {
    error_reporting(E_ALL);
    set_error_handler(function ($severity, $message, $file, $line) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });
    function COM_getCharset() { return 'UTF-8'; }
    $source = file_get_contents(__DIR__ . '/../public_html/admin/block.php');
    $start = strpos($source, '    // Restore submitted CSS fields');
    $end = strpos($source, '    $token = SEC_createToken();', $start);
    if ($start === false || $end === false) { throw new RuntimeException('Missing CSS restoration'); }
    $code = substr($source, $start, $end - $start);
    function restore($code, $post) {
        $_POST = $post;
        $LANG_ADMIN = array('save' => 'Save');
        $A = array('css_id' => 'stored', 'css_classes' => 'stored-class');
        eval($code);
        return $A;
    }
    if (restore($code, array('mode' => 'Save', 'css_id' => 'example', 'css_classes' => 'one two')) !== array('css_id' => 'example', 'css_classes' => 'one two')) {
        throw new RuntimeException('Submitted CSS fields not restored');
    }
    if (restore($code, array('mode' => 'edit')) !== array('css_id' => 'stored', 'css_classes' => 'stored-class')) {
        throw new RuntimeException('Normal editor values changed');
    }
    if (restore($code, array('mode' => 'Save', 'css_id' => '"', 'css_classes' => array())) !== array('css_id' => '&quot;', 'css_classes' => '')) {
        throw new RuntimeException('Unsafe attribute or non-string input');
    }
    echo "PASS: CSS fields restored safely on rejected save\n";
}
