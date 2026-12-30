<?php

declare(strict_types=1);

namespace Turmite\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turmite\Http\Response;
use Turmite\Http\TransportException;
use Turmite\PaymentStatus;
use Turmite\PayoutStatus;
use Turmite\Tests\Examples;
use Turmite\Tests\FakeTransport;
use Turmite\TurmiteClient;
use Turmite\TurmiteException;
use Turmite\Withdrawal;

final class TurmiteClientTest extends TestCase
{
    public function testItJoinsTheBaseUrlPathAndSendsTheApiKey(): void
    {
        $transport = new FakeTransport(new Response(200, '{"message":"OK"}'));

        self::assertSame('OK', $this->client($transport)->status());
        self::assertSame([[
            'method' => 'GET',
            'url' => 'https://shop.example/pay/v1/status',
            'headers' => ['accept' => 'application/json', 'user-agent' => 'turmite-php/1.0.0', 'x-api-key' => 'tm_test'],
            'body' => null,
        ]], $transport->requests);
    }

    /**
     * @param \Closure(TurmiteClient): mixed $call
     */
    #[DataProvider('requests')]
    public function testEachMethodSendsItsRequest(\Closure $call, string $answer, string $request, ?string $body = null): void
    {
        $transport = new FakeTransport(new Response(200, $answer));
        $call($this->client($transport));

        self::assertCount(1, $transport->requests);
        $sent = $transport->requests[0];
        self::assertSame($request, $sent['method'] . ' ' . substr($sent['url'], strlen('https://shop.example/pay')));
        self::assertSame($body, $sent['body']);
        self::assertSame($body === null ? null : 'application/json', $sent['headers']['content-type'] ?? null);
    }

    /**
     * @return iterable<string, array{0: \Closure(TurmiteClient): mixed, 1: string, 2: string, 3?: string}>
     */
    public static function requests(): iterable
    {
        $payments = '{"data":[' . Examples::PAYMENT . '],"limit":10,"page":2,"pagesCount":3,"total":21}';
        $payouts = '{"payouts":[' . Examples::PAYOUT . '],"limit":10,"page":0,"pagesCount":1,"total":1}';

        yield 'currencies' => [static fn(TurmiteClient $t) => $t->currencies(), '{"currencies":["btc"]}', 'GET /v1/currencies'];
        yield 'fullCurrencies' => [static fn(TurmiteClient $t) => $t->fullCurrencies(), '{"currencies":[]}', 'GET /v1/full-currencies'];
        yield 'merchantCoins' => [static fn(TurmiteClient $t) => $t->merchantCoins(), '{"selectedCurrencies":[]}', 'GET /v1/merchant/coins'];
        yield 'minAmount' => [static fn(TurmiteClient $t) => $t->minAmount('btc', fiatEquivalent: 'usd'), '{"currency_from":"btc","currency_to":"btc","min_amount":0.0001}', 'GET /v1/min-amount?currency_from=btc&fiat_equivalent=usd'];
        yield 'estimate' => [static fn(TurmiteClient $t) => $t->estimate(10.5, 'usd', 'usdttrc20'), '{"currency_from":"usd","amount_from":10.5,"currency_to":"usdttrc20","estimated_amount":"10.51"}', 'GET /v1/estimate?amount=10.5&currency_from=usd&currency_to=usdttrc20'];
        yield 'createInvoice' => [static fn(TurmiteClient $t) => $t->createInvoice('19.90', 'eur', orderId: 'A/2', orderDescription: 'Café'), Examples::INVOICE, 'POST /v1/invoice', '{"price_amount":"19.90","price_currency":"eur","order_id":"A/2","order_description":"Café"}'];
        yield 'createInvoicePayment' => [static fn(TurmiteClient $t) => $t->createInvoicePayment('9', 'usdcbase'), Examples::PAYMENT, 'POST /v1/invoice-payment', '{"iid":"9","pay_currency":"usdcbase"}'];
        yield 'createPayment' => [static fn(TurmiteClient $t) => $t->createPayment(49.9, 'usd', 'btc', payAmount: 0.0000001, idempotencyKey: 'A1'), Examples::PAYMENT, 'POST /v1/payment', '{"price_amount":"49.9","price_currency":"usd","pay_currency":"btc","pay_amount":"0.0000001","idempotency_key":"A1"}'];
        yield 'getPayment' => [static fn(TurmiteClient $t) => $t->getPayment('4/2'), Examples::PAYMENT, 'GET /v1/payment/4%2F2'];
        yield 'listPayments' => [static fn(TurmiteClient $t) => $t->listPayments(limit: 10, page: 2, sortBy: 'created_at', orderBy: 'asc', invoiceId: '9', paymentStatus: PaymentStatus::FINISHED, orderId: 'A 1'), $payments, 'GET /v1/payment?limit=10&page=2&sortBy=created_at&orderBy=asc&invoiceId=9&payment_status=finished&order_id=A%201'];
        yield 'listPayments without filters' => [static fn(TurmiteClient $t) => $t->listPayments(), $payments, 'GET /v1/payment'];
        yield 'balance' => [static fn(TurmiteClient $t) => $t->balance(), '{}', 'GET /v1/balance'];
        yield 'getPayout' => [static fn(TurmiteClient $t) => $t->getPayout('77'), Examples::BATCH, 'GET /v1/payout/77'];
        yield 'listPayouts' => [static fn(TurmiteClient $t) => $t->listPayouts(status: PayoutStatus::SENT, token: 'jwt'), $payouts, 'GET /v1/payout?status=sent'];
        yield 'validateAddress' => [static fn(TurmiteClient $t) => $t->validateAddress('T9yD', 'usdttrc20'), '"OK"', 'POST /v1/payout/validate-address', '{"address":"T9yD","currency":"usdttrc20"}'];
        yield 'payoutFee' => [static fn(TurmiteClient $t) => $t->payoutFee('trx', '25'), '{"currency":"trx","amount":"25","fee":1.1,"network_fee":1.1,"fee_currency":"trx"}', 'GET /v1/payout/fee?currency=trx&amount=25'];
    }

    public function testItReadsAPayment(): void
    {
        $payment = $this->client(new FakeTransport(new Response(200, Examples::PAYMENT)))->getPayment('5524759814');

        self::assertSame('5524759814', $payment->paymentId);
        self::assertSame('4709931082', $payment->purchaseId);
        self::assertSame('4522625843', $payment->invoiceId);
        self::assertSame(PaymentStatus::CONFIRMING, $payment->paymentStatus);
        self::assertFalse($payment->isPaid());
        self::assertSame('25', $payment->priceAmount);
        self::assertSame('0.012345678901234567', $payment->payAmount);
        self::assertSame('0.00000015', $payment->actuallyPaid);
        self::assertNull($payment->outcomeAmount);
        self::assertSame(18, $payment->networkPrecision);
        self::assertSame('0.00002', $payment->withdrawalFee);
        self::assertSame('2026-10-23T12:14:03.512+00:00', $payment->updatedAt->format('Y-m-d\TH:i:s.vP'));
    }

    public function testItReadsAnInvoice(): void
    {
        $invoice = $this->client(new FakeTransport(new Response(201, Examples::INVOICE)))->createInvoice(25, 'usd');

        self::assertSame('4522625843', $invoice->id);
        self::assertSame('https://pay.example.com/i/k3J9xQ2vT8mZ5wR1nB7cY4pL', $invoice->invoiceUrl);
        self::assertSame('25', $invoice->priceAmount);
        self::assertNull($invoice->payCurrency);
    }

    public function testItReadsCurrenciesAndTotals(): void
    {
        $client = $this->client(new FakeTransport(
            new Response(200, '{"currencies":[{"id":3,"code":"USDTTRC20","name":"Tether USD","enable":true,"wallet_regex":null,"priority":30,"extra_id_exists":false,"extra_id_regex":null,"logo_url":null,"track":false,"cg_id":"tether","is_maxlimit":false,"network":"tron","smart_contract":"TR7","network_precision":"6","ticker":"usdttrc20"}]}'),
            new Response(200, '{"btc":{"amount":0.0153,"pendingAmount":0},"xmr":{"amount":1,"pendingAmount":2e-12}}'),
        ));

        $currency = $client->fullCurrencies()[0];
        self::assertSame(['usdttrc20', true, 'tron', 6], [$currency->ticker, $currency->enable, $currency->network, $currency->networkPrecision]);
        $balance = $client->balance();
        self::assertSame(['btc', 'xmr'], array_keys($balance));
        self::assertSame('0.0153', $balance['btc']->amount);
        self::assertSame('0.000000000002', $balance['xmr']->pendingAmount);
    }

    public function testItKeepsTheTokenForPayoutCalls(): void
    {
        $transport = new FakeTransport(
            new Response(200, '{"token":"jwt1"}'),
            new Response(201, Examples::BATCH),
            new Response(200, Examples::BATCH),
            new Response(201, Examples::BATCH),
        );
        $client = $this->client($transport);
        $withdrawal = new Withdrawal('T9yD', 'usdttrc20', 12.5, uniqueExternalId: 'refund-1042');

        self::assertSame('jwt1', $client->auth('ops@shop.example', 'pw'));
        $batch = $client->createPayout([$withdrawal], 'https://shop.example/payout-ipn');
        $client->verifyPayout($batch->id, '123456');
        $client->createPayout([$withdrawal], token: 'other');

        self::assertSame('5000248325', $batch->withdrawals[0]->id);
        self::assertSame('13.5', $batch->withdrawals[0]->fee);
        self::assertNull($batch->withdrawals[0]->requestedAt);
        self::assertSame('{"email":"ops@shop.example","password":"pw"}', $transport->requests[0]['body']);
        self::assertSame('Bearer jwt1', $transport->requests[1]['headers']['authorization']);
        self::assertSame('{"withdrawals":[{"address":"T9yD","currency":"usdttrc20","amount":"12.5","unique_external_id":"refund-1042"}],"ipn_callback_url":"https://shop.example/payout-ipn"}', $transport->requests[1]['body']);
        self::assertSame('https://shop.example/pay/v1/payout/5000000713/verify', $transport->requests[2]['url']);
        self::assertSame('{"verification_code":"123456"}', $transport->requests[2]['body']);
        self::assertSame('Bearer other', $transport->requests[3]['headers']['authorization']);
    }

    public function testPayoutCallsNeedAToken(): void
    {
        $this->expectExceptionObject(new TurmiteException(0, TurmiteException::TOKEN_REQUIRED, 'Call auth() first, or pass a token'));

        $this->client(new FakeTransport())->listPayouts();
    }

    #[DataProvider('failures')]
    public function testItThrowsTheApiError(Response|TransportException $answer, int $status, string $code, string $message): void
    {
        try {
            $this->client(new FakeTransport($answer))->status();
            self::fail('No exception');
        } catch (TurmiteException $e) {
            self::assertSame([$status, $status, $code, $message], [$e->status, $e->getCode(), $e->errorCode, $e->getMessage()]);
        }
    }

    /**
     * @return iterable<string, array{Response|TransportException, int, string, string}>
     */
    public static function failures(): iterable
    {
        yield 'API error' => [new Response(400, '{"status":false,"statusCode":400,"code":"INVALID_REQUEST_PARAMS","message":"Bad `price_amount`."}'), 400, 'INVALID_REQUEST_PARAMS', 'Bad `price_amount`.'];
        yield 'no code' => [new Response(401, '{"message":"Invalid API key."}'), 401, 'HTTP_401', 'Invalid API key.'];
        yield 'HTML' => [new Response(502, '<html>bad gateway</html>'), 502, 'HTTP_502', 'The server answered 502 without an error message.'];
        yield 'redirect' => [new Response(301, ''), 301, 'HTTP_301', 'The server answered 301 with a redirect. Use the final URL as the base URL.'];
        yield 'not JSON' => [new Response(200, '<html>'), 200, 'INVALID_RESPONSE', 'The body is not valid JSON'];
        yield 'other JSON' => [new Response(200, '{"message":[]}'), 200, 'INVALID_RESPONSE', 'The field `message` is missing or has the wrong type'];
        yield 'no connection' => [new TransportException('refused'), 0, 'NETWORK_ERROR', 'The request failed: refused'];
        yield 'timeout' => [new TransportException('No response in 30 s', true), 0, 'TIMEOUT', 'The request failed: No response in 30 s'];
    }

    #[DataProvider('badOptions')]
    public function testItRefusesABadUrlOrKey(string $url, string $key): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new TurmiteClient($url, $key);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function badOptions(): iterable
    {
        yield 'no scheme' => ['pay.example.com', 'tm_test'];
        yield 'other scheme' => ['file:///etc/passwd', 'tm_test'];
        yield 'query' => ['https://pay.example.com/?a=1', 'tm_test'];
        yield 'empty key' => ['https://pay.example.com', ''];
        yield 'line break in the key' => ['https://pay.example.com', "tm_test\r\nx-evil: 1"];
    }

    private function client(FakeTransport $transport): TurmiteClient
    {
        return new TurmiteClient('https://shop.example/pay/', 'tm_test', $transport);
    }
}
