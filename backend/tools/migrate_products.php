<?php

declare(strict_types=1);

/**
 * 建表脚本（CLI）：products 商品表
 * 用法：php backend/tools/migrate_products.php
 * 说明：结构与根目录 mall_navigation.sql 中第 6 节保持一致；可重复执行。
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

Database::conn()->query(
    'CREATE TABLE IF NOT EXISTS `products` (
      `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      `merchant_id`  BIGINT UNSIGNED NOT NULL COMMENT \'所属商家\',
      `name`         VARCHAR(100)  NOT NULL COMMENT \'商品名称\',
      `price`        DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT \'标价（元）\',
      `description`  VARCHAR(500)  NOT NULL DEFAULT \'\' COMMENT \'商品简介\',
      `image`        VARCHAR(255)  NOT NULL DEFAULT \'\' COMMENT \'商品图片相对路径\',
      `status`       TINYINT       NOT NULL DEFAULT 1 COMMENT \'1上架 0下架\',
      `audit_status` TINYINT       NOT NULL DEFAULT 0 COMMENT \'0待审核 1已通过 2已驳回\',
      `audit_remark` VARCHAR(100)  NOT NULL DEFAULT \'\' COMMENT \'审核备注/驳回原因\',
      `sort`         INT           NOT NULL DEFAULT 0 COMMENT \'排序值，越大越靠前\',
      `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_merchant` (`merchant_id`),
      KEY `idx_audit` (`audit_status`, `status`),
      CONSTRAINT `fk_products_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT=\'商品表\''
);

echo "products 表已就绪\n";
