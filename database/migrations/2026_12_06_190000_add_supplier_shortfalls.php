<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_shortfalls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_claim_id')->constrained('financial_claims')->restrictOnDelete();
            $table->foreignId('source_invoice_id')->constrained('purchase_invoices')->cascadeOnDelete();
            $table->decimal('amount', 15, 3);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['source_invoice_id', 'supplier_id']);
        });

        Schema::table('financial_claim_suppliers', function (Blueprint $table) {
            $table->boolean('is_completion')->default(false)->after('credit_applied');
            $table->foreignId('supplier_shortfall_id')->nullable()->after('is_completion')->constrained('supplier_shortfalls')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('financial_claim_suppliers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_shortfall_id');
            $table->dropColumn('is_completion');
        });
        Schema::dropIfExists('supplier_shortfalls');
    }
};
