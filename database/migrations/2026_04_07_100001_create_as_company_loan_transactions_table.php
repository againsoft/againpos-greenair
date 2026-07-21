<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('as_company_loan_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('business_id');
            $table->unsignedBigInteger('company_loan_id');
            $table->enum('transaction_type', ['loan', 'repay']);
            $table->decimal('amount', 20, 4);
            $table->text('note')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
            $table->foreign('company_loan_id')->references('id')->on('as_company_loans')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->index(['business_id', 'company_loan_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('as_company_loan_transactions');
    }
};

