<?php

declare(strict_types=1);

namespace Turmite\Tests\Unit\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use PHPUnit\Framework\TestCase;
use Turmite\Http\Psr18Transport;
use Turmite\Http\TransportException;
use Turmite\Tests\WebServer;

final class Psr18TransportTest extends TestCase
{
    public function testItSendsTheRequestThroughTheClient(): void
    {
        $server = new WebServer();
        $response = $this->transport()->send('POST', $server->url . '/v1/x?a=1', ['x-api-key' => 'tm_test', 'content-type' => 'application/json'], '{"a":"é"}');
        $redirect = $this->transport()->send('GET', $server->url . '/redirect', [], null);
        $server->stop();

        self::assertSame(201, $response->status);
        self::assertSame(
            ['method' => 'POST', 'path' => '/v1/x?a=1', 'key' => 'tm_test', 'type' => 'application/json', 'body' => '{"a":"é"}'],
            json_decode($response->body, true),
        );
        self::assertSame(302, $redirect->status);
    }

    public function testAClientErrorIsATransportException(): void
    {
        $this->expectException(TransportException::class);

        $this->transport()->send('GET', 'http://127.0.0.1:1/', [], null);
    }

    private function transport(): Psr18Transport
    {
        $factory = new HttpFactory();

        return new Psr18Transport(new Client(['timeout' => 20]), $factory, $factory);
    }
}
