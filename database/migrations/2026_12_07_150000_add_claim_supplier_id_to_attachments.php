<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            if (! Schema::hasColumn('attachments', 'financial_claim_supplier_id')) {
                $table->foreignId('financial_claim_supplier_id')
                    ->nullable()
                    ->after('supplier_id')
                    ->constrained('financial_claim_suppliers')
                    ->nullOnDelete();
            }
        });

        $this->backfillClaimSupplierLines();
    }

    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            if (Schema::hasColumn('attachments', 'financial_claim_supplier_id')) {
                $table->dropConstrainedForeignId('financial_claim_supplier_id');
            }
        });
    }

    private function backfillClaimSupplierLines(): void
    {
        $lines = DB::table('financial_claim_suppliers')
            ->orderBy('financial_claim_id')
            ->orderBy('id')
            ->get(['id', 'financial_claim_id', 'supplier_id'])
            ->groupBy(fn ($row) => $row->financial_claim_id.'-'.$row->supplier_id);

        $files = DB::table('attachments')
            ->where('attachable_type', 'App\\Models\\FinancialClaim')
            ->whereIn('kind', ['invoice_copy', 'transfer'])
            ->whereNotNull('supplier_id')
            ->whereNull('financial_claim_supplier_id')
            ->orderBy('id')
            ->get(['id', 'attachable_id', 'supplier_id', 'kind']);

        $used = [];
        foreach ($files as $file) {
            $key = $file->attachable_id.'-'.$file->supplier_id;
            $kindKey = $key.'-'.$file->kind;
            $index = $used[$kindKey] ?? 0;
            $group = $lines->get($key, collect())->values();
            $line = $group->get($index) ?? $group->first();
            if (! $line) {
                continue;
            }
            DB::table('attachments')->where('id', $file->id)->update([
                'financial_claim_supplier_id' => $line->id,
            ]);
            $used[$kindKey] = $index + 1;
        }
    }
};
