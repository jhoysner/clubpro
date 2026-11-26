<?php

use App\Http\Controllers\Api\AdminTenantController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PanelAgendaController;
use App\Http\Controllers\Api\PanelBcvController;
use App\Http\Controllers\Api\PanelCashShiftController;
use App\Http\Controllers\Api\PanelClubServiceController;
use App\Http\Controllers\Api\PanelCourtBlockController;
use App\Http\Controllers\Api\PanelCourtController;
use App\Http\Controllers\Api\PanelDashboardController;
use App\Http\Controllers\Api\PanelExpenseController;
use App\Http\Controllers\Api\PanelMenuController;
use App\Http\Controllers\Api\PanelOwnerController;
use App\Http\Controllers\Api\PanelPayrollController;
use App\Http\Controllers\Api\PanelPosController;
use App\Http\Controllers\Api\PanelSportController;
use App\Http\Controllers\Api\PublicBookingController;
use App\Http\Controllers\Api\PublicCatalogController;
use App\Http\Controllers\Api\PublicClubController;
use Illuminate\Support\Facades\Route;

// Autenticación SPA (Sanctum cookies)
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::middleware('auth:sanctum')->get('/me', [AuthController::class, 'me']);
});

// Web pública del club (resuelta por X-Tenant-Host o Host)
Route::prefix('public')->middleware('tenant.public')->group(function () {
    Route::get('/club', [PublicClubController::class, 'show']);
    Route::get('/availability', [PublicBookingController::class, 'availability']);
    Route::post('/bookings', [PublicBookingController::class, 'store']);
    Route::get('/services', [PublicCatalogController::class, 'services']);
    Route::get('/menu', [PublicCatalogController::class, 'menu']);
});

// Panel administrativo del club (/panel)
Route::prefix('panel')->middleware(['auth:sanctum', 'tenant.panel'])->group(function () {
    Route::get('/dashboard', [PanelDashboardController::class, 'index']);
    Route::get('/club', [PanelDashboardController::class, 'showClub']);
    Route::put('/club', [PanelDashboardController::class, 'updateClub'])->middleware('panel.owner');

    // Fase 1: Deportes, Canchas Multi-Deporte, Bloqueos y Agenda
    Route::get('/sports', [PanelSportController::class, 'index']);
    Route::post('/sports', [PanelSportController::class, 'store']);
    Route::post('/sports/{sport}', [PanelSportController::class, 'update']);
    Route::put('/sports/{sport}', [PanelSportController::class, 'update']);
    Route::delete('/sports/{sport}', [PanelSportController::class, 'destroy']);

    Route::get('/courts', [PanelCourtController::class, 'index']);
    Route::post('/courts', [PanelCourtController::class, 'store']);
    Route::put('/courts/{court}', [PanelCourtController::class, 'update']);
    Route::delete('/courts/{court}', [PanelCourtController::class, 'destroy']);

    Route::get('/court-blocks', [PanelCourtBlockController::class, 'index']);
    Route::post('/court-blocks', [PanelCourtBlockController::class, 'store']);
    Route::put('/court-blocks/{courtBlock}', [PanelCourtBlockController::class, 'update']);
    Route::delete('/court-blocks/{courtBlock}', [PanelCourtBlockController::class, 'destroy']);

    Route::get('/agenda', [PanelAgendaController::class, 'index']);
    Route::post('/bookings', [PanelAgendaController::class, 'storeBooking']);
    Route::patch('/bookings/{booking}', [PanelAgendaController::class, 'updateBooking']);

    // Fase 2: Servicios del Club y Carta Digital QR / Pro Shop / Alquiler
    Route::get('/services', [PanelClubServiceController::class, 'index']);
    Route::post('/services', [PanelClubServiceController::class, 'store']);
    Route::post('/services/{clubService}', [PanelClubServiceController::class, 'update']);
    Route::put('/services/{clubService}', [PanelClubServiceController::class, 'update']);
    Route::delete('/services/{clubService}', [PanelClubServiceController::class, 'destroy']);

    Route::get('/menu-categories', [PanelMenuController::class, 'categories']);
    Route::post('/menu-categories', [PanelMenuController::class, 'storeCategory']);
    Route::put('/menu-categories/{menuCategory}', [PanelMenuController::class, 'updateCategory']);
    Route::delete('/menu-categories/{menuCategory}', [PanelMenuController::class, 'destroyCategory']);

    Route::get('/menu-items', [PanelMenuController::class, 'items']);
    Route::post('/menu-items', [PanelMenuController::class, 'storeItem']);
    Route::post('/menu-items/{menuItem}', [PanelMenuController::class, 'updateItem']);
    Route::put('/menu-items/{menuItem}', [PanelMenuController::class, 'updateItem']);
    Route::delete('/menu-items/{menuItem}', [PanelMenuController::class, 'destroyItem']);

    // Fase 3: POS Integrado, Arqueo por Turnos y Tasa BCV
    Route::post('/bcv/sync', [PanelBcvController::class, 'sync']);

    Route::get('/orders', [PanelPosController::class, 'index']);
    Route::post('/orders', [PanelPosController::class, 'store']);
    Route::get('/orders/{order}', [PanelPosController::class, 'show']);
    Route::post('/orders/{order}/items', [PanelPosController::class, 'addItems']);
    Route::post('/orders/{order}/pay', [PanelPosController::class, 'pay']);
    Route::post('/orders/{order}/cancel', [PanelPosController::class, 'cancel']);

    Route::get('/cash-shifts', [PanelCashShiftController::class, 'index']);
    Route::post('/cash-shifts/open', [PanelCashShiftController::class, 'open']);
    Route::post('/cash-shifts/{cashShift}/close', [PanelCashShiftController::class, 'close']);

    // Fase 4: Gastos, Nómina y Balance Mensual del Dueño
    Route::get('/expense-categories', [PanelExpenseController::class, 'categories']);
    Route::post('/expense-categories', [PanelExpenseController::class, 'storeCategory']);
    Route::put('/expense-categories/{expenseCategory}', [PanelExpenseController::class, 'updateCategory']);
    Route::delete('/expense-categories/{expenseCategory}', [PanelExpenseController::class, 'destroyCategory']);

    Route::get('/expenses', [PanelExpenseController::class, 'index']);
    Route::post('/expenses', [PanelExpenseController::class, 'store']);
    Route::put('/expenses/{expense}', [PanelExpenseController::class, 'update']);
    Route::delete('/expenses/{expense}', [PanelExpenseController::class, 'destroy']);

    Route::get('/employees', [PanelPayrollController::class, 'employees']);
    Route::post('/employees', [PanelPayrollController::class, 'storeEmployee']);
    Route::put('/employees/{employee}', [PanelPayrollController::class, 'updateEmployee']);
    Route::delete('/employees/{employee}', [PanelPayrollController::class, 'destroyEmployee']);

    Route::get('/payroll', [PanelPayrollController::class, 'index']);
    Route::post('/payroll', [PanelPayrollController::class, 'store']);
    Route::delete('/payroll/{payrollPayment}', [PanelPayrollController::class, 'destroy']);

    Route::middleware('panel.owner')->group(function () {
        Route::get('/owner/balance', [PanelOwnerController::class, 'balance']);
        Route::get('/owner/balance/export', [PanelOwnerController::class, 'exportXlsx']);
    });
});

// Panel de plataforma (/admin, super_admin)
Route::prefix('admin')->middleware(['auth:sanctum', 'super.admin'])->group(function () {
    Route::get('/stats', [AdminTenantController::class, 'stats']);
    Route::get('/tenants', [AdminTenantController::class, 'index']);
    Route::post('/tenants', [AdminTenantController::class, 'store']);
    Route::get('/tenants/{tenant}', [AdminTenantController::class, 'show']);
    Route::put('/tenants/{tenant}', [AdminTenantController::class, 'update']);
    Route::patch('/tenants/{tenant}/status', [AdminTenantController::class, 'updateStatus']);
});
