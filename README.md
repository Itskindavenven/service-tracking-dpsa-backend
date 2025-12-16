# Service Tracking System

A centralized backend service for **Interior Design & Production Tracking**.
Documentation: [API](./docs/API_REFERENCE.md) | [Use Cases](./docs/USE_CASES.md) | [Architecture](./docs/ARCHITECTURE.md) | [Executive Summary](./docs/EXECUTIVE_SUMMARY.md)

## Overview
This service manages the lifecycle of projects from Marketing negotiation, Design Studio approvals, Production (PPIC) planning, to Final Delivery and Invoicing.

## Documentation
- 📖 **[Executive Summary](./docs/EXECUTIVE_SUMMARY.md)** - High-level overview of the system's value.
- 📐 **[Architecture](./docs/ARCHITECTURE.md)** - Technical stack and component design.
- 🚦 **[Use Cases](./docs/USE_CASES.md)** - Detailed user flows for Marketing, Studio, Production, etc.
- 🔌 **[API Reference](./docs/API_REFERENCE.md)** - Endpoints, Request/Response examples.

## Getting Started

### Prerequisites
- PHP 8.2+
- Composer
- MySQL/MariaDB

### Installation
1.  Clone the repository.
2.  Install dependencies:
    ```bash
    composer install
    ```
3.  Copy `.env.example` to `.env` and configure your database.
4.  Generate application key:
    ```bash
    php artisan key:generate
    ```
5.  Run migrations and seeders:
    ```bash
    php artisan migrate --seed
    ```
6.  Serve the application:
    ```bash
    php artisan serve
    ```

## Development
- **Tests**: Run `php artisan test`
- **Code Style**: Conforms to PSR standards (Laravel default).

## key Folders
- `app/Http/Controllers/API` - API Endpoints
- `docs/` - Project specific documentation
- `routes/api.php` - API Route definitions
