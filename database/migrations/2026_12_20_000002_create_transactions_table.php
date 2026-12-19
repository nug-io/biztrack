<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->enum('type', ['sale', 'stock_purchase', 'operational', 'other']);
            $table->enum('category', ['sale', 'stock_purchase', 'operational', 'other']);
            $table->string('item_name', 255);
            $table->unsignedBigInteger('cost_price')->nullable();
            $table->unsignedBigInteger('selling_price')->nullable();
            $table->unsignedBigInteger('amount')->nullable();
            $table->timestamps();

            $table->index(['date', 'type']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};