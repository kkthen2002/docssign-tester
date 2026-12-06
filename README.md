# docssign-tester

Acceptance harness that exercises the `docssign` service. Laravel 13 on PHP 8.4.27.

## Status

Skeleton. One acceptance test exists: it calls the service's `GET /health` on the
compose network and asserts the response. The tester keeps its own database
(`db-tester` in `docssign-stack`) so a test run can never touch the service's data.

## Run in the stack

`docssign-stack` runs this harness from the image named by `DOCSSIGN_TESTER_IMAGE`
(container port 8000). Build it from this directory:

```sh
docker build -t docssign-tester:local .
```

With the stack up, run the suite inside the tester container:

```sh
docker compose exec docssign-tester php artisan test
```

## Run locally

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan test
```

`DOCSSIGN_BASE_URL` defaults to `http://docssign:3000` (the compose network). For a
local service, set it to `http://127.0.0.1:3000`.

## Layout

| Path | Purpose |
| --- | --- |
| `tests/Feature/DocssignHealthTest.php` | Calls the service's `/health` endpoint |
| `Dockerfile` | Image used by `docssign-stack` |
