<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * 商家分类模型
 *
 * 负责 categories 表的数据访问：
 * - 公开分类列表（附带可见商家数量，按 sort 升序）
 * - 管理后台分类分页（商家数量用于删除保护）
 */
class Category
{
    /**
     * 公开分类列表（merchant_count 仅统计公开可见的商家）
     */
    public static function allPublic(): array
    {
        $rows = Database::fetchAll(
            'SELECT c.id, c.name, c.icon, c.sort,
                    (SELECT COUNT(*) FROM merchants m
                      WHERE m.category_id = c.id AND m.audit_status = 1 AND m.status = 1) AS merchant_count
             FROM categories c
             ORDER BY c.sort ASC, c.id ASC'
        );

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'icon' => $row['icon'],
                'sort' => (int) $row['sort'],
                'merchant_count' => (int) $row['merchant_count'],
            ];
        }
        return $list;
    }

    /**
     * 管理后台分类分页（merchant_count 统计全部商家，用于删除校验）
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginateAdmin(int $page, int $pageSize): array
    {
        $total = (int) Database::fetchValue('SELECT COUNT(*) FROM categories');

        $rows = Database::fetchAll(
            'SELECT c.id, c.name, c.icon, c.sort, c.created_at,
                    (SELECT COUNT(*) FROM merchants m WHERE m.category_id = c.id) AS merchant_count
             FROM categories c
             ORDER BY c.sort ASC, c.id ASC
             LIMIT ? OFFSET ?',
            'ii',
            [$pageSize, ($page - 1) * $pageSize]
        );

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'icon' => $row['icon'],
                'sort' => (int) $row['sort'],
                'merchant_count' => (int) $row['merchant_count'],
                'created_at' => $row['created_at'],
            ];
        }

        return ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize];
    }

    /**
     * 按主键查询分类
     */
    public static function findById(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM categories WHERE id = ?', 'i', [$id]);
    }

    /**
     * 分类名称是否已存在（可排除指定 ID，用于更新时校验）
     */
    public static function existsByName(string $name, ?int $exceptId = null): bool
    {
        if ($exceptId === null) {
            $count = Database::fetchValue('SELECT COUNT(*) FROM categories WHERE name = ?', 's', [$name]);
        } else {
            $count = Database::fetchValue(
                'SELECT COUNT(*) FROM categories WHERE name = ? AND id <> ?',
                'si',
                [$name, $exceptId]
            );
        }
        return (int) $count > 0;
    }

    /**
     * 分类下的商家数量（删除前校验）
     */
    public static function merchantCount(int $id): int
    {
        return (int) Database::fetchValue(
            'SELECT COUNT(*) FROM merchants WHERE category_id = ?',
            'i',
            [$id]
        );
    }

    /**
     * 新增分类，返回自增主键
     */
    public static function create(string $name, string $icon, int $sort): int
    {
        return Database::insert(
            'INSERT INTO categories (name, icon, sort) VALUES (?, ?, ?)',
            'ssi',
            [$name, $icon, $sort]
        );
    }

    /**
     * 更新分类
     */
    public static function update(int $id, string $name, string $icon, int $sort): void
    {
        Database::execute(
            'UPDATE categories SET name = ?, icon = ?, sort = ? WHERE id = ?',
            'ssii',
            [$name, $icon, $sort, $id]
        );
    }

    /**
     * 删除分类
     */
    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM categories WHERE id = ?', 'i', [$id]);
    }
}
