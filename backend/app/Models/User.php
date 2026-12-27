<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Crypto;
use App\Core\Database;

/**
 * 用户模型
 *
 * 负责 users 表的数据访问与对外数据结构整形：
 * - 注册 / 登录 / 个人资料相关 SQL
 * - 手机号解密后脱敏输出（138****1234）
 * - 商家角色附带店铺摘要（id/name/audit_status/status）
 */
class User
{
    /** 查询用户时统一返回的列（避免把密码哈希带进业务层之外的地方） */
    private const BASE_COLUMNS = 'id, username, password_hash, nickname, avatar, phone, role, status, created_at';

    /**
     * 按主键查询用户（含密码哈希，仅供服务端内部使用）
     */
    public static function findById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT ' . self::BASE_COLUMNS . ' FROM users WHERE id = ?',
            'i',
            [$id]
        );
    }

    /**
     * 按用户名查询用户（登录用，含密码哈希）
     */
    public static function findByUsername(string $username): ?array
    {
        return Database::fetchOne(
            'SELECT ' . self::BASE_COLUMNS . ' FROM users WHERE username = ?',
            's',
            [$username]
        );
    }

    /**
     * 判断用户名是否已被占用（注册唯一性校验）
     */
    public static function existsByUsername(string $username): bool
    {
        $count = Database::fetchValue('SELECT COUNT(*) FROM users WHERE username = ?', 's', [$username]);
        return (int) $count > 0;
    }

    /**
     * 新增用户（注册），返回自增主键
     */
    public static function create(
        string $username,
        string $passwordHash,
        string $nickname,
        string $phoneCipher,
        string $role
    ): int {
        return Database::insert(
            'INSERT INTO users (username, password_hash, nickname, phone, role, status)
             VALUES (?, ?, ?, ?, ?, 1)',
            'sssss',
            [$username, $passwordHash, $nickname, $phoneCipher, $role]
        );
    }

    /**
     * 更新个人资料
     *
     * @param string|null $phoneCipher 手机号密文；null 表示保持原值不变，空串表示清除
     */
    public static function updateProfile(int $id, string $nickname, ?string $phoneCipher): void
    {
        if ($phoneCipher === null) {
            Database::execute('UPDATE users SET nickname = ? WHERE id = ?', 'si', [$nickname, $id]);
            return;
        }
        Database::execute(
            'UPDATE users SET nickname = ?, phone = ? WHERE id = ?',
            'ssi',
            [$nickname, $phoneCipher, $id]
        );
    }

    /**
     * 更新密码哈希
     */
    public static function updatePassword(int $id, string $passwordHash): void
    {
        Database::execute('UPDATE users SET password_hash = ? WHERE id = ?', 'si', [$passwordHash, $id]);
    }

    /**
     * 更新头像路径
     */
    public static function updateAvatar(int $id, string $avatar): void
    {
        Database::execute('UPDATE users SET avatar = ? WHERE id = ?', 'si', [$avatar, $id]);
    }

    /**
     * 启用 / 禁用用户
     */
    public static function updateStatus(int $id, int $status): void
    {
        Database::execute('UPDATE users SET status = ? WHERE id = ?', 'ii', [$status, $id]);
    }

    /**
     * 管理后台用户分页查询（不含密码字段）
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginate(
        ?string $keyword,
        ?string $role,
        ?int $status,
        int $page,
        int $pageSize
    ): array {
        $where = ['1 = 1'];
        $types = '';
        $params = [];

        if ($keyword !== null && $keyword !== '') {
            $where[] = '(u.username LIKE ? OR u.nickname LIKE ?)';
            $like = '%' . $keyword . '%';
            $types .= 'ss';
            $params[] = $like;
            $params[] = $like;
        }
        if ($role !== null) {
            $where[] = 'u.role = ?';
            $types .= 's';
            $params[] = $role;
        }
        if ($status !== null) {
            $where[] = 'u.status = ?';
            $types .= 'i';
            $params[] = $status;
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM users u WHERE ' . $whereSql,
            $types,
            $params
        );

        $rows = Database::fetchAll(
            'SELECT u.id, u.username, u.nickname, u.avatar, u.role, u.status, u.created_at
             FROM users u
             WHERE ' . $whereSql . '
             ORDER BY u.id DESC
             LIMIT ? OFFSET ?',
            $types . 'ii',
            array_merge($params, [$pageSize, ($page - 1) * $pageSize])
        );

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id' => (int) $row['id'],
                'username' => $row['username'],
                'nickname' => $row['nickname'],
                'avatar' => $row['avatar'],
                'role' => $row['role'],
                'status' => (int) $row['status'],
                'created_at' => $row['created_at'],
            ];
        }

        return ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize];
    }

    /**
     * 输出用户对象（接口文档约定的结构）
     *
     * 手机号解密后脱敏；商家角色附带店铺摘要，无店铺或非商家时 merchant 为 null。
     */
    public static function toPublic(array $row): array
    {
        $merchant = null;
        if (($row['role'] ?? '') === 'merchant') {
            $shop = Database::fetchOne(
                'SELECT id, name, audit_status, status FROM merchants WHERE user_id = ?',
                'i',
                [(int) $row['id']]
            );
            if ($shop !== null) {
                $merchant = [
                    'id' => (int) $shop['id'],
                    'name' => $shop['name'],
                    'audit_status' => (int) $shop['audit_status'],
                    'status' => (int) $shop['status'],
                ];
            }
        }

        return [
            'id' => (int) $row['id'],
            'username' => $row['username'],
            'nickname' => $row['nickname'],
            'avatar' => $row['avatar'],
            'phone' => Crypto::maskPhone(Crypto::decrypt((string) $row['phone'])),
            'role' => $row['role'],
            'status' => (int) $row['status'],
            'merchant' => $merchant,
        ];
    }
}
