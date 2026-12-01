<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Project;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoInvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $userId = User::query()->value('id');
        $project = Project::query()->first();
        $supplier = Supplier::query()->first();
        $item = Item::query()->first();

        if (! $project || ! $supplier || ! $item) {
            return;
        }

        $invoice = PurchaseInvoice::create([
            'number' => PurchaseInvoice::nextNumber(),
            'invoice_date' => now()->toDateString(),
            'project_id' => $project->id,
            'supplier_id' => $supplier->id,
            'notes' => 'فاتورة تجريبية ثانية',
            'payment_status' => 'unpaid',
            'created_by' => $userId,
        ]);

        $computed = PurchaseInvoiceItem::compute(20, 50, 10);
        $invoice->items()->create(['item_id' => $item->id, ...$computed]);
        $invoice->load('items');
        $invoice->recalculateTotals();
        $invoice->save();
    }
}
