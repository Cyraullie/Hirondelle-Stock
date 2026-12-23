<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // Équipe et formule concernées
            $table->foreignId('team_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('plan_id')
                ->constrained()
                ->restrictOnDelete();

            // Utilisateur ayant lancé le paiement
            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // Montant en centimes (ex. 990 = 9.90 CHF)
            $table->unsignedInteger('amount');
            $table->char('currency', 3)->default('chf');

            // monthly ou yearly
            $table->string('billing_interval', 16);

            // Prestataire de paiement
            $table->string('provider', 32)->default('stripe');

            // Identifiants Stripe
            $table->string('stripe_checkout_session_id')
                ->nullable()
                ->unique();

            $table->string('stripe_payment_intent_id')
                ->nullable()
                ->unique();

            // pending, paid, failed, canceled, refunded
            $table->string('status', 24)->default('pending');

            $table->json('metadata')->nullable();

            $table->timestamp('paid_at')->nullable();

            $table->timestamps();

            $table->index(['team_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
