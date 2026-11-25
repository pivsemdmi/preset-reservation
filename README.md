# preset-reservation

This project is a Phalcon scaffold for a preset catalog and reservation service.

## First start

You need Docker and the Docker Compose plugin. Run the commands from the project root.

For rootless Docker, set `UID=0` and `GID=0` in `.env` before you build.

If `.env` is missing, copy `.env.example`.

```sh
cp .env.example .env
```

```sh
docker compose build &&
docker compose run --rm --no-deps app composer install &&
docker compose up -d --wait
```

Open <http://localhost:8080>.
