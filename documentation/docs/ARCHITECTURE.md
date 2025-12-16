# Architecture - Service Tracking

## Overview
The `service-tracking` system is built as a **Monolithic Application** using the **Laravel Framework** (v11/12). It serves as the central backend for tracking interior design and production projects, managing everything from initial client negotiation to final delivery.

## Technology Stack
- **Framework**: Laravel (PHP 8.2+)
- **Database**: MySQL / MariaDB (Standard Laravel driver)
- **Authentication**: Laravel Sanctum (Token-based)
- **API Documentation**: L5-Swagger (OpenAPI)
- **Real-time**: Pusher (for notifications/updates)
- **Storage**: Local / S3 (via Flysystem)

## System Components

### 1. Controllers (`app/Http/Controllers/API`)
The entry points for all API requests. Controllers are organized by domain:
- **Project Domains**: `ProjectController`, `ProjectItemController`, `ProjectSPKController`.
- **Design Domain**: `DesignController`, `DesignRevisionController`.
- **Production Domain**: `PPICController`, `WarehouseController`.
- **Finance Domain**: `InvoiceController`.
- **Master Data**: `ClientController`, `MDLItemController`.

### 2. Models (`app/Models`)
Eloquent ORM models representing the database schema. Key entities:
- `Project`: The central entity.
- `ProjectItem`: Items within a project (e.g., "Kitchen Set").
- `Design`: Design files and approval status.
- `Delivery`: Shipping tracking.
- `Invoice`: Financial records.

### 3. Business Logic
Logic is primarily contained within **Controllers** and **Model** methods.
- **State Management**: Project statuses (`negotiation`, `in_progress`, `completed`, etc.) are managed directly in controller actions.
- **RBAC (Role-Based Access Control)**: Uses middleware and policies to restrict actions (e.g., only 'Gudang' can confirm materials).

### 4. Database Schema (High-Level)
- **projects**: `id`, `client_id`, `status`, `due_date`.
- **project_items**: `id`, `project_id`, `name`, `progress` (0-100), `status` (text).
- **users**: Standard Laravel users table + Roles.
- **clients**: CRM data.
- **invoices**: Linked to projects.

## Deployment View
The application is designed to be deployed as a standard PHP-FPM application served by Nginx or Apache.
- **Env**: `.env` file for configuration.
- **Queue**: Redis/Database driver for background jobs (emails, etc.).
