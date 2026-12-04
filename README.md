# preset-reservation

Preset catalog and reservation service built with Phalcon, MySQL, Volt and Vue 3.

## Features

- View, filter, and sort presets.
- Preview and reserve presets.
- View products.
- Manage presets and products through the API.

## First start

You need Docker and the Docker Compose plugin. Run the commands from the project root.

If `.env` is missing, copy `resources/.env.example`.

```sh
cp resources/.env.example .env &&
cat .env
```

```sh
docker compose build &&
docker compose up -d --wait database &&
docker compose run --rm --no-deps app composer install &&
docker compose run --rm --no-deps app composer migrate &&
docker compose up -d --wait
```

Open <http://localhost:8080>. Use either token for the catalog. Use the manager token for Products.

Load demo data.

```sh
docker compose exec app composer seed
```

Stop the project.

```sh
docker compose down
```

Start it again.

```sh
docker compose up -d --wait
```

## Tests

After you start the app, run these commands.

```sh
docker compose exec app composer migrate:test
docker compose exec app composer check
```
