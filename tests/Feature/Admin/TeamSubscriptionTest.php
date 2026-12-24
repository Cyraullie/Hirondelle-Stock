<?php

use App\Models\User;
use App\Models\Plan;
use App\Models\Team;

test('a regular user cannot access the admin teams page', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get('/admin/teams')
        ->assertForbidden();
});


test('a global admin can access the admin teams page', function () {
    $admin = User::factory()->create([
        'is_admin' => true,
    ]);

    $this
        ->actingAs($admin)
        ->get('/admin/teams')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/teams/index')
            ->has('adminTeams.data')
            ->has('plans')
        );
});



test('a global admin can change a team plan', function () {
    $admin = User::factory()->create([
        'is_admin' => true,
    ]);

    $team = Team::factory()->create();

    $standardPlan = Plan::create([
        'name' => 'Standard Test',
        'slug' => 'standard-test',
        'description' => 'Plan de test',
        'max_products' => 100,
        'max_cartons' => 50,
        'max_users' => 5,
        'monthly_price_cents' => 990,
        'yearly_price_cents' => 9900,
        'is_active' => true,
        'is_public' => true,
    ]);

    $this
        ->actingAs($admin)
        ->patch(route('admin.teams.update-plan', $team), [
            'plan_id' => $standardPlan->id,
        ])
        ->assertRedirect(route('admin.teams.index'));

    $this->assertDatabaseHas('teams', [
        'id' => $team->id,
        'plan_id' => $standardPlan->id,
    ]);
});


test('a global admin cannot assign an inactive plan', function () {
    $admin = User::factory()->create([
        'is_admin' => true,
    ]);

    $team = Team::factory()->create();

    $inactivePlan = Plan::create([
        'name' => 'Plan désactivé',
        'slug' => 'inactive-test',
        'description' => 'Plan de test inactif',
        'max_products' => 20,
        'max_cartons' => 10,
        'max_users' => 3,
        'monthly_price_cents' => 500,
        'yearly_price_cents' => 5000,
        'is_active' => false,
        'is_public' => true,
    ]);

    $originalPlanId = $team->plan_id;

    $this
        ->actingAs($admin)
        ->patch(route('admin.teams.update-plan', $team), [
            'plan_id' => $inactivePlan->id,
        ])
        ->assertSessionHasErrors('plan_id');

    expect($team->fresh()->plan_id)->toBe($originalPlanId);
});

test('a global admin can assign the premium plan', function () {
    $admin = User::factory()->create([
        'is_admin' => true,
    ]);

    $team = Team::factory()->create();

    $premiumPlan = Plan::create([
        'name' => 'Premium Test',
        'slug' => 'premium-test',
        'description' => 'Plan Premium',
        'max_products' => null,
        'max_cartons' => null,
        'max_users' => 15,
        'monthly_price_cents' => 1990,
        'yearly_price_cents' => 19900,
        'is_active' => true,
        'is_public' => true,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.teams.update-plan', $team), [
            'plan_id' => $premiumPlan->id,
        ])
        ->assertRedirect(route('admin.teams.index'));

    $this->assertDatabaseHas('teams', [
        'id' => $team->id,
        'plan_id' => $premiumPlan->id,
    ]);
});

test('a global admin can assign the private atelier plan', function () {
    $admin = User::factory()->create([
        'is_admin' => true,
    ]);

    $team = Team::factory()->create();

    $atelierPlan = Plan::create([
        'name' => 'Atelier',
        'slug' => 'atelier-test',
        'description' => 'Plan interne',
        'max_products' => null,
        'max_cartons' => null,
        'max_users' => null,
        'monthly_price_cents' => 0,
        'yearly_price_cents' => 0,
        'is_active' => true,
        'is_public' => false,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.teams.update-plan', $team), [
            'plan_id' => $atelierPlan->id,
        ])
        ->assertRedirect(route('admin.teams.index'));

    $this->assertDatabaseHas('teams', [
        'id' => $team->id,
        'plan_id' => $atelierPlan->id,
    ]);
});

test('a global admin cannot assign a nonexistent plan', function () {
    $admin = User::factory()->create([
        'is_admin' => true,
    ]);

    $team = Team::factory()->create();
    $originalPlanId = $team->plan_id;

    $this->actingAs($admin)
        ->patch(route('admin.teams.update-plan', $team), [
            'plan_id' => 999999,
        ])
        ->assertSessionHasErrors('plan_id');

    expect($team->fresh()->plan_id)->toBe($originalPlanId);
});

test('a regular user cannot change a team plan', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    $plan = Plan::create([
        'name' => 'Plan Test',
        'slug' => 'plan-security-test',
        'description' => 'Plan de test',
        'max_products' => 100,
        'max_cartons' => 50,
        'max_users' => 5,
        'monthly_price_cents' => 990,
        'yearly_price_cents' => 9900,
        'is_active' => true,
        'is_public' => true,
    ]);

    $originalPlanId = $team->plan_id;

    $this->actingAs($user)
        ->patch(route('admin.teams.update-plan', $team), [
            'plan_id' => $plan->id,
        ])
        ->assertForbidden();

    expect($team->fresh()->plan_id)->toBe($originalPlanId);
});


test('the public subscription page does not expose the atelier plan', function () {
    $user = User::factory()->create();

    $atelierPlan = Plan::create([
        'name' => 'Atelier',
        'slug' => 'atelier-test',
        'description' => 'Plan interne',
        'max_products' => null,
        'max_cartons' => null,
        'max_users' => null,
        'monthly_price_cents' => 0,
        'yearly_price_cents' => 0,
        'is_active' => true,
        'is_public' => false,
    ]);

    $this->actingAs($user)
        ->get('/subscription')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('plans', fn ($plans) => collect($plans)
                ->pluck('slug')
                ->doesntContain('atelier-test')
            )
        );
});

test('the admin subscription page includes private active plans', function () {
    $admin = User::factory()->create([
        'is_admin' => true,
    ]);

    Plan::create([
        'name' => 'Atelier',
        'slug' => 'atelier-test',
        'description' => 'Plan interne',
        'max_products' => null,
        'max_cartons' => null,
        'max_users' => null,
        'monthly_price_cents' => 0,
        'yearly_price_cents' => 0,
        'is_active' => true,
        'is_public' => false,
    ]);

    $this->actingAs($admin)
        ->get('/admin/teams')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('plans', fn ($plans) => collect($plans)
                ->pluck('slug')
                ->contains('atelier-test')
            )
        );
});
