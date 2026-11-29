<?php
/**
 * Regression test for #1255.
 *
 * Run: php tests/profile-visibility-upgrade-1255.php
 */

$_TABLES = array('conf_values' => 'gl_conf_values');

class config
{
    public static function get_instance()
    {
        return new self();
    }

    public function add($name, $value)
    {
        $GLOBALS['storedValue'] = $value;
        $GLOBALS['addCalls']++;
    }
}

function DB_query($sql)
{
    if ($GLOBALS['queryFailure']) {
        return false;
    }

    return array(
        'rows' => $GLOBALS['storedValue'] === null ? 0 : 1
    );
}

function DB_numRows($result)
{
    return $result ? $result['rows'] : 0;
}

function check($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . PHP_EOL);
        exit(1);
    }

    echo "PASS: " . $message . PHP_EOL;
}

$source = file_get_contents(
    dirname(__DIR__) .
    '/public_html/admin/install/classes/Upgrade.php'
);

$start = strpos($source, '// #1255:');
$end = strpos($source, 'if (version_compare(', $start);

check(
    $start !== false && $end !== false && $end > $start,
    'Upgrade block located'
);

$code = substr($source, $start, $end - $start);

function runUpgrade($code)
{
    global $_TABLES;
    eval($code);
}

$queryFailure = false;

foreach (array(null, 0, 1, 2) as $initial) {
    $storedValue = $initial;
    $addCalls = 0;

    runUpgrade($code);

    $expected = $initial === null ? 0 : $initial;

    check(
        $storedValue === $expected,
        'Correct value for initial ' . var_export($initial, true)
    );

    check(
        $addCalls === ($initial === null ? 1 : 0),
        'Correct insertion count'
    );

    $previousCalls = $addCalls;

    runUpgrade($code);

    check(
        $addCalls === $previousCalls &&
        $storedValue === $expected,
        'Repeated execution preserves configuration'
    );
}

$storedValue = 2;
$addCalls = 0;
$queryFailure = true;
$exceptionCaught = false;

try {
    runUpgrade($code);
} catch (RuntimeException $e) {
    $exceptionCaught = true;
}

check($exceptionCaught, 'SQL failure interrupts upgrade');

check(
    $storedValue === 2 && $addCalls === 0,
    'SQL failure preserves administrator preference'
);

echo PHP_EOL . "TOTAL: 15/15 checks passed" . PHP_EOL;
