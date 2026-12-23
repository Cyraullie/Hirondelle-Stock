<?php

use App\Enums\TeamRole;
use App\Models\Carton;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Team;
use App\Models\User;
use App\Models\Color;
use App\Models\Size;
use App\Models\CartonStock;
use App\Services\PlanLimitService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->team = Team::findOrFail(
        $this->user->current_team_id
    );

    $this->assignPlan = function (array $attributes) {
        $plan = Plan::create(array_merge([
            'name' => 'Plan de test',
            'slug' => 'plan-test-'.uniqid(),
            'description' => 'Plan utilisé pour les tests',
            'max_products' => 10,
            'max_cartons' => 5,
            'max_users' => 2,
            'monthly_price_cents' => 0,
            'yearly_price_cents' => 0,
            'is_active' => true,
            'is_public' => true,
        ], $attributes));

        $this->team->update([
            'plan_id' => $plan->id,
        ]);

        $this->team->refresh();

        return $plan;
    };
});

test('the standard plan enforces the 100 products limit', function () {
    ($this->assignPlan)([
        'max_products' => 100,
        'max_cartons' => 50,
        'max_users' => 5,
    ]);

    for ($i = 1; $i <= 100; $i++) {
        Product::create([
            'team_id' => $this->team->id,
            'article_number' => sprintf('STD-%05d', $i),
            'designation' => "Produit $i",
        ]);
    }

    expect(fn () => app(PlanLimitService::class)
        ->ensureCanCreateProduct($this->team)
    )->toThrow(ValidationException::class);
});

test('the standard plan enforces the 50 cartons limit', function () {
    ($this->assignPlan)([
        'max_products' => 100,
        'max_cartons' => 50,
        'max_users' => 5,
    ]);

    for ($i = 1; $i <= 50; $i++) {
        Carton::create([
            'team_id' => $this->team->id,
            'code' => sprintf('STD-C%03d', $i),
        ]);
    }

    expect(fn () => app(PlanLimitService::class)
        ->ensureCanCreateCarton($this->team)
    )->toThrow(ValidationException::class);
});

test('the standard plan enforces the 5 users limit', function () {
    ($this->assignPlan)([
        'max_products' => 100,
        'max_cartons' => 50,
        'max_users' => 5,
    ]);

    for ($i = 1; $i <= 4; $i++) {
        $member = User::factory()->create();

        $this->team->members()->attach($member, [
            'role' => TeamRole::Member->value,
        ]);
    }

    expect(fn () => app(PlanLimitService::class)
        ->ensureCanAddUser($this->team)
    )->toThrow(ValidationException::class);
});

test('the premium plan allows unlimited products and cartons', function () {
    ($this->assignPlan)([
        'max_products' => null,
        'max_cartons' => null,
        'max_users' => 15,
    ]);

    for ($i = 1; $i <= 11; $i++) {
        Product::create([
            'team_id' => $this->team->id,
            'article_number' => sprintf('PREM-%05d', $i),
            'designation' => "Produit $i",
        ]);
    }

    for ($i = 1; $i <= 6; $i++) {
        Carton::create([
            'team_id' => $this->team->id,
            'code' => sprintf('PREM-C%03d', $i),
        ]);
    }

    $service = app(PlanLimitService::class);

    $service->ensureCanCreateProduct($this->team);
    $service->ensureCanCreateCarton($this->team);

    expect(true)->toBeTrue();
});

test('the premium plan enforces the 15 users limit', function () {
    ($this->assignPlan)([
        'max_products' => null,
        'max_cartons' => null,
        'max_users' => 15,
    ]);

    for ($i = 1; $i <= 14; $i++) {
        $member = User::factory()->create();

        $this->team->members()->attach($member, [
            'role' => TeamRole::Member->value,
        ]);
    }

    expect(fn () => app(PlanLimitService::class)
        ->ensureCanAddUser($this->team)
    )->toThrow(ValidationException::class);
});

test('the atelier plan allows unlimited products cartons and users', function () {
    ($this->assignPlan)([
        'max_products' => null,
        'max_cartons' => null,
        'max_users' => null,
        'is_public' => false,
    ]);

    for ($i = 1; $i <= 11; $i++) {
        Product::create([
            'team_id' => $this->team->id,
            'article_number' => sprintf('ATL-%05d', $i),
            'designation' => "Produit $i",
        ]);
    }

    for ($i = 1; $i <= 6; $i++) {
        Carton::create([
            'team_id' => $this->team->id,
            'code' => sprintf('ATL-C%03d', $i),
        ]);
    }

    for ($i = 1; $i <= 5; $i++) {
        $member = User::factory()->create();

        $this->team->members()->attach($member, [
            'role' => TeamRole::Member->value,
        ]);
    }

    $service = app(PlanLimitService::class);

    $service->ensureCanCreateProduct($this->team);
    $service->ensureCanCreateCarton($this->team);
    $service->ensureCanAddUser($this->team);

    expect(true)->toBeTrue();
});

test('changing a team plan preserves its products cartons and stock', function () {
    $product = Product::create([
        'team_id' => $this->team->id,
        'article_number' => 'TEST-001',
        'designation' => 'Produit de test',
    ]);

    $carton = Carton::create([
        'team_id' => $this->team->id,
        'code' => 'TEST-C001',
    ]);

    $product->cartons()->attach($carton->id);

    $color = Color::create([
        'name' => 'Noir',
    ]);

    $size = Size::create([
        'name' => 'M',
    ]);

    $stock = CartonStock::create([
        'carton_id' => $carton->id,
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'quantity' => 12,
    ]);

    ($this->assignPlan)([
        'name' => 'Standard test',
        'slug' => 'standard-preservation-test',
        'max_products' => 100,
        'max_cartons' => 50,
        'max_users' => 5,
    ]);

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'team_id' => $this->team->id,
    ]);

    $this->assertDatabaseHas('cartons', [
        'id' => $carton->id,
        'team_id' => $this->team->id,
    ]);

    $this->assertDatabaseHas('carton_products', [
        'carton_id' => $carton->id,
        'product_id' => $product->id,
    ]);

    $this->assertDatabaseHas('carton_stocks', [
        'id' => $stock->id,
        'quantity' => 12,
    ]);
});

test('upgrading a plan immediately allows more products', function () {
    ($this->assignPlan)([
        'name' => 'Free upgrade test',
        'slug' => 'free-upgrade-test',
        'max_products' => 10,
        'max_cartons' => 5,
        'max_users' => 2,
    ]);

    for ($i = 1; $i <= 10; $i++) {
        Product::create([
            'team_id' => $this->team->id,
            'article_number' => sprintf('UP-%03d', $i),
            'designation' => "Produit upgrade $i",
        ]);
    }

    ($this->assignPlan)([
        'name' => 'Standard upgrade test',
        'slug' => 'standard-upgrade-test',
        'max_products' => 100,
        'max_cartons' => 50,
        'max_users' => 5,
    ]);

    app(PlanLimitService::class)
        ->ensureCanCreateProduct($this->team);

    expect(
        Product::where('team_id', $this->team->id)->count()
    )->toBe(10);
});

test('downgrading a plan preserves existing data but blocks new products and cartons', function () {
    ($this->assignPlan)([
        'name' => 'Standard downgrade test',
        'slug' => 'standard-downgrade-test',
        'max_products' => 100,
        'max_cartons' => 50,
        'max_users' => 5,
    ]);

    for ($i = 1; $i <= 11; $i++) {
        Product::create([
            'team_id' => $this->team->id,
            'article_number' => sprintf('DOWN-%03d', $i),
            'designation' => "Produit downgrade $i",
        ]);
    }

    for ($i = 1; $i <= 6; $i++) {
        Carton::create([
            'team_id' => $this->team->id,
            'code' => sprintf('DOWN-C%03d', $i),
        ]);
    }

    ($this->assignPlan)([
        'name' => 'Free downgrade test',
        'slug' => 'free-downgrade-test',
        'max_products' => 10,
        'max_cartons' => 5,
        'max_users' => 2,
    ]);

    expect(fn () => app(PlanLimitService::class)
        ->ensureCanCreateProduct($this->team)
    )->toThrow(ValidationException::class);

    expect(fn () => app(PlanLimitService::class)
        ->ensureCanCreateCarton($this->team)
    )->toThrow(ValidationException::class);

    expect(
        Product::where('team_id', $this->team->id)->count()
    )->toBe(11);

    expect(
        Carton::where('team_id', $this->team->id)->count()
    )->toBe(6);
});

test('an inactive plan blocks products cartons and invitations', function () {
    ($this->assignPlan)([
        'name' => 'Plan inactif',
        'slug' => 'inactive-plan-test',
        'max_products' => null,
        'max_cartons' => null,
        'max_users' => null,
        'is_active' => false,
    ]);

    $service = app(PlanLimitService::class);

    expect(fn () => $service->ensureCanCreateProduct($this->team))
        ->toThrow(ValidationException::class);

    expect(fn () => $service->ensureCanCreateCarton($this->team))
        ->toThrow(ValidationException::class);

    expect(fn () => $service->ensureCanAddUser($this->team))
        ->toThrow(ValidationException::class);
});

test('a team without a plan cannot create products cartons or invite users', function () {
    $this->team->update([
        'plan_id' => null,
    ]);

    $this->team->refresh();

    $service = app(PlanLimitService::class);

    expect(fn () => $service->ensureCanCreateProduct($this->team))
        ->toThrow(ValidationException::class);

    expect(fn () => $service->ensureCanCreateCarton($this->team))
        ->toThrow(ValidationException::class);

    expect(fn () => $service->ensureCanAddUser($this->team))
        ->toThrow(ValidationException::class);
});