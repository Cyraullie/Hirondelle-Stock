<?php

use App\Models\Carton;
use App\Models\CartonStock;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use App\Models\StockMovement;

beforeEach(function () {
    $this->user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $this->actingAs($this->user);
});

test('the products index page can be displayed', function () {
    Product::create([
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
    Product::create([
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
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    $this->get(route('products.edit', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/edit')
            ->where('product.article_number', '001234')
        );
});

test('a product can be updated', function () {
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'Ancienne désignation',
    ]);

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
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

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
    Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    Product::create([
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
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    $carton1 = Carton::create([
        'code' => 'C001',
        'product_id' => $product->id,
    ]);

    $carton2 = Carton::create([
        'code' => 'C002',
        'product_id' => $product->id,
    ]);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    CartonStock::create([
        'carton_id' => $carton1->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 10,
    ]);

    CartonStock::create([
        'carton_id' => $carton2->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 8,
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
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    $this->delete(route('products.destroy', $product))
        ->assertRedirect(route('products.index'));

    $this->assertDatabaseMissing('products', [
        'id' => $product->id,
    ]);
});

test('a product with cartons cannot be deleted', function () {
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    Carton::create([
        'code' => 'C001',
        'product_id' => $product->id,
    ]);

    $this->from(route('products.show', $product))
        ->delete(route('products.destroy', $product))
        ->assertRedirect(route('products.show', $product))
        ->assertSessionHasErrors('product');

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
    ]);
});


test('a carton can be created for a product', function () {
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    $this->post(route('products.cartons.store', $product), [
        'code' => 'C001',
    ])->assertRedirect(route('products.show', $product));

    $this->assertDatabaseHas('cartons', [
        'code' => 'C001',
        'product_id' => $product->id,
    ]);
});

test('carton codes must be unique', function () {
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    Carton::create([
        'code' => 'C001',
        'product_id' => $product->id,
    ]);

    $this->post(route('products.cartons.store', $product), [
        'code' => 'C001',
    ])->assertSessionHasErrors('code');

    expect(Carton::count())->toBe(1);
});

test('a carton code can be updated without changing its product', function () {
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    $carton = Carton::create([
        'code' => 'C001',
        'product_id' => $product->id,
    ]);

    $this->put(
        route('products.cartons.update', [$product, $carton]),
        ['code' => 'C002']
    )->assertRedirect(route('products.show', $product));

    $this->assertDatabaseHas('cartons', [
        'id' => $carton->id,
        'code' => 'C002',
        'product_id' => $product->id,
    ]);
});

test('a carton belonging to another product cannot be updated', function () {
    $product1 = Product::create([
        'article_number' => '001234',
        'designation' => 'Produit 1',
    ]);

    $product2 = Product::create([
        'article_number' => '005678',
        'designation' => 'Produit 2',
    ]);

    $carton = Carton::create([
        'code' => 'C001',
        'product_id' => $product2->id,
    ]);

    $this->put(
        route('products.cartons.update', [$product1, $carton]),
        ['code' => 'C002']
    )->assertNotFound();

    $this->assertDatabaseHas('cartons', [
        'id' => $carton->id,
        'code' => 'C001',
        'product_id' => $product2->id,
    ]);
});

test('an empty carton without history can be deleted', function () {
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    $carton = Carton::create([
        'code' => 'C001',
        'product_id' => $product->id,
    ]);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    $stock = CartonStock::create([
        'carton_id' => $carton->id,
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
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    $carton = Carton::create([
        'code' => 'C001',
        'product_id' => $product->id,
    ]);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    CartonStock::create([
        'carton_id' => $carton->id,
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

test('a carton with movement history cannot be deleted even when empty', function () {
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    $carton = Carton::create([
        'code' => 'C001',
        'product_id' => $product->id,
    ]);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    $stock = CartonStock::create([
        'carton_id' => $carton->id,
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
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    $carton = Carton::create([
        'code' => 'C001',
        'product_id' => $product->id,
    ]);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    CartonStock::create([
        'carton_id' => $carton->id,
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
    $product = Product::create([
        'article_number' => '001234',
        'designation' => 'T-shirt noir',
    ]);

    $carton = Carton::create([
        'code' => 'C001',
        'product_id' => $product->id,
    ]);

    $color = Color::create(['name' => 'Noir']);
    $size = Size::create(['name' => 'M']);

    $stock = CartonStock::create([
        'carton_id' => $carton->id,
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

test('a carton belonging to another product cannot be displayed', function () {
    $product1 = Product::create([
        'article_number' => '001234',
        'designation' => 'Produit 1',
    ]);

    $product2 = Product::create([
        'article_number' => '005678',
        'designation' => 'Produit 2',
    ]);

    $carton = Carton::create([
        'code' => 'C001',
        'product_id' => $product2->id,
    ]);

    $this->get(route('products.cartons.show', [$product1, $carton]))
        ->assertNotFound();
});

