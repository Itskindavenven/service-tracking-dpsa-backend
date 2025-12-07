<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Controllers
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\DashboardController;
use App\Http\Controllers\API\DeliveryController;
use App\Http\Controllers\API\ProjectController;
use App\Http\Controllers\API\DesignController;
use App\Http\Controllers\API\DesignRevisionController;
use App\Http\Controllers\API\InvoiceController;
use App\Http\Controllers\API\ProjectItemController;
use App\Http\Controllers\API\ClientController;
use App\Http\Controllers\API\ClientUserController;
use App\Http\Controllers\API\MDLItemController;
use App\Http\Controllers\API\MDLOrderController;
use App\Http\Controllers\API\CustomOrderController;
use App\Http\Controllers\API\ProjectApprovalController;
use App\Http\Controllers\API\ProjectSPKController;
use App\Http\Controllers\API\PPICController;
use App\Http\Controllers\API\WarehouseController;
use App\Http\Controllers\API\PPICDokubahController;
use App\Http\Controllers\API\CartController;


// ======================================================
// PUBLIC ROUTES
// ======================================================
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);


// ======================================================
// PROTECTED ROUTES (require SANCTUM login)
// ======================================================
Route::middleware(['auth:sanctum'])->group(function () {

    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // ==================================================
    // PROJECT MASTER
    // ==================================================
    Route::apiResource('projects', ProjectController::class);

    Route::prefix('projects')->group(function () {
        Route::get('{project}/items',  [ProjectItemController::class, 'index']);
        Route::post('{project}/items', [ProjectItemController::class, 'store']);

        Route::post('{project}/confirm-materials', [ProjectController::class, 'confirmMaterials']);
        Route::post('{project}/pass-qc',           [ProjectController::class, 'passQualityControl']);

        Route::post('{id}/approve',    [ProjectApprovalController::class, 'approve']);
        Route::post('{project}/upload-spk', [ProjectSPKController::class, 'uploadSPK']);
    });

    // ==================================================
    // DESIGN
    // ==================================================
    Route::prefix('designs')->group(function () {
        Route::post('projects/{project}', [DesignController::class, 'uploadInitialDesign']);
        Route::get('my-tasks',            [DesignController::class, 'myTasks']);
        Route::post('{design}/upload-final', [DesignController::class, 'uploadFinalDesign']);
        Route::post('{design}/approve',      [DesignController::class, 'approveDesign']);
        Route::post('{design}/request-revision', [DesignController::class, 'requestRevision']);
        Route::post('revisions/{revision}/upload', [DesignRevisionController::class, 'uploadRevisedFile']);
        Route::get('{design}', [DesignController::class, 'show']);
    });

    // ==================================================
    // DELIVERY
    // ==================================================
    Route::apiResource('deliveries', DeliveryController::class)->only(['store']);
    Route::post('deliveries/{delivery}/upload-handover', [DeliveryController::class, 'uploadHandoverDocument']);

    // ==================================================
    // INVOICE
    // ==================================================
    Route::apiResource('invoices', InvoiceController::class)->only(['store', 'show']);
    Route::post('invoices/{invoice}/upload-proof', [InvoiceController::class, 'uploadPaymentProof']);
    Route::post('invoices/{invoice}/verify',       [InvoiceController::class, 'verifyPayment']);

    // ==================================================
    // CLIENT CRUD
    // ==================================================
    Route::apiResource('clients', ClientController::class);
    Route::post('client-users', [ClientUserController::class, 'store']);

    // ==================================================
    // MDL KATALOG
    // ==================================================
    Route::prefix('mdl')->group(function () {
        Route::get('/',           [MDLItemController::class, 'index']);
        Route::post('/',          [MDLItemController::class, 'store']);
        Route::post('/bulk',      [MDLItemController::class, 'bulkStore']);
        Route::post('/items/{id}/upload-photo', [MDLItemController::class, 'uploadPhoto']);
    });

    // ==================================================
    // CUSTOM ORDER
    // ==================================================
    Route::post('/orders/custom', [CustomOrderController::class, 'create']);

    // ==================================================
    // PPIC + Warehouse
    // ==================================================
    Route::prefix('ppic')->group(function () {
        Route::post('item/{id}/assign',     [PPICController::class, 'assignDivisi']);
        Route::post('bulk-assign',          [PPICController::class, 'bulkAssignDivisi']);
        Route::post('dokubah/{project}/upload', [PPICDokubahController::class, 'uploadDokubah']);
        Route::get('dokubah/{project}/download', [PPICDokubahController::class, 'downloadDokubah']);
    });

    Route::post('warehouse/item/{id}/material-status', [WarehouseController::class, 'updateMaterialStatus']);

    // ==================================================
    // DASHBOARD
    // ==================================================
    Route::get('/dashboard/projects-overview', [DashboardController::class, 'projectsOverview']);

    // ==================================================
    // USER CRUD
    // ==================================================
    Route::apiResource('users', \App\Http\Controllers\API\UserController::class);

    // ==================================================
    // CLIENT PROJECT LIST
    // ==================================================
    Route::middleware(['role:Client'])
        ->get('/client/projects', [ProjectController::class, 'projectsByClient']);

    // ==================================================
    // CART (Keranjang MDL)
    // ==================================================
    Route::prefix('cart')->group(function () {
        Route::get('/',          [CartController::class, 'index']);
        Route::post('/',         [CartController::class, 'add']);
        Route::patch('/items/{id}', [CartController::class, 'updateQty']);
        Route::delete('/items/{id}', [CartController::class, 'remove']);
        Route::delete('/clear',     [CartController::class, 'clear']);
    });

    // ==================================================
    // MDL ORDER (Checkout + Confirm + Upload SPH)
    // ==================================================
    Route::prefix('orders/mdl')->group(function () {
        Route::post('/checkout',               [MDLOrderController::class, 'checkout']);
        Route::post('/{project}/confirm',      [MDLOrderController::class, 'confirm']);
        Route::post('/{project}/upload-sph',   [MDLOrderController::class, 'uploadSPH']);
        Route::get('/client',                  [MDLOrderController::class, 'clientOrders']);
    });

    // Project Designs
    // 1. Ambil List Desain
    Route::get('/projects/{project}/designs', [DesignController::class, 'index']);
    
    // 2. Upload Desain Baru (Method di controller adalah 'store', bukan 'uploadInitialDesign')
    Route::post('/projects/{project}/designs', [DesignController::class, 'store']);
    
    // 3. Hapus Desain
    Route::delete('/designs/{design}', [DesignController::class, 'destroy']);
    
    // 4. Approve Desain (Opsional)
    Route::post('/designs/{design}/approve', [DesignController::class, 'approve']);
    Route::post('/projects/{id}/design-progress', [\App\Http\Controllers\API\ProjectController::class, 'updateDesignProgress']);

    // ==========================================
    // FURNITURE LIST ROUTES
    // ==========================================
    
    // 1. Ambil List Item
    Route::get('/projects/{project}/items', [ProjectItemController::class, 'index']);
    
    // 2. Simpan Banyak Item (Bulk) 
    Route::post('/projects/{project}/items/bulk', [ProjectItemController::class, 'bulkStore']);
    
    // 3. Hapus Item
    Route::delete('/project-items/{item}', [ProjectItemController::class, 'destroy']);


    // ==========================================
    // 
    // ==========================================

    // 1. Route untuk mengambil list Invoice berdasarkan Project ID
    Route::get('/projects/{project}/invoices', [InvoiceController::class, 'index']);

    // 2. Route untuk mengambil list BAST berdasarkan Project ID
    Route::get('/projects/{project}/basts', [InvoiceController::class, 'indexBast']);
    
    // 3. Route untuk upload BAST (Method storeBast ada di controller tapi routenya belum ada)
    Route::post('/projects/{project}/basts', [InvoiceController::class, 'storeBast']);

    
    // Route resource invoice yang lama tetap biarkan (untuk store & show detail)
    Route::apiResource('invoices', InvoiceController::class)->only(['store', 'show']);


    // ==================================================
    // SETTING / INSTALASI
    // ==================================================
    // 1. Ambil List Setting
    Route::get('/projects/{project}/settings', [\App\Http\Controllers\API\ProjectSettingController::class, 'index']);
    
    // 2. Simpan Data Setting (Sync Jumlah & Text)
    Route::post('/projects/{project}/settings', [\App\Http\Controllers\API\ProjectSettingController::class, 'sync']);
    
    // 3. Upload Foto Bukti per Setting ID
    Route::post('/settings/{id}/upload-photo', [\App\Http\Controllers\API\ProjectSettingController::class, 'uploadPhoto']);


    // ==================================================
    // DELIVERY (PROJECT DELIVERY)
    // ==================================================
    Route::get('/projects/{project}/deliveries', [\App\Http\Controllers\API\ProjectDeliveryController::class, 'index']);
    Route::post('/projects/{project}/deliveries', [\App\Http\Controllers\API\ProjectDeliveryController::class, 'sync']);
    
    Route::post('/deliveries/{id}/surat-jalan', [\App\Http\Controllers\API\ProjectDeliveryController::class, 'uploadSuratJalan']);
    Route::post('/deliveries/{id}/serah-terima', [\App\Http\Controllers\API\ProjectDeliveryController::class, 'uploadSerahTerima']);


    // ==================================================
    // GUDANG BARANG JADI
    // ==================================================
    Route::get('/projects/{project}/gudang-jadi', [\App\Http\Controllers\API\GudangBarangJadiController::class, 'index']);
    Route::post('/gudang-jadi/{id}/terima', [\App\Http\Controllers\API\GudangBarangJadiController::class, 'terimaBarang']);
    Route::post('/gudang-jadi/{id}/kirim', [\App\Http\Controllers\API\GudangBarangJadiController::class, 'kirimBarang']);


    // ==================================================
    // SPH (QUOTATION)
    // ==================================================
    Route::get('/projects/{project}/sph', [\App\Http\Controllers\API\QuotationController::class, 'show']);
    Route::post('/projects/{project}/sph', [\App\Http\Controllers\API\QuotationController::class, 'store']);


    // ==================================================
    // SPK (SURAT PERINTAH KERJA)
    // ==================================================
    // 1. Ambil Data SPK
    Route::get('/projects/{project}/spk', [\App\Http\Controllers\API\ProjectSPKController::class, 'show']);
    
    // 2. Upload SPK (Update project)
    Route::post('/projects/{project}/spk', [\App\Http\Controllers\API\ProjectSPKController::class, 'uploadSPK']);


    // DOKUBAH ROUTES
    // 1. Ambil Data (Show)
    Route::get('ppic/dokubah/{project}', [\App\Http\Controllers\API\PPICDokubahController::class, 'show']);
    
    // 2. Upload
    Route::post('ppic/dokubah/{project}/upload', [\App\Http\Controllers\API\PPICDokubahController::class, 'uploadDokubah']);


    // ==================================================
    // GUDANG BAHAN (WAREHOUSE MATERIAL)
    // ==================================================
    // 1. Ambil Item DPSA
    Route::get('/projects/{project}/warehouse-items', [\App\Http\Controllers\API\WarehouseController::class, 'index']);
    
    // 2. Update Status Bahan (Sudah ada, sesuaikan jika perlu)
    Route::post('/warehouse/item/{id}/material-status', [\App\Http\Controllers\API\WarehouseController::class, 'updateMaterialStatus']);


    // ==================================================
    // PRODUKSI (PROJECT ITEMS UPDATE)
    // ==================================================
    // Route untuk update progress per item (Slider)
    Route::patch('/project-items/{projectItem}', [\App\Http\Controllers\API\ProjectItemController::class, 'update']);

});
