<?php

declare(strict_types=1);

namespace App\Controller\Api;

abstract class BaseController
{
    private const INT_MAX = 2147483647; // upper limit of a MySQL INT column

    protected string $apiName = '';
    protected string $method; // GET|POST|PUT|DELETE|OPTIONS

    /** @var list<string> path segments of the request */
    protected array $requestUri;

    /** @var array<mixed> fields of the request body */
    protected array $requestParams = [];

    protected string $action = '';

    public function __construct()
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        header('Content-Type: application/json');

        // Only the path takes part in routing, a query string must not change the route.
        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        $this->requestUri = $path === '' ? [] : explode('/', trim($path, '/'));

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->method = $method === 'HEAD' ? 'GET' : $method;
    }

    public function run(): string
    {
        try {
            // Check URI: 1. api 2. apiName, then at most one id. For example ".../api/devices/97"
            if (
                array_shift($this->requestUri) !== 'api'
                || array_shift($this->requestUri) !== $this->apiName
                || count($this->requestUri) > 1
            ) {
                throw new HttpException(404, 'API Not Found');
            }

            $this->action = $this->getAction();
            if ($this->action === '') {
                // CORS preflight
                return $this->response(null, 204);
            }

            $this->requestParams = $this->readParams();

            return $this->{$this->action}();
        } catch (HttpException $e) {
            return $this->response(['error' => $e->getMessage()], $e->getCode());
        } catch (\Throwable $e) {
            error_log((string) $e);

            return $this->response(['error' => 'Internal Server Error'], 500);
        }
    }

    protected function response(mixed $data, int $status = 500): string
    {
        http_response_code($status);
        if ($status === 204) {
            header_remove('Content-Type');

            return '';
        }

        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * Name of the method that handles the request, or '' for OPTIONS.
     */
    protected function getAction(): string
    {
        $actions = $this->requestUri
            ? ['GET' => 'viewAction', 'PUT' => 'updateAction', 'DELETE' => 'deleteAction']
            : ['GET' => 'indexAction', 'POST' => 'createAction'];

        if (isset($actions[$this->method])) {
            return $actions[$this->method];
        }

        header('Allow: ' . implode(', ', array_keys($actions)) . ', OPTIONS');
        if ($this->method === 'OPTIONS') {
            return '';
        }

        throw new HttpException(405, 'Method Not Allowed');
    }

    /**
     * The id from the URI.
     */
    protected function getId(): int
    {
        return $this->parseId($this->requestUri[0] ?? null)
            ?? throw new HttpException(400, 'The id must be a positive integer');
    }

    /**
     * Only plain positive integers are accepted, so "97abc" is not read as 97.
     */
    protected function parseId(mixed $value): ?int
    {
        $text = is_int($value) ? (string) $value : $value;

        if (!is_string($text) || !ctype_digit($text) || strlen($text) > 10 || (int) $text < 1 || (int) $text > self::INT_MAX) {
            return null;
        }

        return (int) $text;
    }

    /**
     * Body of a POST or PUT request: JSON, or form fields.
     *
     * @return array<mixed>
     */
    private function readParams(): array
    {
        if ($this->method !== 'POST' && $this->method !== 'PUT') {
            return [];
        }

        $body = (string) file_get_contents('php://input');

        if (str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
            $params = json_decode($body, true);
            if (!is_array($params)) {
                throw new HttpException(400, 'The request body must be a JSON object');
            }

            return $params;
        }

        if ($this->method === 'POST') {
            return $_POST;
        }

        // PHP fills $_POST only for POST, the body of a PUT has to be parsed by hand.
        parse_str($body, $params);

        return $params;
    }

    abstract protected function indexAction(): string;
    abstract protected function viewAction(): string;
    abstract protected function createAction(): string;
    abstract protected function updateAction(): string;
    abstract protected function deleteAction(): string;
}
