<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carton_stocks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('carton_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('color_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('size_id')
                ->constrained()
                ->restrictOnDelete();

            $table->unsignedInteger('quantity')->default(0);

            $table->timestamps();

            $table->unique(
                ['carton_id', 'color_id', 'size_id'],
                'carton_stock_combination_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carton_stocks');
    }
};
