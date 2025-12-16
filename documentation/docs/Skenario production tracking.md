```json
Token Authentication User

Marketing:
1|e4wF39iRhbduGkzPZhF93jaipqU4InHRyXi4lLjnbb1f2607

Studio:
2|SVK5u1q8LyiIMp0NpeTYMrCMP3NxciwVyEMfFY2Edbc40eab

Gudang:
3|Fco1lG8ZXfaAuvX44puPVuRsV6JxvnbKl9zI0Br6c65dc4ca

Produksi:
4|r5qIxYaGn121ANZ9GPT49KjUWiPUKV44vManqcUh98e3e46e

QC:
5|Fc79WVeazuF5BT2OxAXsYwFHlERqcxgCIrejMpUz856fec75

Keuangan:
6|M80ouTwiu7gtO7Ejvnta59lN6rxaFs9eIrHaLRDXc995cf1a

PPIC:
7|6ciTZiMXH1yzM2pdJ8lBL2qmUuZahzgMyPgSjzbze595cc5a

Admin:
8|VM2OkLagVXVOsPwJrHzQxIfgb0XOuyqdKNKdxGlY67a1603b
```

### \#\# Persiapan Awal

1.  **Jalankan Server**: Pastikan server Laravel (`php artisan serve`) aktif.
2.  **Database**: Pastikan database sudah di-refresh dengan data dummy (`php artisan migrate:fresh --seed`).
3.  **Aktor & Token**: Siapkan Postman. Kita akan berganti-ganti "topi" (aktor) dengan login sebagai user yang berbeda untuk mendapatkan token sesuai rolenya.

-----

### \#\# Skenario: Proyek "Interior Ruang Tamu Modern"

#### **Tahap 1: Inisiasi Proyek (Aktor: Marketing)**

1.  **Login sebagai Marketing**

      - `POST /api/login` dengan email `marketing@example.com`. **Simpan token-nya**.

2.  **Membuat Klien Baru**

      - `POST /api/clients`
      - **Body**:
        ```json
        {
            "name": "Mall Hartono",
            "company_name": "PT Hartono Jaya",
            "email": "hartono.jaya@example.com",
            "phone_number": "081211112222"
        }
        ```
      - **Hasil**: Klien baru dibuat (misal, `id: 6`).

3.  **Membuat Proyek Baru**

      - `POST /api/projects`
      - **Body**:
        ```json
        {
            "name": "Interior Ruang Tamu Modern - Hartono",
            "client_id": 6,
            "description": "Pembuatan backdrop TV dan partisi ruangan.",
            "due_date": "2025-12-20"
        }
        ```
      - **Hasil**: Proyek baru dibuat (misal, `id: 6`). Status: `negotiation`.

4.  **Menambahkan Item Proyek**

      - `POST /api/projects/6/items`
      - **Body**: 
      ```json
        {
            "name": "Backdrop TV HPL Glossy",
            "description": "Description item Backdrop TV"
        }

      ```
      - **Body (Request kedua)**:
      ```json
        {
            "name": "Partisi Ruangan Kayu Solid",
            "description": "Description item Partisi ruangan kayu solid"
        }
      ```
      - **Hasil**: Dua item ditambahkan ke Proyek `id: 6`.

-----

#### **Tahap 2: Alur Desain (Aktor: Marketing & Studio)**

1.  **Marketing Upload Desain Awal**

      - `POST /api/projects/6/designs`
      - **Body** (`form-data`):
          - `initial_file`: (Pilih file sketsa dari klien)
          - `studio_id`: `3`
      - **Hasil**: Tugas desain dibuat (misal, `id: 6`).

2.  **Studio Melihat & Mengerjakan Tugas**

      - **Login sebagai Studio**: `POST /api/login` dengan `studio@example.com`. Simpan token.
      - **Lihat Tugas**: `GET /api/designs/my-tasks` (Pastikan tugas `id: 5` muncul).
      - **Upload Hasil Desain**: `POST /api/designs/5/upload-final`
      - **Body** (`form-data`): `final_file`: (Pilih file render 3D dari studio).
      - **Hasil**: Status desain menjadi `pending_review`.

3.  **Marketing Meminta Revisi**

      - **Login kembali sebagai Marketing**.
      - `POST /api/designs/6/request-revision`
      - **Body**: 
        ```json
        {
            "client_notes": "Klien minta warna backdrop TV diganti menjadi lebih gelap."
        }
        ```
      - **Hasil**: Catatan revisi dibuat (misal, `id: 1`), status desain menjadi `revision_required`.

4.  **Studio Upload Hasil Revisi**

      - **Login kembali sebagai Studio**.
      - `POST /api/design-revisions/1/upload`
      - **Body** (`form-data`): `revised_file`: (Pilih file render 3D yang sudah direvisi).
      - **Hasil**: Status desain kembali menjadi `pending_review`.

5.  **Marketing Menyetujui Desain**

      - **Login kembali sebagai Marketing**.
      - `POST /api/designs/6/approve`
      - **Hasil**: Desain `approved`. Status Proyek `id: 6` berubah menjadi **`pending`**.

-----
- PPIC Membagi pekerjaan ke divisi (Bertujuan untuk membagi divisi mana yang akan mengerjakan item tertentu)
      Data Divisi:
      - DPSA
      - SSDA =
            - Counter   => DPSA 
            - Nakas     
                  - 2 Dokubah

      - KJAS
      - KPSA
      - SMB
      - ASD
      - UISA
      - SDB
      - SUPPLIER
- PPIC Mengeluarkan dokumen bahan

#### **Tahap 3: Alur Produksi (Aktor: Gudang & Produksi)**

1.  **Gudang Konfirmasi Bahan**

      - **Login sebagai Gudang**: `POST /api/login` dengan `gudang@example.com`. Simpan token.
      - `POST /api/projects/6/confirm-materials`
      - **Hasil**: Status Proyek `id: 6` berubah menjadi **`in_progress`**.

2.  **Produksi Update Progres**

      - **Login sebagai Produksi**: `POST /api/login` dengan `produksi@example.com`. Simpan token.
      - Misal, item backdrop TV memiliki `id: 15`.
      - `PATCH /api/project-items/15`
      - **Body**: `{"progress": 70, "status": "Pengecatan"}`
      - **Hasil**: Progress item `id: 15` menjadi 100%.

-----

#### **Tahap 4: Alur Keuangan (Aktor: Keuangan)**

1.  **Keuangan Membuat Invoice**

      - **Login sebagai Keuangan**: `POST /api/login` dengan `keuangan@example.com`. Simpan token.
      - `POST /api/invoices`
      - **Body**:
        ```json
        {
            "project_id": 6,
            "description": "Pelunasan Proyek Interior Ruang Tamu",
            "amount": 45000000,
            "due_date": "2025-11-15"
        }
        ```
      - **Hasil**: Invoice dibuat (misal, `id: 7`).

2.  **Keuangan Memproses Pembayaran**

      - `POST /api/invoices/7/upload-proof`
      - **Body** (`form-data`): `payment_proof_file`: (Pilih file bukti transfer).
      - `POST /api/invoices/7/verify`
      - **Hasil**: Status Invoice `id: 7` menjadi **`paid`**.

-----

#### **Tahap 5: Alur Final (Aktor: QC & PPIC)**

1.  **QC Meluluskan Proyek**

      - **Login sebagai QC**: `POST /api/login` dengan `qc@example.com`. Simpan token.
      - `POST /api/projects/6/pass-qc`
      - **Hasil**: Status Proyek `id: 6` berubah menjadi **`delivery`**.

2.  **PPIC Membuat & Menyelesaikan Pengiriman**

      - **Login sebagai PPIC**: `POST /api/login` dengan `ppic@example.com`. Simpan token.
      - `POST /api/deliveries`
      - **Body**:
      ```json
        {
            "project_id": 6,
            "shipping_address": "Jl. Hartono Jaya No. 1, Jakarta Selatan"
        }
      ```
      - **Hasil**: Jadwal pengiriman dibuat (misal, `id: 6`).
      - `POST /api/deliveries/6/upload-handover`
      - **Body** (`form-data`): `handover_document`: (Pilih file dokumen serah terima).
      - **Hasil**: Status Proyek `id: 6` berubah menjadi **`completed`**. Selesai\!


      - Pengiriman barangnya bisa lebih dari 1x
      - Total dokumen serah terima berdasarkan banyaknya pengiriman

      - 5x Pengiriman = 5 dokumen serah terima