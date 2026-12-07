-- CLM-2026-0013 / فاتورة EMD-2026-0004
-- 8 شاشات: من 4300 (إجمالي 34400) إلى 7250 (إجمالي 58000)
-- فرق 23600 — اسم الصنف: شاشة 75 بوصة TCL V6D

UPDATE items
SET name = 'شاشة 75 بوصة TCL V6D',
    updated_at = NOW()
WHERE name = 'شاشة نيكاي Qled 75';

UPDATE purchase_invoice_items li
JOIN purchase_invoices i ON i.id = li.purchase_invoice_id
JOIN financial_claims c ON c.id = i.financial_claim_id
SET
  li.unit_cost = 7250.000,
  li.unit_after_profit = ROUND(7250 * (1 + li.profit_percent / 100), 3),
  li.line_cost = 58000.000,
  li.line_profit = ROUND(58000 * (li.profit_percent / 100), 3),
  li.line_after_profit = ROUND(58000 * (1 + li.profit_percent / 100), 3),
  li.updated_at = NOW()
WHERE c.number = 'CLM-2026-0013'
  AND li.quantity = 8
  AND li.unit_cost = 4300
  AND li.line_cost = 34400;

UPDATE purchase_invoices i
JOIN financial_claims c ON c.id = i.financial_claim_id
JOIN (
  SELECT purchase_invoice_id,
         ROUND(SUM(line_cost), 3) AS cost,
         ROUND(SUM(line_profit), 3) AS profit,
         ROUND(SUM(line_after_profit), 3) AS after_amt
  FROM purchase_invoice_items
  GROUP BY purchase_invoice_id
) t ON t.purchase_invoice_id = i.id
SET
  i.total_cost = t.cost,
  i.total_profit = t.profit,
  i.total_after_profit = t.after_amt,
  i.profit_percent = ROUND(t.profit / NULLIF(t.cost, 0) * 100, 3),
  i.updated_at = NOW()
WHERE c.number = 'CLM-2026-0013';

UPDATE financial_claim_suppliers s
JOIN financial_claims c ON c.id = s.financial_claim_id
SET s.amount = s.amount + 23600,
    s.updated_at = NOW()
WHERE c.number = 'CLM-2026-0013';

UPDATE financial_claims
SET total_cost = total_cost + 23600,
    total_after_profit = total_after_profit + 23600,
    received_amount = IF(received_amount IS NULL, NULL, received_amount + 23600),
    updated_at = NOW()
WHERE number = 'CLM-2026-0013';

-- تحقق
SELECT c.number, c.total_cost AS claim_total, c.received_amount,
       i.number AS invoice, i.total_cost AS invoice_total,
       it.name, li.quantity, li.unit_cost, li.line_cost
FROM financial_claims c
JOIN purchase_invoices i ON i.financial_claim_id = c.id
JOIN purchase_invoice_items li ON li.purchase_invoice_id = i.id
JOIN items it ON it.id = li.item_id
WHERE c.number = 'CLM-2026-0013'
  AND li.quantity = 8;
