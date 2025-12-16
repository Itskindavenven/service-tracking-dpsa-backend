# API Reference - Service Tracking

Base URL: `/api`

## Authentication
Authentication is handled via Laravel Sanctum.
- **Header**: `Authorization: Bearer <token>`

### Public Routes
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/register` | Register a new user |
| POST | `/login` | Login and receive a token |

---

## Projects
Managed by `ProjectController`.

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/projects` | List all projects |
| POST | `/projects` | Create a new project |
| GET | `/projects/{id}` | Get project details |
| PUT | `/projects/{id}` | Update project |
| DELETE | `/projects/{id}` | Delete project |

### Project Actions
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/projects/{id}/confirm-materials` | Confirm materials available (Gudang) |
| POST | `/projects/{id}/pass-qc` | Pass Quality Control (QC) |
| POST | `/projects/{id}/confirm` | Confirm project completion/approval |
| POST | `/projects/{id}/upload-spk` | Upload SPK document |
| POST | `/projects/{id}/sync-progress` | Sync overall progress |

### Project Items
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/projects/{id}/items` | List items in a project |
| POST | `/projects/{id}/items` | Add item to project |
| POST | `/projects/{id}/items/bulk` | Bulk add items |
| PATCH | `/project-items/{item}` | Update item progress/status |
| DELETE | `/project-items/{item}` | Delete an item |

---

## Designs
Managed by `DesignController`.

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/projects/{id}/designs` | List designs for a project |
| POST | `/projects/{id}/designs` | Upload initial design/assign studio |
| GET | `/designs/my-tasks` | Get designs assigned to logged-in Studio user |
| POST | `/designs/{id}/upload-final` | Upload final design (Studio) |
| POST | `/designs/{id}/request-revision` | Request revision (Marketing/Client) |
| POST | `/designs/{id}/approve` | Approve design |
| POST | `/revisions/{revision}/upload` | Upload revised design file |

---

## Production & Warehouse
Managed by `PPICController` and `WarehouseController`.

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/ppic/item/{id}/assign` | Assign item to division (PPIC) |
| POST | `/ppic/bulk-assign` | Bulk assign items |
| POST | `/ppic/dokubah/{project}/upload` | Upload Dokumen Ubah |
| POST | `/warehouse/item/{id}/material-status` | Update material status (Gudang) |
| GET | `/projects/{project}/gudang-jadi` | List items in Gudang Barang Jadi |

---

## Delivery & Logistics
Managed by `DeliveryController` and `ProjectDeliveryController`.

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/projects/{id}/deliveries` | List deliveries for a project |
| POST | `/projects/{id}/deliveries` | Create/Sync delivery schedule |
| POST | `/deliveries/{id}/upload-handover` | Upload handover document (Bast) |
| POST | `/deliveries/{id}/surat-jalan` | Upload Surat Jalan |

---

## Finance (Invoices & BAST)
Managed by `InvoiceController`.

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/projects/{id}/invoices` | List invoices for a project |
| POST | `/invoices` | Create an invoice |
| POST | `/invoices/{id}/upload-proof` | Upload payment proof |
| POST | `/invoices/{id}/verify` | Verify payment (Finance) |
| GET | `/projects/{id}/basts` | List BAST documents |
| POST | `/projects/{id}/basts` | Upload BAST |

---

## MDL & Orders (Catalog)
Managed by `MDLItemController` and `MDLOrderController`.

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/mdl` | List catalog items |
| POST | `/orders/mdl/checkout` | Checkout catalog items |
| POST | `/orders/mdl/{project}/upload-sph` | Upload SPH for order |
| POST | `/orders/custom` | Create custom order |

---

## Clients & Users
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/clients` | List clients |
| POST | `/clients` | Create new client |
| POST | `/client-users` | Create user for client |
| GET | `/users` | List system users |

