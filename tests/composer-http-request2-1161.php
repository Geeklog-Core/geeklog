<?php

error_reporting(E_ALL);

require dirname(__DIR__) . '/system/vendor/autoload.php';

$url = new Net_URL2('https://example.com/test');

$request = new HTTP_Request2(
    'https://example.com/test',
    HTTP_Request2::METHOD_GET
);

$adapter = new HTTP_Request2_Adapter_Mock();

$adapter->addResponse(
    "HTTP/1.1 200 OK\r\n" .
    "Content-Type: text/plain\r\n\r\n" .
    "Geeklog OK"
);

$request->setAdapter($adapter);

$response = $request->send();

if ($response->getStatus() !== 200 ||
    $response->getBody() !== 'Geeklog OK' ||
    $url->getHost() !== 'example.com') {
    exit(1);
}

echo 'PASS: PHP ' . PHP_VERSION . PHP_EOL;
