-- CLM-2026-0010 / فاتورة EMD-2026-0003
-- شركة العام الأبيض: سطر الشاشات من 7150 إلى 10125 (فرق +2975)
-- حسب فاتورة General White 17604:
-- 1) شاشة سامسونغ 55 سمارت     1 × 2075 = 2075
-- 2) ثلاجة مكتبية بيلا 90 لتر     1 ×  900 =  900  (تبقى كما هي)
-- 3) شاشة هايسنس 55 A6q         1 × 2950 = 2950  (سطر جديد)
-- 4) شاشة هايسنس 43 A4Q         2 × 2100 = 4200  (بدل سامسونغ 43)

-- 1) سامسونغ 55: من قطعتين إلى قطعة واحدة
UPDATE purchase_invoice_items li
JOIN items it ON it.id = li.item_id
JOIN purchase_invoices i ON i.id = li.purchase_invoice_id
JOIN financial_claims c ON c.id = i.financial_claim_id
SET
  li.quantity = 1.000,
  li.unit_after_profit = ROUND(li.unit_cost * (1 + li.profit_percent / 100), 3),
  li.line_cost = 2075.000,
  li.line_profit = ROUND(2075 * (li.profit_percent / 100), 3),
  li.line_after_profit = ROUND(2075 * (1 + li.profit_percent / 100), 3),
  li.updated_at = NOW()
WHERE c.number = 'CLM-2026-0010'
  AND it.name = 'شاشة سامسونغ 55 سمارت'
  AND li.quantity = 2
  AND li.unit_cost = 2075
  AND li.line_cost = 4150;

-- 2) سامسونغ 43 ← هايسنس 43 A4Q بقطعتين × 2100
UPDATE purchase_invoice_items li
JOIN items it ON it.id = li.item_id
JOIN purchase_invoices i ON i.id = li.purchase_invoice_id
JOIN financial_claims c ON c.id = i.financial_claim_id
JOIN items neu ON neu.name = 'شاشة هايسنس 43 A4Q'
SET
  li.item_id = neu.id,
  li.unit_cost = 2100.000,
  li.unit_after_profit = ROUND(2100 * (1 + li.profit_percent / 100), 3),
  li.line_cost = 4200.000,
  li.line_profit = ROUND(4200 * (li.profit_percent / 100), 3),
  li.line_after_profit = ROUND(4200 * (1 + li.profit_percent / 100), 3),
  li.updated_at = NOW()
WHERE c.number = 'CLM-2026-0010'
  AND it.name = 'شاشة سامسونغ 43'
  AND li.quantity = 2
  AND li.unit_cost = 1050
  AND li.line_cost = 2100;

-- 3) إضافة شاشة هايسنس 55 A6q
INSERT INTO purchase_invoice_items
  (purchase_invoice_id, item_id, supplier_id, quantity, unit_cost, profit_percent,
   unit_after_profit, line_cost, line_profit, line_after_profit, created_at, updated_at)
SELECT
  i.id,
  it.id,
  1,
  1.000,
  2950.000,
  45.000,
  ROUND(2950 * 1.45, 3),
  2950.000,
  ROUND(2950 * 0.45, 3),
  ROUND(2950 * 1.45, 3),
  NOW(),
  NOW()
FROM purchase_invoices i
JOIN financial_claims c ON c.id = i.financial_claim_id
JOIN items it ON it.name = 'شاشة هايسنس 55 A6q'
WHERE c.number = 'CLM-2026-0010'
  AND NOT EXISTS (
    SELECT 1
    FROM purchase_invoice_items x
    WHERE x.purchase_invoice_id = i.id
      AND x.item_id = it.id
      AND x.unit_cost = 2950
  );

-- 4) إعادة احتساب إجمالي الفاتورة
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
WHERE c.number = 'CLM-2026-0010';

-- 5) سطر المطالبة «شاشات» 7150 → 10125
UPDATE financial_claim_suppliers s
JOIN financial_claims c ON c.id = s.financial_claim_id
SET s.amount = 10125.000,
    s.updated_at = NOW()
WHERE c.number = 'CLM-2026-0010'
  AND s.supplier_id = 1
  AND s.amount = 7150
  AND (s.description = 'شاشات' OR s.description LIKE '%شاشات%');

-- 6) إجمالي المطالبة +2975
UPDATE financial_claims
SET total_cost = total_cost + 2975,
    total_after_profit = total_after_profit + 2975,
    received_amount = IF(received_amount IS NULL, NULL, received_amount + 2975),
    updated_at = NOW()
WHERE number = 'CLM-2026-0010';

-- تحقق: المطلوب 10125 للأصناف الأربعة، والمطالبة والفاتورة 97255
SELECT c.number, c.total_cost AS claim_total, i.number AS invoice, i.total_cost AS invoice_total
FROM financial_claims c
JOIN purchase_invoices i ON i.financial_claim_id = c.id
WHERE c.number = 'CLM-2026-0010';

SELECT it.name, li.quantity, li.unit_cost, li.line_cost
FROM purchase_invoice_items li
JOIN items it ON it.id = li.item_id
JOIN purchase_invoices i ON i.id = li.purchase_invoice_id
JOIN financial_claims c ON c.id = i.financial_claim_id
WHERE c.number = 'CLM-2026-0010'
  AND li.supplier_id = 1
ORDER BY li.id;
