<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CartonController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\InventoryController;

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

    Route::get('/inventory', InventoryController::class)->name('inventory.index');

    // Associations produit / carton
    Route::post(
        '/products/{product}/cartons/{carton}/products',
        [CartonController::class, 'attachProduct']
    )->name('products.cartons.products.attach');

    Route::delete(
        '/products/{product}/cartons/{carton}/products/{associatedProduct}',
        [CartonController::class, 'detachProduct']
    )->name('products.cartons.products.detach');

    Route::post(
        '/products/{product}/carton-associations',
        [ProductController::class, 'attachCarton']
    )->name('products.cartons.attach-existing');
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
