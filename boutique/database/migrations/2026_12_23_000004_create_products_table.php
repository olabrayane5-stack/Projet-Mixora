<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->unsignedInteger('price');
            $table->unsignedInteger('old_price')->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->string('unit', 30)->default('pièce');
            $table->text('description')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_new')->default(false);
            $table->timestamps();

            $table->index(['is_visible', 'is_new']);
            $table->index(['category_id', 'is_visible']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
