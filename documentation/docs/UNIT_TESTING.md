# Unit Testing Documentation

## Overview
This project uses **PHPUnit** and standard Laravel testing helpers to ensure API reliability. The tests are located in `service-tracking/tests` and are primarily **Feature Tests**, focusing on API endpoints and business flows.

## Prerequisites
- PHP 8.2+
- Composer
- Database (MySQL/MariaDB) configured in `.env.testing` (or uses standard `.env` if not present)

## How to Run Tests
1. navigate to the service directory:
   ```bash
   cd service-tracking
   ```
2. Run all tests:
   ```bash
   php artisan test
   ```
3. Run a specific test file:
   ```bash
   php artisan test tests/Feature/AuthTest.php
   ```
4. Run a specific test method:
   ```bash
   php artisan test --filter test_user_can_login
   ```

## Test Structure & Coverage

The tests are organized by business domain flows:

### 1. Authentication (`AuthTest.php`)
- **Register**: Checks if users can register (and identifies if public registration is open).
- **Login**: Verifies token generation upon valid credentials.
- **Logout**: Ensures tokens are invalidated.

### 2. Master Data (`MasterDataTest.php`)
- **Users**: verification of User creation by Admins.
- **Clients**: Verification of Client listing by Marketing.

### 3. Project Initiation (`ProjectInitiationTest.php`)
- **Client Creation**: Testing CRM data entry.
- **Project Creation**: Testing new project initiation.
- **Items**: Adding metadata (items) to a project.

### 4. Design Flow (`DesignFlowTest.php`)
- **Upload**: Marketing uploading initial sketches.
- **Studio**: Designers uploading final renders.
- **Approval**: Marketing approving designs to trigger production status.

### 5. Production Flow (`ProductionFlowTest.php`)
- **PPIC**: Assigning specific furniture items to divisions (e.g., 'DPSA Pusat').
- **Warehouse**: Updating material availability status.
- **Production**: Updating progress percentage and status text (e.g., "Cutting", "Finishing").

### 6. Delivery Flow (`DeliveryFlowTest.php`)
- **Quality Control**: QC role passing a project (Status: `in_progress` -> `delivery`).
- **Logistics**: Uploading `Surat Jalan` and `BAST` (Handover documents).

### 7. Finance Flow (`FinanceFlowTest.php`)
- **Invoicing**: Finance role creating Down Payment (DP) or Full invoices.
- **Payment**: Uploading payment proofs.
- **Verification**: Finance verifying valid payments.

## Database Refresh
All tests use the `RefreshDatabase` trait, ensuring a clean state for every test method. This prevents data pollution but requires a database connection that allows migrating/rolling back (recommended: use a separate testing database).
