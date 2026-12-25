<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/TestServer.php';

// Set API_BASE_URI to test a server that is already running, for example the Docker container.
if (!getenv('API_BASE_URI')) {
    $server = new TestServer();
    putenv('API_BASE_URI=' . $server->baseUri);
    register_shutdown_function($server->stop(...));
}
