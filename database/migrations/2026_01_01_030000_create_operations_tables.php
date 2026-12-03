<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_deposits', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->decimal('amount', 15, 3);
            $table->date('deposit_date');
            $table->string('description');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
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

        Schema::create('financial_claims', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('type')->default('suppliers');
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('related_claim_id')->nullable()->constrained('financial_claims')->nullOnDelete();
            $table->date('claim_date');
            $table->text('notes')->nullable();
            $table->string('status')->default('issued');
            $table->decimal('total_cost', 15, 3)->default(0);
            $table->decimal('total_profit', 15, 3)->default(0);
            $table->decimal('total_after_profit', 15, 3)->default(0);
            $table->decimal('received_amount', 15, 3)->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->foreignId('treasury_deposit_id')->nullable()->constrained('treasury_deposits')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('invoice_date');
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('financial_claim_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->decimal('total_cost', 15, 3)->default(0);
            $table->decimal('total_profit', 15, 3)->default(0);
            $table->decimal('total_after_profit', 15, 3)->default(0);
            $table->decimal('profit_percent', 8, 3)->default(0);
            $table->decimal('credit_applied', 15, 3)->default(0);
            $table->string('payment_status')->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('handed_over_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_cost', 15, 3);
            $table->decimal('profit_percent', 8, 3);
            $table->decimal('unit_after_profit', 15, 3);
            $table->decimal('line_cost', 15, 3);
            $table->decimal('line_profit', 15, 3);
            $table->decimal('line_after_profit', 15, 3);
            $table->timestamps();
        });

        Schema::create('financial_claim_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_invoice_id')->constrained()->restrictOnDelete();
            $table->decimal('frozen_total_cost', 15, 3);
            $table->decimal('frozen_total_profit', 15, 3);
            $table->decimal('frozen_total_after_profit', 15, 3);
            $table->timestamps();
            $table->unique(['financial_claim_id', 'purchase_invoice_id']);
        });

        Schema::create('financial_claim_suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->string('supplier_name');
            $table->string('beneficiary_name')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('description')->nullable();
            $table->decimal('amount', 15, 3);
            $table->decimal('credit_applied', 15, 3)->default(0);
            $table->timestamps();
        });

        Schema::create('financial_claim_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_claim_id')->constrained()->cascadeOnDelete();
            $table->foreignId('general_expense_id')->constrained()->restrictOnDelete();
            $table->decimal('frozen_amount', 15, 3);
            $table->decimal('profit_percent', 8, 3)->default(0);
            $table->decimal('frozen_profit', 15, 3)->default(0);
            $table->decimal('frozen_after', 15, 3)->default(0);
            $table->timestamps();
            $table->unique(['financial_claim_id', 'general_expense_id']);
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('kind')->default('general');
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('supplier_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('purchase_invoice_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_cost', 15, 3);
            $table->decimal('amount', 15, 3);
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_returns');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('financial_claim_expenses');
        Schema::dropIfExists('financial_claim_suppliers');
        Schema::dropIfExists('financial_claim_invoices');
        Schema::dropIfExists('purchase_invoice_items');
        Schema::dropIfExists('purchase_invoices');
        Schema::dropIfExists('financial_claims');
        Schema::dropIfExists('general_expenses');
        Schema::dropIfExists('treasury_deposits');
    }
};
