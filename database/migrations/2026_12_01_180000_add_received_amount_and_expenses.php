<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_claims', function (Blueprint $table) {
            $table->decimal('received_amount', 15, 3)->nullable();
        });

        Schema::create('general_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('expense_date');
            $table->string('title');
            $table->decimal('amount', 15, 3);
            $table->text('notes')->nullable();
            $table->string('payment_status')->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('financial_claim_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('general_expense_id')->constrained()->restrictOnDelete();
            $table->decimal('frozen_amount', 15, 3);
            $table->timestamps();
            $table->unique(['financial_claim_id', 'general_expense_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_claim_expenses');
        Schema::dropIfExists('general_expenses');
        Schema::table('financial_claims', function (Blueprint $table) {
            $table->dropColumn('received_amount');
        });
    }
};
