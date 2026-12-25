<?php

use App\Http\Controllers\Api\AccountStatementController;
use App\Http\Controllers\Api\AccountingController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CalendarController;
use App\Http\Controllers\Api\CaseController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\HearingController;
use App\Http\Controllers\Api\NotificationCenterController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RbacController;
use App\Http\Controllers\Api\ReportsController;
use App\Http\Controllers\Api\ResourceController;
use App\Http\Controllers\Api\ResourceRegistry;
use App\Http\Controllers\Api\SearchController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public auth endpoints (rate limited)
    Route::middleware('throttle:auth')->group(function () {
        Route::post('auth/login', [AuthController::class, 'login']);
        Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('auth/reset-password', [AuthController::class, 'resetPassword']);
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);

        Route::get('dashboard', [DashboardController::class, 'index']);
        Route::get('calendar', [CalendarController::class, 'index']);
        Route::get('search', SearchController::class);

        Route::get('reports', [ReportsController::class, 'index']);
        Route::get('reports/{report}', [ReportsController::class, 'show']);

        Route::get('account-statements/client/{clientId}', [AccountStatementController::class, 'client']);
        Route::get('account-statements/lawyer/{lawyerId}', [AccountStatementController::class, 'lawyer']);

        Route::post('journal-entries/{id}/post', [AccountingController::class, 'post']);
        Route::post('journal-entries/{id}/reverse', [AccountingController::class, 'reverse']);
        Route::post('accounting-periods/{id}/close', [AccountingController::class, 'closePeriod']);
        Route::put('accounting/settings', [AccountingController::class, 'settings']);

        Route::get('cases/{id}/full', [CaseController::class, 'full']);
        Route::post('hearings/{id}/result', [HearingController::class, 'result']);
        Route::post('hearings/{id}/postpone', [HearingController::class, 'postpone']);
        Route::get('hearings/{id}/print', [HearingController::class, 'print']);
        Route::get('documents/{id}/download', [DocumentController::class, 'download']);

        Route::get('notifications-center', [NotificationCenterController::class, 'index']);
        Route::get('notifications-center/unread-count', [NotificationCenterController::class, 'unreadCount']);
        Route::post('notifications-center/{id}/read', [NotificationCenterController::class, 'markRead']);
        Route::post('notifications-center/read-all', [NotificationCenterController::class, 'markAllRead']);
        Route::post('notifications-center/dispatch-reminders', [NotificationCenterController::class, 'dispatchReminders']);

        Route::get('rbac/matrix', [RbacController::class, 'matrix']);
        Route::put('rbac/roles/{roleId}/permissions', [RbacController::class, 'assignPermissions']);
        Route::put('rbac/users/{userId}/roles', [RbacController::class, 'assignRole']);

        Route::put('profile', [ProfileController::class, 'update']);
        Route::put('profile/password', [ProfileController::class, 'password']);

        Route::get('resources', function () {
            return response()->json(['data' => array_keys(ResourceRegistry::all())]);
        });

        // Specialized resources (override generic controller behavior)
        Route::prefix('cases')->group(function () {
            Route::get('/', [CaseController::class, 'index']);
            Route::post('/', [CaseController::class, 'store']);
            Route::get('{id}', [CaseController::class, 'show'])->whereNumber('id');
            Route::match(['put', 'patch'], '{id}', [CaseController::class, 'update'])->whereNumber('id');
            Route::delete('{id}', [CaseController::class, 'destroy'])->whereNumber('id');
            Route::post('{id}/restore', [CaseController::class, 'restore'])->whereNumber('id');
        });
        Route::prefix('hearings')->group(function () {
            Route::get('/', [HearingController::class, 'index']);
            Route::post('/', [HearingController::class, 'store']);
            Route::get('{id}', [HearingController::class, 'show'])->whereNumber('id');
            Route::match(['put', 'patch'], '{id}', [HearingController::class, 'update'])->whereNumber('id');
            Route::delete('{id}', [HearingController::class, 'destroy'])->whereNumber('id');
            Route::post('{id}/restore', [HearingController::class, 'restore'])->whereNumber('id');
        });
        Route::prefix('documents')->group(function () {
            Route::get('/', [DocumentController::class, 'index']);
            Route::post('/', [DocumentController::class, 'store']);
            Route::get('{id}', [DocumentController::class, 'show'])->whereNumber('id');
            Route::match(['put', 'patch'], '{id}', [DocumentController::class, 'update'])->whereNumber('id');
            Route::delete('{id}', [DocumentController::class, 'destroy'])->whereNumber('id');
            Route::post('{id}/restore', [DocumentController::class, 'restore'])->whereNumber('id');
        });

        // Generic REST resources
        Route::get('{resource}', [ResourceController::class, 'index'])
            ->whereIn('resource', array_keys(ResourceRegistry::all()));
        Route::get('{resource}/{id}', [ResourceController::class, 'show'])
            ->whereIn('resource', array_keys(ResourceRegistry::all()))
            ->whereNumber('id');
        Route::post('{resource}', [ResourceController::class, 'store'])
            ->whereIn('resource', array_keys(ResourceRegistry::all()));
        Route::match(['put', 'patch'], '{resource}/{id}', [ResourceController::class, 'update'])
            ->whereIn('resource', array_keys(ResourceRegistry::all()))
            ->whereNumber('id');
        Route::delete('{resource}/{id}', [ResourceController::class, 'destroy'])
            ->whereIn('resource', array_keys(ResourceRegistry::all()))
            ->whereNumber('id');
        Route::post('{resource}/{id}/restore', [ResourceController::class, 'restore'])
            ->whereIn('resource', array_keys(ResourceRegistry::all()))
            ->whereNumber('id');
    });
});

Route::get('/health', fn () => response()->json(['status' => 'ok', 'app' => 'SCARLET']));
