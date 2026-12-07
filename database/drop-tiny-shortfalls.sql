-- حذف استكمالات التقريب (فرق أقل من 5)
UPDATE financial_claim_suppliers s
JOIN supplier_shortfalls g ON g.id = s.supplier_shortfall_id
SET s.supplier_shortfall_id = NULL
WHERE g.amount < 5;

DELETE FROM supplier_shortfalls
WHERE amount < 5;
