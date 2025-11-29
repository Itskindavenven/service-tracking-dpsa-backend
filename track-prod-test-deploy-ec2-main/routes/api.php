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
});
