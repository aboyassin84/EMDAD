-- CLM-2026-0007: إضافة الجودة للستائر بقيمة 226150
-- الإجمالي المتوقع: 301000 + 226150 = 527150
-- نفّذ مرة واحدة. الفاتورة تبقى 301000 حتى تضيف أصناف الجودة يدوياً.

INSERT INTO financial_claim_suppliers
  (financial_claim_id, supplier_id, supplier_name, beneficiary_name, bank_name, account_number,
   description, amount, credit_applied, is_completion, supplier_shortfall_id, created_at, updated_at)
SELECT
  c.id,
  s.id,
  s.name,
  s.beneficiary_name,
  s.bank_name,
  s.account_number,
  'صالونات وستائر',
  226150.000,
  0.000,
  0,
  NULL,
  NOW(),
  NOW()
FROM financial_claims c
JOIN suppliers s ON s.name = 'الجودة للستائر والصالونات العربية والافرنجية'
WHERE c.number = 'CLM-2026-0007'
  AND NOT EXISTS (
    SELECT 1
    FROM financial_claim_suppliers x
    WHERE x.financial_claim_id = c.id
      AND x.supplier_id = s.id
      AND x.amount = 226150
  );

UPDATE financial_claims c
JOIN (
  SELECT financial_claim_id, ROUND(SUM(amount - IFNULL(credit_applied, 0)), 3) AS net
  FROM financial_claim_suppliers
  GROUP BY financial_claim_id
) t ON t.financial_claim_id = c.id
SET
  c.total_cost = t.net,
  c.total_after_profit = ROUND(t.net + IFNULL(c.total_profit, 0), 3),
  c.received_amount = IF(c.received_amount IS NULL, NULL, t.net),
  c.updated_at = NOW()
WHERE c.number = 'CLM-2026-0007';

SELECT c.number, c.total_cost, c.received_amount, COUNT(s.id) AS suppliers
FROM financial_claims c
LEFT JOIN financial_claim_suppliers s ON s.financial_claim_id = c.id
WHERE c.number = 'CLM-2026-0007'
GROUP BY c.id;

SELECT s.supplier_name, s.description, s.amount
FROM financial_claim_suppliers s
JOIN financial_claims c ON c.id = s.financial_claim_id
WHERE c.number = 'CLM-2026-0007'
ORDER BY s.id;
