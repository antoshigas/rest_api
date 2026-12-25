<?php

declare(strict_types=1);

namespace App\Controller\Api;

/**
 * An error that is safe to show to the client. The code is the HTTP status.
 */
class HttpException extends \RuntimeException
{
    public function __construct(int $status, string $message)
    {
        parent::__construct($message, $status);
    }
}
