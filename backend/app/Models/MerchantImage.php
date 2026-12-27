<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * 商家店铺图片模型
 *
 * 负责 merchant_images 表的数据访问：
 * - 图片列表 / 计数 / 批量新增 / 删除
 */
class MerchantImage
{
    /**
     * 查询商家的图片列表（按 sort 升序）
     *
     * @return array<int, array{id: int, path: string, sort: int}>
     */
    public static function listByMerchant(int $merchantId): array
    {
        $rows = Database::fetchAll(
            'SELECT id, path, sort FROM merchant_images WHERE merchant_id = ? ORDER BY sort ASC, id ASC',
            'i',
            [$merchantId]
        );

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id' => (int) $row['id'],
                'path' => $row['path'],
                'sort' => (int) $row['sort'],
            ];
        }
        return $list;
    }

    /**
     * 查询商家的图片路径列表（详情页 images 字段）
     *
     * @return array<int, string>
     */
    public static function pathsByMerchant(int $merchantId): array
    {
        $rows = Database::fetchAll(
            'SELECT path FROM merchant_images WHERE merchant_id = ? ORDER BY sort ASC, id ASC',
            'i',
            [$merchantId]
        );
        return array_map(static fn (array $row): string => (string) $row['path'], $rows);
    }

    /**
     * 商家图片总数（用于上传数量上限校验）
     */
    public static function countByMerchant(int $merchantId): int
    {
        return (int) Database::fetchValue(
            'SELECT COUNT(*) FROM merchant_images WHERE merchant_id = ?',
            'i',
            [$merchantId]
        );
    }

    /**
     * 当前最大排序值（新图片追加在其后）
     */
    public static function maxSort(int $merchantId): int
    {
        return (int) Database::fetchValue(
            'SELECT COALESCE(MAX(sort), 0) FROM merchant_images WHERE merchant_id = ?',
            'i',
            [$merchantId]
        );
    }

    /**
     * 新增图片记录，返回自增主键
     */
    public static function add(int $merchantId, string $path, int $sort): int
    {
        return Database::insert(
            'INSERT INTO merchant_images (merchant_id, path, sort) VALUES (?, ?, ?)',
            'isi',
            [$merchantId, $path, $sort]
        );
    }

    /**
     * 按主键查询图片
     */
    public static function findById(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM merchant_images WHERE id = ?', 'i', [$id]);
    }

    /**
     * 删除图片记录
     */
    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM merchant_images WHERE id = ?', 'i', [$id]);
    }
}
