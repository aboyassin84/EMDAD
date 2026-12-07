-- حذف استكمالات التقريب (فرق دينار أو أقل) مثل 0.005 للجودة على EMD-2026-0002
UPDATE financial_claim_suppliers s
JOIN supplier_shortfalls g ON g.id = s.supplier_shortfall_id
SET s.supplier_shortfall_id = NULL
WHERE g.amount <= 1;

DELETE FROM supplier_shortfalls
WHERE amount <= 1;
