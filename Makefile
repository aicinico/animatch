.PHONY: start-api stop-api load-demo test-all test-api test-e2e

# Start the API (Docker containers)
start-api:
	cd api && docker compose up --wait

# Stop the API
stop-api:
	cd api && docker compose down

# Erase ALL the local data and photos, then load the demo data
load-demo: start-api
	cd api && docker compose exec -T php bin/console doctrine:database:drop --force --if-exists
	cd api && docker compose exec -T php bin/console doctrine:database:create
	cd api && docker compose exec -T php bin/console doctrine:migrations:migrate --no-interaction
	cd api && docker compose exec -T php sh -c 'rm -f public/uploads/*.webp'
	cd api && docker compose exec -T php bin/console app:load-demo

# Run all the tests
test-all: test-api test-e2e

# API tests (PHPUnit), creating the test database if needed
test-api: start-api
	cd api && docker compose exec -T php bin/console doctrine:database:create --env=test --if-not-exists
	cd api && docker compose exec -T php bin/phpunit

# End-to-end tests (Playwright)
test-e2e: start-api
	cd e2e && npm test
