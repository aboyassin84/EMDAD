<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PurchaseInvoiceController;
use App\Http\Controllers\QuickStoreController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TreasuryController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/print', [DashboardController::class, 'print'])->name('dashboard.print');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('projects', ProjectController::class)->except(['show', 'create', 'edit']);
    Route::post('/projects/{project}/attachments', [ProjectController::class, 'storeAttachments'])->name('projects.attachments.store');
    Route::delete('/projects/{project}/attachments/{attachment}', [ProjectController::class, 'destroyAttachment'])->name('projects.attachments.destroy');
    Route::get('/projects/{project}/attachments/{attachment}', [ProjectController::class, 'downloadAttachment'])->name('projects.attachments.download');
    Route::get('/suppliers/duplicates', [SupplierController::class, 'duplicates'])->name('suppliers.duplicates');
    Route::resource('suppliers', SupplierController::class)->except(['show', 'create', 'edit']);
    Route::get('/suppliers/{supplier}/purchases', [SupplierController::class, 'purchases'])->name('suppliers.purchases');
    Route::resource('categories', CategoryController::class)->except(['show', 'create', 'edit']);
    Route::resource('items', ItemController::class)->except(['show', 'create', 'edit']);
    Route::get('/items/{item}/prices', [ItemController::class, 'prices'])->name('items.prices');

    Route::post('/quick/suppliers', [QuickStoreController::class, 'supplier'])->name('quick.suppliers');
    Route::post('/quick/categories', [QuickStoreController::class, 'category'])->name('quick.categories');
    Route::post('/quick/items', [QuickStoreController::class, 'item'])->name('quick.items');

    Route::get('/invoices/pending-handovers', [PurchaseInvoiceController::class, 'pendingHandovers'])->name('invoices.handovers.pending');
    Route::get('/invoices/{invoice}/print', [PurchaseInvoiceController::class, 'print'])->name('invoices.print');
    Route::get('/invoices/{invoice}/handover', [PurchaseInvoiceController::class, 'handover'])->name('invoices.handover');
    Route::get('/invoices/{invoice}/handover-all', [PurchaseInvoiceController::class, 'previewHandover'])->name('invoices.handover.all');
    Route::post('/invoices/{invoice}/handovers', [PurchaseInvoiceController::class, 'storeHandover'])->name('invoices.handovers.store');
    Route::get('/invoices/{invoice}/handovers/{handover}', [PurchaseInvoiceController::class, 'showHandover'])->name('invoices.handovers.show');
    Route::get('/invoices/{invoice}/return-handover', [PurchaseInvoiceController::class, 'returnHandover'])->name('invoices.return-handover');
    Route::post('/invoices/{invoice}/returns', [PurchaseInvoiceController::class, 'storeReturn'])->name('invoices.returns.store');
    Route::delete('/invoices/{invoice}/attachments/{attachment}', [PurchaseInvoiceController::class, 'destroyAttachment'])->name('invoices.attachments.destroy');
    Route::get('/invoices/{invoice}/attachments/{attachment}', [PurchaseInvoiceController::class, 'downloadAttachment'])->name('invoices.attachments.download');
    Route::resource('invoices', PurchaseInvoiceController::class);

    Route::get('/claims/documents', [ClaimController::class, 'pendingDocuments'])->name('claims.documents.index');
    Route::get('/claims/{claim}/documents', [ClaimController::class, 'documents'])->name('claims.documents');
    Route::get('/claims/{claim}/print', [ClaimController::class, 'print'])->name('claims.print');
    Route::post('/claims/{claim}/settle', [ClaimController::class, 'settle'])->name('claims.settle');
    Route::post('/claims/{claim}/unsettle', [ClaimController::class, 'unsettle'])->name('claims.unsettle');
    Route::put('/claims/{claim}/suppliers', [ClaimController::class, 'updateSuppliers'])->name('claims.suppliers.update');
    Route::delete('/claims/{claim}/suppliers/{supplierLine}', [ClaimController::class, 'destroySupplier'])->name('claims.suppliers.destroy');
    Route::put('/claims/{claim}/expenses', [ClaimController::class, 'updateExpenses'])->name('claims.expenses.update');
    Route::delete('/claims/{claim}/expenses/{expenseLine}', [ClaimController::class, 'destroyExpense'])->name('claims.expenses.destroy');
    Route::post('/claims/{claim}/attachments', [ClaimController::class, 'storeAttachments'])->name('claims.attachments.store');
    Route::delete('/claims/{claim}/attachments/{attachment}', [ClaimController::class, 'destroyAttachment'])->name('claims.attachments.destroy');
    Route::get('/claims/{claim}/attachments/{attachment}/open', [ClaimController::class, 'printAttachment'])->name('claims.attachments.print');
    Route::get('/claims/{claim}/attachments/{attachment}/file', [ClaimController::class, 'inlineAttachment'])->name('claims.attachments.file');
    Route::get('/claims/{claim}/attachments/{attachment}', [ClaimController::class, 'downloadAttachment'])->name('claims.attachments.download');
    Route::resource('claims', ClaimController::class)->except(['edit', 'update']);

    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/expenses/print', [ExpenseController::class, 'print'])->name('expenses.print');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::post('/expenses/{expense}/pay', [ExpenseController::class, 'pay'])->name('expenses.pay');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
    Route::get('/expenses/{expense}/attachments/{attachment}', [ExpenseController::class, 'downloadAttachment'])->name('expenses.attachments.download');

    Route::get('/treasury', [TreasuryController::class, 'index'])->name('treasury.index');
    Route::get('/treasury/movements/print', [TreasuryController::class, 'movementsPrint'])->name('treasury.movements.print');
    Route::post('/treasury', [TreasuryController::class, 'store'])->name('treasury.store');
    Route::delete('/treasury/{deposit}', [TreasuryController::class, 'destroy'])->name('treasury.destroy');
    Route::delete('/treasury/{deposit}/attachments/{attachment}', [TreasuryController::class, 'destroyAttachment'])->name('treasury.attachments.destroy');
    Route::get('/treasury/{deposit}/attachments/{attachment}', [TreasuryController::class, 'downloadAttachment'])->name('treasury.attachments.download');

    Route::get('/reports/item-profit', [ReportController::class, 'itemProfit'])->name('reports.item-profit');
    Route::get('/reports/item-profit/print', [ReportController::class, 'itemProfitPrint'])->name('reports.item-profit.print');
    Route::get('/reports/invoice-profit', [ReportController::class, 'invoiceProfit'])->name('reports.invoice-profit');
    Route::get('/reports/invoice-profit/print', [ReportController::class, 'invoiceProfitPrint'])->name('reports.invoice-profit.print');
    Route::match(['get', 'post'], '/reports/selected', [ReportController::class, 'selected'])->name('reports.selected');
    Route::get('/reports/invoices', [ReportController::class, 'invoices'])->name('reports.invoices');
    Route::get('/reports/item-balances', [ReportController::class, 'itemBalances'])->name('reports.item-balances');
    Route::get('/reports/item-balances/print', [ReportController::class, 'itemBalancesPrint'])->name('reports.item-balances.print');
    Route::get('/reports/item-prices', [ReportController::class, 'itemPrices'])->name('reports.item-prices');
    Route::get('/reports/item-prices/print', [ReportController::class, 'itemPricesPrint'])->name('reports.item-prices.print');
    Route::get('/attachments/{attachment}/preview', [ReportController::class, 'previewAttachment'])->name('attachments.preview');
    Route::get('/reports/project', [ReportController::class, 'project'])->name('reports.project');
    Route::get('/reports/project/print', [ReportController::class, 'projectPrint'])->name('reports.project.print');
    Route::get('/reports/project/print-summary', [ReportController::class, 'projectSummaryPrint'])->name('reports.project.print-summary');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users/{id}/status', [UserController::class, 'updateStatus'])->name('users.updateStatus');

    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
    Route::get('/permissions/user/{user}', [PermissionController::class, 'getUserPermissions'])->name('permissions.user');
    Route::put('/permissions/user/{user}', [PermissionController::class, 'updateUserPermissions'])->name('permissions.update-user');
});

require __DIR__.'/auth.php';
