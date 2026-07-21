<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('as_payroll', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('business_id');
            $table->unsignedBigInteger('staff_id');
            $table->date('payroll_month');
            $table->decimal('basic_salary', 20, 4)->default(0);
            $table->decimal('allowance', 20, 4)->default(0);
            $table->decimal('deduction', 20, 4)->default(0);
            $table->decimal('advance_adjustment', 20, 4)->default(0);
            $table->decimal('net_salary', 20, 4)->default(0);
            $table->enum('payment_status', ['paid', 'unpaid'])->default('unpaid');
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
            $table->foreign('staff_id')->references('id')->on('as_staff')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->index(['business_id', 'staff_id']);
            $table->unique(['business_id', 'staff_id', 'payroll_month'], 'as_payroll_business_staff_month_unique');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('as_payroll');
    }
};
