<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Upload;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Favorite;
use App\Models\Merchant;
use App\Models\MerchantImage;
use App\Models\Product;
use App\Models\Promotion;

/**
 * 商家后台控制器
 *
 * 店铺资料 / 营业状态 / Logo / 店铺图片 / 优惠管理 / 本店概览。
 * 仅 role=merchant 可访问；所有操作均限定在本人店铺范围内。
 */
class MerchantConsoleController
{
    /** 单次上传店铺图片数量上限 */
    private const MAX_UPLOAD_PER_TIME = 5;

    /** 店铺图片总数上限 */
    private const MAX_IMAGES_TOTAL = 20;

    /**
     * GET /api/merchant/shop：我的店铺（未创建资料时返回 data:null）
     */
    public function shopGet(): void
    {
        $user = Auth::requireLogin();
        $shop = Merchant::findByUserId((int) $user['id']);
        if ($shop === null) {
            Response::ok(null);
        }
        $detail = Merchant::findDetailRow((int) $shop['id']);
        Response::ok($this->buildShopDetail($detail));
    }

    /**
     * PUT /api/merchant/shop：保存店铺资料
     *
     * 首次保存即创建店铺（audit_status=0 待审核）；
     * 更新已创建店铺不重置审核状态，但清空审核备注。
     */
    public function shopUpdate(): void
    {
        $user = Auth::requireLogin();
        $json = Request::json();

        $name = (string) Validator::str($json, 'name', '店铺名称', 1, 50);
        $categoryId = (int) Validator::int($json, 'category_id', '分类', 1);
        $address = (string) Validator::str($json, 'address', '地址', 1, 100);
        $floorNo = (string) Validator::str($json, 'floor_no', '楼层', 1, 10);
        $shopNo = (string) Validator::str($json, 'shop_no', '铺位号', 1, 20);
        $lng = (float) Validator::number($json, 'lng', '经度', -180, 180);
        $lat = (float) Validator::number($json, 'lat', '纬度', -90, 90);
        $openingHours = (string) Validator::str($json, 'opening_hours', '营业时间', 1, 50);
        $phone = Validator::str($json, 'phone', '联系电话', 1, 20, false) ?? '';
        $description = Validator::str($json, 'description', '店铺简介', 1, 500, false) ?? '';

        if (Category::findById($categoryId) === null) {
            throw new HttpException(400, '所选分类不存在');
        }

        $existing = Merchant::findByUserId((int) $user['id']);
        if ($existing === null) {
            $merchantId = Merchant::create([
                'user_id' => (int) $user['id'],
                'name' => $name,
                'category_id' => $categoryId,
                'address' => $address,
                'floor_no' => $floorNo,
                'shop_no' => $shopNo,
                'lng' => $lng,
                'lat' => $lat,
                'opening_hours' => $openingHours,
                'phone' => $phone,
                'description' => $description,
                'status' => 1,
                'audit_status' => 0,
            ]);
        } else {
            $merchantId = (int) $existing['id'];
            Merchant::update($merchantId, [
                'name' => $name,
                'category_id' => $categoryId,
                'address' => $address,
                'floor_no' => $floorNo,
                'shop_no' => $shopNo,
                'lng' => $lng,
                'lat' => $lat,
                'opening_hours' => $openingHours,
                'phone' => $phone,
                'description' => $description,
                'audit_remark' => '',
            ]);
        }

        Response::ok($this->buildShopDetail(Merchant::findDetailRow($merchantId)), '店铺资料已保存');
    }

    /**
     * PUT /api/merchant/shop/status：切换营业状态（须审核通过，否则 422）
     */
    public function shopStatus(): void
    {
        $shop = $this->requireShop();
        if ((int) $shop['audit_status'] !== 1) {
            throw new HttpException(422, '店铺尚未通过审核，暂不能修改营业状态');
        }

        $json = Request::json();
        $status = (int) Validator::int($json, 'status', '营业状态', 0, 1);

        Merchant::updateStatus((int) $shop['id'], $status);
        Response::ok(['status' => $status], $status === 1 ? '已开始营业' : '已切换为休息');
    }

    /**
     * POST /api/merchant/shop/logo：上传店铺 Logo（≤2MB），替换时删除旧文件
     */
    public function logoUpload(): void
    {
        $shop = $this->requireShop();

        $file = Request::file('logo');
        if ($file === null) {
            throw new HttpException(400, '请选择 Logo 图片');
        }

        $maxBytes = (int) Config::get('upload.logo_max', 2 * 1024 * 1024);
        $path = Upload::save($file, 'merchants', $maxBytes);

        Merchant::update((int) $shop['id'], ['logo' => $path]);
        Upload::delete($shop['logo'] ?? '');

        Response::ok(['logo' => $path], 'Logo 已更新');
    }

    /**
     * GET /api/merchant/shop/images：店铺图片列表
     */
    public function imagesList(): void
    {
        $shop = $this->requireShop();
        Response::ok(MerchantImage::listByMerchant((int) $shop['id']));
    }

    /**
     * POST /api/merchant/shop/images：上传店铺图片（单次 ≤5 张，总数 ≤20，单张 ≤5MB）
     */
    public function imagesUpload(): void
    {
        $shop = $this->requireShop();

        $files = Request::files('images');
        if ($files === []) {
            throw new HttpException(400, '请选择要上传的图片');
        }
        if (count($files) > self::MAX_UPLOAD_PER_TIME) {
            throw new HttpException(400, sprintf('单次最多上传 %d 张图片', self::MAX_UPLOAD_PER_TIME));
        }

        $merchantId = (int) $shop['id'];
        $existing = MerchantImage::countByMerchant($merchantId);
        if ($existing + count($files) > self::MAX_IMAGES_TOTAL) {
            throw new HttpException(400, sprintf('店铺图片总数不能超过 %d 张', self::MAX_IMAGES_TOTAL));
        }

        $maxBytes = (int) Config::get('upload.shop_img_max', 5 * 1024 * 1024);
        $saved = [];
        $sort = MerchantImage::maxSort($merchantId);
        try {
            foreach ($files as $file) {
                $path = Upload::save($file, 'merchants', $maxBytes);
                $sort++;
                $imageId = MerchantImage::add($merchantId, $path, $sort);
                $saved[] = ['id' => $imageId, 'path' => $path, 'sort' => $sort];
            }
        } catch (\Throwable $e) {
            // 中途失败时回滚已保存的图片（物理文件 + 数据库记录）
            foreach ($saved as $item) {
                Upload::delete($item['path']);
                MerchantImage::delete((int) $item['id']);
            }
            throw $e;
        }

        Response::ok(['images' => $saved], '图片上传成功');
    }

    /**
     * DELETE /api/merchant/shop/images/{id}：删除本店图片（同时删除物理文件）
     */
    public function imageDelete(array $params): void
    {
        $shop = $this->requireShop();
        $id = $this->parseId($params['id'] ?? '');

        $image = MerchantImage::findById($id);
        if ($image === null || (int) $image['merchant_id'] !== (int) $shop['id']) {
            throw new HttpException(404, '图片不存在');
        }

        MerchantImage::delete($id);
        Upload::delete($image['path']);

        Response::ok(null, '图片已删除');
    }

    /**
     * GET /api/merchant/promotions：优惠分页
     */
    public function promotions(): void
    {
        $shop = $this->requireShop();
        [$page, $pageSize] = Validator::page();
        Response::ok(Promotion::paginateByMerchant((int) $shop['id'], $page, $pageSize));
    }

    /**
     * POST /api/merchant/promotions：新增优惠
     */
    public function promotionCreate(): void
    {
        $shop = $this->requireShop();
        $json = Request::json();

        [$title, $content, $startAt, $endAt, $status] = $this->validatePromotion($json);

        $promotionId = Promotion::create((int) $shop['id'], $title, $content, $startAt, $endAt, $status);
        Response::ok(['id' => $promotionId], '优惠已创建');
    }

    /**
     * PUT /api/merchant/promotions/{id}：修改优惠（全量更新，仅限本店）
     */
    public function promotionUpdate(array $params): void
    {
        $shop = $this->requireShop();
        $id = $this->parseId($params['id'] ?? '');

        $promotion = Promotion::findById($id);
        if ($promotion === null || (int) $promotion['merchant_id'] !== (int) $shop['id']) {
            throw new HttpException(404, '优惠不存在');
        }

        $json = Request::json();
        [$title, $content, $startAt, $endAt, $status] = $this->validatePromotion($json);

        Promotion::update($id, $title, $content, $startAt, $endAt, $status);
        Response::ok(null, '优惠已更新');
    }

    /**
     * DELETE /api/merchant/promotions/{id}：删除优惠（仅限本店）
     */
    public function promotionDelete(array $params): void
    {
        $shop = $this->requireShop();
        $id = $this->parseId($params['id'] ?? '');

        $promotion = Promotion::findById($id);
        if ($promotion === null || (int) $promotion['merchant_id'] !== (int) $shop['id']) {
            throw new HttpException(404, '优惠不存在');
        }

        Promotion::delete($id);
        Response::ok(null, '优惠已删除');
    }

    /**
     * GET /api/merchant/products：本店商品分页（关键词 / 审核状态筛选）
     */
    public function products(): void
    {
        $shop = $this->requireShop();
        [$page, $pageSize] = Validator::page();

        $keyword = Request::query('keyword');
        $keyword = is_string($keyword) ? trim($keyword) : null;

        $auditStatus = Request::intQuery('audit_status', -1);
        $auditStatus = $auditStatus >= 0 && $auditStatus <= 2 ? $auditStatus : null;

        Response::ok(Product::paginateByMerchant((int) $shop['id'], $keyword, $auditStatus, $page, $pageSize));
    }

    /**
     * POST /api/merchant/products：新增商品（提交后进入待审核）
     */
    public function productCreate(): void
    {
        $shop = $this->requireShop();
        $json = Request::json();
        [$name, $price, $description, $image, $status] = $this->validateProduct($json);

        $productId = Product::create([
            'merchant_id' => (int) $shop['id'],
            'name' => $name,
            'price' => $price,
            'description' => $description,
            'image' => $image,
            'status' => $status,
            'audit_status' => 0,
        ]);
        Response::ok(['id' => $productId], '商品已提交审核');
    }

    /**
     * PUT /api/merchant/products/{id}：修改商品（内容更新后重新进入待审核）
     */
    public function productUpdate(array $params): void
    {
        $shop = $this->requireShop();
        $id = $this->parseId($params['id'] ?? '');

        $product = Product::findForMerchant($id, (int) $shop['id']);
        if ($product === null) {
            throw new HttpException(404, '商品不存在');
        }

        $json = Request::json();
        [$name, $price, $description, $image, $status] = $this->validateProduct($json);

        Product::update($id, [
            'name' => $name,
            'price' => $price,
            'description' => $description,
            'image' => $image,
            'status' => $status,
            'audit_status' => 0,
            'audit_remark' => '',
        ]);

        // 图片被替换时删除旧文件
        if ($image !== (string) $product['image']) {
            Upload::delete((string) $product['image']);
        }

        Response::ok(null, '商品已更新，需重新审核');
    }

    /**
     * PUT /api/merchant/products/{id}/status：上架 / 下架切换
     */
    public function productStatus(array $params): void
    {
        $shop = $this->requireShop();
        $id = $this->parseId($params['id'] ?? '');

        $product = Product::findForMerchant($id, (int) $shop['id']);
        if ($product === null) {
            throw new HttpException(404, '商品不存在');
        }

        $json = Request::json();
        $status = (int) Validator::int($json, 'status', '上架状态', 0, 1);

        Product::update($id, ['status' => $status]);
        Response::ok(['status' => $status], $status === 1 ? '商品已上架' : '商品已下架');
    }

    /**
     * DELETE /api/merchant/products/{id}：删除商品（同时删除图片文件）
     */
    public function productDelete(array $params): void
    {
        $shop = $this->requireShop();
        $id = $this->parseId($params['id'] ?? '');

        $product = Product::findForMerchant($id, (int) $shop['id']);
        if ($product === null) {
            throw new HttpException(404, '商品不存在');
        }

        Product::delete($id);
        Upload::delete((string) $product['image']);
        Response::ok(null, '商品已删除');
    }

    /**
     * POST /api/merchant/products/image：上传商品图片（≤2MB，返回相对路径）
     */
    public function productImage(): void
    {
        $this->requireShop();

        $file = Request::file('image');
        if ($file === null) {
            throw new HttpException(400, '请选择商品图片');
        }

        $maxBytes = (int) Config::get('upload.product_img_max', 2 * 1024 * 1024);
        $path = Upload::save($file, 'products', $maxBytes);

        Response::ok(['image' => $path], '图片上传成功');
    }

    /**
     * 校验商品表单字段
     *
     * @return array{0: string, 1: float, 2: string, 3: string, 4: int}
     */
    private function validateProduct(array $json): array
    {
        $name = (string) Validator::str($json, 'name', '商品名称', 1, 100);
        $price = (float) Validator::number($json, 'price', '商品价格', 0, 999999);
        $description = Validator::str($json, 'description', '商品简介', 1, 500, false) ?? '';
        $image = Validator::str($json, 'image', '商品图片', 1, 255, false) ?? '';
        if ($image !== '' && (!str_starts_with($image, '/uploads/') || str_contains($image, '..'))) {
            throw new HttpException(400, '商品图片路径非法');
        }
        $status = (int) (Validator::int($json, 'status', '上架状态', 0, 1, false) ?? 1);

        return [$name, round($price, 2), $description, $image, $status];
    }

    /**
     * GET /api/merchant/stats：本店概览统计
     */
    public function stats(): void
    {
        $user = Auth::requireLogin();
        $shop = Merchant::findByUserId((int) $user['id']);

        if ($shop === null) {
            // 未创建店铺时返回全 0 概览，便于前端直接渲染
            Response::ok([
                'favorite_count' => 0,
                'comment_count' => 0,
                'unreplied_count' => 0,
                'avg_rating' => 0.0,
                'promotion_count' => 0,
                'image_count' => 0,
                'comment_trend_7d' => Comment::trend7d(0),
            ]);
        }

        $merchantId = (int) $shop['id'];
        Response::ok([
            'favorite_count' => Favorite::countByMerchant($merchantId),
            'comment_count' => Comment::countByMerchant($merchantId),
            'unreplied_count' => Comment::countUnreplied($merchantId),
            'avg_rating' => Comment::avgRating($merchantId),
            'promotion_count' => Promotion::countByMerchant($merchantId),
            'image_count' => MerchantImage::countByMerchant($merchantId),
            'comment_trend_7d' => Comment::trend7d($merchantId),
        ]);
    }

    /**
     * 获取当前登录商家的店铺详情行（不存在时 404）
     */
    private function requireShop(): array
    {
        $user = Auth::requireLogin();
        $shop = Merchant::findByUserId((int) $user['id']);
        if ($shop === null) {
            throw new HttpException(404, '请先完善店铺资料');
        }
        $detail = Merchant::findDetailRow((int) $shop['id']);
        if ($detail === null) {
            throw new HttpException(404, '请先完善店铺资料');
        }
        return $detail;
    }

    /**
     * 组装商家后台店铺详情（同公开详情 + 审核 / 归属字段）
     */
    private function buildShopDetail(array $row): array
    {
        $merchantId = (int) $row['id'];
        return Merchant::shapeDetail(
            $row,
            MerchantImage::pathsByMerchant($merchantId),
            Promotion::activeByMerchant($merchantId),
            Favorite::isFavorited((int) $row['user_id'], $merchantId),
            true
        );
    }

    /**
     * 校验优惠表单字段
     *
     * @return array{0: string, 1: string, 2: ?string, 3: ?string, 4: int}
     */
    private function validatePromotion(array $json): array
    {
        $title = (string) Validator::str($json, 'title', '优惠标题', 1, 50);
        $content = (string) Validator::str($json, 'content', '优惠内容', 1, 300);
        $startAt = $this->parseDate($json['start_at'] ?? null, '开始日期');
        $endAt = $this->parseDate($json['end_at'] ?? null, '结束日期');

        if ($startAt !== null && $endAt !== null && strcmp($startAt, $endAt) > 0) {
            throw new HttpException(400, '开始日期不能晚于结束日期');
        }

        $status = (int) (Validator::int($json, 'status', '优惠状态', 0, 1, false) ?? 1);
        return [$title, $content, $startAt, $endAt, $status];
    }

    /**
     * 解析 YYYY-MM-DD 日期，空值返回 null
     */
    private function parseDate(mixed $value, string $label): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            throw new HttpException(400, $label . '格式应为 YYYY-MM-DD');
        }
        if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw new HttpException(400, $label . '不是有效日期');
        }
        return $value;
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
