<?php

declare(strict_types=1);

// Pays order 1042 of an example app: php check.php <app URL> <pay path> <IPN path> [<SQLite file>]

[, $app, $pay, $ipn] = $argv;
$database = $argv[4] ?? null;

/**
 * @param list<string> $headers
 *
 * @return array{int, string} The status and the target of a redirect.
 */
function send(string $url, string $body, array $headers): array
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true]);
    $answer = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    if ($status >= 500 || $status === 0) {
        echo $status, ' ', substr((string) $answer, 0, 2000), PHP_EOL;
    }

    return [$status, (string) curl_getinfo($curl, CURLINFO_REDIRECT_URL)];
}

/**
 * @return array{int, string}
 */
function ipn(string $url, string $status, string $invoice, string $secret): array
{
    $body = (string) json_encode([
        'payment_id' => 5077125051, 'purchase_id' => '6084815412', 'invoice_id' => (int) $invoice, 'payment_status' => $status,
        'pay_address' => 'bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh', 'price_amount' => 49.9, 'price_currency' => 'usd',
        'pay_amount' => 0.00123, 'actually_paid' => 0.00123, 'pay_currency' => 'btc', 'order_id' => '1042', 'order_description' => 'Order #1042',
        'outcome_amount' => 0.00123, 'outcome_currency' => 'btc', 'network' => 'btc', 'network_precision' => 8, 'smart_contract' => null,
        'payin_hash' => null, 'payout_hash' => null, 'payment_url' => 'https://pay.example.com/pay/Q7mX', 'created_at' => '2026-10-23T12:00:00.000Z',
        'updated_at' => '2026-10-23T12:14:03.512Z', 'expiration_estimate_date' => '2026-10-23T13:00:00.000Z',
    ]);
    $time = (string) time();

    return send($url, $body, ['content-type: application/json', 'x-turmite-timestamp: ' . $time, 'x-turmite-signature: v1=' . hash_hmac('sha256', $time . '.' . $body, $secret)]);
}

function check(string $name, bool $ok): void
{
    echo $ok ? 'ok    ' : 'FAIL  ', $name, PHP_EOL;
    $ok || exit(1);
}

$secret = (string) getenv('TURMITE_IPN_SECRET');
$paid = static fn(): mixed => (new PDO('sqlite:' . $database))->query('SELECT turmite_payment_id FROM orders WHERE id = 1042 AND paid_at IS NOT NULL')->fetchColumn();

[$status, $target] = send($app . $pay, '', []);
check('the pay route sends the customer to the invoice', in_array($status, [302, 303], true) && str_ends_with($target, '/i/k3J9xQ2vT8mZ5wR1nB7cY4pL'));
check('a wrong signature gets 401', ipn($app . $ipn, 'finished', '4522625843', 'wrong')[0] === 401);
check('a waiting payment gets 200', ipn($app . $ipn, 'waiting', '4522625843', $secret)[0] === 200);
check('a finished payment of another invoice gets 200', ipn($app . $ipn, 'finished', '1', $secret)[0] === 200);
if ($database !== null) {
    check('the order is not paid', !$paid());
}
check('a finished payment gets 200', ipn($app . $ipn, 'finished', '4522625843', $secret)[0] === 200);
if ($database !== null) {
    check('the order is paid', (string) $paid() === '5077125051');
}
check('the same IPN again gets 200', ipn($app . $ipn, 'finished', '4522625843', $secret)[0] === 200);
