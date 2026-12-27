<?php

declare(strict_types=1);

namespace App\Core;

use mysqli;
use mysqli_result;
use mysqli_stmt;

/**
 * 数据库访问基础类（单例 + MySQLi 预处理封装）
 * 全项目所有 SQL 均通过本类执行，杜绝拼接注入。
 */
class Database
{
    private static ?mysqli $conn = null;

    private function __construct()
    {
    }

    /** 获取数据库连接（懒加载单例） */
    public static function conn(): mysqli
    {
        if (self::$conn === null) {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            try {
                self::$conn = new mysqli(
                    (string) Config::get('db.host', '127.0.0.1'),
                    (string) Config::get('db.user', 'root'),
                    (string) Config::get('db.pass', ''),
                    (string) Config::get('db.name', ''),
                    (int) Config::get('db.port', 3306)
                );
                self::$conn->set_charset((string) Config::get('db.charset', 'utf8mb4'));
            } catch (\mysqli_sql_exception $e) {
                throw new HttpException(500, '数据库连接失败');
            }
        }
        return self::$conn;
    }

    /**
     * 执行预处理语句
     * @param string $sql    含 ? 占位符的 SQL
     * @param string $types  绑定类型串（i/d/s/b），与 $params 一一对应
     * @param array  $params 参数数组
     */
    public static function run(string $sql, string $types = '', array $params = []): mysqli_stmt
    {
        if (Config::get('app.debug') === true) {
            // 调试模式下记录 SQL（不含参数值）
            error_log('[SQL] ' . $sql);
        }
        $stmt = self::conn()->prepare($sql);
        if ($types !== '' && $params !== []) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt;
    }

    /** 查询多行，返回关联数组列表 */
    public static function fetchAll(string $sql, string $types = '', array $params = []): array
    {
        $stmt = self::run($sql, $types, $params);
        $result = $stmt->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** 查询单行，未命中返回 null */
    public static function fetchOne(string $sql, string $types = '', array $params = []): ?array
    {
        $stmt = self::run($sql, $types, $params);
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row === null ? null : $row;
    }

    /** 查询单个标量值 */
    public static function fetchValue(string $sql, string $types = '', array $params = []): mixed
    {
        $stmt = self::run($sql, $types, $params);
        $result = $stmt->get_result();
        $value = $result->fetch_row()[0] ?? null;
        $stmt->close();
        return $value;
    }

    /** 执行写操作，返回受影响行数 */
    public static function execute(string $sql, string $types = '', array $params = []): int
    {
        $stmt = self::run($sql, $types, $params);
        $affected = $stmt->affected_rows;
        $stmt->close();
        return $affected;
    }

    /** 执行 INSERT，返回自增 ID */
    public static function insert(string $sql, string $types = '', array $params = []): int
    {
        $stmt = self::run($sql, $types, $params);
        $id = $stmt->insert_id;
        $stmt->close();
        return $id;
    }

    public static function begin(): void
    {
        self::conn()->begin_transaction();
    }

    public static function commit(): void
    {
        self::conn()->commit();
    }

    public static function rollback(): void
    {
        self::conn()->rollback();
    }
}
