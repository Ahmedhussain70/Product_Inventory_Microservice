# Product Inventory Microservice

A **production-ready** RESTful microservice for product inventory management, built with **Laravel 11**, **PHP 8.2+**, **PostgreSQL**, and **Redis**. Follows Clean Architecture, Repository Pattern, SOLID principles, and PSR-12 coding standards.

---

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Tech Stack](#tech-stack)
3. [Project Structure](#project-structure)
4. [Getting Started (Docker)](#getting-started-docker)
5. [Getting Started (Local)](#getting-started-local)
6. [Environment Variables](#environment-variables)
7. [API Reference](#api-reference)
8. [Swagger / OpenAPI Docs](#swagger--openapi-docs)
9. [Running Tests](#running-tests)
10. [Caching Strategy](#caching-strategy)
11. [Event System](#event-system)
12. [Design Decisions](#design-decisions)

---

## Architecture Overview

```
HTTP Request
    │
    ▼
┌─────────────────────────┐
│  ProductController      │  ← Thin: validates + delegates
│  (HTTP Layer)           │
└────────────┬────────────┘
             │
             ▼
┌─────────────────────────┐
│  ProductService         │  ← Business logic, caching, events
│  (Service Layer)        │
└────────────┬────────────┘
             │
             ▼
┌─────────────────────────┐
│ ProductRepositoryInterface │ ← Contract (abstraction)
│ ProductRepository       │  ← Eloquent implementation
│  (Repository Layer)     │
└────────────┬────────────┘
             │
             ▼
┌─────────────────────────┐
│  Product (Eloquent)     │  ← Model + scopes
│  PostgreSQL             │
└─────────────────────────┘
```

**Key Principles:**
- **Thin Controllers** — no business logic; only request validation and response formation
- **Service Layer** — owns all business rules, caching, and event dispatching
- **Repository Pattern** — data access hidden behind interfaces; swap Eloquent for anything else with zero controller/service changes
- **Events/Listeners** — decoupled side effects (audit logging, notifications) via async queue

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Framework | Laravel 11 |
| Language | PHP 8.2+ |
| Database | PostgreSQL 16 |
| Cache / Queue | Redis 7 |
| Web Server | Nginx + PHP-FPM |
| Containers | Docker + Docker Compose |
| Testing | Pest v2 |
| API Docs | L5-Swagger (OpenAPI 3.0) |
| Primary Keys | UUID |

---

## Project Structure

```
app/
├── Enums/
│   └── ProductStatus.php          # active | inactive | discontinued
├── Events/
│   ├── ProductCreated.php
│   ├── ProductUpdated.php
│   ├── ProductDeleted.php
│   └── StockThresholdReached.php
├── Exceptions/
│   └── InsufficientStockException.php
├── Http/
│   ├── Controllers/Api/V1/
│   │   └── ProductController.php  # Swagger-annotated, thin
│   ├── Requests/
│   │   ├── IndexProductRequest.php
│   │   ├── StoreProductRequest.php
│   │   ├── UpdateProductRequest.php
│   │   └── StockAdjustmentRequest.php
│   ├── Resources/
│   │   ├── ProductResource.php
│   │   └── ProductCollection.php
│   └── Traits/
│       └── ApiResponse.php        # Uniform JSON envelope
├── Listeners/
│   ├── LogProductActivity.php
│   └── SendLowStockNotification.php
├── Models/
│   └── Product.php                # UUID, SoftDeletes, Scopes
├── Providers/
│   └── RepositoryServiceProvider.php
├── Repositories/
│   ├── Contracts/
│   │   └── ProductRepositoryInterface.php
│   └── Eloquent/
│       └── ProductRepository.php  # lockForUpdate() on decrement
└── Services/
    └── ProductService.php         # Redis tag-based caching

database/
├── factories/   ProductFactory.php
├── migrations/  create_products_table.php
└── seeders/     ProductSeeder.php, DatabaseSeeder.php

docker/
├── nginx/       default.conf, nginx.conf
└── php/         php.ini (OPcache tuned), www.conf (FPM pool)

tests/
├── Feature/
│   ├── ProductApiTest.php         # CRUD + search + filter (17 tests)
│   ├── StockAdjustmentTest.php    # Increment / decrement / guards (10 tests)
│   └── LowStockTest.php           # Low-stock endpoint (6 tests)
└── Pest.php

config/
└── inventory.php                  # Custom thresholds + cache TTLs
```

---

## Getting Started (Docker)

### Prerequisites

- Docker Desktop 4.x+
- Docker Compose v2+

### 1. Clone & configure

```bash
git clone <your-repo-url> product-inventory
cd product-inventory
cp .env.example .env
```

### 2. Start all services

```bash
docker run --rm -v "$(pwd):/app" -w /app composer:2.7 update darkaonline/l5-swagger predis/predis --ignore-platform-reqs
```

```bash
docker compose up -d --build
```

This starts:
- `app` — PHP 8.2-FPM application
- `nginx` — Nginx web server on port **8080**
- `postgres` — PostgreSQL 16 on port **5432**
- `redis` — Redis 7 on port **6379**

### 3. Bootstrap the application

```bash
# Install PHP dependencies
docker compose exec app composer install --no-dev --optimize-autoloader

# Generate application key
docker compose exec app php artisan key:generate

# Run migrations + seed
docker compose exec app php artisan migrate --seed

# Generate Swagger docs
docker compose exec app php artisan l5-swagger:generate

# Warm up caches
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan event:cache
```

### 4. Verify

```
http://localhost:8080/api/v1/products        → Product list
http://localhost:8080/api/documentation     → Swagger UI
```

---

## Getting Started (Local)

### Prerequisites

- PHP 8.2+
- Composer 2+
- PostgreSQL 16
- Redis 7

```bash
git clone <your-repo-url> product-inventory
cd product-inventory

composer install
cp .env.example .env

# Edit .env with your local DB/Redis credentials
php artisan key:generate
php artisan migrate --seed
php artisan l5-swagger:generate

php artisan serve
```

API available at `http://localhost:8000/api/v1/products`.

---

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `APP_ENV` | `production` | Application environment |
| `APP_KEY` | — | Laravel encryption key (auto-generated) |
| `DB_CONNECTION` | `pgsql` | Database driver |
| `DB_HOST` | `postgres` | Database host |
| `DB_PORT` | `5432` | Database port |
| `DB_DATABASE` | `inventory_db` | Database name |
| `DB_USERNAME` | `inventory_user` | Database user |
| `DB_PASSWORD` | — | Database password |
| `REDIS_HOST` | `redis` | Redis host |
| `REDIS_PORT` | `6379` | Redis port |
| `CACHE_DRIVER` | `redis` | Cache backend |
| `QUEUE_CONNECTION` | `redis` | Queue backend |
| `INVENTORY_CACHE_TTL` | `3600` | Product cache TTL (seconds) |
| `INVENTORY_LOW_STOCK_THRESHOLD` | `10` | Default low-stock threshold |

---

## API Reference

Base URL: `{{host}}/api/v1`

All responses use the **uniform envelope**:

```json
{
    "success": true,
    "message": "Human-readable message",
    "data": {},
    "meta": {}
}
```

### Products

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/products` | List products (paginated, filterable, searchable) |
| `POST` | `/products` | Create a product |
| `GET` | `/products/{id}` | Get a single product |
| `PUT` | `/products/{id}` | Update a product (partial or full) |
| `DELETE` | `/products/{id}` | Soft-delete a product |

### Stock

| Method | Endpoint | Description |
|--------|----------|-------------|
| `POST` | `/products/{id}/stock` | Adjust stock (increment / decrement) |
| `GET` | `/products/low-stock` | List products at or below their threshold |

### Query Parameters — `GET /products`

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `search` | string | — | Search by name or SKU |
| `status` | enum | — | `active` \| `inactive` \| `discontinued` |
| `sort_by` | enum | `created_at` | `name` \| `price` \| `stock_quantity` \| `created_at` |
| `sort_dir` | enum | `desc` | `asc` \| `desc` |
| `per_page` | int | `15` | 1–100 |
| `page` | int | `1` | Page number |

### Create Product — Request Body

```json
{
    "sku": "PROD-001",
    "name": "Wireless Keyboard",
    "description": "Compact wireless keyboard (optional)",
    "price": 49.99,
    "stock_quantity": 100,
    "low_stock_threshold": 10,
    "status": "active"
}
```

### Stock Adjustment — Request Body

```json
{
    "type": "decrement",
    "quantity": 5
}
```

### HTTP Status Codes

| Code | Meaning |
|------|---------|
| `200` | OK |
| `201` | Created |
| `204` | No Content (delete) |
| `400` | Business rule violation (e.g., insufficient stock) |
| `404` | Resource not found |
| `422` | Validation error |
| `429` | Rate limit exceeded |
| `500` | Internal server error |

---

## Swagger / OpenAPI Docs

Interactive API documentation is served by L5-Swagger.

```bash
# Generate (or regenerate) the docs
php artisan l5-swagger:generate
```

Access at: **`http://localhost:8080/api/documentation`**

The spec file is written to `storage/api-docs/api-docs.json`.

---

## Running Tests

```bash
# Run the full Pest test suite
docker compose exec app php artisan test

# Or via Pest directly
docker compose exec app ./vendor/bin/pest

# With coverage (requires Xdebug or PCOV)
docker compose exec app ./vendor/bin/pest --coverage --min=80

# Run a specific test file
docker compose exec app ./vendor/bin/pest tests/Feature/StockAdjustmentTest.php

# Filter by name
docker compose exec app ./vendor/bin/pest --filter="prevents decrement below zero"
```

### Test Coverage Summary

| File | Tests | Covers |
|------|-------|--------|
| `ProductApiTest.php` | 17 | CRUD, search, filter, sort, validation |
| `StockAdjustmentTest.php` | 10 | Increment, decrement, zero-guard, low-stock flag |
| `LowStockTest.php` | 6 | Filtering, pagination, soft-delete exclusion, sort |
| **Total** | **33** | |

---

## Caching Strategy

The `ProductService` uses **Redis tag-based caching** (tag: `products`):

| Action | Cache Behaviour |
|--------|----------------|
| `getAllProducts()` | Cached per unique query fingerprint |
| `getProductById()` | Cached per UUID |
| `getLowStockProducts()` | Cached per page |
| `createProduct()` | Flushes `products` tag |
| `updateProduct()` | Flushes `products` tag |
| `deleteProduct()` | Flushes `products` tag |
| `adjustStock()` | Flushes `products` tag |

Cache TTL is configurable via `INVENTORY_CACHE_TTL` (default: 3600 seconds).

> **Fallback**: If the cache driver does not support tagging (e.g., `file` driver in tests), the service falls back to `Cache::flush()`.

---

## Event System

All events are dispatched via Laravel's event bus and processed **asynchronously** through a Redis queue.

| Event | Trigger | Listeners |
|-------|---------|-----------|
| `ProductCreated` | After `store()` | `LogProductActivity` |
| `ProductUpdated` | After `update()` | `LogProductActivity` |
| `ProductDeleted` | After `destroy()` | `LogProductActivity` |
| `StockThresholdReached` | Stock drops to/below threshold | `LogProductActivity`, `SendLowStockNotification` |

Start the queue worker:

```bash
docker compose exec app php artisan queue:work redis --queue=default --tries=3 --backoff=5
```

---

## Design Decisions

### UUIDs as Primary Keys
All products use UUID primary keys for distributed-system compatibility, preventing ID enumeration attacks, and enabling client-side ID generation.

### Soft Deletes
Products are never hard-deleted. The `deleted_at` timestamp preserves audit history while hiding records from all standard API queries.

### `lockForUpdate()` on Stock Decrement
`ProductRepository::decrementStock()` wraps the read-modify-write in a database transaction with a pessimistic lock (`SELECT … FOR UPDATE`). This prevents race conditions under high concurrency (e.g., simultaneous order processing).

### Repository Pattern
`ProductRepositoryInterface` decouples business logic from the persistence layer. Switching from Eloquent/PostgreSQL to another ORM or data store requires changes only in the `Eloquent/` directory — zero changes to services or controllers.

### Rate Limiting
- Standard endpoints: **60 requests/minute**
- Stock adjustment endpoint: **10 requests/minute** (prevents automated abuse)

---

## License

MIT © Product Inventory Microservice
