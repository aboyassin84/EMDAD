-- phpMyAdmin: نفّذ على قاعدة asas_est1_EMDAD
-- تحويل مطالبة CLM-2026-0007 من شعبة الأشغال برئاسة اركان القوات البرية
-- إلى المنطقة العسكرية الوسطي، مع فاتورة الشراء المرتبطة بها.

SELECT c.id, c.number, c.project_id, p.name AS project_now
FROM financial_claims c
LEFT JOIN projects p ON p.id = c.project_id
WHERE c.number = 'CLM-2026-0007';

UPDATE financial_claims c
JOIN projects dest
  ON dest.name = 'المنطقة العسكرية الوسطي'
 AND dest.deleted_at IS NULL
SET c.project_id = dest.id,
    c.updated_at = NOW()
WHERE c.number = 'CLM-2026-0007'
  AND c.deleted_at IS NULL;

UPDATE purchase_invoices i
JOIN financial_claims c ON c.id = i.financial_claim_id
SET i.project_id = c.project_id,
    i.updated_at = NOW()
WHERE c.number = 'CLM-2026-0007'
  AND i.deleted_at IS NULL;

SELECT c.number, p.name AS claim_project, i.number AS invoice, ip.name AS invoice_project
FROM financial_claims c
JOIN projects p ON p.id = c.project_id
LEFT JOIN purchase_invoices i ON i.financial_claim_id = c.id AND i.deleted_at IS NULL
LEFT JOIN projects ip ON ip.id = i.project_id
WHERE c.number = 'CLM-2026-0007';
