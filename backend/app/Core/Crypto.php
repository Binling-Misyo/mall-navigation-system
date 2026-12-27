<?php

declare(strict_types=1);

namespace App\Core;

/**
 * 加解密与脱敏工具
 * 手机号等敏感字段使用 AES-256-CBC 加密后存储。
 */
class Crypto
{
    private static function key(): string
    {
        $key = base64_decode((string) Config::get('app.aes_key', ''), true);
        if ($key === false || strlen($key) !== 32) {
            throw new HttpException(500, '加密密钥配置错误');
        }
        return $key;
    }

    public static function encrypt(string $plain): string
    {
        if ($plain === '') {
            return '';
        }
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($plain, 'AES-256-CBC', self::key(), OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            throw new HttpException(500, '加密失败');
        }
        return base64_encode($iv . $cipher);
    }

    public static function decrypt(string $encoded): string
    {
        if ($encoded === '') {
            return '';
        }
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) <= 16) {
            return '';
        }
        $iv = substr($raw, 0, 16);
        $cipher = substr($raw, 16);
        $plain = openssl_decrypt($cipher, 'AES-256-CBC', self::key(), OPENSSL_RAW_DATA, $iv);
        return $plain === false ? '' : $plain;
    }

    /** 手机号脱敏：138****1234 */
    public static function maskPhone(string $phone): string
    {
        if ($phone === '') {
            return '';
        }
        return strlen($phone) >= 7
            ? substr($phone, 0, 3) . '****' . substr($phone, -4)
            : '****';
    }
}
