<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Comment;
use App\Models\Merchant;

/**
 * CSV 导出控制器
 *
 * 实现思路（课程要求的文件读写）：
 * 1. tempnam 生成临时文件
 * 2. fopen/fwrite 写 UTF-8 BOM + fputcsv 逐行写数据
 * 3. register_shutdown_function 在响应结束后删除临时文件
 * 4. Response::download 以附件形式输出
 */
class ExportController
{
    /** 商家审核状态中文映射 */
    private const AUDIT_LABELS = [0 => '待审核', 1 => '已通过', 2 => '已驳回'];

    /** 评价显示状态中文映射 */
    private const STATUS_LABELS = [0 => '隐藏', 1 => '显示'];

    /**
     * GET /api/admin/export/merchants.csv：导出商家 CSV
     *
     * 列：ID,名称,分类,楼层,铺位,地址,营业时间,评分,收藏数,审核状态,创建时间
     */
    public function merchantsCsv(): void
    {
        $keyword = Request::query('keyword');
        $keyword = is_string($keyword) ? trim($keyword) : null;

        $categoryId = Request::intQuery('category_id', 0);
        $categoryId = $categoryId > 0 ? $categoryId : null;

        $auditStatus = Request::intQuery('audit_status', -1);
        $auditStatus = $auditStatus >= 0 && $auditStatus <= 2 ? $auditStatus : null;

        $rows = Merchant::rowsForExport($keyword, $categoryId, $auditStatus);

        $handle = $this->openTempFile($file);
        fputcsv($handle, ['ID', '名称', '分类', '楼层', '铺位', '地址', '营业时间', '评分', '收藏数', '审核状态', '创建时间']);
        foreach ($rows as $row) {
            fputcsv($handle, [
                (int) $row['id'],
                $row['name'],
                $row['category_name'],
                $row['floor_no'],
                $row['shop_no'],
                $row['address'],
                $row['opening_hours'],
                number_format($row['rating'] === null ? 0.0 : (float) $row['rating'], 1, '.', ''),
                (int) $row['favorite_count'],
                self::AUDIT_LABELS[(int) $row['audit_status']] ?? '未知',
                $row['created_at'],
            ]);
        }
        fclose($handle);

        $this->download($file, 'merchants_' . date('Ymd') . '.csv');
    }

    /**
     * GET /api/admin/export/comments.csv：导出评价 CSV
     *
     * 列：ID,商家,用户,评分,内容,商家回复,状态,时间
     */
    public function commentsCsv(): void
    {
        $merchantId = Request::intQuery('merchant_id', 0);
        $merchantId = $merchantId > 0 ? $merchantId : null;

        $status = Request::intQuery('status', -1);
        $status = $status === 0 || $status === 1 ? $status : null;

        $rows = Comment::rowsForExport($merchantId, $status);

        $handle = $this->openTempFile($file);
        fputcsv($handle, ['ID', '商家', '用户', '评分', '内容', '商家回复', '状态', '时间']);
        foreach ($rows as $row) {
            fputcsv($handle, [
                (int) $row['id'],
                $row['merchant_name'],
                $row['nickname'],
                (int) $row['rating'],
                $row['content'],
                $row['reply'],
                self::STATUS_LABELS[(int) $row['status']] ?? '未知',
                $row['created_at'],
            ]);
        }
        fclose($handle);

        $this->download($file, 'comments_' . date('Ymd') . '.csv');
    }

    /**
     * 创建临时文件并写入 UTF-8 BOM，返回文件句柄
     *
     * 优先使用项目内 storage/tmp（Web 服务进程一定有写权限），
     * 系统临时目录作为兜底，避免 Apache 运行账户无系统 Temp 权限时导出失败。
     *
     * @param string $file 出参：临时文件绝对路径
     * @return resource
     */
    private function openTempFile(&$file)
    {
        $candidates = [BASE_PATH . '/storage/tmp', sys_get_temp_dir()];
        $file = false;
        foreach ($candidates as $dir) {
            if ($dir === '') {
                continue;
            }
            if (!is_dir($dir) && !@mkdir($dir, 0777, true) && !is_dir($dir)) {
                continue;
            }
            $file = tempnam($dir, 'mallnav_csv_');
            if ($file !== false) {
                break;
            }
        }
        if ($file === false) {
            throw new HttpException(500, '临时文件创建失败');
        }
        $handle = fopen($file, 'wb');
        if ($handle === false) {
            @unlink($file);
            throw new HttpException(500, '导出文件创建失败');
        }
        // UTF-8 BOM，保证 Excel 直接打开不乱码
        fwrite($handle, "\xEF\xBB\xBF");
        return $handle;
    }

    /**
     * 输出下载响应，并注册响应结束后的临时文件清理
     */
    private function download(string $file, string $downloadName): never
    {
        register_shutdown_function(static function () use ($file): void {
            if (is_file($file)) {
                @unlink($file);
            }
        });
        Response::download($file, $downloadName);
    }
}
