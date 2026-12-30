<?php

declare(strict_types=1);

namespace Turmite\Tests;

/**
 * PHP's web server with fixtures/http.php on a free port.
 */
final class WebServer
{
    public readonly string $url;

    /** @var resource */
    private $process;

    public function __construct()
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0') ?: throw new \RuntimeException('No free port');
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        $null = ['file', '/dev/null', 'w'];
        $this->process = proc_open([PHP_BINARY, '-S', $address, __DIR__ . '/fixtures/http.php'], [1 => $null, 2 => $null], $pipes)
            ?: throw new \RuntimeException('The web server did not start');
        $this->url = 'http://' . $address;
        for ($i = 0; $i < 100 && @stream_socket_client('tcp://' . $address) === false; ++$i) {
            usleep(50_000);
        }
    }

    public function stop(): void
    {
        proc_terminate($this->process);
        proc_close($this->process);
    }
}
