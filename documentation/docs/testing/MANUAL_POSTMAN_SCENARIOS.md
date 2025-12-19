# Manual Testing Scenarios (Postman)

This document outlines the step-by-step manual testing scenarios for the Service Tracking API using Postman.

**Base URL**: `http://localhost:8081/api`
**Headers for all requests**:
*   `Accept`: `application/json`
*   `Authorization`: `Bearer <your_token>` (for protected routes)

---

## 1. Authentication & Default Credentials

The system comes with seeded users for testing. **Skip registration** and use these credentials to Login.
**Password for all users**: `password`

| Role | Email |
| :--- | :--- |
| **Admin** | `admin@example.com` |
| **Marketing** | `marketing@example.com` |
| **Studio** | `studio@example.com` |
| **Gudang** (Warehouse) | `gudang@example.com` |
| **Produksi** (Production) | `produksi@example.com` |
| **Keuangan** (Finance) | `keuangan@example.com` |
| **QC** (Quality Control) | `qc@example.com` |
| **PPIC** | `ppic@example.com` |

### 1.1 Login (Example)
**Endpoint**: `POST /login`
**Body (JSON)**:
```json
{
    "email": "marketing@example.com",
    "password": "password"
}
```
**Expected Result**: Returns a `token`. **Copy this token** for subsequent requests.

*(Use the appropriate email for the role required in each section below)*

---

---

## 2. Project Initiation Flow (Marketing)

*Use Marketing Token*

### 2.0 Helper: Get Prerequisites
**Action**: You need a `client_id` and a `studio_id`.

**Get Clients (to find client_id)**:
*   **Endpoint**: `GET /clients`
*   If empty, create one: `POST /clients` with body `{"name": "Client A", "address": "Jalan A", "phone": "08123"}`.

**Get Users (to find studio_id)**:
*   **Endpoint**: `GET /users`
*   Look for a user with role `Studio` (e.g., `studio@example.com`). Note their `id`.

### 2.1 Create New Project
**Endpoint**: `POST /projects`
**Body (JSON)**:
```json
{
    "name": "Project Interior Cafe",
    "client_id": 1, 
    "deadline": "2024-12-31",
    "description": "Full interior design for coffee shop",
    "value": 150000000
}
```
*Note*: Ensure `client_id` exists from step 2.0.

### 2.2 Add Design & Assign Studio
**Endpoint**: `POST /projects/{project_id}/designs`
**Body (form-data)**:
*   `studio_id`: `<studio_user_id>` (ID found in step 2.0)
*   `notes`: "Please create 3D rendering"
*   `initial_file`: [Select File] (e.g., sketch.jpg)

---

## 3. Design Execution Flow (Studio)

*Use Studio Token* (Login with `studio@example.com`)

### 3.1 View My Tasks
**Endpoint**: `GET /designs/my-tasks`
**Expected Result**: List of designs assigned to the logged-in studio user. Note the `{design_id}`.

### 3.2 Upload Final Design
**Endpoint**: `POST /designs/{design_id}/upload-final`
**Body (form-data)**:
*   `final_file`: [Select File] (e.g., render_result.jpg)

---

## 4. Design Approval Flow (Marketing)

*Use Marketing Token*

### 4.1 Approve Design
**Endpoint**: `POST /designs/{design_id}/approve`
**Body**: (Empty)
**Expected Result**: Design status becomes `approved`.

---

## 5. Production & Delivery Flow

### 5.1 Pass QC (Quality Control)
*Use QC Token* (`qc@example.com`)

**Endpoint**: `POST /projects/{project_id}/pass-qc`
**Body**: (Empty)
**Expected Result**: Project status updates to `delivery`.

### 5.2 Upload Surat Jalan (Logistics)
*Use PPIC Token* (`ppic@example.com`)

**Endpoint**: `POST /projects/{project_id}/deliveries`
**Body (form-data)**:
*   `type`: "surat_jalan"
*   `file`: [Select File] (surat_jalan.pdf)
*   `description`: "Delivery Batch 1"

### 5.3 Upload BAST (Berita Acara Serah Terima)
*Use PPIC Token* (`ppic@example.com`)

**Endpoint**: `POST /projects/{project_id}/basts`
**Body (form-data)**:
*   `no_surat`: "BAST-001"
*   `date`: "2024-12-25"
*   `file`: [Select File] (bast.pdf)

---

## 6. Invoicing Flow

### 6.1 Create Invoice
*Use Finance Token* (`keuangan@example.com`)

**Endpoint**: `POST /invoices`
**Body (JSON)**:
```json
{
    "project_id": 1,
    "amount": 50000000,
    "termin": "DP",
    "due_date": "2024-06-01"
}
```

### 6.2 Upload Payment Proof (Manual by Finance/Admin)
**Endpoint**: `POST /invoices/{invoice_id}/upload-proof`
**Body (form-data)**:
*   `proof`: [Select File] (transfer_receipt.jpg)

---

## Postman Collection Export Helper
To verify:
1. Run `GET /projects` to see the updated status of your project.
2. Run `GET /user` to verify your current role.
