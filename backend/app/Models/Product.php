<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\SearchTerms;

/**
 * 商品模型
 *
 * 负责 products 表的数据访问：
 * - 前台在售商品（审核通过且上架）与关键词命中商品名
 * - 商家后台商品分页与增删改
 * - 管理后台商品分页与审核
 */
class Product
{
    /** 允许更新的列及绑定类型 */
    private const COLUMN_TYPES = [
        'name' => 's',
        'price' => 'd',
        'description' => 's',
        'image' => 's',
        'status' => 'i',
        'audit_status' => 'i',
        'audit_remark' => 's',
    ];

    /**
     * 按主键查询原始行
     */
    public static function findById(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM products WHERE id = ?', 'i', [$id]);
    }

    /**
     * 按主键 + 归属商家查询（商家后台越权隔离）
     */
    public static function findForMerchant(int $id, int $merchantId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM products WHERE id = ? AND merchant_id = ?',
            'ii',
            [$id, $merchantId]
        );
    }

    /**
     * 商家全部商品图片路径（删除商家前收集，级联清理物理文件）
     *
     * @return string[]
     */
    public static function pathsByMerchant(int $merchantId): array
    {
        $rows = Database::fetchAll(
            "SELECT image FROM products WHERE merchant_id = ? AND image <> ''",
            'i',
            [$merchantId]
        );
        return array_map(static fn (array $row): string => (string) $row['image'], $rows);
    }

    /**
     * 前台商家在售商品（审核通过且上架，按排序值倒序）
     */
    public static function activeByMerchant(int $merchantId): array
    {
        $rows = Database::fetchAll(
            'SELECT id, name, price, description, image
             FROM products
             WHERE merchant_id = ? AND audit_status = 1 AND status = 1
             ORDER BY sort DESC, id DESC',
            'i',
            [$merchantId]
        );

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'price' => round((float) $row['price'], 2),
            'description' => $row['description'],
            'image' => $row['image'],
        ], $rows);
    }

    /**
     * 关键词命中的商品名（每家商家最多 limit 个），供商家列表展示“相关商品”
     *
     * @param int[] $merchantIds
     * @return array<int, string[]> 商家 ID => 商品名列表
     */
    public static function matchNamesByMerchants(array $merchantIds, string $keyword, int $limit = 3): array
    {
        if ($merchantIds === []) {
            return [];
        }
        $terms = SearchTerms::expand($keyword);
        [$likeSql, $likeTypes, $likeParams] = SearchTerms::likeAny(
            ['p.name', 'p.description', 'p.search_tags'],
            $terms
        );
        $placeholders = implode(',', array_fill(0, count($merchantIds), '?'));
        $rows = Database::fetchAll(
            'SELECT p.merchant_id, p.name
             FROM products p
             WHERE p.merchant_id IN (' . $placeholders . ')
               AND p.audit_status = 1 AND p.status = 1
               AND ' . $likeSql . '
             ORDER BY p.sort DESC, p.id DESC',
            str_repeat('i', count($merchantIds)) . $likeTypes,
            array_merge($merchantIds, $likeParams)
        );

        $map = [];
        foreach ($rows as $row) {
            $merchantId = (int) $row['merchant_id'];
            if (count($map[$merchantId] ?? []) < $limit) {
                $map[$merchantId][] = $row['name'];
            }
        }
        return $map;
    }

    /**
     * 公开商品搜索分页（仅上架且审核通过、所属商家公开可见）
     *
     * 关键词经同义词扩展后同时匹配商品名 / 简介 / 标签、所属商家名称 / 简介 / 标签与分类名；
     * 返回结果附带所属商家摘要，前端商品卡可直接跳转商家详情。
     *
     * @param string $sort default(综合) / price_asc(价格升序) / price_desc(价格降序) / newest(最新)
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginatePublic(
        ?string $keyword,
        ?int $categoryId,
        string $sort,
        int $page,
        int $pageSize
    ): array {
        $where = ['p.audit_status = 1', 'p.status = 1', 'm.audit_status = 1', 'm.status = 1'];
        $types = '';
        $params = [];

        if ($keyword !== null && $keyword !== '') {
            $terms = SearchTerms::expand($keyword);
            [$prodSql, $prodTypes, $prodParams] = SearchTerms::likeAny(
                ['p.name', 'p.description', 'p.search_tags'],
                $terms
            );
            [$shopSql, $shopTypes, $shopParams] = SearchTerms::likeAny(
                ['m.name', 'm.description', 'm.search_tags'],
                $terms
            );
            [$catSql, $catTypes, $catParams] = SearchTerms::likeAny(['c.name'], $terms);
            $where[] = '(' . $prodSql . ' OR ' . $shopSql . ' OR ' . $catSql . ')';
            $types .= $prodTypes . $shopTypes . $catTypes;
            $params = array_merge($params, $prodParams, $shopParams, $catParams);
        }
        if ($categoryId !== null) {
            $where[] = 'm.category_id = ?';
            $types .= 'i';
            $params[] = $categoryId;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::fetchValue(
            'SELECT COUNT(*)
             FROM products p
             JOIN merchants m ON m.id = p.merchant_id
             JOIN categories c ON c.id = m.category_id
             WHERE ' . $whereSql,
            $types,
            $params
        );

        $orderSql = match ($sort) {
            'price_asc' => 'p.price ASC, p.id DESC',
            'price_desc' => 'p.price DESC, p.id DESC',
            'newest' => 'p.created_at DESC, p.id DESC',
            default => 'p.sort DESC, p.id DESC',
        };

        $rows = Database::fetchAll(
            'SELECT p.id, p.name, p.price, p.description, p.image, p.merchant_id,
                    m.name AS merchant_name, m.logo AS merchant_logo, m.floor_no, m.shop_no,
                    m.category_id, c.name AS category_name, m.lng, m.lat
             FROM products p
             JOIN merchants m ON m.id = p.merchant_id
             JOIN categories c ON c.id = m.category_id
             WHERE ' . $whereSql . '
             ORDER BY ' . $orderSql . '
             LIMIT ? OFFSET ?',
            $types . 'ii',
            array_merge($params, [$pageSize, ($page - 1) * $pageSize])
        );

        $list = array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'price' => round((float) $row['price'], 2),
            'description' => $row['description'],
            'image' => $row['image'],
            'merchant_id' => (int) $row['merchant_id'],
            'merchant_name' => $row['merchant_name'],
            'merchant_logo' => $row['merchant_logo'],
            'floor_no' => $row['floor_no'],
            'shop_no' => $row['shop_no'],
            'category_id' => (int) $row['category_id'],
            'category_name' => $row['category_name'],
            'lng' => (float) $row['lng'],
            'lat' => (float) $row['lat'],
        ], $rows);

        return [
            'list' => $list,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 各商家在售商品缩略列表（商家卡片商品带展示用，每家最多 limit 个）
     *
     * @param int[] $merchantIds
     * @return array<int, array<int, array{id: int, name: string, price: float, image: string}>>
     */
    public static function topByMerchants(array $merchantIds, int $limit = 6): array
    {
        if ($merchantIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($merchantIds), '?'));
        $rows = Database::fetchAll(
            "SELECT merchant_id, id, name, price, image
             FROM products
             WHERE merchant_id IN (" . $placeholders . ")
               AND audit_status = 1 AND status = 1 AND image <> ''
             ORDER BY sort DESC, id DESC",
            str_repeat('i', count($merchantIds)),
            $merchantIds
        );

        $map = [];
        foreach ($rows as $row) {
            $merchantId = (int) $row['merchant_id'];
            if (count($map[$merchantId] ?? []) < $limit) {
                $map[$merchantId][] = [
                    'id' => (int) $row['id'],
                    'name' => $row['name'],
                    'price' => round((float) $row['price'], 2),
                    'image' => $row['image'],
                ];
            }
        }
        return $map;
    }

    /**
     * 商家后台商品分页（待审核优先展示）
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginateByMerchant(
        int $merchantId,
        ?string $keyword,
        ?int $auditStatus,
        int $page,
        int $pageSize
    ): array {
        $where = ['merchant_id = ?'];
        $types = 'i';
        $params = [$merchantId];

        if ($keyword !== null && $keyword !== '') {
            $where[] = '(name LIKE ? OR description LIKE ?)';
            $like = '%' . $keyword . '%';
            $types .= 'ss';
            array_push($params, $like, $like);
        }
        if ($auditStatus !== null) {
            $where[] = 'audit_status = ?';
            $types .= 'i';
            $params[] = $auditStatus;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM products WHERE ' . $whereSql,
            $types,
            $params
        );

        $rows = Database::fetchAll(
            'SELECT * FROM products WHERE ' . $whereSql . '
             ORDER BY audit_status = 0 DESC, id DESC
             LIMIT ? OFFSET ?',
            $types . 'ii',
            array_merge($params, [$pageSize, ($page - 1) * $pageSize])
        );

        return [
            'list' => array_map([self::class, 'shape'], $rows),
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 管理后台商品分页（含商家名 / 楼层 / 铺位，待审核优先）
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginateAdmin(
        ?string $keyword,
        ?int $auditStatus,
        int $page,
        int $pageSize
    ): array {
        $where = ['1 = 1'];
        $types = '';
        $params = [];

        if ($keyword !== null && $keyword !== '') {
            $where[] = '(p.name LIKE ? OR p.description LIKE ? OR m.name LIKE ?)';
            $like = '%' . $keyword . '%';
            $types .= 'sss';
            array_push($params, $like, $like, $like);
        }
        if ($auditStatus !== null) {
            $where[] = 'p.audit_status = ?';
            $types .= 'i';
            $params[] = $auditStatus;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM products p JOIN merchants m ON m.id = p.merchant_id WHERE ' . $whereSql,
            $types,
            $params
        );

        $rows = Database::fetchAll(
            'SELECT p.*, m.name AS merchant_name, m.floor_no, m.shop_no
             FROM products p
             JOIN merchants m ON m.id = p.merchant_id
             WHERE ' . $whereSql . '
             ORDER BY p.audit_status = 0 DESC, p.id DESC
             LIMIT ? OFFSET ?',
            $types . 'ii',
            array_merge($params, [$pageSize, ($page - 1) * $pageSize])
        );

        $list = [];
        foreach ($rows as $row) {
            $item = self::shape($row);
            $item['merchant_name'] = $row['merchant_name'];
            $item['floor_no'] = $row['floor_no'];
            $item['shop_no'] = $row['shop_no'];
            $list[] = $item;
        }

        return [
            'list' => $list,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 新增商品，返回自增主键
     */
    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO products (merchant_id, name, price, description, image, status, audit_status, audit_remark)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'isdssiis',
            [
                (int) $data['merchant_id'],
                $data['name'],
                (float) $data['price'],
                $data['description'] ?? '',
                $data['image'] ?? '',
                (int) ($data['status'] ?? 1),
                (int) ($data['audit_status'] ?? 0),
                $data['audit_remark'] ?? '',
            ]
        );
    }

    /**
     * 按字段白名单部分更新商品
     *
     * @param array<string, mixed> $fields 列名 => 新值
     * @return int 受影响行数
     */
    public static function update(int $id, array $fields): int
    {
        if ($fields === []) {
            return 0;
        }

        $sets = [];
        $types = '';
        $params = [];
        foreach (self::COLUMN_TYPES as $column => $type) {
            if (!array_key_exists($column, $fields)) {
                continue;
            }
            $sets[] = $column . ' = ?';
            $types .= $type;
            $params[] = $fields[$column];
        }
        if ($sets === []) {
            return 0;
        }
        $types .= 'i';
        $params[] = $id;

        return Database::execute(
            'UPDATE products SET ' . implode(', ', $sets) . ' WHERE id = ?',
            $types,
            $params
        );
    }

    /**
     * 删除商品
     */
    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM products WHERE id = ?', 'i', [$id]);
    }

    /**
     * 更新审核状态与审核备注
     */
    public static function updateAudit(int $id, int $auditStatus, string $remark): void
    {
        Database::execute(
            'UPDATE products SET audit_status = ?, audit_remark = ? WHERE id = ?',
            'isi',
            [$auditStatus, $remark, $id]
        );
    }

    /**
     * 商家商品总数
     */
    public static function countByMerchant(int $merchantId): int
    {
        return (int) Database::fetchValue(
            'SELECT COUNT(*) FROM products WHERE merchant_id = ?',
            'i',
            [$merchantId]
        );
    }

    /**
     * 商品行整形
     */
    private static function shape(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'merchant_id' => (int) $row['merchant_id'],
            'name' => $row['name'],
            'price' => round((float) $row['price'], 2),
            'description' => $row['description'],
            'image' => $row['image'],
            'status' => (int) $row['status'],
            'audit_status' => (int) $row['audit_status'],
            'audit_remark' => $row['audit_remark'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }
}
