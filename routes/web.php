<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ChecklistTemplateController;
use App\Http\Controllers\CorrectiveRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentCategoryController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\MaintenanceAttachmentController;
use App\Http\Controllers\MaintenanceOrderController;
use App\Http\Controllers\MaintenanceOrderPartController;
use App\Http\Controllers\MaintenancePlanController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TechnicianPortalController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('equipments', EquipmentController::class);
    Route::resource('equipment-categories', EquipmentCategoryController::class)
        ->parameters(['equipment-categories' => 'equipment_category']);
    Route::resource('maintenance-plans', MaintenancePlanController::class)
        ->parameters(['maintenance-plans' => 'maintenance_plan']);
    Route::resource('maintenance-orders', MaintenanceOrderController::class)
        ->parameters(['maintenance-orders' => 'maintenance_order']);
    Route::patch(
        '/maintenance-orders/{maintenance_order}/status',
        [MaintenanceOrderController::class, 'updateStatus'],
    )->name('maintenance-orders.update-status');
    Route::patch(
        '/maintenance-orders/{maintenance_order}/reschedule',
        [MaintenanceOrderController::class, 'reschedule'],
    )->name('maintenance-orders.reschedule');
    Route::post(
        '/maintenance-orders/{maintenance_order}/parts',
        [MaintenanceOrderPartController::class, 'store'],
    )->name('maintenance-orders.parts.store');
    Route::post(
        '/maintenance-orders/{maintenance_order}/attachments',
        [MaintenanceAttachmentController::class, 'storeForOrder'],
    )->name('maintenance-orders.attachments.store');
    Route::post(
        '/equipments/{equipment}/attachments',
        [MaintenanceAttachmentController::class, 'storeForEquipment'],
    )->name('equipments.attachments.store');
    Route::post(
        '/maintenance-plans/{maintenance_plan}/attachments',
        [MaintenanceAttachmentController::class, 'storeForPlan'],
    )->name('maintenance-plans.attachments.store');
    Route::get(
        '/attachments/{attachment}/download',
        [MaintenanceAttachmentController::class, 'download'],
    )->name('attachments.download');

    Route::resource('alerts', AlertController::class)->only(['index', 'show', 'update']);
    Route::post('/alerts/mark-all-read', [AlertController::class, 'markAllAsRead'])
        ->name('alerts.mark-all-read');

    Route::resource('users', UserManagementController::class);
    Route::patch('/users/{user}/activate', [UserManagementController::class, 'activate'])
        ->name('users.activate');
    Route::patch('/users/{user}/deactivate', [UserManagementController::class, 'deactivate'])
        ->name('users.deactivate');
    Route::post('/users/{user}/send-reset-link', [UserManagementController::class, 'sendResetLink'])
        ->name('users.send-reset-link');
    Route::resource('checklist-templates', ChecklistTemplateController::class)
        ->parameters(['checklist-templates' => 'checklist_template'])
        ->except(['show']);
    Route::resource('parts', PartController::class);
    Route::post('/parts/{part}/movements', [PartController::class, 'recordMovement'])
        ->name('parts.movements.store');
    Route::resource('corrective-requests', CorrectiveRequestController::class)
        ->parameters(['corrective-requests' => 'corrective_request']);
    Route::post('/corrective-requests/{corrective_request}/convert', [CorrectiveRequestController::class, 'convert'])
        ->name('corrective-requests.convert');
    Route::get('/calendar', CalendarController::class)->name('calendar.index');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/settings/{company}', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings/{company}', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/technician-center', TechnicianPortalController::class)->name('technician-center.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
