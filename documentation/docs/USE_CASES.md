# Use Case Detail - Service Tracking

## Actors
- **Marketing**: Initiates projects, manages client relations, reviews designs.
- **Studio**: Creates designs, handles revisions, uploads final renders.
- **PPIC (Production Planning & Inventory Control)**: Assigns tasks to divisions, manages "Dokumen Ubah".
- **Gudang (Warehouse)**: Confirms material availability, manages "Gudang Barang Jadi".
- **Produksi (Production)**: Updates progress of items (e.g., cutting, assembling, finishing).
- **QC (Quality Control)**: Inspects items before delivery.
- **Keuangan (Finance)**: Creates invoices, verifies payments.
- **Admin**: System management.

---

## 1. Project Initiation
**Actor**: Marketing
**Goal**: Create a new project and define its items.

1.  **Create Client**: Marketing registers a new client (Company/Individual).
2.  **Create Project**: Marketing creates a project linked to the client.
    - Status: `negotiation`
3.  **Add Items**: Marketing adds items (furniture, interior elements) to the project scope.

---

## 2. Design Workflow
**Actor**: Marketing, Studio
**Goal**: Finalize design specifications and get client approval.

1.  **Upload Initial Design**: Marketing uploads client sketches/requirements and assigns a Studio user.
2.  **Studio Task**: Studio user receives notification, works on design.
3.  **Upload Final Design**: Studio uploads the 3D render/technical drawing.
    - Status: `pending_review`
4.  **Review Loop**:
    - **Revision**: Marketing requests revision with notes. Status: `revision_required`. Studio uploads new version.
    - **Approval**: Marketing approves the design. Status: `approved`.
5.  **Project Start**: Once design is approved, Project status moves to `pending` (ready for production preparation).

---

## 3. Production Preparation & Execution
**Actor**: PPIC, Gudang, Produksi
**Goal**: Manufacture the items.

1.  **Material Confirmation**: Gudang checks stock and confirms materials are available.
    - Project Status: `in_progress`
2.  **Division Assignment**: PPIC assigns items to specific production divisions (e.g., DPSA, Nakas, etc.).
3.  **Progress Tracking**: Production staff updates the progress slider (0-100%) and status (e.g., "Potong", "Rakit") for each item using the mobile/tablet view.

---

## 4. Financial Workflow
**Actor**: Keuangan
**Goal**: Ensure payment is received.

1.  **Create Invoice**: Finance creates an invoice (DP or Full) for the project.
2.  **Payment Proof**: Client (or Marketing on behalf) uploads payment proof.
3.  **Verification**: Finance verifies the funds.
    - Invoice Status: `paid`

---

## 5. Quality Control & Delivery
**Actor**: QC, PPIC
**Goal**: Deliver finished goods to client.

1.  **QC Pass**: QC inspects items. If good, marks project as passed QC.
    - Project Status: `delivery`
2.  **Delivery Schedule**: PPIC/Logistics schedules delivery.
3.  **Surat Jalan & Handover**:
    - Logistics uploads `Surat Jalan` when leaving.
    - Logistics uploads `Berita Acara Serah Terima (BAST)` upon trying to client.
4.  **Project Completion**: After all deliveries and payments, project is `completed`.

---

## 6. Catalog Orders (MDL)
**Actor**: Client / Marketing
**Goal**: Order standard items from catalog.

1.  **Browse Catalog (MDL)**: View available standard items.
2.  **Checkout**: Create an order from selected items.
3.  **SPH**: Generate/Upload Surat Penawaran Harga.
4.  **Confirm**: Convert order to Project for tracking.
