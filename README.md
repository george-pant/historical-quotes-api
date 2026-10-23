# Historical Quotes API

A REST API built with Symfony 7.4 and PHP 8.4 as a technical assignment.

The application retrieves historical stock quotes for a company and date range, returns the results as JSON, and emails a CSV report.

Company information is retrieved from the DataHub directory with HTTP. 

Historical quotes are loaded from a local JSON dataset.

## Implementation notes

Obviously, for such a simple use case, a much smaller codebase could have been created.

The implementation focuses on a working end-to-end flow, input validation, testability, and maintainable code within the scope and limitations of a technical assignment.

I tried to build an application that follows sound design principles and can be maintained and extended in a real-life application if needed.

With performance in mind, the HTTP request to retrieve company data is made using a caching HTTP client. In a real implementation, the company data could be cached in a format that would not require iteration to access individual companies.

However, the main performance limitation is synchronous email sending, which could be improved by handling email delivery asynchronously.

For ease of use I provide a working .env file.

## Build and start

Requires Docker with Docker Compose and Make.

Build the application and test images:

```sh
make build
```

This builds the application image and a separate test image containing PHPUnit and Xdebug.

Or build the application image manually:

```sh
docker build \
  --build-arg PHP_VERSION=<PHP_VERSION> \
  -t <DOCKER_REGISTRY>/<APP_NAME>:<APP_VERSION> \
  -f docker/php/Dockerfile .
```

Start the application:

```sh
make start
# Or:
docker compose up -d --wait
```

## API Documentation

The API is documented using OpenAPI 3.0.

See the [OpenAPI specification](docs/openapi.yaml) for the available endpoints, request and response schemas, and error codes.

Postman Collection and environment files are provided in `/postman` folder.

## Useful commands

### Docker

| Action | Make | Equivalent command |
|---|---|---|
| Build images | `make build` | `make app-build && make test-build` |
| Start containers | `make start` | `docker compose up -d --wait` |
| Restart containers | `make restart` | `docker compose restart` |
| Stop and remove containers | `make stop` | `docker compose down` |
| Rebuild and recreate containers | `make rebuild` | `make build && docker compose up -d --wait --force-recreate --remove-orphans` |
| Push application image | `make push` | `docker push <DOCKER_REGISTRY>/<APP_NAME>:<APP_VERSION>` |
| Open application shell | `make shell` | `docker compose exec app sh` |
| Follow logs | `make logs` | `docker compose logs -f` |

### Development

| Action | Command |
|---|---|
| Run Symfony console command | `make console ARGS="cache:clear"` |
| Run Composer | `make composer ARGS="install"` |
| Copy vendor directory from test image | `make sync-vendor` |
| Format PHP files | `make format` |
| Check formatting without changes | `make format-check` |
| Run unit tests | `make test` |
| Run specific tests | `make test ARGS="--filter ValidDateRangeValidatorTest"` |
| Generate coverage report | `make test-coverage` |

The HTML coverage report is generated in `coverage/index.html`.

## Testing

Unit tests are executed in a dedicated Docker image using PHPUnit.

```sh
make test
```

Generate a code coverage report using Xdebug:

```sh
make test-coverage
```

This produces a coverage summary in the terminal and an HTML report in `coverage/index.html`.

## Logging

Application logs are collected by Docker. View them with:

```sh
make logs
```

Or view only PHP application logs:

```sh
docker compose logs -f app
```

Application exceptions are handled by the API exception subscriber and converted into JSON error responses. Technical diagnostics are retained in server logs rather than exposed to API clients.
