<?php

declare(strict_types=1);

use Turmite\Webhook;
use Turmite\WebhookException;

require __DIR__ . '/vendor/autoload.php';

try {
    $event = Webhook::verify((string) file_get_contents('php://input'), $_SERVER, (string) getenv('TURMITE_IPN_SECRET'));
} catch (WebhookException $e) {
    http_response_code($e->httpStatus());
    exit($e->getMessage());
}

$payment = $event->payment;
if ($payment !== null && $payment->isPaid()) {
    // Load the order, compare the invoice ID, the price and the currency, and mark it paid one time.
    error_log("Order {$payment->orderId}: {$payment->priceAmount} {$payment->priceCurrency} paid with payment {$payment->paymentId}");
}
