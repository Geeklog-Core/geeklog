<?php
require __DIR__ . '/../system/classes/IP.php';

use Geeklog\IP;

$cases = array(
    array('0.0.0.0', '::1-::2', false),
    array('::1', '0.0.0.0-255.255.255.255', false),
    array('::1', '::1-127.0.0.1', false),
    array('127.0.0.1', '0.0.0.0-::1', false),
    array('0.0.0.0', 'invalid-255.255.255.255', false),
    array('invalid', '0.0.0.0-255.255.255.255', false),
    array('::1', 'invalid-::2', false),
    array('127.0.0.1', '127.0.0.1-', false),
    array('0.0.0.0', '0.0.0.0-255.255.255.255', true),
    array('255.255.255.255', '0.0.0.0-255.255.255.255', true),
    array('128.0.0.0', '127.255.255.255-128.0.0.1', true),
    array('192.0.2.9', '192.0.2.10-192.0.2.20', false),
    array('192.0.2.21', '192.0.2.10-192.0.2.20', false),
    array('192.0.2.15', '192.0.2.10 - 192.0.2.20', true),
    array('192.0.2.15', '192.0.2.20-192.0.2.10', false),
    array('::', '::-ffff:ffff:ffff:ffff:ffff:ffff:ffff:ffff', true),
    array('2001:db8::a', '2001:0DB8:0:0:0:0:0:000a-2001:db8::ff', true),
    array('2001:DB8::ff', '2001:db8::a-2001:db8::ff', true),
    array('2001:db8::9', '2001:db8::a-2001:db8::ff', false),
    array('2001:db8::100', '2001:db8::a-2001:db8::ff', false),
    array('2001:db8::a', '2001:db8::ff-2001:db8::1', false),
    array('::ffff:192.0.2.5', '::ffff:c000:200-::ffff:c000:2ff', true),
    array('::ffff:192.0.2.5', '192.0.2.0-192.0.2.255', false),
);
foreach ($cases as $case) {
    if (IP::matchRange($case[0], $case[1]) !== $case[2]) {
        throw new RuntimeException('Unexpected match: ' . implode(' ', $case));
    }
}
foreach (array('::1', '::ffff:192.0.2.5', '192.0.2.1') as $ip) {
    if (!IP::isValidIP($ip)) { throw new RuntimeException('Invalid: ' . $ip); }
}
foreach (array('invalid', '256.0.0.1', '2001:::1') as $ip) {
    if (IP::isValidIP($ip)) { throw new RuntimeException('Valid: ' . $ip); }
}
try {
    IP::matchRange('::1', '::1');
    throw new RuntimeException('Expected invalid range format exception');
} catch (InvalidArgumentException $e) {
    // Existing range format contract.
}
echo "IP range regression passed\n";
