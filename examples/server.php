<?php

declare(strict_types=1);

// Stands in for a Turmite server in examples/test.sh: php -S 127.0.0.1:<port> server.php

$body = (array) json_decode((string) file_get_contents('php://input'), true);
if ($_SERVER['REQUEST_URI'] !== '/v1/invoice' || ($_SERVER['HTTP_X_API_KEY'] ?? '') !== 'tm_example') {
    http_response_code(401);
    exit('{"status":false,"statusCode":401,"code":"AUTH_REQUIRED","message":"Invalid API key."}');
}
file_put_contents('php://stderr', 'invoice ' . json_encode($body) . PHP_EOL);
http_response_code(201);
echo json_encode($body + [
    'id' => '4522625843',
    'token_id' => 'k3J9xQ2vT8mZ5wR1nB7cY4pL',
    'invoice_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/i/k3J9xQ2vT8mZ5wR1nB7cY4pL',
    'created_at' => '2026-10-23T12:00:00.000Z',
    'updated_at' => '2026-10-23T12:00:00.000Z',
    'expiration_estimate_date' => '2026-10-24T12:00:00.000Z',
]);
