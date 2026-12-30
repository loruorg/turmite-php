<?php

declare(strict_types=1);

use Turmite\TurmiteClient;
use Turmite\TurmiteException;

require __DIR__ . '/vendor/autoload.php';

$turmite = new TurmiteClient((string) getenv('TURMITE_URL'), (string) getenv('TURMITE_API_KEY'));

try {
    $invoice = $turmite->createInvoice(
        priceAmount: '49.90',
        priceCurrency: 'usd',
        orderId: '1042',
        orderDescription: 'Order #1042',
        ipnCallbackUrl: 'https://shop.example.com/ipn.php',
        successUrl: 'https://shop.example.com/orders/1042',
        cancelUrl: 'https://shop.example.com/cart',
    );
} catch (TurmiteException $e) {
    error_log("Turmite: HTTP {$e->status} {$e->errorCode}: {$e->getMessage()}");
    http_response_code(502);
    exit('The crypto payment could not start. Try again.');
}

// Save $invoice->id with your order, then send the customer to the checkout.
header('Location: ' . $invoice->invoiceUrl, true, 303);
