<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * 公告模型
 *
 * 负责 notices 表的数据访问：
 * - 前台公告分页（仅显示中）与详情
 * - 管理后台公告分页（含隐藏公告）与增删改
 */
class Notice
{
    /**
     * 前台公告分页（仅 status=1，按发布时间倒序）
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginatePublic(int $page, int $pageSize): array
    {
        $total = (int) Database::fetchValue('SELECT COUNT(*) FROM notices WHERE status = 1');

        $rows = Database::fetchAll(
            'SELECT id, title, created_at
             FROM notices
             WHERE status = 1
             ORDER BY created_at DESC, id DESC
             LIMIT ? OFFSET ?',
            'ii',
            [$pageSize, ($page - 1) * $pageSize]
        );

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id' => (int) $row['id'],
                'title' => $row['title'],
                'created_at' => $row['created_at'],
            ];
        }

        return ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize];
    }

    /**
     * 查询前台可见公告详情（status=1）
     */
    public static function findVisible(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT id, title, content, created_at FROM notices WHERE id = ? AND status = 1',
            'i',
            [$id]
        );
    }

    /**
     * 按主键查询公告原始行（不过滤状态，后台使用）
     */
    public static function findById(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM notices WHERE id = ?', 'i', [$id]);
    }

    /**
     * 管理后台公告分页（含隐藏公告）
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginateAdmin(int $page, int $pageSize): array
    {
        $total = (int) Database::fetchValue('SELECT COUNT(*) FROM notices');

        $rows = Database::fetchAll(
            'SELECT id, title, content, status, created_at, updated_at
             FROM notices
             ORDER BY created_at DESC, id DESC
             LIMIT ? OFFSET ?',
            'ii',
            [$pageSize, ($page - 1) * $pageSize]
        );

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id' => (int) $row['id'],
                'title' => $row['title'],
                'content' => $row['content'],
                'status' => (int) $row['status'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at'],
            ];
        }

        return ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize];
    }

    /**
     * 新增公告，返回自增主键
     */
    public static function create(int $adminId, string $title, string $content, int $status): int
    {
        return Database::insert(
            'INSERT INTO notices (admin_id, title, content, status) VALUES (?, ?, ?, ?)',
            'issi',
            [$adminId, $title, $content, $status]
        );
    }

    /**
     * 更新公告
     */
    public static function update(int $id, string $title, string $content, int $status): void
    {
        Database::execute(
            'UPDATE notices SET title = ?, content = ?, status = ? WHERE id = ?',
            'ssii',
            [$title, $content, $status, $id]
        );
    }

    /**
     * 删除公告
     */
    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM notices WHERE id = ?', 'i', [$id]);
    }
}
