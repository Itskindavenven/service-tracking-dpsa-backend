# Security Audit Report

**Date**: 2025-12-18
**Target**: DPSA Tracking Backend (Auth, API, Database)

## Executive Summary
The system generally follows modern security best practices for a Laravel application, utilizing **Laravel Sanctum** for stateless authentication and **Spatie Permission** for granular Role-Based Access Control (RBAC).

However, a **CRITICAL VULNERABILITY** was found regarding user registration.

## 1. Authentication Security
### 🔴 Critical Finding: Unrestricted Public Registration
- **Issue**: The route `POST /api/register` is defined as a public route in `routes/api.php` and the `register` method in `AuthController.php` allows creation of new users without any token or administrative check.
- **Risk**: Any external actor can create an account. This violates the system requirement: *"Autentikasi ... tidak perlu register sebab akun akan dibuatkan oleh superadmin"*.
- **Recommendation**:
    - Remove the public `register` route immediately.
    - Or, protect it with middleware so only Superadmin can access it (e.g., `auth:sanctum` + `role:superuser`).

### ✅ Strengths
- **Tech Stack**: Uses `laravel/sanctum` (v4.2), which provides a secure, lightweight token-based authentication system suitable for SPAs/Mobile apps.
- **Passswords**: Uses `Hash::make()` (Bcrypt/Argon2) for password storage, which is standard and secure.

## 2. API Security
### ✅ Strengths
- **Authorization (RBAC)**: The system correctly implements Role-Based Access Control.
    - **Form Requests**: `StoreProjectRequest` enforces `auth()->user()->can('create project')` before input validation runs.
    - **Policies/Gates**: `ProjectController` uses `Gate::authorize("view project")` and `Gate::authorize("delete project")` to protect individual actions.
- **Middleware**: The majority of API routes are correctly wrapped in the `auth:sanctum` middleware, ensuring only authenticated users can access them.
- **Input Validation**: Uses dedicated FormRequest classes (e.g., `StoreProjectRequest`) to validate incoming data types and business rules (e.g., `exists:clients,id`).

### ⚠️ Recommendations
- **Rate Limiting**: Ensure `ThrottleRequests` middleware is enabled in `bootstrap/app.php` (or `Kernel.php`) to prevent brute-force attacks on login endpoints.
- **Error Handling**: Ensure `debug` mode is set to `false` in production to avoid leaking stack traces.

## 3. Database Security
### ✅ Strengths
- **Architecture**: `config/database.php` uses environment variables (`env()`) for all connection details. No hardcoded credentials were found in the codebase.
- **ORM Usage**: The application uses Eloquent ORM (`User::create`, `Project::where`), which automatically uses prepared statements, protecting against SQL Injection attacks.

## Summary of Actions Required
| Severity | Item | Action |
| :--- | :--- | :--- |
| **CRITICAL** | Public Register Route | **Remove** `Route::post('/register', ...)` from public routes or secure it. |
| LOW | Rate Limiting | Verify `throttle:api` middleware is active. |
| LOW | SSL | Ensure production DB connection uses SSL (`PDO::MYSQL_ATTR_SSL_CA`) if communicating over a network. |
