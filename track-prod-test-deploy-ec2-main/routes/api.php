<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
use App\Http\Controllers\API\StudioProjectItemImportController;
use App\Http\Controllers\API\ProjectApprovalController;
use App\Http\Controllers\API\ProjectSPKController;
use App\Http\Controllers\API\PPICController;
use App\Http\Controllers\API\WarehouseController;
use App\Http\Controllers\API\PPICDokubahController;

// ======================================================
// PUBLIC ROUTES (tanpa autentikasi)
// ======================================================
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// ======================================================
// PROTECTED ROUTES (wajib token Sanctum)
// ======================================================
Route::middleware(['auth:sanctum'])->group(function () {

    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // Get the logged-in user
    Route::get('/user', function (Request $request) {
        return $request->user();
    });


    // =============================
    // PROJECT CRUD
    // =============================
    Route::apiResource('projects', ProjectController::class);


    // =============================
    // DESIGN FLOW
    // =============================

    // Upload desain awal
    Route::post('projects/{project}/designs', [DesignController::class, 'uploadInitialDesign']);

    // Studio melihat tugas sendiri
    Route::get('designs/my-tasks', [DesignController::class, 'myTasks']);

    // Studio upload desain final
    Route::post('designs/{design}/upload-final', [DesignController::class, 'uploadFinalDesign']);

    // Marketing approve desain
    Route::post('designs/{design}/approve', [DesignController::class, 'approveDesign']);

    // Marketing request revision
    Route::post('designs/{design}/request-revision', [DesignController::class, 'requestRevision']);

    // Studio upload revisi file
    Route::post('design-revisions/{revision}/upload', [DesignRevisionController::class, 'uploadRevisedFile']);

    // Detail desain
    Route::get('designs/{design}', [DesignController::class, 'show']);


    // =============================
    // MATERIAL CONFIRMATION (Gudang)
    // =============================
    Route::post('projects/{project}/confirm-materials', [ProjectController::class, 'confirmMaterials']);


    // =============================
    // PROJECT ITEMS
    // =============================
    Route::apiResource('project-items', ProjectItemController::class)
        ->only(['show', 'update', 'destroy']);

    Route::get('/projects/{project}/items', [ProjectItemController::class, 'index']);
    Route::post('/projects/{project}/items', [ProjectItemController::class, 'store']);


    // =============================
    // INVOICES
    // =============================
    Route::apiResource('invoices', InvoiceController::class)->only(['store', 'show']);

    // Upload bukti pembayaran
    Route::post('invoices/{invoice}/upload-proof', [InvoiceController::class, 'uploadPaymentProof']);

    // Verifikasi pembayaran
    Route::post('invoices/{invoice}/verify', [InvoiceController::class, 'verifyPayment']);


    // =============================
    // QUALITY CONTROL (QC)
    // =============================
    Route::post('projects/{project}/pass-qc', [ProjectController::class, 'passQualityControl']);


    // =============================
    // DELIVERIES
    // =============================
    Route::apiResource('deliveries', DeliveryController::class)->only(['store']);

    // Upload dokumen serah terima
    Route::post('deliveries/{delivery}/upload-handover', [DeliveryController::class, 'uploadHandoverDocument']);


    // =============================
    // DASHBOARD
    // =============================
    Route::get('dashboard/projects-overview', [DashboardController::class, 'projectsOverview']);


    // =============================
    // CLIENT CRUD
    // =============================
    Route::apiResource('clients', ClientController::class);


    // ======================================================
    // CREATE CLIENT USER (dibuat oleh Marketing/Superadmin)
    // ======================================================
    Route::post('client-users', [ClientUserController::class, 'store']);

     // =============================
    // MDL
    // ==============================
    Route::get('/mdl', [MDLItemController::class, 'index']); // Get All
    Route::post('/mdl', [MDLItemController::class, 'store']); // Single Store
    Route::post('/mdl/bulk', [MDLItemController::class, 'bulkStore']); // Bulk Store (Excel Frontend)
    Route::post('/mdl-items/{id}/upload-photo', [MDLItemController::class, 'uploadPhoto']); // Upload Foto

    // external
    Route::get('/mdl', [App\Http\Controllers\API\MDLItemController::class, 'index']);

    // MDL Checkout
    Route::post('/orders/mdl/checkout', [MDLOrderController::class, 'checkout']);

    // Custom Order
    Route::post('/orders/custom', [CustomOrderController::class, 'create']);

    // Studio Upload List Furniture
    Route::post('/studio/projects/{projectId}/upload-furniture', [StudioProjectItemImportController::class, 'upload']);

    // Client Upload SPH
    Route::post('/projects/{id}/approve', [ProjectApprovalController::class, 'approve']);

    // Marketing upload SPK
    Route::post('/projects/{project}/upload-spk', [ProjectSPKController::class, 'uploadSPK']);

    // PPIC
    Route::post('/ppic/item/{id}/assign', [PPICController::class, 'assignDivisi']);
    Route::post('/ppic/bulk-assign', [PPICController::class, 'bulkAssignDivisi']);

    // Warehouse (DPSA)
    Route::post('/warehouse/item/{id}/material-status', [WarehouseController::class, 'updateMaterialStatus']);

    // Upload dokubah (PPIC)
    Route::post('/ppic/dokubah/{project}/upload', [PPICDokubahController::class, 'uploadDokubah']);
    // Download dokubah
    Route::get('/ppic/dokubah/{project}/download', [PPICDokubahController::class, 'downloadDokubah']);


    Route::apiResource('users', \App\Http\Controllers\API\UserController::class);

    // Route (endpoint) untuk client 
    Route::middleware(['auth:sanctum'])->get('/client/projects', function (Request $request) {
        if (!$request->user()->client_id) {
            return response()->json(['message' => 'User ini tidak punya client_id'], 403);
        }

        return \App\Models\Project::where('client_id', $request->user()->client_id)
            ->with(['marketing'])
            ->get();
    });
    
    Route::middleware('auth:sanctum')->get('/client/projects', [ClientProjectController::class, 'index']);

 });
