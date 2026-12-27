<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * 系统设置模型
 *
 * 负责 settings 表（键值对）的数据访问：
 * - 商场名称 / 地址 / 入口经纬度（导航起点）
 * - 键不存在时自动插入（ON DUPLICATE KEY UPDATE）
 */
class Setting
{
    /**
     * 读取全部设置（skey => svalue）
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        $rows = Database::fetchAll('SELECT skey, svalue FROM settings');
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['skey']] = (string) $row['svalue'];
        }
        return $map;
    }

    /**
     * 前台公开设置（名称 / 地址 / 入口坐标）
     *
     * @return array{mall_name: string, mall_address: string, entrance_lng: float, entrance_lat: float}
     */
    public static function publicSettings(): array
    {
        $map = self::all();
        return [
            'mall_name' => $map['mall_name'] ?? '',
            'mall_address' => $map['mall_address'] ?? '',
            'entrance_lng' => isset($map['entrance_lng']) ? (float) $map['entrance_lng'] : 0.0,
            'entrance_lat' => isset($map['entrance_lat']) ? (float) $map['entrance_lat'] : 0.0,
        ];
    }

    /**
     * 批量保存设置（存在则更新，不存在则插入）
     *
     * @param array<string, string> $values skey => svalue
     */
    public static function save(array $values): void
    {
        foreach ($values as $key => $value) {
            Database::execute(
                'INSERT INTO settings (skey, svalue) VALUES (?, ?) AS new
                 ON DUPLICATE KEY UPDATE svalue = new.svalue',
                'ss',
                [$key, $value]
            );
        }
    }
}
