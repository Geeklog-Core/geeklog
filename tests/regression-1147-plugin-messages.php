<?php
// Exercise the actual public entry-point guards without a database.
foreach (array('polls' => array(6, 7), 'staticpages' => array(91)) as $plugin => $unknown) {
    $source = file_get_contents(__DIR__ . '/../public_html/' . $plugin . '/index.php');
    $pattern = '/\/\/ Ignore undefined message IDs supplied by external requests\.\R(.*?)\R}/s';
    if (!preg_match($pattern, $source, $matches)) {
        throw new RuntimeException('Missing guard: ' . $plugin);
    }
    $guard = $matches[1] . "\n}";
    $GLOBALS['PLG_' . $plugin . '_MESSAGE1'] = 'Valid message';
    foreach (array_merge(array(0, -1, 1, 999999), $unknown) as $id) {
        $msg = $id;
        eval($guard);
        $expected = $id === 1 ? 1 : 0;
        if ($msg !== $expected) {
            throw new RuntimeException($plugin . ': unexpected result for ID ' . $id);
        }
    }
    unset($GLOBALS['PLG_' . $plugin . '_MESSAGE1']);
}
echo "Plugin request message guards passed\n";
