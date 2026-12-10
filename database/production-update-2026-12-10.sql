-- Emerald Mint: database update for branch feature/landing-kyc-account-details
-- Target: MySQL / MariaDB (run in phpMyAdmin > your database > SQL tab).
-- Take a backup first (phpMyAdmin > Export > Quick > SQL).
--
-- Run this ONCE. If the first statement fails with "Duplicate column name 'first_name'",
-- the update has already been applied: stop, nothing else needs to run.

-- 2026_12_09_101842_add_personal_details_to_users_table
ALTER TABLE `users` ADD `first_name` varchar(80) NULL AFTER `name`;
ALTER TABLE `users` ADD `middle_name` varchar(80) NULL AFTER `first_name`;
ALTER TABLE `users` ADD `last_name` varchar(80) NULL AFTER `middle_name`;
ALTER TABLE `users` ADD `phone` varchar(32) NULL AFTER `email`;

-- 2026_12_09_101845_add_registration_details_to_identity_checks_table
ALTER TABLE `identity_checks` ADD `nationality` varchar(80) NULL AFTER `country`;
ALTER TABLE `identity_checks` ADD `document_expires_at` date NULL AFTER `issuing_country`;
ALTER TABLE `identity_checks` ADD `document_path` varchar(255) NULL AFTER `document_expires_at`;
ALTER TABLE `identity_checks` ADD `address_line_2` varchar(160) NULL AFTER `address_line`;
ALTER TABLE `identity_checks` ADD `state` varchar(80) NULL AFTER `city`;
ALTER TABLE `identity_checks` ADD `occupation` varchar(120) NULL AFTER `postal_code`;

-- 2026_12_09_101848_create_account_details_table
CREATE TABLE `account_details` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` bigint unsigned NOT NULL,
  `provider` varchar(40) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `provider_reference` varchar(120) NULL,
  `account_holder_name` varchar(160) NOT NULL,
  `bank_name` varchar(120) NULL,
  `bank_address` varchar(255) NULL,
  `account_number` text NULL,
  `account_number_last4` varchar(4) NULL,
  `ach_routing_number` varchar(9) NULL,
  `wire_routing_number` varchar(9) NULL,
  `swift_code` varchar(11) NULL,
  `account_type` varchar(20) NOT NULL DEFAULT 'checking',
  `currency` varchar(3) NOT NULL DEFAULT 'USD',
  `requested_at` timestamp NULL,
  `issued_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL
) DEFAULT CHARACTER SET utf8mb4 COLLATE 'utf8mb4_unicode_ci';
ALTER TABLE `account_details` ADD CONSTRAINT `account_details_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `account_details` ADD INDEX `account_details_status_index` (`status`);
ALTER TABLE `account_details` ADD UNIQUE `account_details_user_id_unique` (`user_id`);

-- 2026_12_09_120752_merge_organization_entities_into_business
UPDATE `users` SET `entity` = 'business' WHERE `entity` IN ('treasury', 'family-office', 'institutional');

-- 2026_12_09_120754_add_business_structure_to_identity_checks_table
ALTER TABLE `identity_checks` ADD `business_structure` varchar(255) NULL AFTER `registration_number`;

-- 2026_12_09_144308_add_financial_profile_to_identity_checks_table
ALTER TABLE `identity_checks` ADD `employment_status` varchar(255) NULL AFTER `occupation`;
ALTER TABLE `identity_checks` ADD `source_of_funds` json NULL AFTER `employment_status`;
ALTER TABLE `identity_checks` ADD `expected_monthly_activity` varchar(255) NULL AFTER `source_of_funds`;
ALTER TABLE `identity_checks` ADD `tax_id_type` varchar(255) NULL AFTER `expected_monthly_activity`;
ALTER TABLE `identity_checks` ADD `tax_id` text NULL AFTER `tax_id_type`;
ALTER TABLE `identity_checks` ADD `tax_certified_at` timestamp NULL AFTER `tax_id`;
ALTER TABLE `identity_checks` ADD `esign_consented_at` timestamp NULL AFTER `tax_certified_at`;

-- 2026_12_10_092210_add_selfie_path_to_identity_checks_table
ALTER TABLE `identity_checks` ADD `selfie_path` varchar(255) NULL AFTER `document_path`;
ALTER TABLE `identity_checks` ADD `selfie_captured_at` timestamp NULL AFTER `selfie_path`;

-- 2026_12_10_135336_open_accounts_already_approved_by_staff
UPDATE `users` SET `live_cleared_at` = NOW()
WHERE `live_cleared_at` IS NULL
  AND `frozen_at` IS NULL
  AND EXISTS (SELECT 1 FROM `account_applications` WHERE `account_applications`.`user_id` = `users`.`id` AND `account_applications`.`status` = 'approved')
  AND EXISTS (SELECT 1 FROM `identity_checks` WHERE `identity_checks`.`user_id` = `users`.`id` AND `identity_checks`.`status` = 'accepted');

-- Record the changes so `php artisan migrate` never tries to run them again.
SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) VALUES
  ('2026_12_09_101842_add_personal_details_to_users_table', @batch),
  ('2026_12_09_101845_add_registration_details_to_identity_checks_table', @batch),
  ('2026_12_09_101848_create_account_details_table', @batch),
  ('2026_12_09_120752_merge_organization_entities_into_business', @batch),
  ('2026_12_09_120754_add_business_structure_to_identity_checks_table', @batch),
  ('2026_12_09_144308_add_financial_profile_to_identity_checks_table', @batch),
  ('2026_12_10_092210_add_selfie_path_to_identity_checks_table', @batch),
  ('2026_12_10_135336_open_accounts_already_approved_by_staff', @batch);
