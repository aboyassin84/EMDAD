<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sequence')->default(1);
            $table->timestamp('printed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['purchase_invoice_id', 'sequence']);
        });

        Schema::create('invoice_handover_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_handover_id')->constrained('invoice_handovers')->cascadeOnDelete();
            $table->foreignId('purchase_invoice_item_id')->unique()->constrained('purchase_invoice_items')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_handover_items');
        Schema::dropIfExists('invoice_handovers');
    }
};
