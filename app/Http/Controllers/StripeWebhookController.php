<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Team;
use App\Models\TeamSubscription;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Throwable;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function handle(Request $request): Response
    {
        $webhookSecret = config('services.stripe.webhook_secret');

        abort_unless($webhookSecret, 500, 'Secret webhook Stripe non configuré.');

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $webhookSecret,
            );
        } catch (UnexpectedValueException | SignatureVerificationException $exception) {
            report($exception);

            abort(400, 'Signature Stripe invalide.');
        }

        $session = $event->data->object;

        try {
            match ($event->type) {
                'checkout.session.completed',
                'checkout.session.async_payment_succeeded' => $this->handleSuccessfulPayment($session),

                'checkout.session.async_payment_failed' => $this->handleFailedPayment($session),

                default => null,
            };
        } catch (Throwable $exception) {
            report($exception);

            // Une erreur serveur doit permettre à Stripe de réessayer.
            return response('Erreur lors du traitement du webhook.', 500);
        }

        return response('Webhook reçu.', 200);
    }

    private function handleSuccessfulPayment(object $session): void
    {
        // Ne jamais activer un abonnement tant que Stripe ne confirme
        // pas que le paiement est effectivement payé.
        if (($session->payment_status ?? null) !== 'paid') {
            return;
        }

        $paymentId = $session->metadata->payment_id ?? null;

        if (! $paymentId) {
            return;
        }

        DB::transaction(function () use ($session, $paymentId): void {
            $payment = Payment::query()
                ->whereKey($paymentId)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                return;
            }

            // Protection contre les notifications répétées de Stripe.
            if ($payment->status === 'paid') {
                return;
            }

            // Vérification de la correspondance entre le paiement
            // enregistré et la session Stripe.
            if (
                $payment->stripe_checkout_session_id !== $session->id
                || (string) $payment->team_id !== (string) ($session->metadata->team_id ?? '')
                || (string) $payment->plan_id !== (string) ($session->metadata->plan_id ?? '')
                || $payment->billing_interval !== ($session->metadata->billing_interval ?? null)
                || (string) $payment->id !== (string) ($session->client_reference_id ?? '')
                || (int) ($session->amount_total ?? -1) !== $payment->amount
                || strtolower((string) ($session->currency ?? '')) !== $payment->currency
            ) {
                throw new \RuntimeException('Les informations du paiement Stripe ne correspondent pas.');
            }

            $team = Team::withTrashed()
                ->whereKey($payment->team_id)
                ->lockForUpdate()
                ->firstOrFail();

            $plan = $payment->plan;

            if (! $plan || ! $plan->is_active || ! $plan->is_public) {
                throw new \RuntimeException('La formule associée au paiement n’est plus disponible.');
            }

            $paymentIntent = $session->payment_intent ?? null;

            $payment->update([
                'status' => 'paid',
                'stripe_payment_intent_id' => is_string($paymentIntent)
                    ? $paymentIntent
                    : ($paymentIntent->id ?? null),
                'paid_at' => now(),
            ]);

            // La nouvelle période commence après la dernière période
            // active ou déjà programmée pour cette équipe.
            $latestSubscription = TeamSubscription::query()
                ->where('team_id', $team->id)
                ->where('status', 'active')
                ->where('ends_at', '>', now())
                ->orderByDesc('ends_at')
                ->lockForUpdate()
                ->first();

            $startsAt = now();

            if ($latestSubscription) {
                $startsAt = $latestSubscription->ends_at->copy();
            }

            $endsAt = match ($payment->billing_interval) {
                'monthly' => $startsAt->copy()->addMonth(),
                'yearly' => $startsAt->copy()->addYear(),
                default => throw new \RuntimeException('Durée d’abonnement invalide.'),
            };

            TeamSubscription::create([
                'team_id' => $team->id,
                'plan_id' => $plan->id,
                'payment_id' => $payment->id,
                'billing_interval' => $payment->billing_interval,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'active',
            ]);

            // Si la période commence maintenant, on active la formule.
            // Sinon, l'équipe conserve sa formule actuelle jusqu'à l'échéance.
            if ($startsAt->lessThanOrEqualTo(now())) {
                $team->update([
                    'plan_id' => $plan->id,
                ]);
            }
        });
    }

    private function handleFailedPayment(object $session): void
    {
        $paymentId = $session->metadata->payment_id ?? null;

        if (! $paymentId) {
            return;
        }

        Payment::query()
            ->whereKey($paymentId)
            ->where('stripe_checkout_session_id', $session->id)
            ->where('status', 'pending')
            ->update([
                'status' => 'failed',
            ]);
    }
}