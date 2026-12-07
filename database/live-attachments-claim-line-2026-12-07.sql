-- ربط مستندات المورد بسطر المطالبة وليس برقم المورد فقط
-- حتى لا تظهر فاتورة الرائد 1 و 2 نفس الملفين.

ALTER TABLE `attachments`
  ADD COLUMN `financial_claim_supplier_id` BIGINT UNSIGNED NULL AFTER `supplier_id`;

ALTER TABLE `attachments`
  ADD CONSTRAINT `attachments_financial_claim_supplier_id_foreign`
  FOREIGN KEY (`financial_claim_supplier_id`) REFERENCES `financial_claim_suppliers` (`id`) ON DELETE SET NULL;

UPDATE attachments a
JOIN (
  SELECT f.id AS file_id, s.id AS line_id
  FROM (
    SELECT id, attachable_id, supplier_id, kind,
      ROW_NUMBER() OVER (PARTITION BY attachable_id, supplier_id, kind ORDER BY id) AS rn
    FROM attachments
    WHERE attachable_type = 'App\\Models\\FinancialClaim'
      AND kind IN ('invoice_copy', 'transfer')
      AND supplier_id IS NOT NULL
      AND financial_claim_supplier_id IS NULL
  ) f
  JOIN (
    SELECT id, financial_claim_id, supplier_id,
      ROW_NUMBER() OVER (PARTITION BY financial_claim_id, supplier_id ORDER BY id) AS rn
    FROM financial_claim_suppliers
  ) s ON s.financial_claim_id = f.attachable_id
     AND s.supplier_id = f.supplier_id
     AND s.rn = f.rn
) x ON x.file_id = a.id
SET a.financial_claim_supplier_id = x.line_id;

UPDATE attachments a
JOIN financial_claim_suppliers s
  ON s.financial_claim_id = a.attachable_id
 AND s.supplier_id = a.supplier_id
SET a.financial_claim_supplier_id = s.id
WHERE a.financial_claim_supplier_id IS NULL
  AND a.attachable_type = 'App\\Models\\FinancialClaim'
  AND a.kind IN ('invoice_copy', 'transfer')
  AND a.supplier_id IS NOT NULL
  AND (
    SELECT COUNT(*) FROM financial_claim_suppliers s2
    WHERE s2.financial_claim_id = a.attachable_id
      AND s2.supplier_id = a.supplier_id
  ) = 1;
