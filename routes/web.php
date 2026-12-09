<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CartonController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\Admin\UserController as AdminUserController;

Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

// Application : espace commun à tous les utilisateurs autorisés.

Route::middleware(['auth', 'verified', EnsureTeamMembership::class])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('products', ProductController::class);

    Route::post('/products/{product}/cartons', [CartonController::class, 'store'])
        ->name('products.cartons.store');

    Route::put('/products/{product}/cartons/{carton}', [CartonController::class, 'update'])
        ->name('products.cartons.update');

    Route::delete('/products/{product}/cartons/{carton}', [CartonController::class, 'destroy'])
        ->name('products.cartons.destroy');

    Route::get('/products/{product}/cartons/{carton}', [CartonController::class, 'show'])
        ->name('products.cartons.show');

    Route::post('/products/{product}/cartons/{carton}/movements', [StockMovementController::class, 'store'])
        ->name('products.cartons.movements.store');

    Route::get('/inventory', [InventoryController::class, 'index'])
        ->name('inventory.index');
});

Route::middleware(['auth', 'verified'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::middleware('admin')->group(function () {
            Route::get('/users', [AdminUserController::class, 'index'])
                ->name('users.index');

            Route::post('/users', [AdminUserController::class, 'store'])
                ->name('users.store');
        });
    });


// Ancien dashboard par équipe : conservé pour ne pas supprimer
// la fonctionnalité existante.
Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('teams.dashboard');
    });

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
