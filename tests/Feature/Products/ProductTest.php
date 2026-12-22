<?php

use App\Models\Carton;
use App\Models\CartonStock;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use App\Models\StockMovement;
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
            'designation' => 'T-shirt noir',
        ], $attributes));
    };

    $this->createCarton = function (Product $product, array $attributes = []) {
        return Carton::create(array_merge([
            'team_id' => $product->team_id,
            'code' => 'C001',
        ], $attributes));
    };
});

test('the products index page can be displayed', function () {
    ($this->createProduct)([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/index')
            ->has('products.data', 1)
            ->where('products.data.0.article_number', '001234')
            ->where('products.data.0.designation', 'T-shirt noir')
        );
});

test('the product creation page can be displayed', function () {
    $this->get(route('products.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/create')
        );
});

test('a product can be created', function () {
    $this->post(route('products.store'), [
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
        'description' => 'T-shirt manches courtes',
    ])->assertRedirect();

    $this->assertDatabaseHas('products', [
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
        'description' => 'T-shirt manches courtes',
    ]);
});

test('product creation requires an article number and designation', function () {
    $this->post(route('products.store'), [
        'article_number' => '',
        'designation' => '',
    ])->assertSessionHasErrors([
        'article_number',
        'designation',
    ]);
});

test('product article numbers must be unique', function () {
    ($this->createProduct)([
        'article_number' => '001234',
        'designation' => 'Premier produit',
    ]);

    $this->post(route('products.store'), [
        'article_number' => '001234',
        'designation' => 'Deuxième produit',
    ])->assertSessionHasErrors('article_number');

    expect(Product::count())->toBe(1);
});

test('the product edit page can be displayed', function () {
    $product = ($this->createProduct)();

    $this->get(route('products.edit', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/edit')
            ->where('product.article_number', '001234')
        );
});

test('a product can be updated', function () {
    $product = ($this->createProduct)();

    $this->put(route('products.update', $product), [
        'article_number' => '001234',
        'designation' => 'Nouvelle désignation',
        'description' => 'Nouvelle description',
    ])->assertRedirect();

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'article_number' => '001234',
        'designation' => 'Nouvelle désignation',
        'description' => 'Nouvelle description',
    ]);
});

test('a product can keep its own article number when updated', function () {
    $product = ($this->createProduct)();

    $this->put(route('products.update', $product), [
        'article_number' => '001234',
        'designation' => 'T-shirt noir modifié',
    ])->assertRedirect();

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'article_number' => '001234',
        'designation' => 'T-shirt noir modifié',
    ]);
});

test('products can be searched by article number or designation', function () {
    ($this->createProduct)([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);
    
    ($this->createProduct)([
        'article_number' => '005678',
        'designation' => 'Pantalon blanc',
    ]);

    $this->get(route('products.index', ['search' => '001234']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.article_number', '001234')
        );

    $this->get(route('products.index', ['search' => 'Pantalon']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.designation', 'Pantalon blanc')
        );
});

test('the product page displays its cartons and stock totals', function () {
    $product = ($this->createProduct)();

    $carton1 = ($this->createCarton)($product, [
        'code' => 'C001',
    ]);
    
    $carton2 = ($this->createCarton)($product, [
        'code' => 'C002',
    ]);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    CartonStock::create([
        'carton_id' => $carton1->id,
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 10,
    ]);

    CartonStock::create([
        'carton_id' => $carton2->id,
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 8,
    ]);
    $product->cartons()->syncWithoutDetaching([
        $carton1->id,
        $carton2->id,
    ]);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/show')
            ->where('product.total_quantity', 18)
            ->has('product.cartons', 2)
            ->has('product.variants', 1)
            ->where('product.variants.0.color', 'Noir')
            ->where('product.variants.0.size', 'M')
            ->where('product.variants.0.quantity', 18)
        );
});

test('a product without cartons can be deleted', function () {
    $product = ($this->createProduct)();

    $this->delete(route('products.destroy', $product))
        ->assertRedirect(route('products.index'));

    $this->assertDatabaseMissing('products', [
        'id' => $product->id,
    ]);
});

test('a product with cartons cannot be deleted', function () {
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

    $this->from(route('products.show', $product))
        ->delete(route('products.destroy', $product))
        ->assertRedirect(route('products.show', $product))
        ->assertSessionHasErrors('product');

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
    ]);
});

test('carton codes must be unique', function () {
    $product = ($this->createProduct)();

    ($this->createCarton)($product, [
        'code' => 'C001',
    ]);

    $this->post(route('products.cartons.store', $product), [
        'code' => 'C001',
    ])->assertSessionHasErrors('code');

    expect(Carton::count())->toBe(1);
});

test('a carton code can be updated', function () {
    $product = ($this->createProduct)();

    $carton = ($this->createCarton)($product);

    $this->put(
        route('products.cartons.update', [$product, $carton]),
        ['code' => 'C002']
    )->assertRedirect(route('products.cartons.show', [$product, $carton]));

    $this->assertDatabaseHas('cartons', [
        'id' => $carton->id,
        'code' => 'C002'
    ]);
});

test('a carton can be updated from another product in the same team', function () {
    $product1 = ($this->createProduct)([
        'article_number' => '001234',
        'designation' => 'Produit 1',
    ]);

    $product2 = ($this->createProduct)([
        'article_number' => '005678',
        'designation' => 'Produit 2',
    ]);

    $carton = ($this->createCarton)($product2);

    $this->put(
        route('products.cartons.update', [$product1, $carton]),
        ['code' => 'C002']
    )->assertRedirect(
        route('products.cartons.show', [$product1, $carton])
    );

    $this->assertDatabaseHas('cartons', [
        'id' => $carton->id,
        'code' => 'C002',
        'team_id' => $product1->team_id,
    ]);
});

test('an empty carton without history can be deleted', function () {
    $product = ($this->createProduct)();

    $carton = ($this->createCarton)($product);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    $stock = CartonStock::create([
        'carton_id' => $carton->id,
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 0,
    ]);

    $this->delete(
        route('products.cartons.destroy', [$product, $carton])
    )->assertRedirect(route('products.show', $product));

    $this->assertDatabaseMissing('cartons', [
        'id' => $carton->id,
    ]);

    $this->assertDatabaseMissing('carton_stocks', [
        'id' => $stock->id,
    ]);
});

test('a carton containing stock cannot be deleted', function () {
    $product = ($this->createProduct)();

    $carton = ($this->createCarton)($product);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    CartonStock::create([
        'carton_id' => $carton->id,
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 10,
    ]);

    $this->from(route('products.show', $product))
        ->delete(route('products.cartons.destroy', [$product, $carton]))
        ->assertRedirect(route('products.show', $product))
        ->assertSessionHasErrors('carton');

    $this->assertDatabaseHas('cartons', [
        'id' => $carton->id,
    ]);
});

test('an empty carton can be created for a product', function () {
    $product = ($this->createProduct)();

    $this->post(route('products.cartons.store', $product), [
        'code' => 'C001',
    ])->assertRedirect(
        route('products.cartons.show', [
            $product,
            Carton::where('code', 'C001')->firstOrFail(),
        ])
    );

    $this->assertDatabaseHas('cartons', [
        'code' => 'C001',
        'team_id' => $product->team_id,
    ]);

    expect(CartonStock::count())->toBe(0);
});

test('a carton with movement history cannot be deleted even when empty', function () {
    $product = ($this->createProduct)();

    $carton = ($this->createCarton)($product);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    $stock = CartonStock::create([
        'carton_id' => $carton->id,
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 0,
    ]);

    StockMovement::create([
        'carton_stock_id' => $stock->id,
        'user_id' => $this->user->id,
        'type' => StockMovement::TYPE_EXIT,
		'quantity_delta' => -5,
		'quantity_before' => 5,
		'quantity_after' => 0,
        'reason' => 'Entrée de stock',
    ]);

    $this->from(route('products.show', $product))
        ->delete(route('products.cartons.destroy', [$product, $carton]))
        ->assertRedirect(route('products.show', $product))
        ->assertSessionHasErrors('carton');

    $this->assertDatabaseHas('cartons', [
        'id' => $carton->id,
    ]);

    $this->assertDatabaseHas('stock_movements', [
        'carton_stock_id' => $stock->id,
    ]);
});

test('the carton detail page displays its stock and color and size catalogs', function () {
    $product = ($this->createProduct)();

    $carton = ($this->createCarton)($product);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    CartonStock::create([
        'carton_id' => $carton->id,
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 10,
    ]);

    $this->get(route('products.cartons.show', [$product, $carton]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cartons/show')
            ->where('product.article_number', '001234')
            ->where('carton.code', 'C001')
            ->where('carton.total_quantity', 10)
            ->has('carton.stocks', 1)
            ->where('carton.stocks.0.color', 'Noir')
            ->where('carton.stocks.0.size', 'M')
            ->where('carton.stocks.0.quantity', 10)
            ->has('colors', 1)
            ->has('sizes', 1)
        );
});

test('the carton detail page displays its movement history', function () {
    $product = ($this->createProduct)();

    $carton = ($this->createCarton)($product);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    $stock = CartonStock::create([
        'carton_id' => $carton->id,
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 5,
    ]);

    StockMovement::create([
        'carton_stock_id' => $stock->id,
        'user_id' => $this->user->id,
        'type' => StockMovement::TYPE_ENTRY,
        'quantity_delta' => 5,
        'quantity_before' => 0,
        'quantity_after' => 5,
        'reason' => 'Réception initiale',
    ]);

    $this->get(route('products.cartons.show', [$product, $carton]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cartons/show')
            ->has('movements.data', 1)
            ->where('movements.data.0.type', 'entry')
            ->where('movements.data.0.quantity_delta', 5)
            ->where('movements.data.0.quantity_before', 0)
            ->where('movements.data.0.quantity_after', 5)
            ->where('movements.data.0.reason', 'Réception initiale')
            ->where('movements.data.0.color', 'Noir')
            ->where('movements.data.0.size', 'M')
            ->where('movements.data.0.user', $this->user->name)
        );
});

test('a carton can be displayed from another product in the same team', function () {
    $product1 = ($this->createProduct)([
        'article_number' => '001234',
        'designation' => 'Produit 1',
    ]);

    $product2 = ($this->createProduct)([
        'article_number' => '005678',
        'designation' => 'Produit 2',
    ]);

    $carton = ($this->createCarton)($product2);

    $this->get(route('products.cartons.show', [$product1, $carton]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cartons/show')
            ->where('product.id', $product1->id)
            ->where('carton.code', $carton->code)
            ->has('carton.stocks', 0)
        );
});


test('products from another team cannot be accessed or modified', function () {
    $otherTeam = Team::factory()->create();

    $otherProduct = Product::create([
        'team_id' => $otherTeam->id,
        'article_number' => '999999',
        'designation' => 'Produit autre équipe',
    ]);

    $this->get(route('products.show', $otherProduct))
        ->assertNotFound();

    $this->get(route('products.edit', $otherProduct))
        ->assertNotFound();

    $this->put(route('products.update', $otherProduct), [
        'article_number' => '999999',
        'designation' => 'Produit modifié',
    ])->assertNotFound();

    $this->delete(route('products.destroy', $otherProduct))
        ->assertNotFound();

    $this->assertDatabaseHas('products', [
        'id' => $otherProduct->id,
        'designation' => 'Produit autre équipe',
    ]);
});

test('cartons from another team cannot be accessed or modified', function () {
    $currentProduct = ($this->createProduct)();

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

    $this->get(route('products.cartons.show', [$currentProduct, $otherCarton]))
        ->assertNotFound();

    $this->put(
        route('products.cartons.update', [$currentProduct, $otherCarton]),
        ['code' => 'MODIFIED']
    )->assertNotFound();

    $this->delete(
        route('products.cartons.destroy', [$currentProduct, $otherCarton])
    )->assertNotFound();

    $this->assertDatabaseHas('cartons', [
        'id' => $otherCarton->id,
        'code' => 'OTHER',
    ]);
});


test('a product can be associated with an existing empty carton', function () {
    $product = ($this->createProduct)();
    $carton = ($this->createCarton)($product);

    $this->post(route('products.cartons.attach-existing', $product), [
        'carton_id' => $carton->id,
    ])->assertRedirect();

    $this->assertDatabaseHas('carton_products', [
        'carton_id' => $carton->id,
        'product_id' => $product->id,
    ]);

    expect(CartonStock::count())->toBe(0);
});

test('an empty product association without history can be removed', function () {
    $product = ($this->createProduct)();
    $carton = ($this->createCarton)($product);

    $product->cartons()->attach($carton->id);

    $this->delete(route(
        'products.cartons.products.detach',
        [$product, $carton, $product]
    ))->assertRedirect();

    $this->assertDatabaseMissing('carton_products', [
        'carton_id' => $carton->id,
        'product_id' => $product->id,
    ]);
});

test('a product association cannot be removed while stock remains', function () {
    $product = ($this->createProduct)();
    $carton = ($this->createCarton)($product);

    $product->cartons()->attach($carton->id);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    CartonStock::create([
        'carton_id' => $carton->id,
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 5,
    ]);

    $this->from(route('products.cartons.show', [$product, $carton]))
        ->delete(route(
            'products.cartons.products.detach',
            [$product, $carton, $product]
        ))
        ->assertRedirect()
        ->assertSessionHasErrors('association');

    $this->assertDatabaseHas('carton_products', [
        'carton_id' => $carton->id,
        'product_id' => $product->id,
    ]);
});


test('a team cannot create more than 10 products on the free plan', function () {
    for ($i = 1; $i <= 10; $i++) {
        ($this->createProduct)([
            'article_number' => sprintf('P%05d', $i),
            'designation' => "Produit $i",
        ]);
    }

    $this->post(route('products.store'), [
        'article_number' => 'P00011',
        'designation' => 'Produit 11',
    ])->assertSessionHasErrors('quota');

    expect(
        Product::where('team_id', $this->user->current_team_id)->count()
    )->toBe(10);
});


test('a team cannot create more than 5 cartons from a product on the free plan', function () {
    $product = ($this->createProduct)();

    for ($i = 1; $i <= 5; $i++) {
        ($this->createCarton)($product, [
            'code' => sprintf('C%03d', $i),
        ]);
    }

    $this->post(route('products.cartons.store', $product), [
        'code' => 'C006',
    ])->assertSessionHasErrors('quota');

    expect(
        Carton::where('team_id', $this->user->current_team_id)->count()
    )->toBe(5);
});

test('a team cannot create more than 5 cartons from the cartons page on the free plan', function () {
    for ($i = 1; $i <= 5; $i++) {
        Carton::create([
            'team_id' => $this->user->current_team_id,
            'code' => sprintf('C%03d', $i),
        ]);
    }

    $this->post(route('cartons.store'), [
        'code' => 'C006',
    ])->assertSessionHasErrors('quota');

    expect(
        Carton::where('team_id', $this->user->current_team_id)->count()
    )->toBe(5);
});
