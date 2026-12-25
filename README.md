# rest_api

A small REST API that manages a list of devices. It is written in plain PHP with MySQL and uses no framework.

I wrote it in 2021 as a small exercise without a framework and updated it in 2026 (PHP 8.2+, error handling, input validation, tests).

## Start with Docker

You need [Docker](https://docs.docker.com/) with Docker Compose. Run this in the root folder of the project:

```
docker compose up -d --build
```

This starts three containers. All ports are bound to `127.0.0.1` only.

| Service    | Address                 |
|------------|-------------------------|
| API        | `http://localhost:8080` |
| phpMyAdmin | `http://localhost:8000` |
| MySQL      | `localhost:3306`        |

On the first start MySQL creates the table `devices` with a few example rows from `dump/migration001.sql`.

### Configuration

The application reads its database settings from environment variables: `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` and `DB_DATABASE_NAME`. The defaults are in `inc/config.php`.

Without further setup Docker Compose uses the database user `rest_api` with the password `rest_api_dev`. This is a development default. To use your own passwords, copy `.env.example` to `.env` and change the values before the first start. You can log in to phpMyAdmin with the same user.

## Endpoints

| Method   | Path                | Description               | Body                                           | Success |
|----------|---------------------|---------------------------|------------------------------------------------|---------|
| `GET`    | `/api/devices`      | List all devices          | –                                              | `200`   |
| `GET`    | `/api/devices/{id}` | Get one device by its id  | –                                              | `200`   |
| `POST`   | `/api/devices`      | Add a device              | `device_id`, `device_type`, `damage_possible`  | `201`   |
| `PUT`    | `/api/devices/{id}` | Change a device           | `device_type`, `damage_possible`               | `200`   |
| `DELETE` | `/api/devices/{id}` | Delete a device           | –                                              | `200`   |

Fields:

- `device_id`: a positive integer
- `device_type`: a text of 1 to 255 characters
- `damage_possible`: `0` or `1`

The body of a `POST` request can be form data (`multipart/form-data` or `application/x-www-form-urlencoded`) or JSON. The body of a `PUT` request can be `application/x-www-form-urlencoded` or JSON. For JSON, send the header `Content-Type: application/json`.

Every response is JSON. Errors look like this: `{"error": "Device with id=5 not found"}`.

| Status | Meaning                                                        |
|--------|----------------------------------------------------------------|
| `400`  | The id or a field of the body is not valid                     |
| `404`  | There is no such route or no device with this id               |
| `405`  | The route does not support this method (see the `Allow` header)|
| `409`  | A device with this `device_id` already exists                  |
| `500`  | Internal error, the details are written to the server log only |

## Examples

You can send the requests with any tool, for example Postman. Here they are with curl.

List all devices:

```
curl http://localhost:8080/api/devices
```

Get one device:

```
curl http://localhost:8080/api/devices/97
```

```json
{"device_id":97,"device_type":"Tablet","damage_possible":1}
```

Add a device with form data:

```
curl -X POST http://localhost:8080/api/devices \
     -F device_id=500 -F device_type=Printer -F damage_possible=1
```

Add a device with JSON:

```
curl -X POST http://localhost:8080/api/devices \
     -H 'Content-Type: application/json' \
     -d '{"device_id": 501, "device_type": "Scanner", "damage_possible": 0}'
```

Change a device:

```
curl -X PUT http://localhost:8080/api/devices/500 \
     -d device_type=Laserprinter -d damage_possible=0
```

Delete a device:

```
curl -X DELETE http://localhost:8080/api/devices/500
```

## Tests

The tests send real HTTP requests and check status codes, headers and response bodies. They start PHP's built-in web server themselves, so they need PHP 8.2 or newer with the `mysqli` extension, [Composer](https://getcomposer.org/) and a MySQL database with the table `devices`, but no Apache.

With the containers from above running, the database is reachable on `127.0.0.1:3306`:

```
composer install
composer test
```

For another database, set the `DB_*` variables first, for example `DB_PORT=3307 DB_PASSWORD=secret composer test`.

The tests create and delete only the devices with the ids `990001` and `990002`. Other rows are left alone.

To run the same tests against a server that is already running, for example the Docker container, set `API_BASE_URI`:

```
API_BASE_URI=http://localhost:8080 composer test
```

The test for a failing database always uses the built-in server, because it needs a server that cannot reach its database.

GitHub Actions runs the tests on every push for PHP 8.2 to 8.5 with MySQL 8.4 (`.github/workflows/tests.yml`).
