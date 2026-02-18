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
        Schema::create('product_sizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('size');           // "M", "38", "W32/L32"...
            $table->string('size_label')->nullable(); // "Medium", "Taille 38"...
            $table->integer('stock_quantity')->default(0);
            $table->integer('sort_order')->default(0); // pour afficher dans le bon ordre
            $table->timestamps();
            $table->unique(['product_id', 'size']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_sizes');
    }
};
