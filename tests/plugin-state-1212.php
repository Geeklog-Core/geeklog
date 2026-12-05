<?php
// Isolated regression test for issue #1212. No live database or plugins.
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$source = file_get_contents(__DIR__ . '/../public_html/admin/plugins.php');
if (!preg_match('/^function changePluginStatus\(\$plugin_name\)\s*\{.*?^\}/ms', $source, $match)) {
    throw new RuntimeException('Cannot locate changePluginStatus');
}
eval($match[0]);
$_TABLES = array('plugins' => 'gl_plugins');
$_DB_table_prefix = 'gl_';
$_PLUGINS = array('xmlsitemap', 'other');
$states = array('downloads' => '0', 'xmlsitemap' => '1', 'other' => '1');
$events = array();
function DB_query($sql) {
    global $states;
    if (strpos($sql, 'SELECT pi_enabled') === 0) {
        foreach ($states as $name => $state) {
            if (strpos($sql, "'".$name."'") !== false) {
                return new ArrayIterator(array(array($state)));
            }
        }
        return new ArrayIterator(array());
    }
    if (strpos($sql, 'ORDER BY pi_load ASC') === false) {
        throw new RuntimeException('Expected plugin load order');
    }
    $rows = array();
    foreach ($states as $name => $state) {
        if ($state === '1') { $rows[] = array('pi_name' => $name); }
    }
    return new ArrayIterator($rows);
}
function DB_numRows($r) { return $r->count(); }
function DB_fetchArray($r) {
    if (!$r->valid()) { return false; }
    $row = $r->current(); $r->next(); return $row;
}
function DB_change($table, $field, $value, $key, $name) {
    global $states; $states[$name] = (string) $value;
}
function PLG_enableStateChange($name, $enabled) {
    global $events; $events[] = array('pre', $name, $enabled);
}
function PLG_pluginStateChange($name, $status) {
    global $_PLUGINS, $states, $events;
    $events[] = array('post', $name, $status, $_PLUGINS, $states[$name]);
}
function check($actual, $expected) {
    if ($actual !== $expected) { throw new RuntimeException(var_export($actual, true)); }
}
changePluginStatus('downloads');
check($events, array(
    array('pre', 'downloads', true),
    array('post', 'downloads', 'enabled', array('downloads', 'xmlsitemap', 'other'), '1')
));
$events = array();
changePluginStatus('downloads');
check($events, array(
    array('pre', 'downloads', false),
    array('post', 'downloads', 'disabled', array('xmlsitemap', 'other'), '0')
));
$events = array();
changePluginStatus('unknown');
changePluginStatus('');
check($events, array());
echo "PASS: enable, disable, load order, no notification for missing plugin\n";
