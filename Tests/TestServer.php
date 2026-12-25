<?php

declare(strict_types=1);

/**
 * Runs the API on PHP's built-in web server, so the tests need a database but no Apache.
 */
final class TestServer
{
    /** @var resource */
    private $process;

    public readonly string $baseUri;

    /**
     * @param array<string, string> $env variables that differ from the current environment
     */
    public function __construct(array $env = [])
    {
        $root = dirname(__DIR__);
        $port = self::freePort();
        $log = sys_get_temp_dir() . '/rest_api_test_server.log';

        $process = proc_open(
            [PHP_BINARY, '-S', "127.0.0.1:$port", "$root/index.php"],
            [['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], ['file', $log, 'a'], ['file', $log, 'a']],
            $pipes,
            $root,
            $env + getenv()
        );
        if ($process === false) {
            throw new RuntimeException('Could not start the PHP built-in server');
        }

        $this->process = $process;
        $this->baseUri = "http://127.0.0.1:$port";
        $this->waitUntilReady($port);
    }

    public function stop(): void
    {
        if (proc_get_status($this->process)['running']) {
            proc_terminate($this->process);
        }
        proc_close($this->process);
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        return $port;
    }

    private function waitUntilReady(int $port): void
    {
        for ($i = 0; $i < 50; $i++) {
            $connection = @fsockopen('127.0.0.1', $port, $errno, $error, 0.1);
            if ($connection !== false) {
                fclose($connection);

                return;
            }
            usleep(100_000);
        }

        $this->stop();
        throw new RuntimeException("The PHP built-in server did not start on port $port");
    }
}
