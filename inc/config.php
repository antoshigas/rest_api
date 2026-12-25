<?php

declare(strict_types=1);

// Settings come from the environment. The defaults match docker-compose.yml
// and are meant for local development only.
define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_PORT', (int) (getenv('DB_PORT') ?: 3306));
define('DB_USERNAME', getenv('DB_USERNAME') ?: 'rest_api');
define('DB_PASSWORD', getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : 'rest_api_dev');
define('DB_DATABASE_NAME', getenv('DB_DATABASE_NAME') ?: 'rest_api');
