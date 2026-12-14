<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\MonitorController;
use App\Http\Controllers\Api\PanelController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SchedulingController;
use App\Http\Controllers\Api\TriageController;
use App\Http\Controllers\Api\UnitSettingsController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/panels/public/{publicId}', [PanelController::class, 'publicData']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/unit', [AuthController::class, 'setUnit']);
    Route::get('/dashboard', [AuthController::class, 'dashboard']);

    // Triage
    Route::prefix('triage')->middleware('module:novosga.triage')->group(function () {
        Route::get('/', [TriageController::class, 'index']);
        Route::post('/issue', [TriageController::class, 'issue']);
        Route::post('/appointments/{agendamento}/confirm', [TriageController::class, 'confirmAppointment']);
        Route::get('/appointments', [TriageController::class, 'appointments']);
        Route::get('/customers', [TriageController::class, 'searchCustomers']);
        Route::get('/tickets', [TriageController::class, 'searchTickets']);
    });

    // Attendance
    Route::prefix('attendance')->middleware('module:novosga.attendance')->group(function () {
        Route::get('/', [AttendanceController::class, 'index']);
        Route::post('/local', [AttendanceController::class, 'setLocal']);
        Route::post('/call-next', [AttendanceController::class, 'callNext']);
        Route::post('/call/{atendimento}', [AttendanceController::class, 'callSpecific']);
        Route::post('/call-again', [AttendanceController::class, 'callAgain']);
        Route::post('/start', [AttendanceController::class, 'start']);
        Route::post('/no-show', [AttendanceController::class, 'noShow']);
        Route::post('/finish', [AttendanceController::class, 'finish']);
        Route::post('/redirect', [AttendanceController::class, 'redirectTicket']);
        Route::put('/customer/{atendimento}', [AttendanceController::class, 'updateCustomer']);
    });

    // Monitor
    Route::prefix('monitor')->middleware('module:novosga.monitor')->group(function () {
        Route::get('/', [MonitorController::class, 'index']);
        Route::get('/search', [MonitorController::class, 'search']);
        Route::post('/{atendimento}/transfer', [MonitorController::class, 'transfer']);
        Route::post('/{atendimento}/cancel', [MonitorController::class, 'cancel']);
        Route::post('/{atendimento}/reactivate', [MonitorController::class, 'reactivate']);
    });

    // Display Panels
    Route::prefix('panels')->middleware('module:novosga.panel')->group(function () {
        Route::get('/', [PanelController::class, 'index']);
        Route::post('/', [PanelController::class, 'store']);
        Route::put('/{painel}', [PanelController::class, 'update']);
        Route::delete('/{painel}', [PanelController::class, 'destroy']);
    });

    // Scheduling
    Route::prefix('scheduling')->middleware('module:novosga.scheduling')->group(function () {
        Route::get('/', [SchedulingController::class, 'index']);
        Route::post('/', [SchedulingController::class, 'store']);
        Route::put('/{agendamento}', [SchedulingController::class, 'update']);
        Route::delete('/{agendamento}', [SchedulingController::class, 'destroy']);
    });

    // Customers
    Route::prefix('customers')->middleware('module:novosga.customers')->group(function () {
        Route::get('/', [CustomerController::class, 'index']);
        Route::post('/', [CustomerController::class, 'store']);
        Route::put('/{cliente}', [CustomerController::class, 'update']);
        Route::get('/{cliente}/tickets', [CustomerController::class, 'tickets']);
    });

    // Reports
    Route::prefix('reports')->middleware('module:novosga.reports')->group(function () {
        Route::get('/charts', [ReportController::class, 'charts']);
        Route::get('/report', [ReportController::class, 'report']);
    });

    // Unit Settings
    Route::prefix('unit-settings')->middleware('module:novosga.settings')->group(function () {
        Route::get('/', [UnitSettingsController::class, 'index']);
        Route::post('/services', [UnitSettingsController::class, 'attachService']);
        Route::put('/services/{servico}', [UnitSettingsController::class, 'updateService']);
        Route::delete('/services/{servico}', [UnitSettingsController::class, 'detachService']);
        Route::post('/print', [UnitSettingsController::class, 'updatePrint']);
        Route::post('/counters/{servico}/reset', [UnitSettingsController::class, 'resetCounter']);
        Route::post('/archive', [UnitSettingsController::class, 'archiveAttendances']);
        Route::post('/clear', [UnitSettingsController::class, 'clearAttendances']);
        Route::post('/staff-service', [UnitSettingsController::class, 'toggleUserService']);
    });

    // Users
    Route::prefix('users')->middleware('module:novosga.users')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::post('/', [UserController::class, 'store']);
        Route::put('/{user}', [UserController::class, 'update']);
        Route::post('/{user}/password', [UserController::class, 'resetPassword']);
    });

    // Global Admin
    Route::prefix('admin')->middleware('module:admin')->group(function () {
        Route::get('/overview', [AdminController::class, 'overview']);
        Route::post('/behavior', [AdminController::class, 'saveBehavior']);
        Route::post('/units', [AdminController::class, 'saveUnit']);
        Route::put('/units/{unidade}', [AdminController::class, 'saveUnit']);
        Route::delete('/units/{unidade}', [AdminController::class, 'deleteUnit']);
        Route::post('/services', [AdminController::class, 'saveService']);
        Route::put('/services/{servico}', [AdminController::class, 'saveService']);
        Route::delete('/services/{servico}', [AdminController::class, 'deleteService']);
        Route::post('/departments', [AdminController::class, 'saveDepartment']);
        Route::put('/departments/{departamento}', [AdminController::class, 'saveDepartment']);
        Route::delete('/departments/{departamento}', [AdminController::class, 'deleteDepartment']);
        Route::post('/locais', [AdminController::class, 'saveLocal']);
        Route::put('/locais/{local}', [AdminController::class, 'saveLocal']);
        Route::delete('/locais/{local}', [AdminController::class, 'deleteLocal']);
        Route::post('/priorities', [AdminController::class, 'savePriority']);
        Route::put('/priorities/{prioridade}', [AdminController::class, 'savePriority']);
        Route::delete('/priorities/{prioridade}', [AdminController::class, 'deletePriority']);
        Route::post('/profiles', [AdminController::class, 'saveProfile']);
        Route::put('/profiles/{perfil}', [AdminController::class, 'saveProfile']);
        Route::delete('/profiles/{perfil}', [AdminController::class, 'deleteProfile']);
        Route::post('/webhooks', [AdminController::class, 'saveWebhook']);
        Route::put('/webhooks/{webhook}', [AdminController::class, 'saveWebhook']);
        Route::delete('/webhooks/{webhook}', [AdminController::class, 'deleteWebhook']);
    });
});
