# preset-reservation

Preset catalog and reservation service built with Phalcon, MySQL, Volt and Vue 3.

## Features

- View, filter, and sort presets.
- Preview and reserve presets.
- View products.
- Manage presets and products through the API.

## First start

You need Git, Docker, and the Docker Compose plugin.

Clone the repository:

```sh
git clone https://github.com/pivsemdmi/preset-reservation.git &&
cd preset-reservation
```

If `.env` is missing:

```sh
cp resources/.env.example .env
```

Read `CLIENT_API_TOKEN` and `MANAGER_API_TOKEN` from `.env`:

```sh
cat .env
```

Build and start:

```sh
docker compose build &&
docker compose up -d --wait database &&
docker compose run --rm --no-deps app composer install &&
docker compose run --rm --no-deps app composer migrate &&
docker compose up -d --wait
```

Seed an empty catalog:

```sh
docker compose exec app composer seed
```

Open <http://localhost:8080>. Use either token for the catalog. Use the manager token for Products.

Stop:

```sh
docker compose down
```

Start again:

```sh
docker compose up -d --wait
```

Reset (deletes all data):

```sh
docker compose down -v &&
docker compose up -d --wait database &&
docker compose run --rm --no-deps app composer migrate &&
docker compose up -d --wait
```

## Tests

Start the app and run:

```sh
docker compose exec app composer migrate:test &&
docker compose exec app composer check
```
