-- تحديثات المنظومة 6 ديسمبر 2026
-- استورد الملف مرة واحدة من phpMyAdmin على قاعدة live (asas_est1_EMDAD)
-- أو نفّذ: php artisan migrate

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `supplier_shortfalls` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` bigint unsigned NOT NULL,
  `source_claim_id` bigint unsigned NOT NULL,
  `source_invoice_id` bigint unsigned NOT NULL,
  `amount` decimal(15,3) NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `supplier_shortfalls_source_invoice_id_supplier_id_unique` (`source_invoice_id`, `supplier_id`),
  KEY `supplier_shortfalls_supplier_id_foreign` (`supplier_id`),
  KEY `supplier_shortfalls_source_claim_id_foreign` (`source_claim_id`),
  CONSTRAINT `supplier_shortfalls_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `supplier_shortfalls_source_claim_id_foreign` FOREIGN KEY (`source_claim_id`) REFERENCES `financial_claims` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `supplier_shortfalls_source_invoice_id_foreign` FOREIGN KEY (`source_invoice_id`) REFERENCES `purchase_invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `financial_claim_suppliers`
  ADD COLUMN IF NOT EXISTS `is_completion` tinyint(1) NOT NULL DEFAULT 0 AFTER `credit_applied`;

ALTER TABLE `financial_claim_suppliers`
  ADD COLUMN IF NOT EXISTS `supplier_shortfall_id` bigint unsigned NULL AFTER `is_completion`;

ALTER TABLE `financial_claim_suppliers`
  ADD CONSTRAINT `financial_claim_suppliers_supplier_shortfall_id_foreign`
  FOREIGN KEY (`supplier_shortfall_id`) REFERENCES `supplier_shortfalls` (`id`) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS `invoice_handovers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `purchase_invoice_id` bigint unsigned NOT NULL,
  `sequence` int unsigned NOT NULL DEFAULT 1,
  `printed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_handovers_purchase_invoice_id_sequence_unique` (`purchase_invoice_id`, `sequence`),
  KEY `invoice_handovers_created_by_foreign` (`created_by`),
  CONSTRAINT `invoice_handovers_purchase_invoice_id_foreign` FOREIGN KEY (`purchase_invoice_id`) REFERENCES `purchase_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoice_handovers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_handover_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_handover_id` bigint unsigned NOT NULL,
  `purchase_invoice_item_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_handover_items_purchase_invoice_item_id_unique` (`purchase_invoice_item_id`),
  KEY `invoice_handover_items_invoice_handover_id_foreign` (`invoice_handover_id`),
  CONSTRAINT `invoice_handover_items_invoice_handover_id_foreign` FOREIGN KEY (`invoice_handover_id`) REFERENCES `invoice_handovers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoice_handover_items_purchase_invoice_item_id_foreign` FOREIGN KEY (`purchase_invoice_item_id`) REFERENCES `purchase_invoice_items` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `attachments`
  ADD COLUMN IF NOT EXISTS `invoice_handover_id` bigint unsigned NULL AFTER `supplier_id`;

ALTER TABLE `attachments`
  ADD CONSTRAINT `attachments_invoice_handover_id_foreign`
  FOREIGN KEY (`invoice_handover_id`) REFERENCES `invoice_handovers` (`id`) ON DELETE SET NULL;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT t.migration, t.batch FROM (
  SELECT '2026_12_06_190000_add_supplier_shortfalls' AS migration, 20 AS batch
) t
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = t.migration);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT t.migration, t.batch FROM (
  SELECT '2026_12_06_210000_create_invoice_handovers_table' AS migration, 20 AS batch
) t
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = t.migration);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT t.migration, t.batch FROM (
  SELECT '2026_12_06_220000_add_invoice_handover_id_to_attachments' AS migration, 20 AS batch
) t
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = t.migration);

SET FOREIGN_KEY_CHECKS = 1;
