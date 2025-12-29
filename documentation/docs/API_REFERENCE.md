# API Reference - DPSA Tracking Backend

**Base URL**: `http://localhost:8081/api`

**Version**: 1.0

---

## 📋 Table of Contents

1. [Authentication](#authentication)
2. [Response Format](#response-format)
3. [Projects](#projects)
4. [Project Items](#project-items)
5. [Designs](#designs)
6. [Production & Warehouse](#production--warehouse)
7. [Delivery & Logistics](#delivery--logistics)
8. [Finance (Invoices & BAST)](#finance-invoices--bast)
9. [MDL Catalog & Orders](#mdl-catalog--orders)
10. [Cart](#cart)
11. [Clients & Users](#clients--users)
12. [Dashboard](#dashboard)
13. [Notifications](#notifications)

---

## Authentication

Authentication is handled via **Laravel Sanctum** with Bearer tokens.

### Public Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/health` | Health check endpoint |
| `POST` | `/register` | Register a new user (legacy) |
| `POST` | `/login` | Login and receive access token |
| `POST` | `/internal/register` | Self-registration for internal staff |
| `POST` | `/external/register` | Self-registration for clients |

### Protected Endpoints

All other endpoints require authentication with the following header:

```
Authorization: Bearer {access_token}
```

| Method | Endpoint | Description |
|--------|----------|-------------|
| `POST` | `/logout` | Logout and invalidate token |
| `GET` | `/user` | Get authenticated user details |

---

## Response Format

All API responses follow a standardized JSON structure:

### Success Response

```json
{
  "success": true,
  "message": "Operation completed successfully",
  "data": {...}
}
```

### Error Response

```json
{
  "success": false,
  "message": "Error description",
  "errors": {...}  // Optional field-level errors
}
```

### HTTP Status Codes

| Code | Meaning |
|------|---------|
| `200` | OK - Request successful |
| `201` | Created - Resource created successfully |
| `202` | Accepted - Request accepted for processing |
| `204` | No Content - Successful with no response body |
| `401` | Unauthorized - Invalid or missing authentication |
| `403` | Forbidden - Authenticated but no permission |
| `404` | Not Found - Resource or route not found |
| `422` | Unprocessable Entity - Validation failed |
| `500` | Internal Server Error - Server-side error |

---

## Projects

**Controller**: `ProjectController`

### Endpoints

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/projects` | List all projects | ✅ |
| `POST` | `/projects` | Create a new project | ✅ |
| `GET` | `/projects/{id}` | Get project details | ✅ |
| `PUT/PATCH` | `/projects/{id}` | Update project | ✅ |
| `DELETE` | `/projects/{id}` | Delete project | ✅ |
| `GET` | `/client/projects` | Get projects by client (Role: Client) | ✅ |

### Project Actions

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `POST` | `/projects/{id}/confirm-materials` | Confirm materials available (Warehouse role) | ✅ |
| `POST` | `/projects/{id}/pass-qc` | Pass Quality Control (QC role) | ✅ |
| `POST` | `/projects/{id}/confirm` | Confirm project approval | ✅ |

### Project Documents

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/projects/{id}/spk` | Get SPK document | ✅ |
| `POST` | `/projects/{id}/spk` | Upload SPK document | ✅ |
| `POST` | `/projects/{id}/upload-spk` | Upload SPK (alternative endpoint) | ✅ |
| `GET` | `/projects/{id}/sph` | Get SPH (Quotation) | ✅ |
| `POST` | `/projects/{id}/sph` | Upload/Store SPH | ✅ |

### Project Settings

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/projects/{id}/settings` | Get project settings | ✅ |
| `POST` | `/projects/{id}/settings` | Sync project settings | ✅ |

---

## Project Items

**Controller**: `ProjectItemController`

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/projects/{id}/items` | List items in a project | ✅ |
| `POST` | `/projects/{id}/items` | Add single item to project | ✅ |
| `POST` | `/projects/{id}/items/bulk` | Bulk add items to project | ✅ |
| `PATCH` | `/project-items/{item}` | Update item progress/status | ✅ |
| `DELETE` | `/projects/items/{item}` | Delete an item | ✅ |

### Request Body - Create Item

```json
{
  "item": "Backdrop TV HPL",
  "keterangan": "Description here",
  "ruang": "Living Room",
  "panjang": 200,
  "lebar": 150,
  "tinggi": 300,
  "satuan": "cm",
  "harga": 5000000,
  "jumlah": 1,
  "progress": 0,
  "status": "pending"
}
```

---

## Designs

**Controllers**: `DesignController`, `DesignRevisionController`

### Design Endpoints

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/projects/{id}/designs` | List designs for a project | ✅ |
| `POST` | `/projects/{id}/designs` | Upload initial design | ✅ |
| `GET` | `/designs/my-tasks` | Get designs assigned to logged-in Studio user | ✅ |
| `GET` | `/designs/{id}` | Get design details | ✅ |
| `POST` | `/designs/{id}/upload-final` | Upload final design (Studio role) | ✅ |
| `POST` | `/designs/{id}/approve` | Approve design (Marketing role) | ✅ |
| `POST` | `/designs/{id}/request-revision` | Request design revision | ✅ |
| `DELETE` | `/designs/{id}` | Delete design | ✅ |

### Design Revision

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `POST` | `/revisions/{revision}/upload` | Upload revised design file | ✅ |

### Request Body - Upload Initial Design

```json
{
  "title": "Living Room Design",
  "file": "[multipart/form-data]",
  "type": "initial"
}
```

---

## Production & Warehouse

**Controllers**: `PPICController`, `WarehouseController`, `PPICDokubahController`, `GudangBarangJadiController`

### PPIC (Production Planning)

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `POST` | `/ppic/item/{id}/assign` | Assign item to division (PPIC role) | ✅ |
| `POST` | `/ppic/bulk-assign` | Bulk assign items to divisions | ✅ |
| `POST` | `/ppic/dokubah/{project}/upload` | Upload Dokumen Perubahan | ✅ |
| `GET` | `/ppic/dokubah/{project}/download` | Download Dokumen Perubahan | ✅ |

### Warehouse

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `POST` | `/warehouse/item/{id}/material-status` | Update material status for item | ✅ |
| `GET` | `/projects/{project}/gudang-jadi` | List items in finished goods warehouse | ✅ |

### Request Body - Update Material Status

```json
{
  "status": "available" // or "out_of_stock", "ordered"
}
```

---

## Delivery & Logistics

**Controllers**: `DeliveryController`, `ProjectDeliveryController`

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/projects/{id}/deliveries` | List deliveries for a project | ✅ |
| `POST` | `/projects/{id}/deliveries` | Create/Sync delivery schedule | ✅ |
| `POST` | `/deliveries` | Create new delivery | ✅ |
| `POST` | `/deliveries/{id}/surat-jalan` | Upload Surat Jalan (delivery note) | ✅ |
| `POST` | `/deliveries/{id}/serah-terima` | Upload Berita Acara Serah Terima | ✅ |
| `POST` | `/deliveries/{id}/upload-handover` | Upload handover document | ✅ |

---

## Finance (Invoices & BAST)

**Controller**: `InvoiceController`

### Invoices

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/projects/{id}/invoices` | List invoices for a project | ✅ |
| `POST` | `/invoices` | Create an invoice | ✅ |
| `GET` | `/invoices/{id}` | Get invoice details | ✅ |
| `POST` | `/invoices/{id}/upload-proof` | Upload payment proof | ✅ |
| `POST` | `/invoices/{id}/verify` | Verify payment (Finance role) | ✅ |

### BAST (Berita Acara Serah Terima)

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/projects/{id}/basts` | List BAST documents for project | ✅ |
| `POST` | `/projects/{id}/basts` | Upload BAST document | ✅ |

### Request Body - Create Invoice

```json
{
  "project_id": 1,
  "no_invoice": "INV-2024-001",
  "termin": 1,
  "date": "2024-12-19",
  "amount": 25000000,
  "tax_amount": 2500000,
  "total_amount": 27500000
}
```

---

## MDL Catalog & Orders

**Controllers**: `MDLItemController`, `MDLOrderController`, `CustomOrderController`

### MDL Catalog Items

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/mdl` | List catalog items | ✅ |
| `POST` | `/mdl` | Create catalog item | ✅ |
| `POST` | `/mdl/bulk` | Bulk create catalog items | ✅ |
| `POST` | `/mdl/items/{id}/upload-photo` | Upload photo for catalog item | ✅ |

### MDL Orders

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `POST` | `/orders/mdl/checkout` | Checkout catalog items (create order) | ✅ |
| `POST` | `/orders/mdl/{project}/confirm` | Confirm MDL order | ✅ |
| `POST` | `/orders/mdl/{project}/upload-sph` | Upload SPH for order | ✅ |
| `GET` | `/orders/mdl/client` | Get client MDL orders | ✅ |

### Custom Orders

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `POST` | `/orders/custom` | Create custom order | ✅ |

---

## Cart

**Controller**: `CartController`

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/cart` | Get user's cart items | ✅ |
| `POST` | `/cart` | Add item to cart | ✅ |
| `PATCH` | `/cart/items/{id}` | Update item quantity | ✅ |
| `DELETE` | `/cart/items/{id}` | Remove item from cart | ✅ |
| `DELETE` | `/cart/clear` | Clear entire cart | ✅ |

---

## Clients & Users

**Controllers**: `ClientController`, `ClientUserController`, `UserController`, `AuthController`

### Self-Registration (Public Endpoints)

#### Internal Staff Registration

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `POST` | `/internal/register` | Self-registration for internal staff | ❌ |

**Request Body:**
```json
{
  "name": "John Marketing",
  "email": "john.marketing@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "Marketing"
}
```

**Available Roles:** `Marketing`, `Studio`, `Gudang`, `Produksi`, `Keuangan`, `Quality Control`, `PPIC`

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Registrasi berhasil",
  "data": {
    "access_token": "1|abc123...",
    "token_type": "Bearer",
    "user": {
      "id": 10,
      "name": "John Marketing",
      "email": "john.marketing@example.com",
      "role": "Marketing",
      "client_id": null
    }
  }
}
```

---

#### External Client Registration

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `POST` | `/external/register` | Self-registration for clients | ❌ |

**Request Body:**
```json
{
  "name": "Jane Client",
  "email": "jane@clientcompany.com",
  "password": "password123",
  "password_confirmation": "password123",
  "client_id": 5
}
```

**Note:** Multiple users can register for the same `client_id` with different emails.

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Registrasi berhasil",
  "data": {
    "access_token": "2|xyz789...",
    "token_type": "Bearer",
    "user": {
      "id": 11,
      "name": "Jane Client",
      "email": "jane@clientcompany.com",
      "role": "Client",
      "client_id": 5
    }
  }
}
```

---

### Client Companies (Admin)

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/clients` | List all clients | ✅ |
| `POST` | `/clients` | Create new client | ✅ |
| `GET` | `/clients/{id}` | Get client details | ✅ |
| `PUT/PATCH` | `/clients/{id}` | Update client | ✅ |
| `DELETE` | `/clients/{id}` | Delete client | ✅ |

---

### Client Users (Deprecated - Use /external/register instead)

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `POST` | `/client-users` | Create user for a client | ✅ |

---

### System Users (Admin - Super-Admin Only)

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/users` | List all system users | ✅ |
| `POST` | `/users` | Create system user (Super-Admin only) | ✅ |
| `GET` | `/users/{id}` | Get user details | ✅ |
| `PUT/PATCH` | `/users/{id}` | Update user (Super-Admin only) | ✅ |
| `DELETE` | `/users/{id}` | Delete user (Super-Admin only) | ✅ |

**Query Parameters for GET /users:**
- `role` - Filter by role (e.g., `?role=Marketing`)
- `per_page` - Results per page (default: 15)

**Request Body - Create User (POST /users):**
```json
{
  "name": "Sarah Studio",
  "email": "sarah.studio@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "Studio"
}
```

**Request Body - Update User (PATCH /users/{id}):**
```json
{
  "name": "Updated Name",
  "email": "newemail@example.com",
  "password": "newpassword123",
  "password_confirmation": "newpassword123",
  "role": "PPIC"
}
```

**Note:** All fields are optional for update. Only Super-Admin can create/update/delete users.

---

## Dashboard

**Controller**: `DashboardController`

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/dashboard/projects-overview` | Get projects overview statistics | ✅ |

---

## Notifications

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| `GET` | `/notifications` | Get all notifications | ✅ |
| `GET` | `/notifications/unread` | Get unread notifications | ✅ |
| `POST` | `/notifications/{id}/read` | Mark notification as read | ✅ |
| `POST` | `/notifications/read-all` | Mark all notifications as read | ✅ |

---

## Error Handling

### Validation Errors (422)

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

```json
{
  "success": false,
  "message": "Unauthenticated. Please login first."
}
```

### Authorization Error (403)

```json
{
  "success": false,
  "message": "You do not have permission to perform this action."
}
```

### Not Found (404)

```json
{
  "success": false,
  "message": "Resource not found."
}
```

### Server Error (500)

```json
{
  "success": false,
  "message": "An unexpected error occurred."
}
```

---

## Testing

### Postman Collection

Refer to [MANUAL_POSTMAN_SCENARIOS.md](./testing/MANUAL_POSTMAN_SCENARIOS.md) for detailed testing scenarios.

### Health Check

```bash
curl http://localhost:8081/api/health
```

Response:
```json
{
  "status": "ok",
  "timestamp": "2024-12-19T07:16:00.000000Z"
}
```

---

## Notes

1. **All protected routes** require `Authorization: Bearer {token}` header
2. **File uploads** use `multipart/form-data` content type
3. **Soft deletes** are implemented - deleted records are marked as inactive
4. **Role-based access** is enforced on specific endpoints (e.g., QC, Finance, PPIC, Client)
5. **Swagger/OpenAPI** documentation is available via springdoc-openapi integration

---

**Last Updated**: 2024-12-19
