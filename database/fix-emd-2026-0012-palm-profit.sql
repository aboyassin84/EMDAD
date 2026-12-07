-- تصحيح نسبة ربح «نخل أريكا صناعي» في EMD-2026-0012 من 450% إلى 45%
-- أصل الفاتورة 107,590 لا يتغير

START TRANSACTION;

SELECT i.id, i.number, i.total_cost, i.total_profit, i.total_after_profit, i.profit_percent
FROM purchase_invoices i
WHERE i.number = 'EMD-2026-0012' AND i.deleted_at IS NULL;

SELECT li.id, it.name, li.quantity, li.unit_cost, li.profit_percent,
       li.unit_after_profit, li.line_cost, li.line_profit, li.line_after_profit
FROM purchase_invoice_items li
JOIN purchase_invoices i ON i.id = li.purchase_invoice_id
JOIN items it ON it.id = li.item_id
WHERE i.number = 'EMD-2026-0012'
  AND i.deleted_at IS NULL
  AND li.profit_percent = 450.000
  AND li.unit_cost = 450.000
  AND li.line_cost = 2250.000;

UPDATE purchase_invoice_items li
JOIN purchase_invoices i ON i.id = li.purchase_invoice_id
SET
    li.profit_percent = 45.000,
    li.unit_after_profit = 652.500,
    li.line_profit = 1012.500,
    li.line_after_profit = 3262.500,
    li.updated_at = NOW()
WHERE i.number = 'EMD-2026-0012'
  AND i.deleted_at IS NULL
  AND li.profit_percent = 450.000
  AND li.unit_cost = 450.000
  AND li.line_cost = 2250.000;

UPDATE purchase_invoices
SET
    total_profit = 49293.000,
    total_after_profit = 156883.000,
    profit_percent = 45.000,
    updated_at = NOW()
WHERE number = 'EMD-2026-0012'
  AND deleted_at IS NULL
  AND total_cost = 107590.000
  AND profit_percent = 53.319;

SELECT i.id, i.number, i.total_cost, i.total_profit, i.total_after_profit, i.profit_percent
FROM purchase_invoices i
WHERE i.number = 'EMD-2026-0012' AND i.deleted_at IS NULL;

SELECT li.id, it.name, li.profit_percent, li.unit_after_profit, li.line_cost, li.line_profit, li.line_after_profit
FROM purchase_invoice_items li
JOIN purchase_invoices i ON i.id = li.purchase_invoice_id
JOIN items it ON it.id = li.item_id
WHERE i.number = 'EMD-2026-0012'
  AND i.deleted_at IS NULL
  AND li.line_cost = 2250.000;

-- بعد المراجعة: COMMIT;
-- لو النتيجة غلط: ROLLBACK;
