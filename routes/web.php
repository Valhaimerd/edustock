<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\AccessLogController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\ErrorLogController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\LoginLogController;
use App\Http\Controllers\Admin\MaintenanceController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserImportExportController;
use App\Http\Controllers\Admin\UserSessionController;
use App\Http\Controllers\Borrowing\BorrowerBorrowRequestController;
use App\Http\Controllers\Borrowing\BorrowingReportController;
use App\Http\Controllers\Borrowing\BorrowingController;
use App\Http\Controllers\Borrowing\ReturnController;
use App\Http\Controllers\Borrowing\StaffBorrowRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardDataController;
use App\Http\Controllers\Inventory\CategoryController;
use App\Http\Controllers\Inventory\InventoryImportController;
use App\Http\Controllers\Inventory\ItemController;
use App\Http\Controllers\Inventory\ItemImageController;
use App\Http\Controllers\Inventory\LocationController;
use App\Http\Controllers\Inventory\StockMovementController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationStreamController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Settings\SettingsController;
use App\Mail\TestEduStockMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified', 'active.user', 'session.timeout', 'track.session', 'mfa.verified', 'throttle:100,1'])->name('dashboard');
Route::get('/dashboard/data', DashboardDataController::class)->middleware(['auth', 'verified', 'active.user', 'session.timeout', 'track.session', 'mfa.verified', 'throttle:100,1'])->name('dashboard.data');

Route::middleware(['auth', 'active.user', 'session.timeout', 'track.session', 'mfa.verified', 'throttle:100,1'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/impersonation/stop', [ImpersonationController::class, 'stop'])->name('impersonation.stop');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index')->middleware('permission:notifications.view');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count')->middleware('permission:notifications.view');
    Route::get('/notifications/stream', NotificationStreamController::class)->name('notifications.stream')->middleware('permission:notifications.view');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read')->middleware('permission:notifications.mark_read');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read')->middleware('permission:notifications.mark_read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy')->middleware('permission:notifications.delete');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export')->middleware('permission:audit.export');
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('permission:audit.view');
        Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show')->middleware('permission:audit.view');
        Route::get('login-logs/export', [LoginLogController::class, 'export'])->name('login-logs.export')->middleware('permission:audit.export');
        Route::get('login-logs', [LoginLogController::class, 'index'])->name('login-logs.index')->middleware('permission:audit.view');
        Route::get('access-logs/export', [AccessLogController::class, 'export'])->name('access-logs.export')->middleware('permission:audit.export');
        Route::get('access-logs', [AccessLogController::class, 'index'])->name('access-logs.index')->middleware('permission:audit.view');
        Route::get('error-logs/export', [ErrorLogController::class, 'export'])->name('error-logs.export')->middleware('permission:audit.export');
        Route::get('error-logs', [ErrorLogController::class, 'index'])->name('error-logs.index')->middleware('permission:audit.view');
    });

    Route::prefix('admin')->name('admin.')->middleware(['role:admin'])->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('test-mail', function () {
            $recipient = (string) config('mail.test_to');

            Mail::to($recipient)->send(new TestEduStockMail());

            return response("EduStock test email sent to {$recipient}.");
        })->name('test-mail');
        Route::get('backups', [BackupController::class, 'index'])->name('backups.index')->middleware('permission:backups.view');
        Route::post('backups', [BackupController::class, 'store'])->name('backups.store')->middleware('permission:backups.create');
        Route::post('backups/verify', [BackupController::class, 'verify'])->name('backups.verify')->middleware('permission:backups.verify');
        Route::get('backups/{backup}/download', [BackupController::class, 'download'])->name('backups.download')->middleware('permission:backups.download');
        Route::get('maintenance', [MaintenanceController::class, 'edit'])->name('maintenance.edit')->middleware('permission:settings.maintenance');
        Route::patch('maintenance', [MaintenanceController::class, 'update'])->name('maintenance.update')->middleware('permission:settings.maintenance');
        Route::get('users/export', [UserImportExportController::class, 'export'])->name('users.export')->middleware('permission:users.export');
        Route::get('users/import/template', [UserImportExportController::class, 'template'])->name('users.import.template')->middleware('permission:users.import');
        Route::post('users/import/preview', [UserImportExportController::class, 'preview'])->name('users.import.preview')->middleware('permission:users.import');
        Route::post('users/import/commit', [UserImportExportController::class, 'commit'])->name('users.import.commit')->middleware('permission:users.import');
        Route::get('users/import/{batch}/errors', [UserImportExportController::class, 'errors'])->name('users.import.errors')->middleware('permission:users.import');
        Route::resource('users', UserController::class)->except(['destroy'])->middleware('permission:users.view');
        Route::patch('users/{user}/roles', [UserController::class, 'updateRoles'])->name('users.roles.update')->middleware('permission:roles.assign_permissions');
        Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status.update')->middleware('permission:users.suspend');
        Route::post('users/{user}/password-reset', [UserController::class, 'sendPasswordReset'])->name('users.password-reset')->middleware('permission:users.update');
        Route::get('users/{user}/sessions', [UserSessionController::class, 'index'])->name('users.sessions')->middleware('permission:users.login_history');
        Route::post('users/{user}/force-logout', [UserSessionController::class, 'forceLogout'])->name('users.force-logout')->middleware('permission:users.force_logout');
        Route::post('users/{user}/impersonate', [ImpersonationController::class, 'start'])->name('users.impersonate')->middleware('permission:users.impersonate');
        Route::resource('roles', RoleController::class)->only(['index', 'show', 'edit', 'update'])->middleware('permission:roles.view');
    });

    Route::prefix('inventory')->name('inventory.')->middleware('permission:inventory.view')->group(function () {
        Route::redirect('/', '/inventory/items')->name('index');
        Route::get('import', [InventoryImportController::class, 'index'])->name('import.index')->middleware('permission:inventory.import');
        Route::get('import/template', [InventoryImportController::class, 'template'])->name('import.template')->middleware('permission:inventory.import');
        Route::post('import/preview', [InventoryImportController::class, 'preview'])->name('import.preview')->middleware('permission:inventory.import');
        Route::post('import/commit', [InventoryImportController::class, 'commit'])->name('import.commit')->middleware('permission:inventory.import');
        Route::get('import/{batch}/errors', [InventoryImportController::class, 'errors'])->name('import.errors')->middleware('permission:inventory.import');
        Route::get('items/trash', [ItemController::class, 'trash'])->name('items.trash');
        Route::post('items/bulk', [ItemController::class, 'bulk'])->name('items.bulk');
        Route::get('items/export', [ItemController::class, 'exportCurrent'])->name('items.export');
        Route::post('items/{item}/restore', [ItemController::class, 'restore'])->name('items.restore');
        Route::get('items/{item}/stock-adjustment', [StockMovementController::class, 'create'])->name('items.stock-adjustment');
        Route::post('items/{item}/stock-adjustment', [StockMovementController::class, 'store'])->name('items.stock-adjustment.store');
        Route::post('items/{item}/images', [ItemImageController::class, 'store'])->name('items.images.store');
        Route::delete('items/{item}/images/{image}', [ItemImageController::class, 'destroy'])->name('items.images.destroy');
        Route::resource('items', ItemController::class);
        Route::post('categories/{category}/restore', [CategoryController::class, 'restore'])->name('categories.restore');
        Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);
        Route::post('locations/{location}/restore', [LocationController::class, 'restore'])->name('locations.restore');
        Route::resource('locations', LocationController::class)->except(['create', 'show', 'edit']);
        Route::get('stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');
    });

    Route::prefix('staff')->name('staff.')->group(function () {
        Route::get('/inventory', [ItemController::class, 'index'])->name('inventory.index');
        Route::get('/borrow-requests', [StaffBorrowRequestController::class, 'index'])->name('borrow-requests.index');
        Route::get('/borrow-requests/{borrowRequest}', [StaffBorrowRequestController::class, 'show'])->name('borrow-requests.show');
        Route::post('/borrow-requests/{borrowRequest}/approve', [StaffBorrowRequestController::class, 'approve'])->name('borrow-requests.approve');
        Route::post('/borrow-requests/{borrowRequest}/reject', [StaffBorrowRequestController::class, 'reject'])->name('borrow-requests.reject');
        Route::post('/borrow-requests/{borrowRequest}/release', [StaffBorrowRequestController::class, 'release'])->name('borrow-requests.release');
        Route::post('/borrow-requests/{borrowRequest}/cancel', [StaffBorrowRequestController::class, 'cancel'])->name('borrow-requests.cancel');
    });

    Route::get('/borrow-requests/create', [BorrowerBorrowRequestController::class, 'create'])->name('borrow-requests.create');
    Route::post('/borrow-requests/create', [BorrowerBorrowRequestController::class, 'store'])->name('borrow-requests.store');
    Route::get('/my-requests', [BorrowerBorrowRequestController::class, 'index'])->name('my-requests.index');
    Route::get('/my-requests/{borrowRequest}', [BorrowerBorrowRequestController::class, 'show'])->name('my-requests.show');
    Route::post('/my-requests/{borrowRequest}/cancel', [BorrowerBorrowRequestController::class, 'cancel'])->name('my-requests.cancel');

    Route::get('/returns/process', [ReturnController::class, 'process'])->name('returns.process');
    Route::get('/returns/{borrowRequestItem}/create', [ReturnController::class, 'create'])->name('returns.create');
    Route::post('/returns/{borrowRequestItem}/create', [ReturnController::class, 'store'])->name('returns.store');
    Route::get('/returns/{returnRecord}', [ReturnController::class, 'show'])->name('returns.show');

    Route::prefix('borrowing')->name('borrowing.')->group(function () {
        Route::get('/', [BorrowingController::class, 'index'])->name('index');
        Route::get('/all', [BorrowingReportController::class, 'all'])->name('all');
        Route::get('/overdue', [BorrowingReportController::class, 'overdue'])->name('overdue');
        Route::get('/damaged-lost', [BorrowingReportController::class, 'damagedLost'])->name('damaged-lost');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index')->middleware('permission:reports.view');
        Route::get('/{type}/preview', [ReportController::class, 'preview'])->name('preview')->middleware('permission:reports.generate');
        Route::get('/{type}/export/csv', [ReportController::class, 'exportCsv'])->name('export.csv')->middleware('permission:reports.export');
        Route::get('/{type}/export/excel', [ReportController::class, 'exportExcel'])->name('export.excel')->middleware('permission:reports.export');
        Route::get('/{type}/download/pdf', [ReportController::class, 'downloadPdf'])->name('download.pdf')->middleware('permission:reports.export');
        Route::post('/{type}/email/pdf', [ReportController::class, 'emailPdf'])->name('email.pdf')->middleware('permission:reports.export');
        Route::post('/favorites', [ReportController::class, 'storeFavorite'])->name('favorites.store')->middleware('permission:reports.favorite');
        Route::post('/schedules', [ReportController::class, 'storeSchedule'])->name('schedules.store')->middleware('permission:reports.schedule');
    });

    Route::prefix('settings')->name('settings.')->middleware(['role:admin', 'permission:settings.branding'])->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::patch('/', [SettingsController::class, 'update'])->name('update');
    });
});

require __DIR__.'/auth.php';
