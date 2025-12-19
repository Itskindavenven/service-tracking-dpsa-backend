# Manual Testing Scenarios (Postman)

This document outlines step-by-step manual testing scenarios for the Service Tracking API using Postman.

**Base URL**: `http://localhost:8081/api`

**Required Headers for all requests**:
- `Accept`: `application/json`
- `Content-Type`: `application/json` (for JSON bodies)
- `Authorization`: `Bearer <your_token>` (for protected routes)

---

## 📋 Response Format

All API responses follow a standardized JSON structure:

### ✅ Success Response
```json
{
  "success": true,
  "message": "Operation completed successfully",
  "data": {...}
}
```

### ❌ Error Response
```json
{
  "success": false,
  "message": "Error description",
  "errors": {...}  // Optional field-level validation errors
}
```

---

## 1. Authentication & Default Credentials

The system comes with seeded users for testing. Use these credentials to login.

**Password for all users**: `password`

| Role | Email |
|------|-------|
| **Admin** | `admin@example.com` |
| **Marketing** | `marketing@example.com` |
| **Studio** | `studio@example.com` |
| **Gudang** (Warehouse) | `gudang@example.com` |
| **Produksi** (Production) | `produksi@example.com` |
| **Keuangan** (Finance) | `keuangan@example.com` |
| **QC** (Quality Control) | `qc@example.com` |
| **PPIC** | `ppic@example.com` |

### 1.1 Login (Marketing Example)

**Endpoint**: `POST /login`

**Request Body**:
```json
{
  "email": "marketing@example.com",
  "password": "password"
}
```

**Expected Response** (200 OK):
```json
{
  "success": true,
  "message": "Login berhasil",
  "data": {
    "access_token": "1|abc123xyz...",
    "token_type": "Bearer",
    "user": {
      "id": 2,
      "name": "Marketing User",
      "email": "marketing@example.com"
    }
  }
}
```

**Action**: Copy the `access_token` value and use it in the `Authorization: Bearer <token>` header for all subsequent requests.

---

## 2. Project Initiation Flow (Marketing)

*Use Marketing Token* (`marketing@example.com`)

### 2.0 Helper: Get Prerequisites

You need a `client_id` and optionally a `studio_id`.

#### Get Clients (to find client_id)

**Endpoint**: `GET /clients`

**Expected Response**:
```json
{
  "success": true,
  "message": "Clients retrieved successfully",
  "data": [
    {
      "id": 1,
      "name": "Client A",
      "address": "Jalan A",
      "phone": "08123"
    }
  ]
}
```

If empty, create one:

**Endpoint**: `POST /clients`

**Request Body**:
```json
{
  "name": "Client A",
  "address": "Jalan A No. 123",
  "phone": "08123456789"
}
```

#### Get Users (to find studio_id)

**Endpoint**: `GET /users`

Look for a user with role `Studio` (e.g., `studio@example.com`). Note their `id`.

### 2.1 Create New Project

**Endpoint**: `POST /projects`

**Request Body**:
```json
{
  "name": "Project Interior Cafe",
  "client_id": 1,
  "deadline": "2024-12-31",
  "description": "Full interior design for coffee shop",
  "value": 150000000
}
```

**Expected Response** (201 Created):
```json
{
  "success": true,
  "message": "Project created successfully",
  "data": {
    "id": 1,
    "name": "Project Interior Cafe",
    "client_id": 1,
    "status": "negotiation",
    "deadline": "2024-12-31",
    "value": 150000000
  }
}
```

**Action**: Note the project `id` (e.g., `1`) for subsequent requests.

### 2.2 Add Items to Project (Optional)

**Endpoint**: `POST /projects/{project_id}/items`

**Request Body**:
```json
{
  "item": "Backdrop TV HPL",
  "keterangan": "Backdrop dinding dengan finishing HPL",
  "ruang": "Living Room",
  "panjang": 200,
  "lebar": 150,
  "tinggi": 300,
  "satuan": "cm",
  "harga": 5000000,
  "jumlah": 1
}
```

**Expected Response**:
```json
{
  "success": true,
  "message": "Item added successfully",
  "data": {
    "id": 1,
    "item": "Backdrop TV HPL",
    "project_id": 1,
    "status": "pending"
  }
}
```

### 2.3 Upload Initial Design & Assign Studio

**Endpoint**: `POST /projects/{project_id}/designs`

**Content-Type**: `multipart/form-data`

**Request Body (form-data)**:
- `title`: "Initial Design Cafe"
- `file`: [Select File] (e.g., sketch.jpg or design.pdf)
- `type`: "initial"

**Expected Response** (202 Accepted):
```json
{
  "success": true,
  "message": "Desain sedang diproses di background",
  "data": {
    "id": 1,
    "project_id": 1,
    "title": "Initial Design Cafe",
    "type": "initial",
    "status": "uploading"
  }
}
```

---

## 3. Design Execution Flow (Studio)

*Use Studio Token* (Login with `studio@example.com`)

### 3.1 View My Tasks

**Endpoint**: `GET /designs/my-tasks`

**Expected Response**:
```json
{
  "success": true,
  "message": "Tasks retrieved successfully",
  "data": [
    {
      "id": 1,
      "title": "Initial Design Cafe",
      "project_id": 1,
      "status": "pending",
      "type": "initial"
    }
  ]
}
```

**Action**: Note the `design_id` (e.g., `1`).

### 3.2 Upload Final Design

**Endpoint**: `POST /designs/{design_id}/upload-final`

**Content-Type**: `multipart/form-data`

**Request Body (form-data)**:
- `final_file`: [Select File] (e.g., final_render.jpg)

**Expected Response**:
```json
{
  "success": true,
  "message": "Final design uploaded successfully",
  "data": {
    "id": 1,
    "status": "submitted",
    "final_file_path": "designs/1/final_abc123.jpg"
  }
}
```

---

## 4. Design Approval Flow (Marketing)

*Use Marketing Token*

### 4.1 Approve Design

**Endpoint**: `POST /designs/{design_id}/approve`

**Request Body**: (Empty or `{}`)

**Expected Response**:
```json
{
  "success": true,
  "message": "Design approved successfully",
  "data": {
    "id": 1,
    "status": "approved",
    "approved_at": "2024-12-19T14:20:00.000000Z"
  }
}
```

**Result**: Project status changes from `negotiation` → `pending`.

### 4.2 Request Revision (Alternative Flow)

If revisions are needed instead of approval:

**Endpoint**: `POST /designs/{design_id}/request-revision`

**Request Body**:
```json
{
  "notes": "Please adjust the color scheme to warmer tones"
}
```

---

## 5. Production & Delivery Flow

### 5.1 Confirm Materials (Warehouse)

*Use Gudang Token* (`gudang@example.com`)

**Endpoint**: `POST /projects/{project_id}/confirm-materials`

**Request Body**: (Empty or `{}`)

**Expected Response**:
```json
{
  "success": true,
  "message": "Materials confirmed",
  "data": {
    "project_id": 1,
    "status": "production"
  }
}
```

### 5.2 Pass QC (Quality Control)

*Use QC Token* (`qc@example.com`)

**Endpoint**: `POST /projects/{project_id}/pass-qc`

**Request Body**: (Empty or `{}`)

**Expected Response**:
```json
{
  "success": true,
  "message": "Quality control passed",
  "data": {
    "project_id": 1,
    "status": "delivery"
  }
}
```

### 5.3 Create Delivery Schedule

*Use PPIC Token* (`ppic@example.com`)

**Endpoint**: `POST /projects/{project_id}/deliveries`

**Request Body**:
```json
{
  "scheduled_date": "2024-12-25",
  "notes": "Delivery Batch 1"
}
```

**Expected Response**:
```json
{
  "success": true,
  "message": "Delivery scheduled successfully",
  "data": {
    "id": 1,
    "project_id": 1,
    "scheduled_date": "2024-12-25",
    "status": "scheduled"
  }
}
```

### 5.4 Upload Surat Jalan

**Endpoint**: `POST /deliveries/{delivery_id}/surat-jalan`

**Content-Type**: `multipart/form-data`

**Request Body (form-data)**:
- `file`: [Select File] (surat_jalan.pdf)
- `no_surat`: "SJ-2024-001"
- `date`: "2024-12-25"

**Expected Response**:
```json
{
  "success": true,
  "message": "Surat Jalan uploaded successfully",
  "data": {
    "delivery_id": 1,
    "surat_jalan_path": "deliveries/1/surat_jalan.pdf"
  }
}
```

### 5.5 Upload BAST (Berita Acara Serah Terima)

**Endpoint**: `POST /projects/{project_id}/basts`

**Content-Type**: `multipart/form-data`

**Request Body (form-data)**:
- `no_surat`: "BAST-2024-001"
- `date`: "2024-12-25"
- `file`: [Select File] (bast.pdf)

**Expected Response**:
```json
{
  "success": true,
  "message": "BAST uploaded successfully",
  "data": {
    "id": 1,
    "project_id": 1,
    "no_surat": "BAST-2024-001",
    "file_path": "basts/1/bast.pdf"
  }
}
```

---

## 6. Invoicing Flow (Finance)

*Use Finance Token* (`keuangan@example.com`)

### 6.1 Create Invoice

**Endpoint**: `POST /invoices`

**Request Body**:
```json
{
  "project_id": 1,
  "no_invoice": "INV-2024-001",
  "termin": 1,
  "date": "2024-12-19",
  "amount": 50000000,
  "tax_amount": 5000000,
  "total_amount": 55000000
}
```

**Expected Response** (201 Created):
```json
{
  "success": true,
  "message": "Invoice created successfully",
  "data": {
    "id": 1,
    "project_id": 1,
    "no_invoice": "INV-2024-001",
    "termin": 1,
    "total_amount": 55000000,
    "status": "pending"
  }
}
```

### 6.2 Upload Payment Proof

**Endpoint**: `POST /invoices/{invoice_id}/upload-proof`

**Content-Type**: `multipart/form-data`

**Request Body (form-data)**:
- `proof`: [Select File] (transfer_receipt.jpg)

**Expected Response**:
```json
{
  "success": true,
  "message": "Payment proof uploaded successfully",
  "data": {
    "invoice_id": 1,
    "proof_path": "invoices/1/proof.jpg",
    "status": "awaiting_verification"
  }
}
```

### 6.3 Verify Payment

**Endpoint**: `POST /invoices/{invoice_id}/verify`

**Request Body**: (Empty or `{}`)

**Expected Response**:
```json
{
  "success": true,
  "message": "Payment verified successfully",
  "data": {
    "invoice_id": 1,
    "status": "paid",
    "verified_at": "2024-12-19T14:30:00.000000Z"
  }
}
```

---

## 7. Verification Endpoints

### 7.1 Check Project Status

**Endpoint**: `GET /projects/{project_id}`

**Expected Response**:
```json
{
  "success": true,
  "message": "Project retrieved successfully",
  "data": {
    "id": 1,
    "name": "Project Interior Cafe",
    "status": "completed",
    "client": {...},
    "designs": [...],
    "items": [...],
    "deliveries": [...],
    "invoices": [...]
  }
}
```

### 7.2 Check Current User Role

**Endpoint**: `GET /user`

**Expected Response**:
```json
{
  "id": 2,
  "name": "Marketing User",
  "email": "marketing@example.com",
  "roles": ["Marketing"]
}
```

---

## 8. Error Handling Examples

### Validation Error (422)

When required fields are missing:

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required"],
    "password": ["The password must be at least 8 characters"]
  }
}
```

### Authentication Error (401)

When token is missing or invalid:

```json
{
  "success": false,
  "message": "Unauthenticated. Please login first."
}
```

### Not Found Error (404)

When resource doesn't exist:

```json
{
  "success": false,
  "message": "Resource not found."
}
```

---

## 9. Postman Collection Tips

1. **Environment Variables**: Create a Postman environment with:
   - `base_url`: `http://localhost:8081/api`
   - `token`: (Set after login)
   - `project_id`: (Set after creating project)
   - `design_id`: (Set after uploading design)

2. **Pre-request Script** (for authenticated requests):
   ```javascript
   pm.request.headers.add({
     key: 'Authorization',
     value: 'Bearer ' + pm.environment.get('token')
   });
   ```

3. **Test Script** (to auto-save token after login):
   ```javascript
   if (pm.response.code === 200) {
     var jsonData = pm.response.json();
     if (jsonData.data && jsonData.data.access_token) {
       pm.environment.set('token', jsonData.data.access_token);
     }
   }
   ```

---

**Last Updated**: 2024-12-19
