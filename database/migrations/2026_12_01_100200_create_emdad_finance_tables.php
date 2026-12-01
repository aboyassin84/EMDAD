<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('invoice_date');
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->decimal('total_cost', 15, 3)->default(0);
            $table->decimal('total_profit', 15, 3)->default(0);
            $table->decimal('total_after_profit', 15, 3)->default(0);
            $table->decimal('profit_percent', 8, 3)->default(0);
            $table->string('payment_status')->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_cost', 15, 3);
            $table->decimal('profit_percent', 8, 3);
            $table->decimal('unit_after_profit', 15, 3);
            $table->decimal('line_cost', 15, 3);
            $table->decimal('line_profit', 15, 3);
            $table->decimal('line_after_profit', 15, 3);
            $table->timestamps();
        });

        Schema::create('financial_claims', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('claim_date');
            $table->text('notes')->nullable();
            $table->string('status')->default('issued');
            $table->decimal('total_cost', 15, 3)->default(0);
            $table->decimal('total_profit', 15, 3)->default(0);
            $table->decimal('total_after_profit', 15, 3)->default(0);
            $table->timestamp('settled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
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

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('treasury_deposits');
        Schema::dropIfExists('financial_claim_invoices');
        Schema::dropIfExists('financial_claims');
        Schema::dropIfExists('purchase_invoice_items');
        Schema::dropIfExists('purchase_invoices');
    }
};
