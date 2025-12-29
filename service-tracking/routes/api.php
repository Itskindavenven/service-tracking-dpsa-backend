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
use App\Http\Controllers\API\UserApprovalController;
use App\Http\Controllers\API\TestEmailController;

// ======================================================
// PUBLIC ROUTES
// ======================================================
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toIso8601String(),
    ]);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Self-registration endpoints
Route::post('/internal/register', [AuthController::class, 'registerInternal']);
Route::post('/external/register', [AuthController::class, 'registerExternal']);

// Test email endpoint (development only)
Route::post('/test/email', [TestEmailController::class, 'sendTest']);
Route::get('/test/email/config', [TestEmailController::class, 'getConfig']);

// ======================================================
// PROTECTED ROUTES (require SANCTUM login)
// ======================================================
Route::middleware(['auth:sanctum'])->group(function () {

    // AUTH
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', fn(Request $request) => $request->user());

    // NOTIFICATIONS
    Route::get('/notifications', [\App\Http\Controllers\API\NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [\App\Http\Controllers\API\NotificationController::class, 'unreadCount']);
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\API\NotificationController::class, 'markAsRead']);
    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\API\NotificationController::class, 'markAllAsRead']);

    // ==================================================
    // PROJECT MASTER
    // ==================================================
    Route::apiResource('projects', ProjectController::class);

    // Project Items (Global or specific)
    Route::patch('/project-items/{item}', [ProjectItemController::class, 'update']);

    Route::prefix('projects')->group(function () {
        // Project Items
        Route::get('{project}/items', [ProjectItemController::class, 'index']);
        Route::post('{project}/items', [ProjectItemController::class, 'store']);
        Route::post('{project}/items/bulk', [ProjectItemController::class, 'bulkStore']);
        Route::delete('/items/{item}', [ProjectItemController::class, 'destroy']);

        // Project Actions
        Route::post('{project}/confirm-materials', [ProjectController::class, 'confirmMaterials']);
        Route::post('{project}/pass-qc', [ProjectController::class, 'passQualityControl']);
        Route::post('{project}/confirm', [ProjectApprovalController::class, 'confirm']);
        Route::post('{project}/upload-spk', [ProjectSPKController::class, 'uploadSPK']);
        Route::post('{project}/sync-progress', [ProjectController::class, 'syncProgress']);

        // Project SPK & Quotation
        Route::get('{project}/spk', [ProjectSPKController::class, 'show']);
        Route::post('{project}/spk', [ProjectSPKController::class, 'uploadSPK']);
        Route::get('{project}/sph', [\App\Http\Controllers\API\QuotationController::class, 'show']);
        Route::post('{project}/sph', [\App\Http\Controllers\API\QuotationController::class, 'store']);

        // Project Settings
        Route::get('{project}/settings', [\App\Http\Controllers\API\ProjectSettingController::class, 'index']);
        Route::post('{project}/settings', [\App\Http\Controllers\API\ProjectSettingController::class, 'sync']);

        // Project Deliveries
        Route::get('{project}/deliveries', [\App\Http\Controllers\API\ProjectDeliveryController::class, 'index']);
        Route::post('{project}/deliveries', [\App\Http\Controllers\API\ProjectDeliveryController::class, 'sync']);

        // Project Invoices & BAST
        Route::get('{project}/invoices', [InvoiceController::class, 'index']);
        Route::get('{project}/basts', [InvoiceController::class, 'indexBast']);
        Route::post('{project}/basts', [InvoiceController::class, 'storeBast']);

        // Gudang Barang Jadi
        Route::get('{project}/gudang-jadi', [\App\Http\Controllers\API\GudangBarangJadiController::class, 'index']);

        // Designs per Project
        Route::get('{project}/designs', [DesignController::class, 'index']);
        Route::post('{project}/designs', [DesignController::class, 'store']);

        // Work Scopes per Project
        Route::get('{project}/work-scopes', [\App\Http\Controllers\API\ProjectWorkScopeController::class, 'index']);
        Route::post('{project}/work-scopes/assign', [\App\Http\Controllers\API\ProjectWorkScopeController::class, 'assign']);
        Route::put('{project}/work-scopes/{id}/toggle', [\App\Http\Controllers\API\ProjectWorkScopeController::class, 'toggle']);
        Route::get('{project}/work-scopes/progress', [\App\Http\Controllers\API\ProjectWorkScopeController::class, 'progress']);

        // Project Messages & Activity Logs
        Route::get('{project}/messages', [\App\Http\Controllers\API\ProjectMessageController::class, 'index']);
        Route::post('{project}/messages', [\App\Http\Controllers\API\ProjectMessageController::class, 'store']);
        Route::get('{project}/activity-logs', [\App\Http\Controllers\API\ActivityLogController::class, 'index']);
    });

    // ==================================================
    // DESIGN
    // ==================================================
    Route::post('designs/{design}/upload-final', [DesignController::class, 'uploadFinalDesign']);
    Route::post('designs/{design}/approve', [DesignController::class, 'approveDesign']);
    Route::post('designs/{design}/request-revision', [DesignController::class, 'requestRevision']);
    Route::delete('designs/{design}', [DesignController::class, 'destroy']);
    Route::post('revisions/{revision}/upload', [DesignRevisionController::class, 'uploadRevisedFile']);
    Route::get('designs/my-tasks', [DesignController::class, 'myTasks']);
    Route::get('designs/{design}', [DesignController::class, 'show']);

    // ==================================================
    // DELIVERY
    // ==================================================
    Route::apiResource('deliveries', DeliveryController::class)->only(['store']);
    Route::post('deliveries/{delivery}/upload-handover', [DeliveryController::class, 'uploadHandoverDocument']);
    Route::post('deliveries/{id}/surat-jalan', [\App\Http\Controllers\API\ProjectDeliveryController::class, 'uploadSuratJalan']);
    Route::post('deliveries/{id}/serah-terima', [\App\Http\Controllers\API\ProjectDeliveryController::class, 'uploadSerahTerima']);

    // ==================================================
    // INVOICE
    // ==================================================
    Route::apiResource('invoices', InvoiceController::class)->only(['store', 'show']);
    Route::post('invoices/{invoice}/upload-proof', [InvoiceController::class, 'uploadPaymentProof']);
    Route::post('invoices/{invoice}/verify', [InvoiceController::class, 'verifyPayment']);

    // ==================================================
    // CLIENT
    // ==================================================
    Route::apiResource('clients', ClientController::class);
    Route::post('client-users', [ClientUserController::class, 'store']);
    Route::middleware(['role:Client'])->get('/client/projects', [ProjectController::class, 'projectsByClient']);

    // ==================================================
    // MDL KATALOG & ORDERS
    // ==================================================
    Route::prefix('mdl')->group(function () {
        Route::get('/', [MDLItemController::class, 'index']);
        Route::post('/', [MDLItemController::class, 'store']);
        Route::post('/bulk', [MDLItemController::class, 'bulkStore']);
        Route::post('/items/{id}/upload-photo', [MDLItemController::class, 'uploadPhoto']);
    });

    Route::prefix('orders/mdl')->group(function () {
        Route::post('/checkout', [MDLOrderController::class, 'checkout']);
        Route::post('/{project}/upload-sph', [MDLOrderController::class, 'uploadSPH']);
        Route::get('/client', [MDLOrderController::class, 'clientOrders']);
    });

    Route::post('/orders/custom', [CustomOrderController::class, 'create']);

    // ==================================================
    // PPIC & Warehouse
    // ==================================================
    Route::prefix('ppic')->group(function () {
        Route::post('item/{id}/assign', [PPICController::class, 'assignDivisi']);
        Route::post('bulk-assign', [PPICController::class, 'bulkAssignDivisi']);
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
    // USER APPROVAL MANAGEMENT (Super-Admin only)
    // ==================================================
    Route::prefix('admin/users')->group(function () {
        Route::get('/pending', [UserApprovalController::class, 'index']);
        Route::post('/{user}/approve', [UserApprovalController::class, 'approve']);
        Route::post('/{user}/reject', [UserApprovalController::class, 'reject']);
        Route::get('/approval-stats', [UserApprovalController::class, 'stats']);
    });

    // ==================================================
    // WORK SCOPE MANAGEMENT (Admin only)
    // ==================================================
    Route::prefix('admin/work-scopes')->group(function () {
        Route::get('/', [\App\Http\Controllers\API\WorkScopeController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\API\WorkScopeController::class, 'store']);
        Route::get('/{workScope}', [\App\Http\Controllers\API\WorkScopeController::class, 'show']);
        Route::put('/{workScope}', [\App\Http\Controllers\API\WorkScopeController::class, 'update']);
        Route::delete('/{workScope}', [\App\Http\Controllers\API\WorkScopeController::class, 'destroy']);
        Route::post('/reorder', [\App\Http\Controllers\API\WorkScopeController::class, 'reorder']);
    });


    // ==================================================
    // NOTIFICATIONS
    // ==================================================
    Route::get('/notifications', fn(Request $request) => $request->user()->notifications);
    Route::get('/notifications/unread', fn(Request $request) => $request->user()->unreadNotifications);
    Route::post('/notifications/{id}/read', function (Request $request, $id) {
        $n = $request->user()->notifications()->find($id);
        if ($n)
            $n->markAsRead();
        return response()->json(['message' => 'Notification marked as read']);
    });
    Route::post('/notifications/read-all', function (Request $request) {
        $request->user()->unreadNotifications->markAsRead();
        return response()->json(['message' => 'All notifications marked as read']);
    });

    // ==================================================
    // CART
    // ==================================================
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'index']);
        Route::post('/', [CartController::class, 'add']);
        Route::patch('/items/{id}', [CartController::class, 'updateQty']);
        Route::delete('/items/{id}', [CartController::class, 'remove']);
        Route::delete('/clear', [CartController::class, 'clear']);
    });

    // ==================================================
    // MDL ORDER (Checkout + Confirm + Upload SPH)
    // ==================================================
    Route::prefix('orders/mdl')->group(function () {
        Route::post('/checkout', [MDLOrderController::class, 'checkout']);
        Route::post('/{project}/confirm', [MDLOrderController::class, 'confirm']);
        Route::post('/{project}/upload-sph', [MDLOrderController::class, 'uploadSPH']);
        Route::get('/client', [MDLOrderController::class, 'clientOrders']);
    });

});


