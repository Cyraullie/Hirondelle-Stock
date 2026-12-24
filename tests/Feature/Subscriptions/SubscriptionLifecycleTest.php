
<?php

use App\Models\Payment;
use App\Models\Plan;
use App\Models\Team;
use App\Models\TeamSubscription;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    app(PlanSeeder::class)->run();

    $this->free = Plan::where('slug', 'free')->firstOrFail();
    $this->standard = Plan::where('slug', 'standard')->firstOrFail();
    $this->premium = Plan::where('slug', 'premium')->firstOrFail();
    $this->atelier = Plan::where('slug', 'atelier')->firstOrFail();
});

afterEach(function () {
    Carbon::setTestNow();
});

function createSubscriptionPeriod(
    Team $team,
    Plan $plan,
    Carbon $startsAt,
    Carbon $endsAt,
): TeamSubscription {
    $payment = Payment::create([
        'team_id' => $team->id,
        'plan_id' => $plan->id,
        'amount' => 990,
        'currency' => 'chf',
        'billing_interval' => 'monthly',
        'provider' => 'stripe',
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    return TeamSubscription::create([
        'team_id' => $team->id,
        'plan_id' => $plan->id,
        'payment_id' => $payment->id,
        'billing_interval' => 'monthly',
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
        'status' => 'active',
    ]);
}

test('an expired standard subscription switches to premium when its period begins', function () {
    $now = Carbon::parse('2027-01-15 12:00:00');

    Carbon::setTestNow($now);

    $team = Team::factory()->create([
        'plan_id' => $this->standard->id,
    ]);

    $standardPeriod = createSubscriptionPeriod(
        $team,
        $this->standard,
        $now->copy()->subMonth(),
        $now,
    );

    $premiumPeriod = createSubscriptionPeriod(
        $team,
        $this->premium,
        $now,
        $now->copy()->addMonth(),
    );

    $this->artisan('subscriptions:sync')
        ->assertSuccessful();

    expect($team->fresh()->plan_id)->toBe($this->premium->id);

    expect($standardPeriod->fresh()->status)->toBe('expired');
    expect($premiumPeriod->fresh()->status)->toBe('active');
});

test('an expired subscription without renewal switches the team to free', function () {
    $now = Carbon::parse('2027-01-15 12:00:00');

    Carbon::setTestNow($now);

    $team = Team::factory()->create([
        'plan_id' => $this->standard->id,
    ]);

    $period = createSubscriptionPeriod(
        $team,
        $this->standard,
        $now->copy()->subMonth(),
        $now,
    );

    $this->artisan('subscriptions:sync')
        ->assertSuccessful();

    expect($team->fresh()->plan_id)->toBe($this->free->id);
    expect($period->fresh()->status)->toBe('expired');
});

test('a future subscription is not activated before its start date', function () {
    $now = Carbon::parse('2027-01-15 12:00:00');

    Carbon::setTestNow($now);

    $team = Team::factory()->create([
        'plan_id' => $this->free->id,
    ]);

    $period = createSubscriptionPeriod(
        $team,
        $this->premium,
        $now->copy()->addDay(),
        $now->copy()->addMonth(),
    );

    $this->artisan('subscriptions:sync')
        ->assertSuccessful();

    expect($team->fresh()->plan_id)->toBe($this->free->id);
    expect($period->fresh()->status)->toBe('active');
});

test('atelier plan is never changed by subscription synchronization', function () {
    $now = Carbon::parse('2027-01-15 12:00:00');

    Carbon::setTestNow($now);

    $team = Team::factory()->create([
        'plan_id' => $this->atelier->id,
    ]);

    $period = createSubscriptionPeriod(
        $team,
        $this->standard,
        $now->copy()->subMonth(),
        $now,
    );

    $this->artisan('subscriptions:sync')
        ->assertSuccessful();

    expect($team->fresh()->plan_id)->toBe($this->atelier->id);

    // La formule Atelier reste protégée : même la période payante
    // associée n'est pas modifiée par cette synchronisation.
    expect($period->fresh()->status)->toBe('active');
});
