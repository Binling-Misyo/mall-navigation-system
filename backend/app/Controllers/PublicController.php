<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Favorite;
use App\Models\Merchant;
use App\Models\MerchantImage;
use App\Models\Notice;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Setting;

/**
 * 公开浏览控制器
 *
 * 负责商场设置、分类、公告、商家列表 / 详情 / 评价、导航坐标等游客可访问接口。
 */
class PublicController
{
    /**
     * GET /api/settings/public：商场公开设置（名称 / 地址 / 入口坐标）
     */
    public function settings(): void
    {
        Response::ok(Setting::publicSettings());
    }

    /**
     * GET /api/categories：分类列表（附带可见商家数量，按 sort 升序）
     */
    public function categories(): void
    {
        Response::ok(Category::allPublic());
    }

    /**
     * GET /api/notices：公告分页（仅显示中）
     */
    public function notices(): void
    {
        [$page, $pageSize] = Validator::page();
        Response::ok(Notice::paginatePublic($page, $pageSize));
    }

    /**
     * GET /api/notices/{id}：公告详情
     */
    public function noticeDetail(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        $notice = Notice::findVisible($id);
        if ($notice === null) {
            throw new HttpException(404, '公告不存在');
        }
        Response::ok([
            'id' => (int) $notice['id'],
            'title' => $notice['title'],
            'content' => $notice['content'],
            'created_at' => $notice['created_at'],
        ]);
    }

    /**
     * GET /api/merchants：商家分页（关键字 / 分类 / 排序）
     *
     * 仅返回审核通过且营业中的商家。
     */
    public function merchants(): void
    {
        [$page, $pageSize] = Validator::page();

        $keyword = Request::query('keyword');
        $keyword = is_string($keyword) ? trim($keyword) : null;

        $categoryId = Request::intQuery('category_id', 0);
        $categoryId = $categoryId > 0 ? $categoryId : null;

        $sort = Request::query('sort');
        $sort = is_string($sort) && in_array($sort, ['default', 'rating', 'newest'], true)
            ? $sort
            : 'default';

        $result = Merchant::paginatePublic($keyword, $categoryId, $sort, $page, $pageSize);

        // 列表卡片商品带：每家商家附最多 6 个在售商品（审核通过且上架、有图）
        $merchantIds = array_map(
            static fn (array $row): int => (int) $row['id'],
            $result['list']
        );
        $topProducts = Product::topByMerchants($merchantIds);
        foreach ($result['list'] as &$row) {
            $row['top_products'] = $topProducts[(int) $row['id']] ?? [];
        }
        unset($row);

        // 关键词非空时附带命中的在售商品名，便于前端展示“相关商品”
        if ($keyword !== null && $keyword !== '') {
            $matches = Product::matchNamesByMerchants($merchantIds, $keyword);
            foreach ($result['list'] as &$row) {
                $row['matched_products'] = $matches[(int) $row['id']] ?? [];
            }
            unset($row);
        }

        Response::ok($result);
    }

    /**
     * GET /api/products：商品搜索分页（关键字 / 分类 / 排序）
     *
     * 仅返回上架且审核通过的商品，且所属商家公开可见；关键词支持同义词扩展。
     * 每条商品附带所属商家摘要（merchant_id / merchant_name / 楼层铺位），供商品卡跳转店铺。
     */
    public function products(): void
    {
        [$page, $pageSize] = Validator::page();

        $keyword = Request::query('keyword');
        $keyword = is_string($keyword) ? trim($keyword) : null;

        $categoryId = Request::intQuery('category_id', 0);
        $categoryId = $categoryId > 0 ? $categoryId : null;

        $sort = Request::query('sort');
        $sort = is_string($sort) && in_array($sort, ['default', 'price_asc', 'price_desc', 'newest'], true)
            ? $sort
            : 'default';

        Response::ok(Product::paginatePublic($keyword, $categoryId, $sort, $page, $pageSize));
    }

    /**
     * GET /api/merchants/{id}：商家详情（含图片、有效优惠、评分、收藏状态）
     */
    public function merchantDetail(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        $row = Merchant::findDetailRow($id);
        if ($row === null || !Merchant::isVisible($row)) {
            throw new HttpException(404, '商家不存在或未开放');
        }
        Response::ok($this->buildDetail($row));
    }

    /**
     * GET /api/merchants/{id}/products：商家在售商品（审核通过且上架）
     */
    public function merchantProducts(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        $merchant = Merchant::findById($id);
        if ($merchant === null || !Merchant::isVisible($merchant)) {
            throw new HttpException(404, '商家不存在或未开放');
        }
        Response::ok(Product::activeByMerchant($id));
    }

    /**
     * GET /api/merchants/{id}/comments：商家评价分页（仅显示中）
     */
    public function merchantComments(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        $merchant = Merchant::findById($id);
        if ($merchant === null || !Merchant::isVisible($merchant)) {
            throw new HttpException(404, '商家不存在或未开放');
        }
        [$page, $pageSize] = Validator::page();
        Response::ok(Comment::paginatePublic($id, $page, $pageSize));
    }

    /**
     * GET /api/navigation/route：导航起点（商场入口）与终点（商家）坐标
     */
    public function navigation(): void
    {
        $merchantId = Request::intQuery('merchant_id', 0);
        if ($merchantId <= 0) {
            throw new HttpException(400, '请选择要导航的商家');
        }

        $merchant = Merchant::findById($merchantId);
        if ($merchant === null || !Merchant::isVisible($merchant)) {
            throw new HttpException(404, '商家不存在或未开放');
        }

        $settings = Setting::publicSettings();
        Response::ok([
            'mall' => [
                'name' => $settings['mall_name'],
                'address' => $settings['mall_address'],
            ],
            'entrance' => [
                'lng' => $settings['entrance_lng'],
                'lat' => $settings['entrance_lat'],
            ],
            'merchant' => [
                'id' => (int) $merchant['id'],
                'name' => $merchant['name'],
                'floor_no' => $merchant['floor_no'],
                'shop_no' => $merchant['shop_no'],
                'lng' => (float) $merchant['lng'],
                'lat' => (float) $merchant['lat'],
            ],
        ]);
    }

    /**
     * 组装商家详情数据（图片 / 有效优惠 / 当前用户收藏状态）
     */
    private function buildDetail(array $row): array
    {
        $merchantId = (int) $row['id'];
        $images = MerchantImage::pathsByMerchant($merchantId);
        $promotions = Promotion::activeByMerchant($merchantId);

        $viewer = Auth::current();
        $favorited = $viewer !== null && Favorite::isFavorited((int) $viewer['id'], $merchantId);

        return Merchant::shapeDetail($row, $images, $promotions, $favorited, false);
    }

    /**
     * 解析路径参数为正整数（格式非法视为资源不存在）
     */
    private function parseId(string $value): int
    {
        if (!ctype_digit($value) || (int) $value <= 0) {
            throw new HttpException(404, '资源不存在');
        }
        return (int) $value;
    }
}
