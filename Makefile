include .env
export APP_VERSION DOCKER_REGISTRY

.DEFAULT_GOAL := start
.PHONY: build app-build test-build sync-vendor rebuild start restart stop push logs format format-check shell console composer test test-coverage

build: app-build test-build

app-build:
	docker build --build-arg PHP_VERSION=$(PHP_VERSION) \
		-t $(DOCKER_REGISTRY)/$(APP_NAME):$(APP_VERSION) \
		-f docker/php/Dockerfile .

test-build:
	docker build --build-arg APP_IMAGE=$(DOCKER_REGISTRY)/$(APP_NAME):$(APP_VERSION) \
		-t $(TEST_IMAGE) -f docker/php-tests/Dockerfile .

sync-vendor:
	@set -eu; \
	container_id=$$(docker create $(TEST_IMAGE)); \
	trap 'docker rm "$$container_id" >/dev/null' EXIT; \
	rm -rf "$(CURDIR)/vendor"; \
	docker cp "$$container_id:/var/www/html/vendor" "$(CURDIR)/vendor"

rebuild: build
	docker compose up -d --wait --force-recreate --remove-orphans

start:
	docker compose up -d --wait

restart:
	docker compose restart

stop:
	docker compose down

push:
	docker push $(DOCKER_REGISTRY)/$(APP_NAME):$(APP_VERSION)

logs:
	docker compose logs -f

format:
	docker run --rm --user "$$(id -u):$$(id -g)" -v "$(CURDIR):/code" -w /code \
		ghcr.io/php-cs-fixer/php-cs-fixer:3-php8.4 fix --config=.php-cs-fixer.dist.php

format-check:
	docker run --rm --user "$$(id -u):$$(id -g)" -v "$(CURDIR):/code:ro" -w /code \
		ghcr.io/php-cs-fixer/php-cs-fixer:3-php8.4 fix --config=.php-cs-fixer.dist.php --dry-run --diff

shell:
	docker compose exec app sh

console:
	docker compose exec app php bin/console $(ARGS)

# Run Composer against local project files using the application's PHP runtime.
composer:
	docker compose run --rm --no-deps \
		--entrypoint composer \
		--user "$$(id -u):$$(id -g)" \
		-e COMPOSER_HOME=/tmp/composer \
		-v "$(CURDIR):/var/www/html" \
		-w /var/www/html \
		app $(ARGS)

test:
	docker run --rm \
		-v "$(CURDIR)/src:/var/www/html/src:ro" \
		-v "$(CURDIR)/config:/var/www/html/config:ro" \
		-v "$(CURDIR)/tests:/var/www/html/tests:ro" \
		-v "$(CURDIR)/phpunit.dist.xml:/var/www/html/phpunit.dist.xml:ro" \
		$(TEST_IMAGE) --configuration /var/www/html/phpunit.dist.xml --testdox $(ARGS)


test-coverage:
	docker run --rm \
		-e XDEBUG_MODE=coverage \
		-v "$(CURDIR)/src:/var/www/html/src:ro" \
		-v "$(CURDIR)/config:/var/www/html/config:ro" \
		-v "$(CURDIR)/tests:/var/www/html/tests:ro" \
		-v "$(CURDIR)/phpunit.dist.xml:/var/www/html/phpunit.dist.xml:ro" \
		-v "$(CURDIR)/coverage:/var/www/html/coverage" \
		--entrypoint php \
		$(TEST_IMAGE) -d memory_limit=1G \
		vendor/bin/phpunit --testsuite Unit --coverage-text \
		--coverage-html /var/www/html/coverage
