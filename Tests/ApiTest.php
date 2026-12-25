<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

class ApiTest extends TestCase
{
    // The tests create and delete only these ids, other rows of the database are left alone.
    private const ID = 990001;
    private const OTHER_ID = 990002;

    private Client $http;

    protected function setUp(): void
    {
        $this->http = self::client((string) getenv('API_BASE_URI'));
        $this->removeTestDevices();
    }

    protected function tearDown(): void
    {
        $this->removeTestDevices();
    }

    public function testListReturnsAllDevicesOrderedById(): void
    {
        $this->createDevice(self::OTHER_ID, 'Second');
        $this->createDevice(self::ID, 'First');

        $response = $this->http->get('/api/devices');
        $devices = $this->json($response, 200);

        $this->assertTrue(array_is_list($devices));
        $ids = array_column($devices, 'device_id');
        $sorted = $ids;
        sort($sorted);
        $this->assertSame($sorted, $ids);
        $this->assertContains(
            ['device_id' => self::ID, 'device_type' => 'First', 'damage_possible' => 1],
            $devices
        );
    }

    public function testQueryStringDoesNotBreakRouting(): void
    {
        $this->assertTrue(array_is_list($this->json($this->http->get('/api/devices?page=1'), 200)));

        $this->createDevice(self::ID, 'Tablet');
        $device = $this->json($this->http->get('/api/devices/' . self::ID . '?fields=all'), 200);
        $this->assertSame(self::ID, $device['device_id']);
    }

    public function testCreateWithFormData(): void
    {
        $response = $this->http->post('/api/devices', ['form_params' => [
            'device_id' => self::ID,
            'device_type' => 'Kaffeemaschine',
            'damage_possible' => 0,
        ]]);

        $expected = ['device_id' => self::ID, 'device_type' => 'Kaffeemaschine', 'damage_possible' => 0];
        $this->assertSame($expected, $this->json($response, 201));
        $this->assertSame($expected, $this->json($this->http->get('/api/devices/' . self::ID), 200));
    }

    public function testCreateWithJson(): void
    {
        $response = $this->http->post('/api/devices', ['json' => [
            'device_id' => self::ID,
            'device_type' => 'Gerät für Tests',
            'damage_possible' => true,
        ]]);

        $expected = ['device_id' => self::ID, 'device_type' => 'Gerät für Tests', 'damage_possible' => 1];
        $this->assertSame($expected, $this->json($response, 201));
        $this->assertSame($expected, $this->json($this->http->get('/api/devices/' . self::ID), 200));
    }

    public function testCreateRejectsInvalidInput(): void
    {
        $response = $this->http->post('/api/devices', ['form_params' => [
            'device_id' => 'abc',
            'device_type' => ' ',
            'damage_possible' => 'maybe',
        ]]);

        $body = $this->json($response, 400);
        $this->assertSame(['device_id', 'device_type', 'damage_possible'], array_keys($body['fields']));

        $this->json($this->http->post('/api/devices'), 400);
        $this->json($this->http->post('/api/devices', [
            'headers' => ['Content-Type' => 'application/json'],
            'body' => '{not json',
        ]), 400);
        $this->json($this->http->post('/api/devices', ['form_params' => [
            'device_id' => self::ID,
            'device_type' => str_repeat('x', 256),
            'damage_possible' => 1,
        ]]), 400);

        $this->json($this->http->get('/api/devices/' . self::ID), 404);
    }

    public function testCreateRejectsDuplicateId(): void
    {
        $this->createDevice(self::ID, 'Original');

        $response = $this->http->post('/api/devices', ['form_params' => [
            'device_id' => self::ID,
            'device_type' => 'Copy',
            'damage_possible' => 0,
        ]]);

        $this->assertStringContainsString('already exists', $this->json($response, 409)['error']);
        $this->assertSame('Original', $this->json($this->http->get('/api/devices/' . self::ID), 200)['device_type']);
    }

    public function testUpdate(): void
    {
        $this->createDevice(self::ID, 'Before');

        $response = $this->http->put('/api/devices/' . self::ID, ['form_params' => [
            'device_type' => 'After',
            'damage_possible' => 0,
        ]]);

        $expected = ['device_id' => self::ID, 'device_type' => 'After', 'damage_possible' => 0];
        $this->assertSame($expected, $this->json($response, 200));
        $this->assertSame($expected, $this->json($this->http->get('/api/devices/' . self::ID), 200));

        // Sending the same values again changes no row and is still a success.
        $response = $this->http->put('/api/devices/' . self::ID, ['json' => [
            'device_type' => 'After',
            'damage_possible' => 0,
        ]]);
        $this->assertSame($expected, $this->json($response, 200));
    }

    public function testUpdateRejectsInvalidInputAndUnknownDevice(): void
    {
        $this->createDevice(self::ID, 'Before');

        $body = $this->json($this->http->put('/api/devices/' . self::ID, ['form_params' => [
            'device_type' => 'After',
        ]]), 400);
        $this->assertSame(['damage_possible'], array_keys($body['fields']));
        $this->assertSame('Before', $this->json($this->http->get('/api/devices/' . self::ID), 200)['device_type']);

        $this->json($this->http->put('/api/devices/' . self::OTHER_ID, ['form_params' => [
            'device_type' => 'After',
            'damage_possible' => 1,
        ]]), 404);
    }

    public function testDelete(): void
    {
        $this->createDevice(self::ID, 'Short-lived');

        $this->assertSame(['message' => 'Data deleted'], $this->json($this->http->delete('/api/devices/' . self::ID), 200));
        $this->json($this->http->get('/api/devices/' . self::ID), 404);
        $this->json($this->http->delete('/api/devices/' . self::ID), 404);
    }

    public function testIdMustBeAPositiveInteger(): void
    {
        $this->createDevice(self::ID, 'Tablet');

        foreach (['abc', self::ID . 'abc', '0', '-1', '1.5', '99999999999'] as $id) {
            $this->json($this->http->get("/api/devices/$id"), 400);
            $this->json($this->http->put("/api/devices/$id", ['form_params' => [
                'device_type' => 'Changed',
                'damage_possible' => 1,
            ]]), 400);
            $this->json($this->http->delete("/api/devices/$id"), 400);
        }

        $this->assertSame('Tablet', $this->json($this->http->get('/api/devices/' . self::ID), 200)['device_type']);
    }

    public function testUnknownRouteIsJson404(): void
    {
        foreach (['/', '/api', '/api/nothing', '/api/devices/1/extra', '/index.php'] as $path) {
            $this->assertSame(['error' => 'API Not Found'], $this->json($this->http->get($path), 404), $path);
        }
    }

    public function testUnsupportedMethodIsJson405(): void
    {
        $response = $this->http->put('/api/devices', ['form_params' => ['device_type' => 'x', 'damage_possible' => 1]]);
        $this->assertSame(['error' => 'Method Not Allowed'], $this->json($response, 405));
        $this->assertSame('GET, POST, OPTIONS', $response->getHeaderLine('Allow'));

        $this->json($this->http->delete('/api/devices'), 405);
        $this->json($this->http->patch('/api/devices/' . self::ID), 405);

        $response = $this->http->post('/api/devices/' . self::ID);
        $this->json($response, 405);
        $this->assertSame('GET, PUT, DELETE, OPTIONS', $response->getHeaderLine('Allow'));
    }

    public function testOptionsAnswersCorsPreflight(): void
    {
        $response = $this->http->options('/api/devices');

        $this->assertSame(204, $response->getStatusCode());
        $this->assertSame('', (string) $response->getBody());
        $this->assertSame('*', $response->getHeaderLine('Access-Control-Allow-Origin'));
        $this->assertSame('GET, POST, OPTIONS', $response->getHeaderLine('Allow'));
    }

    public function testProjectFilesAreNotServed(): void
    {
        foreach (['/inc/config.php', '/composer.json', '/dump/migration001.sql', '/docker-compose.yml'] as $path) {
            $this->assertSame(['error' => 'API Not Found'], $this->json($this->http->get($path), 404), $path);
        }
    }

    public function testDatabaseFailureIsJson500WithoutDetails(): void
    {
        // A second server whose database port is closed.
        $server = new TestServer(['DB_HOST' => '127.0.0.1', 'DB_PORT' => '1']);
        try {
            $response = self::client($server->baseUri)->get('/api/devices');
        } finally {
            $server->stop();
        }

        $this->assertSame(['error' => 'Internal Server Error'], $this->json($response, 500));
    }

    private static function client(string $baseUri): Client
    {
        return new Client(['base_uri' => $baseUri, 'http_errors' => false, 'timeout' => 10]);
    }

    /**
     * Checks status and content type and returns the decoded body.
     */
    private function json(ResponseInterface $response, int $expectedStatus): array
    {
        $body = (string) $response->getBody();

        $this->assertSame($expectedStatus, $response->getStatusCode(), $body);
        $this->assertSame('application/json', $response->getHeaderLine('Content-Type'));

        return json_decode($body, true, flags: JSON_THROW_ON_ERROR);
    }

    private function createDevice(int $id, string $type): void
    {
        $response = $this->http->post('/api/devices', ['form_params' => [
            'device_id' => $id,
            'device_type' => $type,
            'damage_possible' => 1,
        ]]);

        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
    }

    private function removeTestDevices(): void
    {
        foreach ([self::ID, self::OTHER_ID] as $id) {
            $status = $this->http->delete("/api/devices/$id")->getStatusCode();
            if ($status !== 200 && $status !== 404) {
                $this->fail("Could not reset the test data: DELETE /api/devices/$id answered $status. Is the database reachable?");
            }
        }
    }
}
