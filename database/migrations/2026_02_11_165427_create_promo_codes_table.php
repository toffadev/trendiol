<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type'); // 'percentage' ou 'fixed'
            $table->decimal('value', 10, 2); // Valeur de la réduction (pourcentage ou montant fixe)
            $table->decimal('min_purchase', 10, 2)->nullable(); // Montant minimum d'achat requis
            $table->integer('max_uses')->nullable(); // Nombre maximum d'utilisations
            $table->integer('used_count')->default(0); // Nombre de fois que le code a été utilisé
            $table->timestamp('start_date')->nullable(); // Date de début de validité
            $table->timestamp('end_date')->nullable(); // Date de fin de validité
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promo_codes');
    }
};
