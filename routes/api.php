<?php

use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\CashController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\CourierController;
use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\Api\LookupController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PriceTemplateController;
use App\Http\Controllers\Api\RefusalController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReturnRequestController;
use App\Http\Controllers\Api\SettlementController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WarehouseController;
use Illuminate\Support\Facades\Route;

/*
| Të gjitha rrugët kanë parashtesën /api dhe kthejnë JSON.
| Middleware "role" përcakton kush ka qasje në secilin grup.
*/

Route::get('track/{code}', [LookupController::class, 'track'])->middleware('throttle:30,1');

Route::middleware(['auth', 'active'])->group(function () {
    // Për çdo përdorues të kyçur
    Route::get('lookups', [LookupController::class, 'index']);
    Route::get('dashboard', [ReportController::class, 'dashboard']);
    Route::get('overview', [ReportController::class, 'overview'])->middleware('role:client,manager,admin');
    Route::get('orders', [OrderController::class, 'index']);
    Route::get('orders/{id}', [OrderController::class, 'show'])->whereNumber('id');
    Route::put('password', [UserController::class, 'changePassword']);

    // Porositë
    Route::middleware('role:client,support,manager,admin')->group(function () {
        Route::get('quote', [OrderController::class, 'quote']);
        Route::post('orders', [OrderController::class, 'store']);
        Route::post('orders/{id}/cancel', [OrderController::class, 'cancel'])->whereNumber('id');
    });
    Route::put('orders/{order}', [OrderController::class, 'update'])->middleware('role:support,manager,admin');
    Route::put('orders/{order}/price', [OrderController::class, 'changePrice'])->middleware('role:support,manager,admin');
    Route::put('orders/{order}/size', [OrderController::class, 'changeSize'])
        ->middleware('role:warehouse,refusal_manager,manager,admin');

    // Depoja
    Route::middleware('role:warehouse,manager,admin')->group(function () {
        Route::post('warehouse/receive', [WarehouseController::class, 'receive']);
        Route::post('warehouse/dispatch', [WarehouseController::class, 'dispatchToCourier']);
        Route::get('couriers', [LookupController::class, 'couriers']);
    });

    // Postieri
    Route::middleware('role:courier')->group(function () {
        Route::get('my-earnings', [CourierController::class, 'mine']);
        Route::get('deliveries', [DeliveryController::class, 'index']);
        Route::post('deliveries/{id}/deliver', [DeliveryController::class, 'deliver'])->whereNumber('id');
        Route::post('deliveries/{id}/refuse', [DeliveryController::class, 'refuse'])->whereNumber('id');
    });

    // Refuzimet dhe kthimet
    Route::middleware('role:refusal_manager,manager,admin')->group(function () {
        Route::get('refusals', [RefusalController::class, 'index']);
        Route::post('refusals/receive', [RefusalController::class, 'receive']);
        Route::put('refusals/{refusal}', [RefusalController::class, 'decide']);
        Route::put('return-requests/{returnRequest}', [ReturnRequestController::class, 'process']);
    });
    Route::middleware('role:client,refusal_manager,manager,admin')->group(function () {
        Route::get('return-requests', [ReturnRequestController::class, 'index']);
        Route::get('return-requests/preview', [ReturnRequestController::class, 'preview']);
        Route::get('return-requests/{returnRequest}', [ReturnRequestController::class, 'show'])->whereNumber('returnRequest');
        Route::post('return-requests', [ReturnRequestController::class, 'store']);
    });

    // Barazimet financiare
    Route::middleware('role:client,financier,admin')->group(function () {
        Route::get('settlements', [SettlementController::class, 'index']);
        Route::get('settlements/preview', [SettlementController::class, 'preview']);
        Route::get('settlements/{settlement}', [SettlementController::class, 'show'])->whereNumber('settlement');
        Route::post('settlements', [SettlementController::class, 'store']);
    });
    Route::middleware('role:financier,admin')->group(function () {
        Route::put('settlements/{settlement}', [SettlementController::class, 'process']);
        Route::get('cash', [CashController::class, 'index']);
        Route::post('cash', [CashController::class, 'store']);
    });

    // Financat e kompanisë
    Route::middleware('role:financier,manager,admin')->group(function () {
        Route::apiResource('transactions', TransactionController::class)->except('show');
        Route::get('reports/profit', [ReportController::class, 'profit']);
    });

    // Fitimi i korrierëve
    Route::get('courier-fees', [CourierController::class, 'index'])->middleware('role:financier,manager,admin');
    Route::put('courier-fees', [CourierController::class, 'updateFees'])->middleware('role:manager,admin');
    Route::post('courier-payouts', [CourierController::class, 'pay'])->middleware('role:financier,admin');

    // Klientët dhe shabllonet e kostove
    Route::get('clients', [ClientController::class, 'index'])
        ->middleware('role:support,financier,refusal_manager,warehouse,manager,admin');
    Route::middleware('role:manager,admin')->group(function () {
        Route::post('clients', [ClientController::class, 'store']);
        Route::put('clients/{client}', [ClientController::class, 'update']);
        Route::put('price-templates/{priceTemplate}/clients', [PriceTemplateController::class, 'assignClients']);
        Route::apiResource('price-templates', PriceTemplateController::class)->except('show');
        Route::get('audits', [AuditController::class, 'index']);
    });

    // Support
    Route::middleware('role:client,support,manager,admin')->group(function () {
        Route::get('tickets', [TicketController::class, 'index']);
        Route::get('tickets/{ticket}', [TicketController::class, 'show']);
        Route::post('tickets/{ticket}/messages', [TicketController::class, 'reply']);
    });
    Route::post('tickets', [TicketController::class, 'store'])->middleware('role:client');
    Route::post('tickets/{ticket}/close', [TicketController::class, 'close'])->middleware('role:support,manager,admin');

    // Stafi
    Route::apiResource('users', UserController::class)->only(['index', 'store', 'update'])->middleware('role:admin');
});
