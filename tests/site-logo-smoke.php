<?php
require __DIR__ . '/../system/classes/SiteLogo.php';

use Geeklog\SiteLogo;

$root = sys_get_temp_dir() . '/geeklog-logo-' . uniqid();
mkdir($root);
$files = array();
function fixture($path) {
    global $root, $files;
    $file = $root . $path;
    if (!is_dir(dirname($file))) {
        mkdir(dirname($file), 0777, true);
    }
    touch($file);
    $files[] = $file;
}
function expectLogo($expected, $configured = '', $themeLogo = '', $theme = 'custom', $imageType = 'gif') {
    global $root;
    $actual = SiteLogo::resolve($root, $configured, $themeLogo, $theme, 'denim_three', $imageType);
    if ($expected !== $actual) {
        throw new RuntimeException('Expected ' . $expected . ', got ' . $actual);
    }
    echo 'PASS ' . $expected . PHP_EOL;
}
try {
    fixture('/layout/denim_three/images/logo.png');
    expectLogo('/layout/denim_three/images/logo.png');
    fixture('/layout/custom/images/logo.gif');
    expectLogo('/layout/custom/images/logo.gif');
    fixture('/layout/custom/images/brand.png');
    expectLogo('/layout/custom/images/brand.png', '', '/layout/custom/images/brand.png');
    fixture('/images/logo.png');
    expectLogo('/images/logo.png', '', '/layout/custom/images/brand.png');
    foreach (array('svg', 'webp', 'jpeg', 'jpg', 'gif', 'png') as $extension) {
        $logo = '/images/site logo.' . $extension;
        fixture($logo);
        expectLogo($logo, $logo, '/layout/custom/images/brand.png', 'custom', 'gif');
    }
    foreach (array('/images/missing.png', '/../logo.png', '//example.org/logo.png', 'https://example.org/logo.png', '/images/%2e%2e/logo.png', '/images/logo.png?x=1', '/images\\logo.png') as $invalid) {
        expectLogo('/images/logo.png', $invalid);
    }
    if (SiteLogo::url('https://example.org/subdir/', '/images/site logo.svg') !== 'https://example.org/subdir/images/site%20logo.svg' || SiteLogo::url('https://example.org', '') !== '') {
        throw new RuntimeException('Incorrect URL');
    }
    echo "PASS site subdirectory and URL encoding\n";
    foreach ($files as $file) {
        unlink($file);
    }
    expectLogo('');
    echo "PASS missing assets\n";
} finally {
    foreach (array_reverse($files) as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    foreach (array('/layout/custom/images', '/layout/custom', '/layout/denim_three/images', '/layout/denim_three', '/layout', '/images', '') as $dir) {
        if (is_dir($root . $dir)) {
            rmdir($root . $dir);
        }
    }
}
