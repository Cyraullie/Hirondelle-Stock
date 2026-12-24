<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CartonController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ScannerController;
use Inertia\Inertia;
use App\Models\Plan;
use App\Http\Controllers\Admin\TeamSubscriptionController;
use App\Http\Controllers\SubscriptionCheckoutController;
use App\Http\Controllers\StripeWebhookController;

Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

// Réception des notifications de paiement Stripe
Route::post('/stripe/webhook', [
    StripeWebhookController::class,
    'handle',
])->name('stripe.webhook');
// Pages légales publiques
Route::inertia('/mentions-legales', 'legal/mentions-legales')
    ->name('legal.notice');

Route::inertia('/conditions-utilisation', 'legal/conditions-utilisation')
    ->name('legal.terms');

Route::inertia('/confidentialite', 'legal/confidentialite')
    ->name('legal.privacy');

Route::inertia('/cookies', 'legal/cookies')
    ->name('legal.cookies');
// Application : espace commun à tous les utilisateurs autorisés.

Route::middleware(['auth', 'verified', EnsureTeamMembership::class])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    // Scanner de codes-barres
    Route::get('/scanner', [ScannerController::class, 'index'])
        ->name('scanner.index');
    
    Route::get('/scanner/lookup/{barcode}', [ScannerController::class, 'lookup'])
        ->name('scanner.lookup');
    
        // Création d'une session de paiement Stripe
    Route::post('/subscription/checkout', [
        SubscriptionCheckoutController::class,
        'store',
    ])->name('subscription.checkout');

    // Retour après le paiement Stripe
    Route::get('/subscription/success', function () {
        return redirect()
            ->route('subscription.index')
            ->with('status', 'Paiement reçu. La confirmation est en cours de traitement.');
    })->name('subscription.success');

	Route::get('/subscription', function () {
        return Inertia::render('subscription/index', [
            'plans' => Plan::query()
                ->where('is_active', true)
                ->where('is_public', true)
                ->orderBy('monthly_price_cents')
                ->get([
                    'id',
                    'name',
                    'slug',
                    'description',
                    'max_products',
                    'max_cartons',
                    'max_users',
                    'monthly_price_cents',
                    'yearly_price_cents',
                ]),
        ]);
    })->name('subscription.index');


    // Écran dédié aux mouvements de stock
    Route::get('/products/{product}/stock-movement', [
        StockMovementController::class,
        'create',
    ])->name('products.stock-movement');
    // Gestion globale des cartons
    Route::get('/cartons', [CartonController::class, 'index'])
        ->name('cartons.index');
    Route::post('/products/{product}/stock-movement', [
        StockMovementController::class,
        'storeFromMovementPage',
    ])->name('products.stock-movement.store');
    Route::post('/cartons', [CartonController::class, 'storeStandalone'])
        ->name('cartons.store');
    
    Route::get('/cartons/{carton}', [CartonController::class, 'showStandalone'])
        ->name('cartons.show');
    
    Route::put('/cartons/{carton}', [CartonController::class, 'updateStandalone'])
        ->name('cartons.update');
    
    Route::delete('/cartons/{carton}', [CartonController::class, 'destroyStandalone'])
        ->name('cartons.destroy');
    
    Route::post('/cartons/{carton}/products', [CartonController::class, 'attachProductStandalone'])
        ->name('cartons.products.attach');
    
    Route::delete('/cartons/{carton}/products/{associatedProduct}', [CartonController::class, 'detachProductStandalone'])
        ->name('cartons.products.detach');
    
    Route::post('/cartons/{carton}/movements', [StockMovementController::class, 'storeStandalone'])
        ->name('cartons.movements.store');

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

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/teams', [
            TeamSubscriptionController::class,
            'index',
        ])->name('teams.index');

        Route::patch('/teams/{team}/plan', [
            TeamSubscriptionController::class,
            'updatePlan',
        ])->name('teams.update-plan');
    });

Route::get('/internal/scheduler/{token}', function (string $token) {
    $expectedToken = (string) config('services.scheduler.token');

    abort_unless(
        $expectedToken !== '' && hash_equals($expectedToken, $token),
        404
    );

    \Illuminate\Support\Facades\Artisan::call('schedule:run');

    return response()->json([
        'status' => 'ok',
        'message' => 'Scheduler executed successfully.',
    ]);
})->middleware('throttle:2,1');

require __DIR__.'/settings.php';
