<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_subscriptions', function (Blueprint $table) {
            $table->id();

            // Équipe et formule souscrite
            $table->foreignId('team_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('plan_id')
                ->constrained()
                ->restrictOnDelete();

            // Un paiement ne peut activer qu'une seule période
            $table->foreignId('payment_id')
                ->unique()
                ->constrained('payments')
                ->restrictOnDelete();

            // monthly ou yearly
            $table->string('billing_interval', 16);

            // Période d'accès
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');

            // active ou expired
            $table->string('status', 24)->default('active');

            $table->timestamps();

            $table->index(['team_id', 'status']);
            $table->index(['status', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_subscriptions');
    }
};
