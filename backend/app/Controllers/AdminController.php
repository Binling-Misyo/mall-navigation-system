<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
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
use App\Models\Notice;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Setting;
use App\Models\User;

/**
 * 管理后台控制器
 *
 * 统计、商家审核 / 维护 / 删除、用户管理、分类管理、评价管理、公告管理、系统设置。
 * 仅 role=admin 可访问；删除商家采用事务保证级联一致性。
 */
class AdminController
{
    /**
     * GET /api/admin/stats：后台统计（总数 / 分类分布 / 近 7 天趋势 / 热门商家）
     */
    public function stats(): void
    {
        $userCount = (int) Database::fetchValue('SELECT COUNT(*) FROM users');
        $merchantCount = (int) Database::fetchValue('SELECT COUNT(*) FROM merchants');
        $pendingCount = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM merchants WHERE audit_status = 0'
        );
        $commentCount = (int) Database::fetchValue('SELECT COUNT(*) FROM comments');
        $favoriteCount = (int) Database::fetchValue('SELECT COUNT(*) FROM favorites');

        $categoryRows = Database::fetchAll(
            'SELECT c.name, COUNT(m.id) AS total
             FROM categories c
             LEFT JOIN merchants m ON m.category_id = c.id
             GROUP BY c.id, c.name
             ORDER BY c.sort ASC, c.id ASC'
        );
        $categoryDist = array_map(
            static fn (array $row): array => ['name' => $row['name'], 'count' => (int) $row['total']],
            $categoryRows
        );

        $topRows = Database::fetchAll(
            'SELECT m.id, m.name, COUNT(f.id) AS favorite_count
             FROM merchants m
             LEFT JOIN favorites f ON f.merchant_id = m.id
             GROUP BY m.id, m.name
             ORDER BY favorite_count DESC, m.id ASC
             LIMIT 5'
        );
        $topMerchants = array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'favorite_count' => (int) $row['favorite_count'],
            ],
            $topRows
        );

        Response::ok([
            'user_count' => $userCount,
            'merchant_count' => $merchantCount,
            'pending_audit_count' => $pendingCount,
            'comment_count' => $commentCount,
            'favorite_count' => $favoriteCount,
            'category_dist' => $categoryDist,
            'comment_trend_7d' => Comment::trend7d(0, true),
            'top_merchants' => $topMerchants,
        ]);
    }

    /**
     * GET /api/admin/merchants：商家分页（含全部审核 / 营业状态）
     */
    public function merchants(): void
    {
        [$page, $pageSize] = Validator::page();

        $keyword = Request::query('keyword');
        $keyword = is_string($keyword) ? trim($keyword) : null;

        $categoryId = Request::intQuery('category_id', 0);
        $categoryId = $categoryId > 0 ? $categoryId : null;

        $auditStatus = Request::intQuery('audit_status', -1);
        $auditStatus = $auditStatus >= 0 && $auditStatus <= 2 ? $auditStatus : null;

        Response::ok(Merchant::paginateAdmin($keyword, $categoryId, $auditStatus, $page, $pageSize));
    }

    /**
     * PUT /api/admin/merchants/{id}/audit：商家审核（通过 / 驳回，驳回必填备注）
     */
    public function merchantAudit(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        if (Merchant::findById($id) === null) {
            throw new HttpException(404, '商家不存在');
        }

        $json = Request::json();
        $auditStatus = (int) Validator::int($json, 'audit_status', '审核状态', 1, 2);
        $remark = Validator::str($json, 'audit_remark', '审核备注', 1, 100, false) ?? '';

        if ($auditStatus === 2 && $remark === '') {
            throw new HttpException(422, '驳回时必须填写审核备注');
        }

        Merchant::updateAudit($id, $auditStatus, $remark);
        Response::ok(
            ['id' => $id, 'audit_status' => $auditStatus, 'audit_remark' => $remark],
            $auditStatus === 1 ? '审核已通过' : '已驳回'
        );
    }

    /**
     * PUT /api/admin/merchants/{id}：管理员维护商家信息（部分字段更新）
     */
    public function merchantUpdate(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        if (Merchant::findById($id) === null) {
            throw new HttpException(404, '商家不存在');
        }

        $json = Request::json();
        $fields = [];

        if (array_key_exists('name', $json)) {
            $fields['name'] = Validator::str($json, 'name', '店铺名称', 1, 50);
        }
        if (array_key_exists('category_id', $json)) {
            $categoryId = (int) Validator::int($json, 'category_id', '分类', 1);
            if (Category::findById($categoryId) === null) {
                throw new HttpException(400, '所选分类不存在');
            }
            $fields['category_id'] = $categoryId;
        }
        if (array_key_exists('address', $json)) {
            $fields['address'] = Validator::str($json, 'address', '地址', 1, 100);
        }
        if (array_key_exists('floor_no', $json)) {
            $fields['floor_no'] = Validator::str($json, 'floor_no', '楼层', 1, 10);
        }
        if (array_key_exists('shop_no', $json)) {
            $fields['shop_no'] = Validator::str($json, 'shop_no', '铺位号', 1, 20);
        }
        if (array_key_exists('lng', $json)) {
            $fields['lng'] = (float) Validator::number($json, 'lng', '经度', -180, 180);
        }
        if (array_key_exists('lat', $json)) {
            $fields['lat'] = (float) Validator::number($json, 'lat', '纬度', -90, 90);
        }
        if (array_key_exists('opening_hours', $json)) {
            $fields['opening_hours'] = Validator::str($json, 'opening_hours', '营业时间', 1, 50);
        }
        if (array_key_exists('phone', $json)) {
            $fields['phone'] = Validator::str($json, 'phone', '联系电话', 1, 20, false) ?? '';
        }
        if (array_key_exists('description', $json)) {
            $fields['description'] = Validator::str($json, 'description', '店铺简介', 1, 500, false) ?? '';
        }
        if (array_key_exists('status', $json)) {
            $fields['status'] = (int) Validator::int($json, 'status', '营业状态', 0, 1);
        }

        if ($fields === []) {
            throw new HttpException(400, '没有需要更新的字段');
        }

        Merchant::update($id, $fields);
        Response::ok($this->adminDetail($id), '商家信息已更新');
    }

    /**
     * DELETE /api/admin/merchants/{id}：删除商家
     *
     * 事务内完成：收集图片路径 → 删除物理文件 → 删除商家账号
     * （外键级联清理商家及其图片 / 优惠 / 评价 / 收藏 / 浏览记录）→ 提交。
     */
    public function merchantDelete(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        $merchant = Merchant::findById($id);
        if ($merchant === null) {
            throw new HttpException(404, '商家不存在');
        }

        // 先收集需要删除的物理文件（店铺 Logo + 店铺图片 + 商品图片）
        $paths = MerchantImage::pathsByMerchant($id);
        $paths = array_merge($paths, Product::pathsByMerchant($id));
        if (($merchant['logo'] ?? '') !== '') {
            $paths[] = (string) $merchant['logo'];
        }

        Database::begin();
        try {
            // 删除商家账号，外键 ON DELETE CASCADE 级联清理 merchants 及子表
            Database::execute('DELETE FROM users WHERE id = ?', 'i', [(int) $merchant['user_id']]);
            foreach ($paths as $path) {
                Upload::delete($path);
            }
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollback();
            throw $e;
        }

        Response::ok(null, '商家已删除');
    }

    /**
     * GET /api/admin/products：商品分页（含全部审核 / 上下架状态）
     */
    public function products(): void
    {
        [$page, $pageSize] = Validator::page();

        $keyword = Request::query('keyword');
        $keyword = is_string($keyword) ? trim($keyword) : null;

        $auditStatus = Request::intQuery('audit_status', -1);
        $auditStatus = $auditStatus >= 0 && $auditStatus <= 2 ? $auditStatus : null;

        Response::ok(Product::paginateAdmin($keyword, $auditStatus, $page, $pageSize));
    }

    /**
     * PUT /api/admin/products/{id}/audit：商品审核（通过 / 驳回，驳回必填备注）
     */
    public function productAudit(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        if (Product::findById($id) === null) {
            throw new HttpException(404, '商品不存在');
        }

        $json = Request::json();
        $auditStatus = (int) Validator::int($json, 'audit_status', '审核状态', 1, 2);
        $remark = Validator::str($json, 'audit_remark', '审核备注', 1, 100, false) ?? '';

        if ($auditStatus === 2 && $remark === '') {
            throw new HttpException(422, '驳回时必须填写审核备注');
        }

        Product::updateAudit($id, $auditStatus, $remark);
        Response::ok(
            ['id' => $id, 'audit_status' => $auditStatus, 'audit_remark' => $remark],
            $auditStatus === 1 ? '审核已通过' : '已驳回'
        );
    }

    /**
     * GET /api/admin/users：用户分页（不含密码）
     */
    public function users(): void
    {
        [$page, $pageSize] = Validator::page();

        $keyword = Request::query('keyword');
        $keyword = is_string($keyword) ? trim($keyword) : null;

        $role = Request::query('role');
        if (is_string($role) && $role !== '') {
            if (!in_array($role, ['user', 'merchant', 'admin'], true)) {
                throw new HttpException(400, '角色取值非法');
            }
        } else {
            $role = null;
        }

        $status = Request::intQuery('status', -1);
        $status = $status === 0 || $status === 1 ? $status : null;

        Response::ok(User::paginate($keyword, $role, $status, $page, $pageSize));
    }

    /**
     * PUT /api/admin/users/{id}/status：启用 / 禁用用户（禁止操作自己 409）
     */
    public function userStatus(array $params): void
    {
        $admin = Auth::requireLogin();
        $id = $this->parseId($params['id'] ?? '');

        if ($id === (int) $admin['id']) {
            throw new HttpException(409, '不能操作当前登录账号');
        }
        if (User::findById($id) === null) {
            throw new HttpException(404, '用户不存在');
        }

        $json = Request::json();
        $status = (int) Validator::int($json, 'status', '用户状态', 0, 1);

        User::updateStatus($id, $status);
        Response::ok(['id' => $id, 'status' => $status], $status === 1 ? '用户已启用' : '用户已禁用');
    }

    /**
     * GET /api/admin/categories：分类分页（含商家数量）
     */
    public function categories(): void
    {
        [$page, $pageSize] = Validator::page();
        Response::ok(Category::paginateAdmin($page, $pageSize));
    }

    /**
     * POST /api/admin/categories：新增分类（名称唯一，重复 409）
     */
    public function categoryCreate(): void
    {
        $json = Request::json();
        $name = (string) Validator::str($json, 'name', '分类名称', 1, 20);
        $icon = Validator::str($json, 'icon', '图标标识', 1, 50, false) ?? '';
        $sort = (int) (Validator::int($json, 'sort', '排序', -999999, 999999, false) ?? 0);

        if (Category::existsByName($name)) {
            throw new HttpException(409, '分类名称已存在');
        }

        $categoryId = Category::create($name, $icon, $sort);
        Response::ok(['id' => $categoryId], '分类已创建');
    }

    /**
     * PUT /api/admin/categories/{id}：修改分类
     */
    public function categoryUpdate(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        if (Category::findById($id) === null) {
            throw new HttpException(404, '分类不存在');
        }

        $json = Request::json();
        $name = (string) Validator::str($json, 'name', '分类名称', 1, 20);
        $icon = Validator::str($json, 'icon', '图标标识', 1, 50, false) ?? '';
        $sort = (int) (Validator::int($json, 'sort', '排序', -999999, 999999, false) ?? 0);

        if (Category::existsByName($name, $id)) {
            throw new HttpException(409, '分类名称已存在');
        }

        Category::update($id, $name, $icon, $sort);
        Response::ok(null, '分类已更新');
    }

    /**
     * DELETE /api/admin/categories/{id}：删除分类（分类下有商家时 409）
     */
    public function categoryDelete(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        if (Category::findById($id) === null) {
            throw new HttpException(404, '分类不存在');
        }
        if (Category::merchantCount($id) > 0) {
            throw new HttpException(409, '该分类下存在商家，无法删除');
        }

        Category::delete($id);
        Response::ok(null, '分类已删除');
    }

    /**
     * GET /api/admin/comments：评价分页（含商家名 / 用户昵称）
     */
    public function comments(): void
    {
        [$page, $pageSize] = Validator::page();

        $merchantId = Request::intQuery('merchant_id', 0);
        $merchantId = $merchantId > 0 ? $merchantId : null;

        $keyword = Request::query('keyword');
        $keyword = is_string($keyword) ? trim($keyword) : null;

        $status = Request::intQuery('status', -1);
        $status = $status === 0 || $status === 1 ? $status : null;

        Response::ok(Comment::paginateAdmin($merchantId, $keyword, $status, $page, $pageSize));
    }

    /**
     * PUT /api/admin/comments/{id}/status：显示 / 隐藏评价
     */
    public function commentStatus(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        if (Comment::findById($id) === null) {
            throw new HttpException(404, '评价不存在');
        }

        $json = Request::json();
        $status = (int) Validator::int($json, 'status', '评价状态', 0, 1);

        Comment::updateStatus($id, $status);
        Response::ok(['id' => $id, 'status' => $status], $status === 1 ? '评价已显示' : '评价已隐藏');
    }

    /**
     * DELETE /api/admin/comments/{id}：删除评价
     */
    public function commentDelete(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        if (Comment::findById($id) === null) {
            throw new HttpException(404, '评价不存在');
        }

        Comment::delete($id);
        Response::ok(null, '评价已删除');
    }

    /**
     * GET /api/admin/notices：公告分页（含隐藏公告）
     */
    public function notices(): void
    {
        [$page, $pageSize] = Validator::page();
        Response::ok(Notice::paginateAdmin($page, $pageSize));
    }

    /**
     * POST /api/admin/notices：新增公告（发布人 = 当前管理员）
     */
    public function noticeCreate(): void
    {
        $admin = Auth::requireLogin();
        $json = Request::json();

        $title = (string) Validator::str($json, 'title', '公告标题', 1, 100);
        $content = (string) Validator::str($json, 'content', '公告内容', 1, 20000);
        $status = (int) (Validator::int($json, 'status', '公告状态', 0, 1, false) ?? 1);

        $noticeId = Notice::create((int) $admin['id'], $title, $content, $status);
        Response::ok(['id' => $noticeId], '公告已发布');
    }

    /**
     * PUT /api/admin/notices/{id}：修改公告
     */
    public function noticeUpdate(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        if (Notice::findById($id) === null) {
            throw new HttpException(404, '公告不存在');
        }

        $json = Request::json();
        $title = (string) Validator::str($json, 'title', '公告标题', 1, 100);
        $content = (string) Validator::str($json, 'content', '公告内容', 1, 20000);
        $status = (int) (Validator::int($json, 'status', '公告状态', 0, 1, false) ?? 1);

        Notice::update($id, $title, $content, $status);
        Response::ok(null, '公告已更新');
    }

    /**
     * DELETE /api/admin/notices/{id}：删除公告
     */
    public function noticeDelete(array $params): void
    {
        $id = $this->parseId($params['id'] ?? '');
        if (Notice::findById($id) === null) {
            throw new HttpException(404, '公告不存在');
        }

        Notice::delete($id);
        Response::ok(null, '公告已删除');
    }

    /**
     * GET /api/admin/settings：读取商场设置
     */
    public function settingsGet(): void
    {
        Response::ok(Setting::publicSettings());
    }

    /**
     * PUT /api/admin/settings：保存商场设置（经纬度须为有效数值）
     */
    public function settingsUpdate(): void
    {
        $json = Request::json();

        $mallName = (string) Validator::str($json, 'mall_name', '商场名称', 1, 50);
        $mallAddress = (string) Validator::str($json, 'mall_address', '商场地址', 1, 200);
        $lng = (float) Validator::number($json, 'entrance_lng', '入口经度', -180, 180);
        $lat = (float) Validator::number($json, 'entrance_lat', '入口纬度', -90, 90);

        Setting::save([
            'mall_name' => $mallName,
            'mall_address' => $mallAddress,
            'entrance_lng' => sprintf('%.6F', $lng),
            'entrance_lat' => sprintf('%.6F', $lat),
        ]);

        Response::ok(Setting::publicSettings(), '设置已保存');
    }

    /**
     * 组装管理后台商家详情（同公开详情 + 审核 / 归属字段）
     */
    private function adminDetail(int $merchantId): array
    {
        $row = Merchant::findDetailRow($merchantId);
        if ($row === null) {
            throw new HttpException(404, '商家不存在');
        }
        return Merchant::shapeDetail(
            $row,
            MerchantImage::pathsByMerchant($merchantId),
            Promotion::activeByMerchant($merchantId),
            false,
            true
        );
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
