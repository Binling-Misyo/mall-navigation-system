<?php

declare(strict_types=1);

namespace App\Core;

/**
 * 上传文件处理
 * 验证：错误码、大小、扩展名白名单、finfo MIME、getimagesize 真实性
 * 保存：随机文件名，按 uploads/{子目录}/{年月日}/ 统一归档
 */
class Upload
{
    private const MIME_EXT_MAP = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * 保存上传图片，返回相对路径（/uploads/...）
     * @throws HttpException 400/500
     */
    public static function save(array $file, string $subdir, int $maxBytes): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new HttpException(400, self::errorMessage((int) $file['error']));
        }
        if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
            throw new HttpException(400, sprintf('图片大小不能超过 %.1fMB', $maxBytes / 1024 / 1024));
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new HttpException(400, '非法上传文件');
        }

        $info = @getimagesize($file['tmp_name']);
        if ($info === false) {
            throw new HttpException(400, '文件不是有效图片');
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!is_string($mime) || !isset(self::MIME_EXT_MAP[$mime])) {
            throw new HttpException(400, '仅支持 JPG/PNG/WEBP 格式图片');
        }
        $ext = self::MIME_EXT_MAP[$mime];

        $relativeDir = 'uploads/' . trim($subdir, '/') . '/' . date('Ymd');
        $absoluteDir = BASE_PATH . '/public/' . $relativeDir;
        if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0777, true) && !is_dir($absoluteDir)) {
            throw new HttpException(500, '上传目录创建失败');
        }

        $fileName = bin2hex(random_bytes(8)) . '.' . $ext;
        $absolutePath = $absoluteDir . '/' . $fileName;
        if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
            throw new HttpException(500, '文件保存失败');
        }

        return '/' . $relativeDir . '/' . $fileName;
    }

    /** 删除 uploads 下的物理文件（路径安全校验） */
    public static function delete(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '' || !str_starts_with($relativePath, '/uploads/')) {
            return;
        }
        $absolute = realpath(BASE_PATH . '/public' . $relativePath);
        $uploadRoot = realpath(BASE_PATH . '/public/uploads');
        if ($absolute === false || $uploadRoot === false || !str_starts_with($absolute, $uploadRoot)) {
            return;
        }
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    private static function errorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => '文件大小超出限制',
            UPLOAD_ERR_PARTIAL => '文件仅部分上传',
            UPLOAD_ERR_NO_FILE => '未选择文件',
            UPLOAD_ERR_NO_TMP_DIR => '服务器缺少临时目录',
            UPLOAD_ERR_CANT_WRITE => '服务器写入失败',
            default => '上传失败',
        };
    }
}
