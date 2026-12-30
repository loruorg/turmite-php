<?php

declare(strict_types=1);

namespace Turmite\Tests\Server;

use PHPUnit\Framework\TestCase;
use Turmite\PaymentStatus;
use Turmite\TurmiteClient;
use Turmite\TurmiteException;

/**
 * Calls a real Turmite server in demo mode. See AGENTS.md.
 */
final class ServerTest extends TestCase
{
    public function testReferenceCalls(): void
    {
        $client = $this->client();

        self::assertSame('OK', $client->status());
        self::assertContains('btc', $client->currencies());
        self::assertContains('btc', $client->merchantCoins());
        self::assertContains('btc', array_map(static fn($currency) => $currency->ticker, $client->fullCurrencies()));
        self::assertGreaterThan(0, (float) $client->minAmount('btc', fiatEquivalent: 'usd')->minAmount);
        self::assertGreaterThan(0, (float) $client->estimate('25', 'usd', 'btc')->estimatedAmount);
    }

    public function testInvoiceAndPayments(): void
    {
        $client = $this->client();
        $order = 'php-' . bin2hex(random_bytes(6));
        $invoice = $client->createInvoice('25.50', 'usd', orderId: $order, orderDescription: 'Order "é"', successUrl: 'http://localhost/ok');
        $payment = $client->createInvoicePayment($invoice->id, 'btc');

        self::assertSame(['25.5', $order], [$invoice->priceAmount, $invoice->orderId]);
        self::assertSame([$invoice->id, $order, PaymentStatus::WAITING, '25.5'], [$payment->invoiceId, $payment->orderId, $payment->paymentStatus, $payment->priceAmount]);
        self::assertEquals($payment->paymentId, $client->getPayment($payment->paymentId)->paymentId);

        $first = $client->createPayment(10, 'usd', 'btc', orderId: $order, idempotencyKey: $order);
        $second = $client->createPayment(10, 'usd', 'btc', orderId: $order, idempotencyKey: $order);
        self::assertSame($first->paymentId, $second->paymentId);

        $page = $client->listPayments(limit: 1, sortBy: 'payment_id', orderBy: 'desc', orderId: $order);
        self::assertSame([2, 1], [$page->total, count($page->data)]);
        self::assertSame($first->paymentId, $page->data[0]->paymentId);
        self::assertArrayHasKey('btc', $client->balance());
    }

    public function testErrors(): void
    {
        $errors = [];
        foreach ([
            fn() => $this->client()->createInvoice(0, 'usd'),
            fn() => $this->client()->getPayment('1'),
            fn() => $this->client()->validateAddress('nope', 'btc'),
            fn() => (new TurmiteClient(self::setting('TURMITE_URL'), 'tm_wrong'))->balance(),
        ] as $call) {
            try {
                $call();
            } catch (TurmiteException $e) {
                $errors[] = $e->status . ' ' . $e->errorCode;
            }
        }

        self::assertSame(['400 INVALID_REQUEST_PARAMS', '404 NOT_FOUND', '400 INVALID_REQUEST_PARAMS', '401 AUTH_REQUIRED'], $errors);
    }

    private function client(): TurmiteClient
    {
        return new TurmiteClient(self::setting('TURMITE_URL'), self::setting('TURMITE_API_KEY'));
    }

    private static function setting(string $name): string
    {
        $value = getenv($name);
        if ($value === false) {
            self::markTestSkipped("Set {$name} to run the tests against a Turmite server.");
        }

        return $value;
    }
}
