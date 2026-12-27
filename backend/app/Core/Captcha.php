<?php

declare(strict_types=1);

namespace App\Core;

/**
 * 图形验证码（GD 绘制 + Session 校验）
 * 4 位字符，忽略大小写，5 分钟有效，一次性使用。
 */
class Captcha
{
    private const LENGTH = 4;
    private const TTL = 300;
    private const CHARS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    /** 生成 PNG 验证码并输出（不返回） */
    public static function generate(): never
    {
        $code = '';
        $max = strlen(self::CHARS) - 1;
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::CHARS[random_int(0, $max)];
        }

        $_SESSION['captcha_code'] = strtoupper($code);
        $_SESSION['captcha_expire'] = time() + self::TTL;

        $width = 120;
        $height = 44;
        $image = imagecreatetruecolor($width, $height);

        $bg = imagecolorallocate($image, 245, 247, 252);
        imagefilledrectangle($image, 0, 0, $width, $height, $bg);

        // 干扰噪点
        for ($i = 0; $i < 90; $i++) {
            $color = imagecolorallocate($image, random_int(160, 220), random_int(160, 220), random_int(160, 220));
            imagesetpixel($image, random_int(0, $width), random_int(0, $height), $color);
        }
        // 干扰线
        for ($i = 0; $i < 5; $i++) {
            $color = imagecolorallocate($image, random_int(120, 190), random_int(120, 190), random_int(120, 190));
            imageline(
                $image,
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                $color
            );
        }

        $fontFile = 'C:/Windows/Fonts/arialbd.ttf';
        $useTtf = is_file($fontFile);
        for ($i = 0; $i < self::LENGTH; $i++) {
            $color = imagecolorallocate($image, random_int(20, 90), random_int(20, 90), random_int(120, 200));
            $char = $code[$i];
            if ($useTtf) {
                imagettftext(
                    $image,
                    random_int(20, 24),
                    random_int(-18, 18),
                    14 + $i * 26,
                    random_int(28, 36),
                    $color,
                    $fontFile,
                    $char
                );
            } else {
                imagestring($image, 5, 12 + $i * 26, random_int(12, 22), $char, $color);
            }
        }

        header('Content-Type: image/png');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        imagepng($image);
        imagedestroy($image);
        exit;
    }

    /** 校验验证码（一次性，失败抛 422） */
    public static function verify(?string $input): void
    {
        $code = $_SESSION['captcha_code'] ?? null;
        $expire = $_SESSION['captcha_expire'] ?? 0;
        // 一次性：无论对错均作废
        unset($_SESSION['captcha_code'], $_SESSION['captcha_expire']);

        if ($input === null || trim($input) === '') {
            throw new HttpException(422, '请输入验证码');
        }
        if ($code === null || time() > (int) $expire) {
            throw new HttpException(422, '验证码已过期，请刷新');
        }
        if (strtoupper(trim($input)) !== $code) {
            throw new HttpException(422, '验证码错误');
        }
    }
}
