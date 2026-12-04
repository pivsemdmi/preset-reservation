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

Create two products:

```sh
curl -X POST -H "Authorization: Bearer $M" -H 'Content-Type: application/json' \
  -d '{"name":"Demo product A","price":600}' "$BASE/products"
curl -X POST -H "Authorization: Bearer $M" -H 'Content-Type: application/json' \
  -d '{"name":"Demo product B","price":900}' "$BASE/products"
```

<details>
<summary>Responses</summary>

Create product A (201):

```json
{
  "data": {
    "id": 28,
    "name": "Demo product A",
    "price": 600,
    "preset_id": null
  }
}
```

Create product B (201):

```json
{
  "data": {
    "id": 29,
    "name": "Demo product B",
    "price": 900,
    "preset_id": null
  }
}
```

</details>

Use the product IDs from the responses:

```sh
A=28
B=29
```

Create a preset:

```sh
curl -X POST -H "Authorization: Bearer $M" -H 'Content-Type: application/json' \
  -d "{\"name\":\"Demo preset\",\"price\":1200,\"product_ids\":[$A]}" "$BASE/presets"
```

<details>
<summary>Response</summary>

201:

```json
{
  "data": {
    "id": 13,
    "name": "Demo preset",
    "status": "available",
    "product_count": 1,
    "total_price": 600,
    "price": 1200
  }
}
```

</details>

Use the preset ID from the response:

```sh
P=13
```

Add a product and update prices:

```sh
curl -X POST -H "Authorization: Bearer $M" -H 'Content-Type: application/json' \
  -d "{\"product_id\":$B}" "$BASE/presets/$P/products"
curl -X PATCH -H "Authorization: Bearer $M" -H 'Content-Type: application/json' \
  -d '{"price":700}' "$BASE/products/$A"
curl -X PATCH -H "Authorization: Bearer $M" -H 'Content-Type: application/json' \
  -d '{"price":1300}' "$BASE/presets/$P"
```

<details>
<summary>Responses</summary>

Add product B (200):

```json
{
  "data": {
    "id": 13,
    "name": "Demo preset",
    "status": "available",
    "product_count": 2,
    "total_price": 1500,
    "price": 1200
  }
}
```

Update product A (200):

```json
{
  "data": {
    "id": 28,
    "name": "Demo product A",
    "price": 700,
    "preset_id": 13
  }
}
```

Update the preset (200):

```json
{
  "data": {
    "id": 13,
    "name": "Demo preset",
    "status": "available",
    "product_count": 2,
    "total_price": 1600,
    "price": 1300
  }
}
```

</details>

Detach a product, delete it, and delete the preset:

```sh
curl -X DELETE -H "Authorization: Bearer $M" "$BASE/presets/$P/products/$B"
curl -X DELETE -H "Authorization: Bearer $M" "$BASE/products/$B"
curl -X DELETE -H "Authorization: Bearer $M" "$BASE/presets/$P"
```

<details>
<summary>Responses</summary>

Remove product B from the preset (200):

```json
{
  "data": {
    "id": 13,
    "name": "Demo preset",
    "status": "available",
    "product_count": 1,
    "total_price": 700,
    "price": 1300
  }
}
```

Delete product B (200):

```json
{
  "data": {
    "id": 29
  }
}
```

Delete the preset (200):

```json
{
  "data": {
    "id": 13
  }
}
```

</details>

### Errors

| HTTP | Code                         |
|------|------------------------------|
| 401  | `UNAUTHENTICATED`            |
| 403  | `FORBIDDEN`                  |
| 404  | `RESOURCE_NOT_FOUND`         |
| 405  | `METHOD_NOT_ALLOWED`         |
| 409  | `PRESET_ALREADY_RESERVED`    |
| 409  | `PRESET_IS_IMMUTABLE`        |
| 409  | `PRESET_REQUIRES_PRODUCTS`   |
| 409  | `PRODUCT_ALREADY_ASSIGNED`   |
| 409  | `PRODUCT_MEMBERSHIP_CHANGED` |
| 422  | `INVALID_REQUEST_STRUCTURE`  |
| 422  | `VALIDATION_FAILED`          |
| 422  | `PAGE_OUT_OF_RANGE`          |
| 500  | `INTERNAL_ERROR`             |

Request without a token:

```sh
curl -i "$BASE/presets"
```

<details>
<summary>Response</summary>

401:

```json
{
  "error": {
    "code": "UNAUTHENTICATED"
  }
}
```

</details>

Reserve the same preset again:

```sh
curl -i -X POST -H "Authorization: Bearer $C" "$BASE/presets/1/reserve"
```

<details>
<summary>Response</summary>

409:

```json
{
  "error": {
    "code": "PRESET_ALREADY_RESERVED"
  }
}
```

</details>

Create a product with an empty name:

```sh
curl -i -X POST -H "Authorization: Bearer $M" -H 'Content-Type: application/json' \
  -d '{"name":"","price":600}' "$BASE/products"
```

<details>
<summary>Response</summary>

422:

```json
{
  "error": {
    "code": "VALIDATION_FAILED"
  },
  "errors": {
    "name": [
      "Use 1 to 255 characters."
    ]
  }
}
```

</details>

## Indexes

The `presets` table stores `total_price` and `product_count` for sorting by indexes. The app updates these values in the same transaction as the related changes.

| Index                     | Purpose                                     |
|---------------------------|---------------------------------------------|
| `total_price`             | Sort by total price.                        |
| `product_count`           | Sort by product count.                      |
| `(status, total_price)`   | Filter by status and sort by total price.   |
| `(status, product_count)` | Filter by status and sort by product count. |

Composite indexes start with `status` because the filter uses `=`.

InnoDB adds the primary key (`id`) to secondary indexes. If two rows have the same sort value, the query sorts them by `id`.

Both lists sort by `id` by default. There is no separate `(status, id)` index.

The foreign key index on `preset_id` helps find products of a preset and calculate its totals.

## Pagination

Offset pagination allows users to select a page by number. Large offsets make queries slower.

## Concurrent reservations

```sql
UPDATE presets
SET status = 'reserved'
WHERE id = ? AND status = 'available';
```

InnoDB row locks allow only one request to change the status. The app checks how many rows the query changed.

When products in a preset change, the app locks the preset before it locks the products.

## Assumptions

- Two fixed Bearer tokens: client and manager.
- Reserved presets and their products cannot be changed or deleted.
- When a manager deletes an available preset, its products become free.
- The app does not store the identity of the customer who reserved a preset.

## Development notes

This is my first project with Phalcon and Volt. Before this project, I worked mostly with Laravel and Symfony.

I wanted to learn how Phalcon works and use its own tools and features.

### Development

- Read the documentation and studied the INVO and Vökuró examples.
- Adapted the Phalcon Crest MVC scaffold.
- Set up DI, service providers, routing, and error handling.
- Learned how Active Record works in Phalcon.
- Added Phinx for migrations and seeds.
- Set up PHPUnit, Talon, and a separate test database.
- Set up PHPStan level 10, IDE stubs, and code style checks.
- Added Volt and Vue 3 without a frontend build step.
- Used Valinor for input validation and typed Input/Output classes for the API.

### Next steps

- Set common price limits for MySQL, PHP, and JavaScript. Prevent overflow and precision loss.
- Add idempotency keys for create requests.
- Add functional tests for basic API scenarios.
- Add tests for errors, business rules, and concurrent operations.
- Test performance with more data and review the indexes.
