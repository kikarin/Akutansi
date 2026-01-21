<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\UsersMenuController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\CategoryPermissionController;
use App\Http\Controllers\LaporanTemplateController;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Users Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('/users', UsersController::class)->names('users');
    Route::get('/users/{id}/login-as', [UsersController::class, 'login_as'])->name('users.login-as');
    Route::post('/users/switch-role', [UsersController::class, 'switchRole'])->name('users.switch-role');
    Route::get('/api/users', [UsersController::class, 'apiIndex']);
    Route::post('/users/destroy-selected', [UsersController::class, 'destroy_selected'])->name('users.destroy_selected');
});

// Menus Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('/menu-permissions/menus', UsersMenuController::class)
        ->names('menus');
    Route::get('/api/users-menu', [UsersMenuController::class, 'getMenus'])->name('api.users-menu');
    Route::get('/api/menus', [UsersMenuController::class, 'apiIndex'])->name('api.menus');
    Route::post('/menu-permissions/menus/destroy-selected', [UsersMenuController::class, 'destroy_selected'])->name('menus.destroy-selected');
});

// Roles Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('/menu-permissions/roles', RoleController::class)->names('roles');
    Route::get('/api/roles', [RoleController::class, 'apiIndex']);
    Route::get('/menu-permissions/roles/set-permissions/{id}', [RoleController::class, 'set_permission'])->name('roles.set-permission');
    Route::post('/menu-permissions/roles/set-permissions/{id}', [RoleController::class, 'set_permission_action'])->name('roles.set-permission-action');
    Route::post('/menu-permissions/roles/destroy-selected', [RoleController::class, 'destroy_selected'])->name('roles.destroy_selected');
});

// Permissions & Category Permissions Routes
Route::middleware(['auth', 'verified'])->prefix('menu-permissions')->group(function () {
    Route::get('/permissions/create-permission', [PermissionController::class, 'create'])->name('permissions.create-permission');
    Route::post('/permissions/store-permission', [PermissionController::class, 'store'])->name('permissions.store-permission');
    Route::get('/permissions/{id}/edit-permission', [PermissionController::class, 'edit'])->name('permissions.edit-permission');
    Route::put('/permissions/update-permission/{id}', [PermissionController::class, 'update'])->name('permissions.update-permission');
    Route::get('/permissions/{id}/detail', [PermissionController::class, 'show'])->name('permissions.detail');
    Route::delete('/permissions/delete-permission/{id}', [PermissionController::class, 'destroy'])->name('permissions.delete-permission');

    // Kategori Permission (Category)
    Route::resource('/permissions', CategoryPermissionController::class)->names('permissions');
    // Custom: Show/Edit kategori by /category/{id}
    Route::get('/permissions/category/{id}', [CategoryPermissionController::class, 'show'])->name('permissions.category.show');
    Route::get('/permissions/category/{id}/edit', [CategoryPermissionController::class, 'edit'])->name('permissions.category.edit');
});

// Activity Logs Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/menu-permissions/logs', fn () => Inertia::render('modules/activity-logs/Index'))->name('access-control.logs.index');
    Route::get('/menu-permissions/logs/{id}', [ActivityLogController::class, 'show'])->name('access-control.logs.show');
    Route::get('/api/activity-logs', [ActivityLogController::class, 'apiIndex']);
    Route::delete('/menu-permissions/logs/{id}', [ActivityLogController::class, 'destroy'])->name('access-control.logs.destroy');
    Route::post('/menu-permissions/logs/destroy-selected', [ActivityLogController::class, 'destroy_selected'])->name('access-control.logs.destroy-selected');
});

// Laporan Keuangan Routes
Route::middleware(['auth', 'verified'])->prefix('laporan-keuangan')->group(function () {
    Route::resource('/templates', LaporanTemplateController::class)->names('laporan-templates');
    Route::get('/templates/{id}/tabel', [LaporanTemplateController::class, 'tabel'])->name('laporan-templates.tabel');
    Route::post('/templates/{id}/data/save', [LaporanTemplateController::class, 'saveData'])->name('laporan-templates.data.save');
    Route::delete('/templates/{templateId}/data/{dataId}', [LaporanTemplateController::class, 'deleteData'])->name('laporan-templates.data.delete');
    Route::post('/templates/{templateId}/data/bulk-delete', [LaporanTemplateController::class, 'bulkDeleteData'])->name('laporan-templates.data.bulk-delete');
    Route::post('/templates/destroy-selected', [LaporanTemplateController::class, 'destroy_selected'])->name('laporan-templates.destroy-selected');
    
    // Uang Masuk Routes
    Route::post('/templates/{id}/uang-masuk/save', [LaporanTemplateController::class, 'saveUangMasuk'])->name('laporan-templates.uang-masuk.save');
    Route::delete('/templates/{templateId}/uang-masuk/{uangMasukId}', [LaporanTemplateController::class, 'deleteUangMasuk'])->name('laporan-templates.uang-masuk.delete');
    Route::post('/templates/{templateId}/uang-masuk/bulk-delete', [LaporanTemplateController::class, 'bulkDeleteUangMasuk'])->name('laporan-templates.uang-masuk.bulk-delete');
    
    // Submit Pengajuan Routes
    Route::post('/templates/{id}/submit-data', [LaporanTemplateController::class, 'submitData'])->name('laporan-templates.submit-data');
    Route::post('/templates/{id}/submit-uang-masuk', [LaporanTemplateController::class, 'submitUangMasuk'])->name('laporan-templates.submit-uang-masuk');
    
    // Approval Routes
    Route::get('/templates/{id}/approval', [LaporanTemplateController::class, 'approval'])->name('laporan-templates.approval');
    Route::post('/templates/{templateId}/approve-data/{dataId}', [LaporanTemplateController::class, 'approveData'])->name('laporan-templates.approve-data');
    Route::post('/templates/{templateId}/reject-data/{dataId}', [LaporanTemplateController::class, 'rejectData'])->name('laporan-templates.reject-data');
    Route::post('/templates/{templateId}/bulk-approve-data', [LaporanTemplateController::class, 'bulkApproveData'])->name('laporan-templates.bulk-approve-data');
    Route::post('/templates/{templateId}/bulk-reject-data', [LaporanTemplateController::class, 'bulkRejectData'])->name('laporan-templates.bulk-reject-data');
    Route::post('/templates/{templateId}/approve-uang-masuk/{uangMasukId}', [LaporanTemplateController::class, 'approveUangMasuk'])->name('laporan-templates.approve-uang-masuk');
    Route::post('/templates/{templateId}/reject-uang-masuk/{uangMasukId}', [LaporanTemplateController::class, 'rejectUangMasuk'])->name('laporan-templates.reject-uang-masuk');
    
    // Rekap Route
    Route::get('/templates/{id}/rekap', [LaporanTemplateController::class, 'rekap'])->name('laporan-templates.rekap');
    
    // Form Pengajuan Route (untuk users)
    Route::get('/templates/{id}/pengajuan', [LaporanTemplateController::class, 'pengajuan'])->name('laporan-templates.pengajuan');
});

// Laporan Keuangan API Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/api/laporan-keuangan/templates', [LaporanTemplateController::class, 'apiIndex'])->name('api.laporan-templates');
});

require __DIR__ . '/settings.php';
require __DIR__ . '/auth.php';
