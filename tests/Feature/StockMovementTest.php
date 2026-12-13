<?php

use App\Models\Carton;
use App\Models\CartonStock;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Team;

beforeEach(function () {
    $this->user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $this->actingAs($this->user);


    $this->createProduct = function (array $attributes = [], ?int $teamId = null) {
        return Product::create(array_merge([
            'team_id' => $teamId ?? $this->user->current_team_id,
            'article_number' => '001234',
            'designation' => 'T-shirt',
        ], $attributes));
    };

    $this->createCarton = function (Product $product, array $attributes = []) {
        return Carton::create(array_merge([
            'team_id' => $product->team_id,
            'code' => 'C001',
        ], $attributes));
    };

    $this->product = ($this->createProduct)();
    $this->carton = ($this->createCarton)($this->product);

});

test('a stock entry can create a new color and size', function () {
    $this->post(
        route('products.cartons.movements.store', [$this->product, $this->carton]),
        [
            'type' => StockMovement::TYPE_ENTRY,
            'new_color' => 'Noir',
            'product_id' => $this->product->id,
            'new_size' => 'M',
            'quantity' => 20,
            'reason' => 'Réception initiale',
        ]
    )->assertRedirect(
        route('products.cartons.show', [$this->product, $this->carton])
    );

    $color = Color::where('name', 'Noir')->firstOrFail();
    $size = Size::where('name', 'M')->firstOrFail();

    $stock = CartonStock::where([
        'carton_id' => $this->carton->id,
        'product_id' => $this->product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
    ])->firstOrFail();

    expect($stock->quantity)->toBe(20);
    $this->assertDatabaseHas('carton_products', [
        'carton_id' => $this->carton->id,
        'product_id' => $this->product->id,
    ]);
    $this->assertDatabaseHas('stock_movements', [
        'carton_stock_id' => $stock->id,
        'user_id' => $this->user->id,
        'type' => 'entry',
        'quantity_delta' => 20,
        'quantity_before' => 0,
        'quantity_after' => 20,
        'reason' => 'Réception initiale',
    ]);
});

test('a second entry increases an existing variant and preserves history', function () {
    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    $stock = CartonStock::create([
        'carton_id' => $this->carton->id,
        'product_id' => $this->product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 10,
    ]);

    $this->post(
        route('products.cartons.movements.store', [$this->product, $this->carton]),
        [
            'type' => 'entry',
            'color_id' => $color->id,
            'product_id' => $this->product->id,
            'size_id' => $size->id,
            'quantity' => 5,
        ]
    )->assertRedirect();

    expect($stock->fresh()->quantity)->toBe(15);

    $this->assertDatabaseHas('stock_movements', [
        'carton_stock_id' => $stock->id,
        'type' => 'entry',
        'quantity_delta' => 5,
        'quantity_before' => 10,
        'quantity_after' => 15,
    ]);

    expect(StockMovement::where('carton_stock_id', $stock->id)->count())
        ->toBe(1);
});

test('a stock exit decreases the quantity and records the movement', function () {
    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    $stock = CartonStock::create([
        'carton_id' => $this->carton->id,
        'product_id' => $this->product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 10,
    ]);

    $this->post(
        route('products.cartons.movements.store', [$this->product, $this->carton]),
        [
            'type' => 'exit',
            'color_id' => $color->id,
            'product_id' => $this->product->id,
            'size_id' => $size->id,
            'quantity' => 4,
            'reason' => 'Préparation commande',
        ]
    )->assertRedirect();

    expect($stock->fresh()->quantity)->toBe(6);

    $this->assertDatabaseHas('stock_movements', [
        'carton_stock_id' => $stock->id,
        'user_id' => $this->user->id,
        'type' => 'exit',
        'quantity_delta' => -4,
        'quantity_before' => 10,
        'quantity_after' => 6,
        'reason' => 'Préparation commande',
    ]);
});

test('a stock exit greater than available quantity is rejected', function () {
    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    $stock = CartonStock::create([
        'carton_id' => $this->carton->id,
        'product_id' => $this->product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 5,
    ]);

    $this->from(route('products.cartons.show', [$this->product, $this->carton]))
        ->post(
            route('products.cartons.movements.store', [$this->product, $this->carton]),
            [
                'type' => 'exit',
                'product_id' => $this->product->id,
                'color_id' => $color->id,
                'size_id' => $size->id,
                'quantity' => 8,
            ]
        )
        ->assertRedirect()
        ->assertSessionHasErrors('quantity');

    expect($stock->fresh()->quantity)->toBe(5);
    expect(StockMovement::count())->toBe(0);
});

test('a stock exit for a variant absent from the carton is rejected', function () {
    $color = Color::create(['name' => 'Rouge']);
    $size = Size::create(['name' => 'L']);

    $this->from(route('products.cartons.show', [$this->product, $this->carton]))
        ->post(
            route('products.cartons.movements.store', [$this->product, $this->carton]),
            [
                'type' => 'exit',
                'color_id' => $color->id,
                'product_id' => $this->product->id,
                'size_id' => $size->id,
                'quantity' => 1,
            ]
        )
        ->assertRedirect()
        ->assertSessionHasErrors('quantity');

    expect(CartonStock::count())->toBe(0);
    expect(StockMovement::count())->toBe(0);
});

test('a stock exit cannot create a new color or size', function () {
    $this->from(route('products.cartons.show', [$this->product, $this->carton]))
        ->post(
            route('products.cartons.movements.store', [$this->product, $this->carton]),
            [
                'type' => 'exit',
                'new_color' => 'Vert',
                'product_id' => $this->product->id,
                'new_size' => 'XL',
                'quantity' => 1,
            ]
        )
        ->assertRedirect()
        ->assertSessionHasErrors([
			'new_color',
			'new_size',
		]);

    $this->assertDatabaseMissing('colors', ['name' => 'Vert']);
    $this->assertDatabaseMissing('sizes', ['name' => 'XL']);
    expect(StockMovement::count())->toBe(0);
});

test('a carton can contain stock for multiple products independently', function () {
    $otherProduct = ($this->createProduct)([
        'article_number' => '005678',
        'designation' => 'Pantalon',
    ]);

    $this->post(
        route('products.cartons.movements.store', [$otherProduct, $this->carton]),
        [
            'product_id' => $otherProduct->id,
            'type' => 'entry',
            'new_color' => 'Rouge',
            'new_size' => 'L',
            'quantity' => 10,
        ]
    )->assertRedirect(
        route('products.cartons.show', [$otherProduct, $this->carton])
    );

    $color = Color::where('name', 'Rouge')->firstOrFail();
    $size = Size::where('name', 'L')->firstOrFail();

    $this->assertDatabaseHas('carton_stocks', [
        'carton_id' => $this->carton->id,
        'product_id' => $otherProduct->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 10,
    ]);

    expect(CartonStock::count())->toBe(1);
});


test('a user cannot record a stock movement in another team', function () {
    $otherTeam = Team::factory()->create();

    $otherProduct = Product::create([
        'team_id' => $otherTeam->id,
        'article_number' => '999999',
        'designation' => 'Produit autre équipe',
    ]);

    $otherCarton = Carton::create([
        'team_id' => $otherTeam->id,
        'code' => 'OTHER',
    ]);

    $this->post(
        route('products.cartons.movements.store', [$otherProduct, $otherCarton]),
        [
            'type' => 'entry',
            'new_color' => 'Noir',
            'product_id' => $this->product->id,
            'new_size' => 'M',
            'quantity' => 10,
        ]
    )->assertNotFound();

    expect(CartonStock::count())->toBe(0);
    expect(StockMovement::count())->toBe(0);
});
