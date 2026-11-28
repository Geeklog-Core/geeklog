<?php
require __DIR__ . '/check.php';

$reference = <<<'LANG'
<?php
$LANG = array(
    'missing' => 'Missing text',
    'empty' => 'Some text',
    'format' => 'Number %d, name %s',
    'same' => 'Untranslated message',
    'escaped' => 'Don\'t change',
    'nested' => array('Label' => 1),
    'dynamic' => "Hello {$user['name']}",
);
$LANG_confignames['Core'] = array('test' => 'Test');
LANG;
$translation = <<<'LANG'
<?php
$LANG = array(
    'empty' => '',
    'format' => 'Nombre %s, nom %s',
    'same' => 'Untranslated message',
    'escaped' => 'Ne pas changer',
    'nested' => array('Etiquette' => 1),
    'dynamic' => "Bonjour {$user['name']}",
    'obsolete' => 'Old',
    'obsolete' => 'Old again',
);
$LANG_confignames['Core'] = array('test' => 'Essai');
LANG;
$actual = lc_compare($reference, $translation, true);
$expected = array(
    'DUPLICATE $LANG[obsolete]', 'MISSING $LANG[missing]',
    'EMPTY $LANG[empty]', 'PLACEHOLDERS $LANG[format]',
    'IDENTICAL $LANG[same]', 'OBSOLETE $LANG[obsolete]',
);
sort($actual);
sort($expected);
if ($actual !== $expected) {
    print_r($actual);
    exit(1);
}
if (lc_placeholders('%s %d') !== lc_placeholders('%2$d %1$s')) {
    exit(1);
}
if (lc_placeholders('%s %d') === lc_placeholders('%d %s')) {
    exit(1);
}

$signed = <<<'LANG'
<?php
$LANG = array(
    -1 => 'Default',
    0 => 'Disabled',
    1 => 'Enabled',
    +2 => 'Approved',
);
LANG;

list($entries, $duplicates) = lc_extract($signed);

$expected = array(
    '$LANG[-1]' => 'Default',
    '$LANG[0]' => 'Disabled',
    '$LANG[1]' => 'Enabled',
    '$LANG[2]' => 'Approved',
);

if ($entries !== $expected || !empty($duplicates)) {
    echo "FAIL: Signed integer keys\n";
    print_r($entries);
    print_r($duplicates);
    exit(1);
}

$duplicate = <<<'LANG'
<?php
$LANG = array(
    -1 => 'Default',
    0 => 'Disabled',
    -1 => 'Another default',
);
LANG;

list($entries, $duplicates) = lc_extract($duplicate);

if ($duplicates !== array('$LANG[-1]')) {
    echo "FAIL: Duplicate negative key detection\n";
    exit(1);
}

echo "PASS: Signed integer keys\n";
echo "PASS: Duplicate negative key detection\n";

echo "PASS: language checker fixtures\n";
