<?php

declare(strict_types=1);

use App\Controller\Api\DeviceController;

// Errors go to the server log. A client only ever receives JSON.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/inc/config.php';

echo (new DeviceController())->run();
