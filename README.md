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

## API

Use `Authorization: Bearer <token>` and `Content-Type: application/json` for JSON bodies.

| Method | Path                                     | Role            | Success |
|--------|------------------------------------------|-----------------|---------|
| GET    | `/api/presets`                           | Client, Manager | 200     |
| GET    | `/api/presets/{id}`                      | Client, Manager | 200     |
| POST   | `/api/presets/{id}/reserve`              | Client, Manager | 200     |
| POST   | `/api/presets`                           | Manager         | 201     |
| PATCH  | `/api/presets/{id}`                      | Manager         | 200     |
| DELETE | `/api/presets/{id}`                      | Manager         | 200     |
| POST   | `/api/presets/{id}/products`             | Manager         | 200     |
| DELETE | `/api/presets/{id}/products/{productId}` | Manager         | 200     |
| GET    | `/api/products`                          | Manager         | 200     |
| POST   | `/api/products`                          | Manager         | 201     |
| PATCH  | `/api/products/{id}`                     | Manager         | 200     |
| DELETE | `/api/products/{id}`                     | Manager         | 200     |

### List parameters

| Parameter   | Values                               | Default |
|-------------|--------------------------------------|---------|
| `page`      | Positive integer                     | `1`     |
| `per_page`  | 1–10                                 | `10`    |
| `status`    | `available`, `reserved`              | All     |
| `sort`      | `id`, `total_price`, `product_count` | `id`    |
| `direction` | `asc`, `desc`                        | `asc`   |

`status`, `sort`, and `direction` apply only to presets.

### Request examples

Start with fresh demo data.

```sh
BASE=http://localhost:8080/api
C='client-development-token'
M='manager-development-token'
```

List presets, view a preset, and list products:

```sh
curl -H "Authorization: Bearer $C" "$BASE/presets?per_page=1"
curl -H "Authorization: Bearer $C" "$BASE/presets/1"
curl -H "Authorization: Bearer $M" "$BASE/products?per_page=1"
```

<details>
<summary>Responses</summary>

List presets (200):

```json
{
  "data": [
    {
      "id": 1,
      "name": "Everyday Set",
      "status": "available",
      "product_count": 2,
      "total_price": 10000,
      "price": 12000
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 1,
    "total": 12,
    "total_pages": 12
  }
}
```

View a preset (200):

```json
{
  "data": {
    "id": 1,
    "name": "Everyday Set",
    "status": "available",
    "product_count": 2,
    "total_price": 10000,
    "price": 12000,
    "products": [
      {"name": "Cotton Towel", "price": 6000},
      {"name": "Ceramic Mug", "price": 4000}
    ]
  }
}
```

List products (200):

```json
{
  "data": [
    {
      "id": 1,
      "name": "Cotton Towel",
      "price": 6000,
      "preset_id": 1
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 1,
    "total": 27,
    "total_pages": 27
  }
}
```

</details>

Reserve a preset:

```sh
curl -X POST -H "Authorization: Bearer $C" "$BASE/presets/1/reserve"
```

<details>
<summary>Response</summary>

200:

```json
{
  "data": {
    "id": 1,
    "status": "reserved"
  }
}
```

</details>
