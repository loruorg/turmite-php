<?php

declare(strict_types=1);

// The web server for HttpTransportTest: php -S 127.0.0.1:<port> http.php

$path = $_SERVER['REQUEST_URI'];
if ($path === '/redirect') {
    header('Location: /echo', true, 302);
} elseif ($path === '/slow') {
    sleep(3);
} else {
    http_response_code(201);
    echo json_encode([
        'method' => $_SERVER['REQUEST_METHOD'],
        'path' => $path,
        'key' => $_SERVER['HTTP_X_API_KEY'] ?? null,
        'type' => $_SERVER['CONTENT_TYPE'] ?? null,
        'body' => file_get_contents('php://input'),
    ], JSON_THROW_ON_ERROR);
}
