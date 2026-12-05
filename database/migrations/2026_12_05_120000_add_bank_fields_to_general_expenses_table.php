<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('general_expenses', function (Blueprint $table) {
            $table->string('beneficiary_name')->nullable()->after('notes');
            $table->string('bank_name')->nullable()->after('beneficiary_name');
            $table->string('account_number')->nullable()->after('bank_name');
        });
    }

    public function down(): void
    {
        Schema::table('general_expenses', function (Blueprint $table) {
            $table->dropColumn(['beneficiary_name', 'bank_name', 'account_number']);
        });
    }
};
