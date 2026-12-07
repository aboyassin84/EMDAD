-- حذف سطر حسام استيل 9,450 من CLM-2026-0001 (ليس استكمال 0011)
-- فرق EMD-2026-0011 / CLM-2026-0014 يبقى مفتوحاً لمطالبة قادمة
-- لا تلمس supplier_shortfalls

START TRANSACTION;

SELECT c.id, c.number, c.total_cost, c.total_after_profit, c.received_amount
FROM financial_claims c
WHERE c.number = 'CLM-2026-0001' AND c.deleted_at IS NULL;

SELECT s.id, s.supplier_id, s.supplier_name, s.description, s.amount, s.is_completion, s.supplier_shortfall_id
FROM financial_claim_suppliers s
JOIN financial_claims c ON c.id = s.financial_claim_id
WHERE c.number = 'CLM-2026-0001'
  AND c.deleted_at IS NULL
  AND s.supplier_id = 9
  AND s.amount = 9450.000
  AND s.is_completion = 0;

SELECT id, source_claim_id, source_invoice_id, supplier_id, amount, notes
FROM supplier_shortfalls
WHERE supplier_id = 9 AND amount = 9450.000;

UPDATE attachments a
JOIN financial_claim_suppliers s ON s.id = a.financial_claim_supplier_id
JOIN financial_claims c ON c.id = s.financial_claim_id
SET a.financial_claim_supplier_id = NULL
WHERE c.number = 'CLM-2026-0001'
  AND c.deleted_at IS NULL
  AND s.supplier_id = 9
  AND s.amount = 9450.000
  AND s.is_completion = 0;

DELETE s
FROM financial_claim_suppliers s
JOIN financial_claims c ON c.id = s.financial_claim_id
WHERE c.number = 'CLM-2026-0001'
  AND c.deleted_at IS NULL
  AND s.supplier_id = 9
  AND s.amount = 9450.000
  AND s.is_completion = 0
  AND s.supplier_shortfall_id IS NULL;

UPDATE financial_claims
SET
    total_cost = 107590.000,
    total_after_profit = 107590.000,
    received_amount = 107590.000,
    updated_at = NOW()
WHERE number = 'CLM-2026-0001'
  AND deleted_at IS NULL
  AND total_cost = 117040.000
  AND received_amount = 117040.000;

SELECT c.id, c.number, c.total_cost, c.total_after_profit, c.received_amount
FROM financial_claims c
WHERE c.number = 'CLM-2026-0001' AND c.deleted_at IS NULL;

SELECT s.id, s.supplier_name, s.amount, s.is_completion
FROM financial_claim_suppliers s
JOIN financial_claims c ON c.id = s.financial_claim_id
WHERE c.number = 'CLM-2026-0001' AND c.deleted_at IS NULL
ORDER BY s.id;

SELECT id, source_claim_id, source_invoice_id, amount, notes
FROM supplier_shortfalls
WHERE supplier_id = 9 AND amount = 9450.000;

-- بعد المراجعة: COMMIT;
-- لو النتيجة غلط: ROLLBACK;
