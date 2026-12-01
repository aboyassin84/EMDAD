<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_claims', function (Blueprint $table) {
            $table->string('type')->default('invoices');
            $table->foreignId('treasury_deposit_id')->nullable()->constrained('treasury_deposits')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('financial_claims', function (Blueprint $table) {
            $table->dropConstrainedForeignId('treasury_deposit_id');
            $table->dropColumn('type');
        });
    }
};
