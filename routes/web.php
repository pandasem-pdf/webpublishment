<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuditEventController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaintenancePlanController;
use App\Http\Controllers\MeterReadingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SpareItemController;
use App\Http\Controllers\SpareMovementController;
use App\Http\Controllers\WorkOrderController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::view('help', 'help.index')->name('help');

    Route::resource('assets', AssetController::class)->only(['index', 'show', 'create', 'store', 'edit', 'update']);
    Route::post('assets/{asset}/meter-readings', [MeterReadingController::class, 'store'])
        ->name('assets.meter-readings.store');

    Route::resource('plans', MaintenancePlanController::class)
        ->only(['index', 'show', 'create', 'store', 'edit', 'update'])
        ->parameters(['plans' => 'maintenance_plan']);

    Route::resource('work-orders', WorkOrderController::class)
        ->only(['index', 'show', 'create', 'store'])
        ->parameters(['work-orders' => 'work_order']);
    Route::post('work-orders/{work_order}/start', [WorkOrderController::class, 'start'])->name('work-orders.start');
    Route::post('work-orders/{work_order}/submit', [WorkOrderController::class, 'submit'])->name('work-orders.submit');
    Route::post('work-orders/{work_order}/return', [WorkOrderController::class, 'returnToProgress'])->name('work-orders.return');
    Route::post('work-orders/{work_order}/close', [WorkOrderController::class, 'close'])->name('work-orders.close');
    Route::post('work-orders/{work_order}/assign', [WorkOrderController::class, 'assign'])->name('work-orders.assign');

    Route::resource('spares', SpareItemController::class)
        ->only(['index', 'show', 'create', 'store', 'edit', 'update'])
        ->parameters(['spares' => 'spare_item']);
    Route::post('spares/{spare_item}/issues', [SpareMovementController::class, 'store'])->name('spares.issues.store');
    Route::post('spares/{spare_item}/adjustments', [SpareMovementController::class, 'adjust'])->name('spares.adjustments.store');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/maintenance-due.csv', [ReportController::class, 'dueCsv'])->name('reports.due');
    Route::get('reports/work-orders.csv', [ReportController::class, 'workOrdersCsv'])->name('reports.work-orders');
    Route::get('reports/stock.csv', [ReportController::class, 'stockCsv'])->name('reports.stock');

    Route::get('audit', [AuditEventController::class, 'index'])
        ->middleware('role:chief_engineer')
        ->name('audit.index');
});
