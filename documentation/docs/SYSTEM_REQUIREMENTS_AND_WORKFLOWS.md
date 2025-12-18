# Kebutuhan dan Alur Kerja Sistem (System Requirements and Workflows)

## Nama API
**API Tracking Production**

## Tech Stack
### Backend (API)
- **Framework**: Laravel 11 + Spatie (Role/Permission Management)
- **Database**: MySQL
- **Storage**: AWS S3 Bucket (untuk semua penyimpanan file unggahan)

## Fitur Utama
### Autentikasi
- **Sistem Login**: Token-based (Stateless, tidak menyimpan session).
- **Registrasi**: Tidak ada register publik. Akun dibuatkan oleh Superadmin.
- **Validasi**: Hanya akun dengan status **aktif** yang bisa login.
- **Manajemen User**:
    - Update profile.
    - Ganti password.
    - Superadmin bisa menonaktifkan akun user.
    - Superadmin bisa reset password user (Default reset password: `qwerty123456`).

## Role & Hak Akses
Berikut adalah daftar role yang tersedia dalam sistem:

### Role Utama
1. **superuser**: Akses penuh ke seluruh sistem.
2. **marketing**: Manajemen client, project, dan penawaran harga.
3. **studio**: Manajemen desain dan gambar kerja.
4. **ppic**: Perencanaan produksi dan pembagian tugas ke cabang.
5. **keuangan**: Manajemen tagihan (invoice) dan verifikasi pembayaran.
6. **gudang**: Pengecekan stok bahan dan pembelian material.
7. **produksi**: Update progress pengerjaan item fisik.
8. **quality_control**: Pengecekan kualitas barang jadi sebelum dikirim.

### Role Tambahan (Cabang & Produksi)
- **client**: Hanya bisa melihat data project yang berhubungan dengannya dan mengupload file tertentu.
- **kjas, kpsa, smb, asd, uisa, sdb, dpsa**: (Cabang/Pusat) Hanya bisa melihat data project yang dikerjakan oleh cabang tersebut dan mengupdate progress pekerjaan item yang ditugaskan.
- **supplier**: Pihak eksternal yang menerima order pekerjaan (tanpa gambar kerja internal).

---

## Alur Kerja Sistem (System Workflow)

### 1. Project Initiation & Design Phase
1. **Marketing** mengecek data client. Jika belum ada, buat data Client baru.
2. **Marketing** membuat Project baru dan mengisi data-data yang diperlukan.
3. **Status Design**:
    - **With Design (True)**: Client sudah memiliki desain. File desain diteruskan langsung ke Studio. Studio menganalisa dan membuat **List Furniture**.
    - **No Design (False)**:
        - **Studio** membuat desain dan mengupload file desain.
        - **Marketing** meneruskan desain ke Client.
        - **Revisi**: Jika Client meminta revisi, Marketing meneruskan ke Studio -> Studio merevisi -> Upload ulang -> Marketing kirim kembali ke Client.
        - **Approval**: Proses revisi berulang sampai Client menyetujui desain.
        - **Output**: Setelah desain disetujui, Studio membuat **List Furniture** yang dibutuhkan.

### 2. Penawaran Harga (SPH) & Surat Perintah Kerja (SPK)
1. **Marketing** menerima List Furniture dari Studio.
2. **Marketing** membuat **Surat Penawaran Harga (SPH)** berdasarkan list tersebut.
3. **Marketing** mengirimkan SPH kepada Client.
4. **Revisi SPH**: Jika Client meminta negosiasi/revisi, Marketing merevisi SPH dan mengirim ulang hingga disetujui.
5. **Gambar Kerja**:
    - Setelah SPH disetujui, **Studio** (atau tim cabang: KJAS, KPSA, dll) mengerjakan **Gambar Kerja**.
    - *Catatan: Supplier tidak mengerjakan gambar kerja system.*
    - Studio mengupload file Gambar Kerja -> Diterima Marketing.
6. **SPK (Surat Perintah Kerja)**:
    - Client mengirimkan SPK.
    - Owner perusahaan menandatangani SPK.
    - File SPK yang sudah ditandatangani diupload ke sistem.
    - *Catatan: File SPK tidak bersifat required (blocking) di awal, karena produksi bisa dimulai paralel sambil menunggu administrasi SPK.*

### 3. Persiapan Produksi (PPIC & Gudang)
1. **PPIC** membagikan pekerjaan (Item Furniture) kepada cabang/pusat (KJAS, KPSA, SMB, ASD, UISA, SDB, DPSA, atau Supplier).
    - Satu project bisa dikerjakan oleh beberapa cabang berbeda ("Split Order").
2. **PPIC** membuat **Dokumen Bahan (Dokubah)**: Berisi list bahan yang dibutuhkan untuk produksi.
3. **PPIC** mengupload Dokubah -> Diterima oleh **Gudang**.
4. **Gudang** mengecek ketersediaan bahan:
    - **Tidak Tersedia**: Gudang menginput bahan yang kosong dan melakukan pembelian.
    - **Tersedia/Selesai Dibeli**: Gudang mengupdate status bahan menjadi **"Selesai"**.

### 4. Proses Produksi (Production Execution)
1. **Produksi** menerima notifikasi bahwa status bahan sudah "Selesai".
2. **Produksi** memulai proses pengerjaan berdasarkan List Furniture dan Gambar Kerja.
3. **Progress Update**: Tim Produksi selalu mengupdate progress pengerjaan setiap item secara berkala.
4. **Kalkulasi**: Sistem akan mengkalkulasi rata-rata progress item menjadi persentase progress Project secara keseluruhan.

### 5. Keuangan & Pembayaran
1. **Keuangan** memantau progress project.
2. **Pembuatan Tagihan (Invoice)**:
    - Tagihan bersifat fleksibel (Termin), tidak harus terpaku pada angka persentase tertentu (misal 30% atau 70%), bisa dibuat kapan saja selama progress > 0%.
3. **Pembayaran**:
    - Client melakukan pembayaran termin.
    - Client/Marketing mengupload bukti pembayaran.
    - **Keuangan** memverifikasi bukti pembayaran.
    - Proses ini berulang sampai pembayaran lunas (100%).

### 6. Quality Control (QC)
1. Setelah item-item selesai dikerjakan (Progress 100%), **Quality Control (QC)** melakukan pengecekan data dan fisik.
2. **Verifikasi**:
    - **Lolos QC**: Item diberi label/status "Siap Packing/Kirim".
    - **Gagal QC**: Item dikembalikan statusnya ke produksi untuk perbaikan/revisi.

### 7. Packing & Delivery (Pengiriman)
*(Melanjutkan alur kerja standar logistik)*
1. **Packing**: Item yang sudah lolos QC dipacking untuk keamanan pengiriman.
2. **Penjadwalan**: PPIC/Logistik menjadwalkan pengiriman ke lokasi Client.
3. **Surat Jalan**: Logistik menerbitkan dan mengupload **Surat Jalan** saat barang keluar.
4. **Serah Terima**:
    - Barang tiba di lokasi Client.
    - Dilakukan serah terima dan pengecekan oleh Client.
    - **Berita Acara Serah Terima (BAST)** diupload sebagai bukti pekerjaan fisik selesai diterima.

### 8. Project Completion
- Project dianggap selesai (**Completed**) sepenuhnya apabila:
    1. Seluruh item telah terkirim dan diterima (BAST Uploaded).
    2. Seluruh pembayaran telah lunas (100% Paid).
