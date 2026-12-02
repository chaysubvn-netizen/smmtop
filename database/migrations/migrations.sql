-- SQL script cho phpMyAdmin
-- Chạy đoạn lệnh này trong tab SQL của phpMyAdmin để thêm cột site_id

-- 1. Thêm cột site_id vào các bảng config (nếu chưa có)
ALTER TABLE `deposit_milestones` ADD `site_id` BIGINT UNSIGNED NULL AFTER `id`;
ALTER TABLE `deposit_milestones` ADD INDEX `deposit_milestones_site_id_index` (`site_id`);

ALTER TABLE `deposit_configs` ADD `site_id` BIGINT UNSIGNED NULL AFTER `id`;
ALTER TABLE `deposit_configs` ADD INDEX `deposit_configs_site_id_index` (`site_id`);

ALTER TABLE `user_levels` ADD `site_id` BIGINT UNSIGNED NULL AFTER `id`;
ALTER TABLE `user_levels` ADD INDEX `user_levels_site_id_index` (`site_id`);

ALTER TABLE `level_price_defaults` ADD `site_id` BIGINT UNSIGNED NULL AFTER `id`;
ALTER TABLE `level_price_defaults` ADD INDEX `level_price_defaults_site_id_index` (`site_id`);

ALTER TABLE `affiliate_configs` ADD `site_id` BIGINT UNSIGNED NULL AFTER `id`;
ALTER TABLE `affiliate_configs` ADD INDEX `affiliate_configs_site_id_index` (`site_id`);

ALTER TABLE `menus` ADD `site_id` BIGINT UNSIGNED NULL AFTER `id`;
ALTER TABLE `menus` ADD INDEX `menus_site_id_index` (`site_id`);

ALTER TABLE `telegram_templates` ADD `site_id` BIGINT UNSIGNED NULL AFTER `id`;
ALTER TABLE `telegram_templates` ADD INDEX `telegram_templates_site_id_index` (`site_id`);

ALTER TABLE `quick_replies` ADD `site_id` BIGINT UNSIGNED NULL AFTER `id`;
ALTER TABLE `quick_replies` ADD INDEX `quick_replies_site_id_index` (`site_id`);

-- 2. Cập nhật dữ liệu cũ (Gán site_id = ID của trang web chính)
-- Bạn cần chạy câu lệnh sau (Sẽ lấy ID của trang chính gán cho các record hiện tại)
SET @main_site_id = (SELECT `id` FROM `sites` WHERE `main_site` = 1 LIMIT 1);

UPDATE `deposit_milestones` SET `site_id` = @main_site_id WHERE `site_id` IS NULL;
UPDATE `deposit_configs` SET `site_id` = @main_site_id WHERE `site_id` IS NULL;
UPDATE `user_levels` SET `site_id` = @main_site_id WHERE `site_id` IS NULL;
UPDATE `level_price_defaults` SET `site_id` = @main_site_id WHERE `site_id` IS NULL;
UPDATE `affiliate_configs` SET `site_id` = @main_site_id WHERE `site_id` IS NULL;
UPDATE `menus` SET `site_id` = @main_site_id WHERE `site_id` IS NULL;
UPDATE `telegram_templates` SET `site_id` = @main_site_id WHERE `site_id` IS NULL;
UPDATE `quick_replies` SET `site_id` = @main_site_id WHERE `site_id` IS NULL;
