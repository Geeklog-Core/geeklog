<?php
namespace Geeklog {
    class Session {
        public static $vars = array();
        public static function getVar($key, $default) {
            return isset(self::$vars[$key]) ? self::$vars[$key] : $default;
        }
        public static function setVar($key, $value) { self::$vars[$key] = $value; }
    }
}
namespace {
    define('TOPIC_ALL_OPTION', 'all');
    function TOPIC_getList($sort, $ignorelang, $title, $access) {
        return $access === 3 ? array('news') : array('news', 'readonly');
    }
    $source = file_get_contents(__DIR__ . '/../public_html/admin/article.php');
    $start = strpos($source, 'function articleListFilters(');
    $end = strpos($source, '// MAIN', $start);
    if ($start === false || $end === false) { exit(1); }
    eval(substr($source, $start, $end - $start));
    function check($topic, $edit, $expected) {
        $actual = articleListFilters($topic, $edit);
        if ($actual !== $expected) {
            throw new \RuntimeException(var_export($actual, true));
        }
    }
    check(null, null, array('all', ''));
    check('news', 'on', array('news', 'on'));
    check(null, null, array('news', 'on'));
    check('news', null, array('news', ''));
    check(null, null, array('news', ''));
    check('all', '', array('all', ''));
    check(null, null, array('all', ''));
    check('readonly', 'on', array('all', 'on'));
    check('readonly', '', array('readonly', ''));
    \Geeklog\Session::$vars['article_list_topic'] = 'deleted';
    check(null, null, array('all', ''));
    check(array('news'), array('on'), array('all', ''));
    echo "Article list filter regression passed\n";
}
