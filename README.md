# HelsaCure Medicine Ordering Platform

HelsaCure is a complete, containerised monorepo for ordering medicines online.  It
combines a Laravel API, a Next.js frontend, Meilisearch for instant
autocomplete and a PostgreSQL database, all orchestrated with Docker
Compose.  A reverse‑proxy Nginx layer exposes two domains: `api.helsacure.com`
for the JSON API and `helsacure.com` (or `app.helsacure.com`) for the web
application.  SSL certificates are provisioned and renewed automatically
using Certbot.

## Features

* **Instant search via Meilisearch** – products are indexed with
  [Laravel Scout](https://laravel.com/docs/scout) and the Meilisearch PHP
  SDK.  Scout is configured by setting `SCOUT_DRIVER=meilisearch` and
  pointing to your Meilisearch host and key in the `.env` file as
  documented by the Laravel team【313802079978283†L420-L439】.
* **Single‑page ordering UI** – the homepage provides a search box
  with autocomplete suggestions.  Customers can add multiple
  medicines, upload prescriptions when required, enter address
  details and place orders.
* **RESTful JSON API** – endpoints for searching products, creating
  orders, retrieving orders and (optionally) listing categories.
* **Admin panel** – minimal but functional pages for logging in,
  viewing dashboard metrics, managing orders, importing products from
  CSV and editing site settings.  Admin routes are protected by a
  bearer token (`ADMIN_API_TOKEN`).
* **CSV import** – upload a CSV file to create or update products in
  bulk.  Products are matched by `vendor` + `vendor_sku` when
  available or by `full_name` otherwise.  After import the search
  index is refreshed.
* **Settings storage** – Google Analytics and Facebook Pixel IDs and
  a simple analytics toggle are stored in a `settings` table and
  exposed via the API.  The frontend only injects analytics scripts
  when enabled.
* **Dockerised deployment** – a single `docker-compose.yml` brings
  up the database, search engine, API, frontend, Nginx proxy and
  Certbot.  A `init-letsencrypt.sh` script obtains real SSL
  certificates for the configured domains.

## Folder Structure

```text
helsacure-system/
├── api/          # Laravel API service (Dockerfile, custom sources, env)
│   ├── Dockerfile
│   ├── nginx/
│   ├── supervisord.conf
│   ├── src/      # Files that override or extend the Laravel skeleton
│   │   ├── app/
│   │   │   ├── Models/
│   │   │   ├── Http/
│   │   │   └── ...
│   │   ├── config/
│   │   ├── database/
│   │   ├── routes/
│   │   └── ...
│   └── .env.example
├── web/          # Next.js frontend service
│   ├── Dockerfile
│   ├── package.json
│   ├── next.config.js
│   ├── pages/
│   ├── .env.example
│   └── ...
├── infra/        # Infrastructure bits for reverse proxy and TLS
│   ├── nginx/
│   │   └── nginx.conf
│   ├── init-letsencrypt.sh
│   └── certbot/  # Certificates live here after generation
├── docker-compose.yml
├── .env.example  # Top‑level env for Meilisearch key, copied to .env
└── README.md
```

## Quick Start (Local or VPS)

The project is designed to bootstrap a fresh Ubuntu 22.04 VPS without
any pre‑installed software.  The following commands install Docker,
clone the repository, configure environment variables and bring the
stack online.  Replace variables in angle brackets where necessary.

1. **Install Docker and docker‑compose**

   ```bash
   sudo apt update && sudo apt install -y docker.io docker-compose git
   sudo systemctl enable --now docker
   ```

2. **Clone the repository**

   ```bash
   git clone https://github.com/moinboss1858/helsacure-system.git
   cd helsacure-system
   ```

3. **Copy and edit environment files**

   ```bash
   # Copy the top‑level .env
   cp .env.example .env
   # Copy API and web examples into files used by docker-compose
   cp api/.env.example .env.api
   cp web/.env.example .env.web
   
   # Edit .env.api to set APP_KEY (run `php artisan key:generate --show` inside the api container),
   # ADMIN_API_TOKEN, database credentials (optional) and Meilisearch key.
   # Edit .env.web to point NEXT_PUBLIC_API_BASE_URL to your domain (e.g. https://api.helsacure.com/api).
   # Edit .env to set MEILISEARCH_KEY to the same value used in .env.api.
   ```

4. **Build and start the services**

   ```bash
   docker-compose pull
   docker-compose up -d --build
   ```

5. **Run database migrations, seeders and import sample products**

   ```bash
   # Enter the API container
   docker-compose exec api bash
   
   # Generate application key (stores it in .env.api)
   php artisan key:generate
   
   # Run migrations and seeders
   php artisan migrate --force
   php artisan db:seed --force
   
   # (Optional) Import products from a CSV file
   # php artisan import:products /path/to/products.csv
   # Index all products in Meilisearch
   php artisan scout:import "App\\Models\\Product"
   exit
   ```

6. **Obtain SSL certificates** (only on first deployment)

   ```bash
   # Configure DNS records for api.helsacure.com and helsacure.com to point
   # at your VPS IP.  Then run the init script once:
   sudo bash infra/init-letsencrypt.sh
   ```

After these steps the following URLs should work:

* `https://api.helsacure.com/api/health` returns `{ "status": "ok" }`.
* `https://helsacure.com` displays the ordering UI with autocomplete (try
  typing “napa”).
* Orders can be submitted with or without a prescription as long as
  required fields are filled.
* Visit `https://helsacure.com/admin/login` and log in with the
  credentials defined in `.env.api`.  After logging in you can view
  dashboard metrics, update order statuses, import products and edit
  settings.

## CSV Format for Importing Products

The CSV importer expects a header row with the following columns
(case‑insensitive):

```
vendor,vendor_sku,name,strength,full_name,category,sub_category,mrp,price,prescription_required,is_active
```

Rows are matched against existing products by `vendor + vendor_sku` when
both are provided or by `full_name` otherwise.  Missing numeric values
can be left empty.  The `prescription_required` and `is_active`
columns accept `true`, `false`, `1` or `0`.

## Development Notes

* The API uses Laravel Scout with the Meilisearch PHP driver.  The
  Laravel documentation notes that the driver must be installed via
  Composer and configured in the `.env` file【313802079978283†L420-L439】.  The
  Dockerfile therefore runs `composer require` for the necessary
  packages during build.
* Admin routes are protected by a simple bearer token checked by
  `App\Http\Middleware\CheckAdminToken`.  The token is stored in
  `ADMIN_API_TOKEN` and can be rotated without changing code.
* Analytics settings are pulled from the API at runtime.  The
  frontend only inserts analytics snippets when `enable_analytics` is
  true and IDs are present.
* The provided `init-letsencrypt.sh` script is idempotent; if
  certificates already exist it will exit without performing any
  actions.  Renewal is handled automatically by the certbot service
  defined in `docker-compose.yml`.

## Contributing

Pull requests are welcome!  Feel free to open an issue if you
encounter any problems or have suggestions for improvements.