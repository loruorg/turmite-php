<?php

declare(strict_types=1);

namespace Turmite\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Turmite\PayoutStatus;
use Turmite\Tests\Examples;
use Turmite\Webhook;
use Turmite\WebhookException;
use Turmite\WebhookFailure;

/**
 * @phpstan-type Vector array{name: string, body: string, body_pretty: string, body_reversed: string, secret: string, sig: string, signature_v1: string, timestamp: int}
 */
final class WebhookTest extends TestCase
{
    /**
     * @param Vector $v
     */
    #[DataProvider('vectors')]
    public function testIpnSignature(array $v): void
    {
        foreach (['body', 'body_reversed', 'body_pretty'] as $form) {
            self::assertTrue(Webhook::verifyIpnSignature($v[$form], $v['sig'], $v['secret']), $form);
            self::assertSame($v['body'], Webhook::canonicalJson($v[$form]), $form);
        }
        self::assertTrue(Webhook::verifyIpnSignature($v['body'], strtoupper($v['sig']), $v['secret']));
        self::assertFalse(Webhook::verifyIpnSignature($v['body'], $v['sig'], $v['secret'] . 'x'));
        self::assertFalse(Webhook::verifyIpnSignature(self::changeNumber($v['body']), $v['sig'], $v['secret']));
        self::assertFalse(Webhook::verifyIpnSignature($v['body'], '', $v['secret']));
        self::assertFalse(Webhook::verifyIpnSignature($v['body'], null, $v['secret']));
        self::assertFalse(Webhook::verifyIpnSignature('{"a":', $v['sig'], $v['secret']));
    }

    /**
     * @param Vector $v
     */
    #[DataProvider('vectors')]
    public function testTimestampSignature(array $v): void
    {
        $time = $v['timestamp'];
        $headers = ['X-Turmite-Timestamp' => (string) $time, 'X-Turmite-Signature' => $v['signature_v1']];
        $wrong = 'v1=' . str_repeat('0', 64);

        Webhook::verifySignature($v['body'], $headers, $v['secret'], now: $time);
        Webhook::verifySignature($v['body'], $headers, $v['secret'], now: $time + 300);
        Webhook::verifySignature($v['body'], ['x-turmite-signature' => [$wrong . ', ' . $v['signature_v1']]] + $headers, $v['secret'], now: $time);
        $this->fails(WebhookFailure::InvalidSignature, $v['body'], ['X-Turmite-Signature' => $wrong] + $headers, $v['secret'], $time);
        $this->fails(WebhookFailure::InvalidSignature, $v['body'], ['X-Turmite-Timestamp' => (string) ($time + 1)] + $headers, $v['secret'], $time);
        $this->fails(WebhookFailure::InvalidSignature, $v['body_pretty'], $headers, $v['secret'], $time);
        $this->fails(WebhookFailure::InvalidSignature, $v['body'], $headers, $v['secret'] . 'x', $time);
        $this->fails(WebhookFailure::TimestampOutOfRange, $v['body'], $headers, $v['secret'], $time + 301);
        $this->fails(WebhookFailure::TimestampOutOfRange, $v['body'], $headers, $v['secret'], $time - 301);
    }

    /**
     * @return iterable<string, array{Vector}>
     */
    public static function vectors(): iterable
    {
        /** @var list<Vector> $vectors */
        $vectors = json_decode((string) file_get_contents(__DIR__ . '/../fixtures/signatures.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($vectors as $vector) {
            yield $vector['name'] => [$vector];
        }
    }

    /**
     * @param array<mixed> $headers
     */
    #[DataProvider('headerShapes')]
    public function testItReadsEachHeaderShape(array $headers): void
    {
        self::assertSame('test', Webhook::verify('{"event":"test","delivery_id":"d1","created_at":1,"data":{"message":"Test"}}', $headers, 's', now: 1700000000)->name);
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function headerShapes(): iterable
    {
        $signature = 'v1=' . hash_hmac('sha256', '1700000000.{"event":"test","delivery_id":"d1","created_at":1,"data":{"message":"Test"}}', 's');

        yield 'getallheaders()' => [['X-Turmite-Timestamp' => '1700000000', 'X-Turmite-Signature' => $signature]];
        yield 'lists' => [['x-turmite-timestamp' => ['1700000000'], 'x-turmite-signature' => [$signature]]];
        yield '$_SERVER' => [['argc' => 0, 'HTTP_X_TURMITE_TIMESTAMP' => '1700000000', 'HTTP_X_TURMITE_SIGNATURE' => $signature]];
    }

    /**
     * @param array<mixed> $headers
     */
    #[DataProvider('badHeaders')]
    public function testItRefusesBadHeaders(WebhookFailure $failure, array $headers): void
    {
        $this->fails($failure, '{}', $headers, 's', 1700000000);
    }

    /**
     * @return iterable<string, array{WebhookFailure, array<mixed>}>
     */
    public static function badHeaders(): iterable
    {
        yield 'none' => [WebhookFailure::MissingHeader, []];
        yield 'no signature' => [WebhookFailure::MissingHeader, ['x-turmite-timestamp' => '1700000000', 'x-turmite-signature' => null]];
        yield 'no timestamp' => [WebhookFailure::MissingHeader, ['x-turmite-signature' => 'v1=00']];
        yield 'text as timestamp' => [WebhookFailure::InvalidTimestamp, ['x-turmite-timestamp' => '17e8', 'x-turmite-signature' => 'v1=00']];
        yield 'no scheme' => [WebhookFailure::InvalidSignature, ['x-turmite-timestamp' => '1700000000', 'x-turmite-signature' => hash_hmac('sha256', '1700000000.{}', 's')]];
    }

    public function testItReadsAPaymentIpn(): void
    {
        $event = $this->verify(Examples::PAYMENT);

        self::assertSame('payment.confirming', $event->name);
        self::assertSame('5524759814', $event->payment?->paymentId);
        self::assertNull($event->payout);
        self::assertNull($event->deliveryId);
    }

    public function testItReadsAPayoutIpn(): void
    {
        $event = $this->verify(Examples::PAYOUT);

        self::assertSame('payout.sent', $event->name);
        self::assertSame(PayoutStatus::SENT, $event->payout?->status);
        self::assertNull($event->payment);
    }

    public function testItReadsEndpointEvents(): void
    {
        $payment = $this->verify('{"event":"payment.confirming","delivery_id":"d1","created_at":1700000000,"data":' . Examples::PAYMENT . '}');
        $payout = $this->verify('{"event":"payout.sent","delivery_id":"d2","created_at":1700000000,"data":' . Examples::PAYOUT . '}');
        $test = $this->verify('{"event":"test","delivery_id":"d3","created_at":1700000000,"data":{"message":"Test event from Turmite."}}');

        self::assertSame(['payment.confirming', 'd1', 'ORDER-1001'], [$payment->name, $payment->deliveryId, $payment->payment?->orderId]);
        self::assertSame(['payout.sent', 'd2', '5000248325'], [$payout->name, $payout->deliveryId, $payout->payout?->id]);
        self::assertSame(['test', null, null], [$test->name, $test->payment, $test->payout]);
    }

    /**
     * @param Vector $v
     */
    #[DataProvider('vectors')]
    public function testItReadsThePaymentsOfOlderServers(array $v): void
    {
        if (!str_starts_with($v['name'], 'payment_') && $v['name'] !== 'endpoint_envelope') {
            $this->expectNotToPerformAssertions();

            return;
        }
        $event = Webhook::verify($v['body'], ['x-turmite-timestamp' => (string) $v['timestamp'], 'x-turmite-signature' => $v['signature_v1']], $v['secret'], now: $v['timestamp']);

        self::assertSame('5077125051', $event->payment?->paymentId);
        self::assertSame('1042', $event->payment->orderId);
        self::assertSame('0.00123', $event->payment->payAmount);
        self::assertNull($event->payment->withdrawalFee);
    }

    #[DataProvider('badBodies')]
    public function testItRefusesASignedBodyThatIsNotAnEvent(string $body): void
    {
        try {
            $this->verify($body);
            self::fail('No exception');
        } catch (WebhookException $e) {
            self::assertSame(WebhookFailure::InvalidBody, $e->failure);
            self::assertSame(400, $e->httpStatus());
        }
    }

    /**
     * @return iterable<array{string}>
     */
    public static function badBodies(): iterable
    {
        yield [''];
        yield ['{'];
        yield ['"text"'];
        yield ['{"a":1}'];
        yield ['{"payment_id":1}'];
        yield ['{"a":01}'];
    }

    public function testCanonicalJson(): void
    {
        self::assertSame("{\"\":3,\"B\":2,\"a\":1,\"é\":4,\"\u{FF61}\":6,\"\u{1F600}\":5}", Webhook::canonicalJson("{\"a\":1,\"B\":2,\"\":3,\"é\":4,\"\u{1F600}\":5,\"\u{FF61}\":6}"));
        self::assertSame('{"10":1,"9":2}', Webhook::canonicalJson('{"9":2,"10":1}'));
        self::assertSame('{"a":[1e+16,-0.0,5e-324,{}],"b":null}', Webhook::canonicalJson(" { \"b\" : null ,\n \"a\" : [ 1e+16 , -0.0 , 5e-324 , { } ] } "));
        self::assertSame("{\"s\":\"é/\\u0001\\u001f\\\"\u{2028}\"}", Webhook::canonicalJson('{"s":"\u00e9\/\u0001\u001F\"\u2028"}'));
    }

    #[DataProvider('invalidJson')]
    public function testCanonicalJsonRefusesInvalidJson(string $json): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Webhook::canonicalJson($json);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function invalidJson(): iterable
    {
        foreach (['', '{', '{"a":}', '{"a":1,}', '{"a":1} x', '[1,]', '[1 2]', '[01]', '{"a":1.}', '{"a":tru}', "[\"\x01\"]", "[\"\xC3\x28\"]", '["\ud800"]', str_repeat('[', 600) . str_repeat(']', 600)] as $json) {
            yield [$json];
        }
    }

    public function testAnEmptySecretIsAnError(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Webhook::verifyIpnSignature('{}', str_repeat('0', 128), '');
    }

    private function verify(string $body): \Turmite\WebhookEvent
    {
        $signature = 'v1=' . hash_hmac('sha256', '1700000000.' . $body, 's');

        return Webhook::verify($body, ['x-turmite-timestamp' => '1700000000', 'x-turmite-signature' => $signature], 's', now: 1700000000);
    }

    /**
     * @param array<mixed> $headers
     */
    private function fails(WebhookFailure $failure, string $body, array $headers, string $secret, int $now): void
    {
        try {
            Webhook::verifySignature($body, $headers, $secret, now: $now);
            self::fail('No exception');
        } catch (WebhookException $e) {
            self::assertSame($failure, $e->failure);
            self::assertSame(401, $e->httpStatus());
        }
    }

    /**
     * Changes the first digit outside a string.
     */
    private static function changeNumber(string $body): string
    {
        return (string) preg_replace_callback(
            '/"(?:[^"\\\\]++|\\\\.)*+"(*SKIP)(*FAIL)|\d/s',
            static fn(array $m): string => (string) (((int) $m[0] + 1) % 10),
            $body,
            1,
        );
    }
}
