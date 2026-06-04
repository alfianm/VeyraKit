<?php

use App\Http\Controllers\AccessControlController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AppSettings\AppSettingsController;
use App\Http\Controllers\Builder\BuilderController;
use App\Http\Controllers\Builder\BuilderMenuController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\InternalNotificationController;
use App\Http\Controllers\JobMonitorController;
use App\Http\Controllers\LoginSessionController;
use App\Http\Controllers\MediaAssetController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RecycleBinController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SystemHealthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::get('docs', [DocsController::class, 'index'])->name('docs.index');
Route::get('docs/{slug}', [DocsController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('docs.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('admin/docs', [DocsController::class, 'index'])->name('admin.docs.index');
    Route::get('admin/docs/{slug}', [DocsController::class, 'show'])
        ->where('slug', '[a-z0-9-]+')
        ->name('admin.docs.show');
});

Route::middleware(['auth', 'verified', 'admin'])->group(function (): void {
    Route::get('users/export', [UserController::class, 'export'])->name('users.export');
    Route::delete('users/bulk', [UserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
    Route::post('users/{user}/invitation', [UserController::class, 'sendInvitation'])->name('users.invitation');
    Route::resource('users', UserController::class)->except(['show']);
});

Route::middleware(['auth', 'verified', 'permission:manage roles'])
    ->prefix('access-control')
    ->name('access.')
    ->group(function (): void {
        Route::get('/', [AccessControlController::class, 'index'])->name('index');
        Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::patch('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        Route::post('permissions', [PermissionController::class, 'store'])->name('permissions.store');
        Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy');
    });

Route::middleware(['auth', 'verified', 'permission:manage app settings'])
    ->prefix('app-settings')
    ->name('app-settings.')
    ->group(function (): void {
        Route::redirect('/', '/app-settings/general');
        Route::get('general', [AppSettingsController::class, 'editGeneral'])->name('general.edit');
        Route::patch('general', [AppSettingsController::class, 'updateGeneral'])->name('general.update');
        Route::get('branding', [AppSettingsController::class, 'editBranding'])->name('branding.edit');
        Route::patch('branding', [AppSettingsController::class, 'updateBranding'])->name('branding.update');
        Route::get('localization', [AppSettingsController::class, 'editLocalization'])->name('localization.edit');
        Route::patch('localization', [AppSettingsController::class, 'updateLocalization'])->name('localization.update');
        Route::get('email', [AppSettingsController::class, 'editEmail'])->name('email.edit');
        Route::patch('email', [AppSettingsController::class, 'updateEmail'])->name('email.update');
        Route::get('notifications', [AppSettingsController::class, 'editNotifications'])->name('notifications.edit');
        Route::patch('notifications', [AppSettingsController::class, 'updateNotifications'])->name('notifications.update');
    });

Route::middleware(['auth', 'verified', 'permission:view activity logs'])
    ->prefix('activity')
    ->name('activity.')
    ->group(function (): void {
        Route::get('/', [ActivityLogController::class, 'index'])->name('index');
    });

Route::middleware(['auth', 'verified', 'permission:manage media'])
    ->resource('media', MediaAssetController::class)
    ->parameters(['media' => 'media'])
    ->only(['index', 'store', 'destroy']);

Route::middleware(['auth', 'verified', 'permission:view system health'])
    ->get('system/health', SystemHealthController::class)
    ->name('system.health');

Route::middleware(['auth', 'verified', 'permission:manage jobs'])
    ->prefix('system/jobs')
    ->name('system.jobs.')
    ->group(function (): void {
        Route::get('/', [JobMonitorController::class, 'index'])->name('index');
        Route::post('failed/{uuid}/retry', [JobMonitorController::class, 'retry'])->name('retry');
        Route::delete('failed/{uuid}', [JobMonitorController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'verified', 'permission:view login history'])
    ->prefix('security/sessions')
    ->name('security.sessions.')
    ->group(function (): void {
        Route::get('/', [LoginSessionController::class, 'index'])->name('index');
        Route::delete('{session}', [LoginSessionController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'verified', 'permission:manage recycle bin'])
    ->prefix('recycle-bin')
    ->name('recycle-bin.')
    ->group(function (): void {
        Route::get('/', [RecycleBinController::class, 'index'])->name('index');
        Route::patch('users/{user}/restore', [RecycleBinController::class, 'restoreUser'])->name('users.restore');
        Route::delete('users/{user}', [RecycleBinController::class, 'forceDeleteUser'])->name('users.force-delete');
        Route::patch('media/{media}/restore', [RecycleBinController::class, 'restoreMedia'])->name('media.restore');
        Route::delete('media/{media}', [RecycleBinController::class, 'forceDeleteMedia'])->name('media.force-delete');
    });

Route::middleware(['auth', 'verified', 'permission:view notifications'])
    ->prefix('notifications')
    ->name('notifications.')
    ->group(function (): void {
        Route::get('/', [InternalNotificationController::class, 'index'])->name('index');
        Route::patch('read-all', [InternalNotificationController::class, 'markAllRead'])->name('read-all');
        Route::patch('{notification}/read', [InternalNotificationController::class, 'markRead'])->name('read');
        Route::delete('{notification}', [InternalNotificationController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'verified', 'permission:view reports'])
    ->prefix('reports')
    ->name('reports.')
    ->group(function (): void {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('export/{type}', [ReportController::class, 'export'])->name('export');
    });

Route::middleware(['auth', 'verified'])
    ->prefix('builder')
    ->name('builder.')
    ->group(function (): void {
        Route::get('/', [BuilderController::class, 'index'])
            ->middleware('permission:view builder|manage builder')
            ->name('index');

        Route::middleware('permission:manage builder')->group(function (): void {
            Route::get('create', [BuilderController::class, 'create'])->name('create');
            Route::post('draft', [BuilderController::class, 'draft'])->name('draft');
            Route::post('preview', [BuilderController::class, 'preview'])->name('preview');
            Route::post('generate', [BuilderController::class, 'generate'])->name('generate');
            Route::get('menus/manage', [BuilderMenuController::class, 'index'])->name('menus.index');
            Route::post('menus', [BuilderMenuController::class, 'store'])->name('menus.store');
            Route::post('menus/reorder', [BuilderMenuController::class, 'reorder'])->name('menus.reorder');
            Route::delete('menus/{menu}', [BuilderMenuController::class, 'destroy'])->name('menus.destroy');
            Route::get('{resource}/edit', [BuilderController::class, 'edit'])->name('edit');
            Route::delete('{resource}', [BuilderController::class, 'destroy'])->name('destroy');
        });
    });

// builder:start product
Route::middleware(['auth', 'verified'])
    ->resource('products', ProductController::class)
    ->names('products')
    ->except(['show']);
// builder:end product
require __DIR__.'/settings.php';
