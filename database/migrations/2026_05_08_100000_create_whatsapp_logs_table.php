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
        Schema::create('whatsapp_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id')->index();
            $table->unsignedInteger('invoice_id')->comment('transactions.id for sell invoice');
            $table->unsignedInteger('customer_id')->nullable()->comment('contacts.id');
            $table->string('phone', 32);
            $table->text('message');
            $table->string('status', 16)->comment('sent or failed');
            $table->text('response')->nullable();
            $table->dateTime('created_at');
            $table->index(['business_id', 'invoice_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_logs');
    }
};
