# Local Development Setup Guide

This guide explains how to set up and run the DPSA Tracking Backend locally.

## Option 1: Docker (Recommended)
This is the easiest way to run the project as it handles all dependencies (PHP, MySQL, Redis, Nginx, Queue).

### 1 Prerequisites
- **Docker Desktop** installed and running.

### 2. Configuration
1.  Copy the Docker environment example:
    ```bash
    cp .env.docker.example .env
    ```
    *(Note: On Windows PowerShell, use `copy .env.docker.example .env`)*

### 3. Install Dependencies
Run this command to install PHP dependencies (vendor folder) inside the container:
```bash
docker-compose run --rm app composer install
```

### 4. Start the Application
Run the following command in the project root:
```bash
docker-compose up -d --build
```
This starts:
-   **App**: Laravel Backend (Background)
-   **Web**: Nginx Web Server (Port 8081)
-   **DB**: MySQL Database (Port 3306)
-   **Redis**: Cache/Queue Driver (Port 6379)
-   **Queue**: Background Worker
-   **PhpMyAdmin**: Database GUI (Port 8082)

### 5. Setup Database
Run these commands inside the container to set up the database schema:

```bash
# Enter the app container
docker-compose exec app bash

# Run migrations (inside the container)
php artisan migrate:fresh --seed

# Exit container
exit
```

**IMPORTANT**: Do not run `php artisan` commands from your local terminal (PowerShell/CMD) if you are using Docker. The database and redis hosts are only visible *inside* the container.


### 6. Access the Application
-   **API Base URL**: `http://localhost:8081`
-   **PhpMyAdmin**: `http://localhost:8082`
    -   **Server**: `db`
    -   **User**: `laravel`
    -   **Password**: `root`

### 7. Troubleshooting
-   **"No such host is known" / "Class Redis not found"**:
    -   Cause: You are running `php artisan` commands on your Windows host, but the `.env` is configured for Docker service names (`db`, `redis`).
    -   Solution: Run commands inside the container: `docker compose exec app php artisan <command>`.
-   **Queue Worker**:
    -   The queue worker runs automatically in the `queue` container. You do **not** need to run `php artisan queue:work` manually.
    -   Check logs: `docker compose logs -f queue`.


---

## Option 2: Manual Setup (PHP/Composer)
Use this if you prefer running PHP locally without Docker.

### 1. Prerequisites
-   PHP 8.2+
-   Composer
-   MySQL
-   Redis (Optional but recommended)

### 2. Configuration
1.  Copy `.env.example` to `.env`.
2.  Update `.env` with your local database credentials:
    ```ini
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=dpsa_tracking
    DB_USERNAME=root
    DB_PASSWORD=
    ```

### 3. Install Dependencies
```bash
cd service-tracking
composer install
```

### 4. Run Migrations
```bash
php artisan migrate:fresh --seed
```

### 5. Start Server
```bash
php artisan serve --port=8081
```

### 6. Queue Worker (Important)
Since we use queues for file uploads, you must run a worker:
```bash
php artisan queue:work
```
