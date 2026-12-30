<?php

declare(strict_types=1);

namespace Turmite\Tests\Unit\Http;

use PHPUnit\Framework\TestCase;
use Turmite\Http\CurlTransport;
use Turmite\Http\TransportException;
use Turmite\Tests\WebServer;

final class CurlTransportTest extends TestCase
{
    private static WebServer $server;

    public static function setUpBeforeClass(): void
    {
        self::$server = new WebServer();
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();
    }

    public function testItSendsTheRequest(): void
    {
        $response = (new CurlTransport())->send('POST', self::$server->url . '/v1/x?a=1', ['x-api-key' => 'tm_test', 'content-type' => 'application/json'], '{"a":"@é"}');

        self::assertSame(201, $response->status);
        self::assertSame(
            ['method' => 'POST', 'path' => '/v1/x?a=1', 'key' => 'tm_test', 'type' => 'application/json', 'body' => '{"a":"@é"}'],
            json_decode($response->body, true),
        );
    }

    public function testItDoesNotFollowARedirect(): void
    {
        self::assertSame(302, (new CurlTransport())->send('GET', self::$server->url . '/redirect', [], null)->status);
    }

    public function testATimeoutIsMarked(): void
    {
        try {
            (new CurlTransport(1))->send('GET', self::$server->url . '/slow', [], null);
            self::fail('No exception');
        } catch (TransportException $e) {
            self::assertTrue($e->timedOut);
            self::assertSame('No response in 1 s', $e->getMessage());
        }
    }

    public function testAFailedConnectionAndAnotherProtocolAreErrors(): void
    {
        foreach (['http://127.0.0.1:1/', 'file:///etc/hostname'] as $url) {
            try {
                (new CurlTransport())->send('GET', $url, [], null);
                self::fail('No exception');
            } catch (TransportException $e) {
                self::assertFalse($e->timedOut);
                self::assertNotSame('', $e->getMessage());
            }
        }
    }
}
