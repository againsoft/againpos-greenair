<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('as_cash_book_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('business_id');
            $table->enum('transaction_type', ['income', 'expense']);
            $table->string('name', 191);
            $table->timestamps();

            $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
            $table->index(['business_id', 'transaction_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('as_cash_book_categories');
    }
};
