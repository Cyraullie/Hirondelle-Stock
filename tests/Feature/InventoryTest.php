<?php

use App\Models\Carton;
use App\Models\CartonStock;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use App\Models\Team;

beforeEach(function () {
    $this->user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $this->actingAs($this->user);

	$this->createProduct = function (array $attributes = []) {
        return Product::create(array_merge([
            'team_id' => $this->user->current_team_id,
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
});

test('the global inventory page displays available stock', function () {
    $product = ($this->createProduct)();

    $carton = ($this->createCarton)($product);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    CartonStock::create([
        'carton_id' => $carton->id,
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 12,
    ]);

    $this->get(route('inventory.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('inventory/index')
            ->where('totalQuantity', 12)
            ->has('stocks.data', 1)
            ->where('stocks.data.0.article_number', '001234')
            ->where('stocks.data.0.designation', 'T-shirt')
            ->where('stocks.data.0.carton_code', 'C001')
            ->where('stocks.data.0.color', 'Noir')
            ->where('stocks.data.0.size', 'M')
            ->where('stocks.data.0.quantity', 12)
        );
});

test('the global inventory hides zero quantity rows', function () {
    $product = ($this->createProduct)();

    $carton = ($this->createCarton)($product);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    CartonStock::create([
        'carton_id' => $carton->id,
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 0,
    ]);

    $this->get(route('inventory.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('totalQuantity', 0)
            ->has('stocks.data', 0)
        );
});

test('the global inventory can be filtered by product color and size', function () {
    $product1 = ($this->createProduct)([
		'article_number' => '001234',
		'designation' => 'T-shirt',
	]);

	$product2 = ($this->createProduct)([
		'article_number' => '005678',
		'designation' => 'Pantalon',
	]);

    $carton1 = ($this->createCarton)($product1, [
		'code' => 'C001',
	]);

	$carton2 = ($this->createCarton)($product2, [
		'code' => 'C002',
	]);

    $black = Color::create(['name' => 'Noir']);
    $white = Color::create(['name' => 'Blanc']);
    $medium = Size::create(['name' => 'M']);
    $large = Size::create(['name' => 'L']);

    CartonStock::create([
        'carton_id' => $carton1->id,
        'product_id' => $product1->id,
        'color_id' => $black->id,
        'size_id' => $medium->id,
        'quantity' => 10,
    ]);

    CartonStock::create([
        'carton_id' => $carton2->id,
        'product_id' => $product2->id,
        'color_id' => $white->id,
        'size_id' => $large->id,
        'quantity' => 8,
    ]);

    $this->get(route('inventory.index', [
        'product_id' => $product1->id,
        'color_id' => $black->id,
        'size_id' => $medium->id,
    ]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('totalQuantity', 10)
            ->has('stocks.data', 1)
            ->where('stocks.data.0.article_number', '001234')
            ->where('filters.product_id', $product1->id)
            ->where('filters.color_id', $black->id)
            ->where('filters.size_id', $medium->id)
        );
});

test('the global inventory can be searched by carton code', function () {
    $product = ($this->createProduct)();

    $carton = ($this->createCarton)($product);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    CartonStock::create([
        'carton_id' => $carton->id,
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 12,
    ]);

    $this->get(route('inventory.index', ['search' => 'C001']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('totalQuantity', 12)
            ->has('stocks.data', 1)
            ->where('stocks.data.0.carton_code', 'C001')
        );
});

test('the global inventory requires authentication', function () {
    auth()->logout();

    $this->get(route('inventory.index'))
        ->assertRedirect(route('login'));
});
test('the inventory only displays stock from the current team', function () {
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

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    CartonStock::create([
        'carton_id' => $otherCarton->id,
        'product_id' => $otherProduct->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 50,
    ]);

    $this->get(route('inventory.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('totalQuantity', 0)
            ->has('stocks.data', 0)
            ->missing('products.0.article_number')
        );
});