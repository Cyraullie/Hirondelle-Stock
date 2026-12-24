<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Plan;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Stripe\StripeClient;
use Throwable;

class SubscriptionCheckoutController extends Controller
{
    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'billing_interval' => ['required', 'in:monthly,yearly'],
        ]);

        $team = $request->user()->currentTeam;

        abort_unless($team, 403, 'Aucune équipe active.');

        $plan = Plan::query()
            ->whereKey($validated['plan_id'])
            ->where('is_active', true)
            ->where('is_public', true)
            ->firstOrFail();

        $amount = match ($validated['billing_interval']) {
            'monthly' => $plan->monthly_price_cents,
            'yearly' => $plan->yearly_price_cents,
        };

        abort_if(! $amount || $amount <= 0, 422, 'Cette formule ne peut pas être achetée.');

        $payment = DB::transaction(fn () => Payment::create([
            'team_id' => $team->id,
            'plan_id' => $plan->id,
            'user_id' => $request->user()->id,
            'amount' => $amount,
            'currency' => 'chf',
            'billing_interval' => $validated['billing_interval'],
            'provider' => 'stripe',
            'status' => 'pending',
        ]));

        try {
            $stripe = new StripeClient(config('services.stripe.secret'));

            $session = $stripe->checkout->sessions->create([
                'mode' => 'payment',
                'customer_email' => $request->user()->email,
                'client_reference_id' => (string) $payment->id,
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => 'chf',
                        'unit_amount' => $amount,
                        'product_data' => [
                            'name' => "Hirondelle Stock - {$plan->name}",
                            'description' => $validated['billing_interval'] === 'yearly'
                                ? 'Abonnement annuel'
                                : 'Abonnement mensuel',
                        ],
                    ],
                ]],
                'metadata' => [
                    'payment_id' => (string) $payment->id,
                    'team_id' => (string) $team->id,
                    'plan_id' => (string) $plan->id,
                    'billing_interval' => $validated['billing_interval'],
                ],
                'success_url' => route('subscription.success')
                    . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('subscription.index'),
            ]);

            $payment->update([
                'stripe_checkout_session_id' => $session->id,
            ]);

            if ($request->header('X-Inertia')) {
                return response('', 409)
                    ->header('X-Inertia-Location', $session->url);
            }

            return redirect()->away($session->url);
        } catch (Throwable $exception) {
            report($exception);

            $payment->update(['status' => 'failed']);

            return redirect()
                ->route('subscription.index')
                ->withErrors([
                    'checkout' => 'Impossible de démarrer le paiement. Veuillez réessayer.',
                ]);
        }
    }
}
