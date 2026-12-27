<?php

declare(strict_types=1);

/**
 * 后端 API 自动化冒烟测试脚本（PHP CLI + curl 扩展）
 *
 * 覆盖范围（对应《接口文档.md》70 个接口的主路径 / 异常路径）：
 *   A. 验证码 + 注册 + 登录 / me / 改密 / 权限守卫
 *   B. 公开浏览（设置 / 分类 / 公告 / 商家列表筛选分页 / 详情 / 评价 / 导航）
 *   C. 用户中心（收藏增删查 / 浏览记录 / 资料 / 头像 / 评价增删）
 *   D. 商家后台（店铺创建更新 / 状态 / Logo / 图片 / 优惠 CRUD / 统计）
 *   E. 商家回复（含越权 404）
 *   F. 管理后台（统计 / 审核 / 维护 / 用户禁用 / 分类 CRUD / 评价管理 / 公告 CRUD / 设置 / CSV 导出）
 *   H. 商品模块（商品图片上传 / 商品 CRUD / 上下架 / 管理员审核 / 按商品关键词搜店）
 *   G. 删除商家（级联 + 物理文件清理，含商品图片）
 *
 * 使用说明：
 *   php backend/tools/test_api.php
 *   - 通过 curl 直连 127.0.0.1 并携带 Host: mallnav.test 访问虚拟站点；
 *   - 用 Cookie Jar 维护多角色会话；
 *   - 验证码通过读取 PHP Session 文件（sess_<PHPSESSID>）获得明文；
 *   - 会创建 tuser_ / tshop_ 前缀的临时账号；如需恢复演示数据请重新执行 seed.php。
 */

const BASE_URL = 'http://127.0.0.1';
const HOST_HEADER = 'Host: mallnav.test';
const PUBLIC_DIR = __DIR__ . '/../public';

/* ------------------------------------------------------------------ */
/* 测试框架：断言 / 分节 / 统计                                          */
/* ------------------------------------------------------------------ */

$GLOBALS['total_checks'] = 0;
$GLOBALS['passed_checks'] = 0;
$GLOBALS['failed_list'] = [];

/**
 * 断言并输出结果
 */
function check(bool $condition, string $name, string $detail = ''): bool
{
    $GLOBALS['total_checks']++;
    if ($condition) {
        $GLOBALS['passed_checks']++;
        echo "  [PASS] {$name}\n";
    } else {
        $GLOBALS['failed_list'][] = $name . ($detail !== '' ? " => {$detail}" : '');
        echo "  [FAIL] {$name}" . ($detail !== '' ? " => {$detail}" : '') . "\n";
    }
    return $condition;
}

/**
 * 输出分节标题
 */
function section(string $title): void
{
    echo PHP_EOL . "== {$title} ==" . PHP_EOL;
}

/* ------------------------------------------------------------------ */
/* HTTP 请求封装                                                        */
/* ------------------------------------------------------------------ */

/**
 * 发起 API 请求
 *
 * @param string      $method    HTTP 方法
 * @param string      $path      以 / 开头的路径（含查询串）
 * @param array|null  $body      JSON 请求体（或 null）
 * @param string|null $jar       Cookie Jar 文件路径
 * @param array       $multipart 多部分表单字段（CURLFile 数组）
 * @return array{status: int, json: ?array, raw: string, headers: string}
 */
function req(string $method, string $path, ?array $body = null, ?string $jar = null, array $multipart = []): array
{
    $ch = curl_init(BASE_URL . $path);
    $headers = [HOST_HEADER, 'Accept: application/json'];

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
    ];
    if ($jar !== null) {
        $options[CURLOPT_COOKIEJAR] = $jar;
        $options[CURLOPT_COOKIEFILE] = $jar;
    }
    if ($multipart !== []) {
        $options[CURLOPT_POSTFIELDS] = $multipart;
    } elseif ($body !== null) {
        $headers[] = 'Content-Type: application/json; charset=utf-8';
        $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
    }
    $options[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $options);

    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        return ['status' => 0, 'json' => null, 'raw' => '', 'headers' => '', 'error' => $error];
    }
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    $headerText = substr($response, 0, $headerSize);
    $raw = (string) substr($response, $headerSize);
    $decoded = json_decode($raw, true);

    return [
        'status' => $status,
        'json' => is_array($decoded) ? $decoded : null,
        'raw' => $raw,
        'headers' => $headerText,
    ];
}

/**
 * 生成独立的 Cookie Jar 路径
 */
function jar(string $name): string
{
    $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mallnav_test_' . $name . '_' . getmypid() . '.txt';
    if (is_file($path)) {
        @unlink($path);
    }
    return $path;
}

/**
 * 从 Cookie Jar 中解析 PHPSESSID
 */
function cookieSid(string $jar): ?string
{
    if (!is_file($jar)) {
        return null;
    }
    $lines = file($jar, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        if (str_starts_with($line, '#HttpOnly_')) {
            $line = substr($line, strlen('#HttpOnly_'));
        } elseif (str_starts_with($line, '#')) {
            continue;
        }
        $parts = explode("\t", $line);
        if (count($parts) >= 7 && $parts[5] === 'PHPSESSID') {
            return $parts[6];
        }
    }
    return null;
}

/**
 * 从 PHP Session 文件中读取指定字符串值（测试环境专用技巧）
 */
function sessionValue(string $jar, string $key): ?string
{
    $sid = cookieSid($jar);
    if ($sid === null) {
        return null;
    }
    $dirs = array_filter([
        (string) ini_get('session.save_path'),
        'D:/phpstudy_pro/Extensions/php/php8.3.37nts/tmp',
    ]);
    foreach ($dirs as $dir) {
        $file = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . 'sess_' . $sid;
        for ($i = 0; $i < 10; $i++) {
            if (is_file($file)) {
                $content = (string) @file_get_contents($file);
                if ($content !== '') {
                    if (preg_match('/' . preg_quote($key, '/') . '\|s:\d+:"([^"]*)"/', $content, $m)) {
                        return $m[1];
                    }
                    if (preg_match('/' . preg_quote($key, '/') . '";s:\d+:"([^"]*)"/', $content, $m)) {
                        return $m[1];
                    }
                }
            }
            usleep(80000);
        }
    }
    return null;
}

/**
 * 请求验证码图片并读取 Session 中的验证码明文
 */
function fetchCaptcha(string $jar): string
{
    req('GET', '/api/captcha', null, $jar);
    $code = sessionValue($jar, 'captcha_code');
    if ($code === null || $code === '') {
        echo "  [FATAL] 无法读取验证码 Session（请检查 session.save_path）\n";
        exit(2);
    }
    return $code;
}

/**
 * 登录（自动获取验证码）
 */
function login(string $jar, string $username, string $password): array
{
    $code = fetchCaptcha($jar);
    return req('POST', '/api/auth/login', [
        'username' => $username,
        'password' => $password,
        'captcha' => $code,
    ], $jar);
}

/**
 * 注册（自动获取验证码）
 */
function register(string $jar, array $data): array
{
    $data['captcha'] = fetchCaptcha($jar);
    return req('POST', '/api/auth/register', $data, $jar);
}

/**
 * 生成临时 PNG 图片（GD），返回文件路径
 */
function makeTempPng(string $text = 'T'): string
{
    $image = imagecreatetruecolor(120, 90);
    $bg = imagecolorallocate($image, random_int(30, 120), random_int(60, 160), random_int(120, 220));
    imagefilledrectangle($image, 0, 0, 120, 90, $bg);
    $fg = imagecolorallocate($image, 255, 255, 255);
    imagestring($image, 5, 30, 38, $text, $fg);

    $path = tempnam(sys_get_temp_dir(), 'mallnav_png_') . '.png';
    imagepng($image, $path);
    imagedestroy($image);
    return $path;
}

/**
 * 便捷断言：HTTP 状态码等于期望值
 */
function checkStatus(array $res, int $expected, string $name): void
{
    check(
        $res['status'] === $expected,
        $name,
        'HTTP ' . $res['status'] . '，期望 ' . $expected . '；响应 ' . substr($res['raw'], 0, 160)
    );
}

/* ------------------------------------------------------------------ */
/* 测试数据准备                                                          */
/* ------------------------------------------------------------------ */

$stamp = date('His') . substr(md5((string) mt_rand()), 0, 4);
$userAName = 'tuser_' . $stamp;
$merchantNewName = 'tshop_' . $stamp;
$password = 'pass1234';

$tmpFiles = [];

$jarUser = jar('user');
$jarMerchant = jar('merchant');
$jarM1 = jar('m1');
$jarAdmin = jar('admin');
$jarExtra = jar('extra');

// 清理历史中断运行残留的冒烟店铺：本脚本创建的店铺名统一以「冒烟奶茶铺」开头，
// 通过管理端接口删除会级联清理对应账号、店铺图片与评价，保证脚本可重复运行。
$jarCleanup = jar('cleanup');
if ((login($jarCleanup, 'admin', 'admin123'))['status'] === 200) {
    $res = req('GET', '/api/admin/merchants?page_size=50&keyword=' . rawurlencode('冒烟奶茶铺'), null, $jarCleanup);
    foreach ($res['json']['data']['list'] ?? [] as $leftover) {
        $leftoverId = (int) ($leftover['id'] ?? 0);
        if ($leftoverId > 0) {
            req('DELETE', '/api/admin/merchants/' . $leftoverId, null, $jarCleanup);
        }
    }
}
$tmpFiles[] = $jarCleanup;

echo "线下购物导航系统 API 冒烟测试\n";
echo "时间：" . date('Y-m-d H:i:s') . "\n";

/* ------------------------------------------------------------------ */
/* A. 健康检查与认证                                                     */
/* ------------------------------------------------------------------ */
section('A. 健康检查与认证');

$res = req('GET', '/api/health');
check(
    $res['status'] === 200 && ($res['json']['code'] ?? -1) === 0 && isset($res['json']['data']['php']),
    'GET /api/health 健康检查',
    $res['raw']
);

// 验证码
$res = req('GET', '/api/captcha');
check(
    $res['status'] === 200 && str_contains($res['headers'], 'image/png'),
    'GET /api/captcha 输出 PNG 验证码',
    $res['status'] . ' ' . substr($res['headers'], 0, 120)
);

// 未登录访问受保护接口
$res = req('GET', '/api/user/favorites');
checkStatus($res, 401, '未登录访问 /user/favorites 返回 401');

// 注册：缺少验证码
$res = req('POST', '/api/auth/register', [
    'username' => $userAName,
    'password' => $password,
    'password_confirm' => $password,
    'nickname' => '冒烟用户',
    'phone' => '13812345678',
    'role' => 'user',
], $jarUser);
checkStatus($res, 422, '注册缺少验证码返回 422');

// 注册：验证码错误（先取真实验证码，再故意提交错误值）
fetchCaptcha($jarUser);
$res = req('POST', '/api/auth/register', [
    'username' => $userAName,
    'password' => $password,
    'password_confirm' => $password,
    'nickname' => '冒烟用户',
    'phone' => '13812345678',
    'role' => 'user',
    'captcha' => 'ZZZZ',
], $jarUser);
checkStatus($res, 422, '注册验证码错误返回 422');

// 注册：非法用户名
$res = register($jarUser, [
    'username' => 'bad name!',
    'password' => $password,
    'password_confirm' => $password,
    'nickname' => '冒烟用户',
    'role' => 'user',
]);
checkStatus($res, 400, '注册非法用户名返回 400');

// 注册：密码过短
$res = register($jarUser, [
    'username' => $userAName,
    'password' => '123',
    'password_confirm' => '123',
    'nickname' => '冒烟用户',
    'role' => 'user',
]);
checkStatus($res, 400, '注册密码过短返回 400');

// 注册成功（自动登录）
$res = register($jarUser, [
    'username' => $userAName,
    'password' => $password,
    'password_confirm' => $password,
    'nickname' => '冒烟用户',
    'phone' => '13812345678',
    'role' => 'user',
]);
$userData = $res['json']['data'] ?? [];
check(($res['json']['code'] ?? -1) === 0, '注册成功返回 code 0', $res['raw']);
check(($userData['username'] ?? '') === $userAName, '注册返回用户对象 username 正确');
check(($userData['phone'] ?? '') === '138****5678', '注册返回手机号已脱敏');
check(array_key_exists('merchant', $userData) && $userData['merchant'] === null, '普通用户 merchant 为 null');
$userAId = (int) ($userData['id'] ?? 0);

// 注册后自动登录
$res = req('GET', '/api/auth/me', null, $jarUser);
check(($res['json']['data']['username'] ?? '') === $userAName, '注册后自动登录（/auth/me）');

// 重复用户名
$res = register($jarUser, [
    'username' => $userAName,
    'password' => $password,
    'password_confirm' => $password,
    'nickname' => '重复用户',
    'role' => 'user',
]);
checkStatus($res, 409, '重复用户名注册返回 409');

// 退出与登录
$res = req('POST', '/api/auth/logout', null, $jarUser);
check(($res['json']['code'] ?? -1) === 0, '退出登录');
$res = req('GET', '/api/auth/me', null, $jarUser);
checkStatus($res, 401, '退出后 /auth/me 返回 401');

$res = login($jarUser, $userAName, 'wrongpass');
checkStatus($res, 401, '密码错误登录返回 401');

$res = login($jarUser, $userAName, $password);
check(
    ($res['json']['code'] ?? -1) === 0 && ($res['json']['data']['role'] ?? '') === 'user',
    '登录成功返回用户对象'
);

// 修改密码
$code = fetchCaptcha($jarUser);
$res = req('POST', '/api/auth/change-password', [
    'old_password' => 'wrongold1',
    'new_password' => 'newpass1',
    'new_password_confirm' => 'newpass1',
    'captcha' => $code,
], $jarUser);
checkStatus($res, 422, '旧密码错误返回 422');

$code = fetchCaptcha($jarUser);
$res = req('POST', '/api/auth/change-password', [
    'old_password' => $password,
    'new_password' => 'newpass1',
    'new_password_confirm' => 'newpass1',
    'captcha' => $code,
], $jarUser);
check(($res['json']['code'] ?? -1) === 0, '修改密码成功');

req('POST', '/api/auth/logout', null, $jarUser);
$res = login($jarUser, $userAName, $password);
checkStatus($res, 401, '旧密码登录失败');
$res = login($jarUser, $userAName, 'newpass1');
check(($res['json']['code'] ?? -1) === 0, '新密码登录成功');

// 改回原密码，后续测试继续使用 $password
$code = fetchCaptcha($jarUser);
$res = req('POST', '/api/auth/change-password', [
    'old_password' => 'newpass1',
    'new_password' => $password,
    'new_password_confirm' => $password,
    'captcha' => $code,
], $jarUser);
check(($res['json']['code'] ?? -1) === 0, '密码改回原值');

/* ------------------------------------------------------------------ */
/* B. 公开浏览                                                          */
/* ------------------------------------------------------------------ */
section('B. 公开浏览');

// 7. 商场公开设置
$res = req('GET', '/api/settings/public');
$settingsPublic = $res['json']['data'] ?? [];
check(
    ($settingsPublic['mall_name'] ?? '') !== '' && is_float($settingsPublic['entrance_lng'] ?? null),
    'GET /settings/public 返回名称与入口坐标',
    $res['raw']
);

// 8. 分类列表
$res = req('GET', '/api/categories');
$categories = $res['json']['data'] ?? [];
check(count($categories) >= 8, 'GET /categories 返回全部分类', 'count=' . count($categories));
$firstCategory = $categories[0] ?? [];
check(array_key_exists('merchant_count', $firstCategory), '分类项含 merchant_count');
$sortValues = array_column($categories, 'sort');
$sortedValues = $sortValues;
sort($sortedValues);
check($sortValues === $sortedValues, '分类按 sort 升序');

// 9. 公告分页
$res = req('GET', '/api/notices?page=1&page_size=5');
$noticeData = $res['json']['data'] ?? [];
check(($noticeData['total'] ?? 0) >= 2, 'GET /notices 公告分页 total >= 2');
$noticeItem = $noticeData['list'][0] ?? [];
check(
    isset($noticeItem['id'], $noticeItem['title'], $noticeItem['created_at']),
    '公告列表项字段 {id,title,created_at}'
);

// 10. 公告详情
$res = req('GET', '/api/notices/' . (int) ($noticeItem['id'] ?? 0));
check(($res['json']['data']['content'] ?? '') !== '', 'GET /notices/{id} 返回公告内容');
$res = req('GET', '/api/notices/999999');
checkStatus($res, 404, '不存在公告返回 404');

// 11. 商家列表
$res = req('GET', '/api/merchants?page=1&page_size=10');
$merchantData = $res['json']['data'] ?? [];
check(($merchantData['total'] ?? 0) >= 2, 'GET /merchants 公开商家 total >= 2');
$visibleMerchant = $merchantData['list'][0] ?? [];
$visibleId = (int) ($visibleMerchant['id'] ?? 0);
check(
    isset(
        $visibleMerchant['category_name'],
        $visibleMerchant['rating'],
        $visibleMerchant['comment_count'],
        $visibleMerchant['favorite_count']
    ),
    '商家列表项字段完整'
);

// 卡片商品带：每家附 top_products（最多 6 个，字段齐全且图片路径合法）
$topProductsOk = true;
$sawTopProducts = false;
foreach ($merchantData['list'] ?? [] as $item) {
    $tops = $item['top_products'] ?? null;
    if (!is_array($tops) || count($tops) > 6) {
        $topProductsOk = false;
        continue;
    }
    if ($tops !== []) {
        $sawTopProducts = true;
    }
    foreach ($tops as $tp) {
        if (!isset($tp['id'], $tp['name'], $tp['price'], $tp['image'])
            || !str_starts_with((string) $tp['image'], '/uploads/')) {
            $topProductsOk = false;
        }
    }
}
check($topProductsOk, '商家列表 top_products 结构与数量上限正确');
check($sawTopProducts, '商家列表附带在售商品缩略带数据');

// 找到海底捞（第二家公开商家）用于后续跨店测试
$shop3Id = 0;
foreach ($merchantData['list'] as $item) {
    if ((int) $item['id'] !== $visibleId && str_contains((string) $item['name'], '海底捞')) {
        $shop3Id = (int) $item['id'];
        break;
    }
}
if ($shop3Id === 0 && isset($merchantData['list'][1])) {
    $shop3Id = (int) $merchantData['list'][1]['id'];
}

// 关键字搜索
$res = req('GET', '/api/merchants?keyword=' . rawurlencode('茶'));
check(($res['json']['data']['total'] ?? 0) >= 1, '商家关键字搜索命中');

// 分类筛选
$categoryId = (int) ($visibleMerchant['category_id'] ?? 0);
$res = req('GET', '/api/merchants?category_id=' . $categoryId);
$filterOk = true;
foreach ($res['json']['data']['list'] ?? [] as $item) {
    if ((int) $item['category_id'] !== $categoryId) {
        $filterOk = false;
    }
}
check($filterOk && count($res['json']['data']['list'] ?? []) >= 1, '商家分类筛选生效');

// 排序
$res = req('GET', '/api/merchants?sort=rating');
$ratings = array_map(static fn (array $m): float => (float) $m['rating'], $res['json']['data']['list'] ?? []);
$sortedRatings = $ratings;
rsort($sortedRatings);
check($ratings === $sortedRatings, '按评分排序生效');
$res = req('GET', '/api/merchants?sort=newest');
check(($res['json']['code'] ?? -1) === 0, '按最新排序请求成功');

// 分页
$res = req('GET', '/api/merchants?page=2&page_size=1');
check(
    ($res['json']['data']['page'] ?? 0) === 2 && count($res['json']['data']['list'] ?? []) <= 1,
    '商家分页参数生效'
);

// 12. 商家详情
$res = req('GET', '/api/merchants/' . $visibleId);
$detail = $res['json']['data'] ?? [];
check(($detail['id'] ?? 0) === $visibleId, 'GET /merchants/{id} 详情 id 正确', $res['raw']);
check(is_array($detail['images'] ?? null) && is_array($detail['promotions'] ?? null), '详情含 images/promotions');
check(count($detail['images'] ?? []) >= 1, '详情含店铺图片');
check(($detail['favorited'] ?? true) === false, '未收藏时 favorited=false');
check(is_float($detail['lng'] ?? null) && is_float($detail['rating'] ?? null), '详情经纬度 / 评分为数值');

// 13. 商家评价
$res = req('GET', '/api/merchants/' . $visibleId . '/comments');
$commentData = $res['json']['data'] ?? [];
check(($commentData['total'] ?? 0) >= 1, 'GET /merchants/{id}/comments 评价分页');
$commentItem = $commentData['list'][0] ?? [];
check(isset($commentItem['user']['nickname']), '评价项含 user 对象');

// 14. 导航
$res = req('GET', '/api/navigation/route?merchant_id=' . $visibleId);
checkStatus($res, 401, '游客访问路线导航返回 401（需登录）');
$res = req('GET', '/api/navigation/route?merchant_id=' . $visibleId, null, $jarUser);
check(
    isset($res['json']['data']['mall']['name'], $res['json']['data']['entrance']['lng'], $res['json']['data']['merchant']['id']),
    'GET /navigation/route 返回起终点坐标',
    $res['raw']
);
$res = req('GET', '/api/navigation/route?merchant_id=999999', null, $jarUser);
checkStatus($res, 404, '导航不存在商家返回 404');

/* ------------------------------------------------------------------ */
/* C. 用户中心                                                          */
/* ------------------------------------------------------------------ */
section('C. 用户中心');

// 收藏
$res = req('POST', '/api/user/favorites/' . $visibleId, null, $jarUser);
check(($res['json']['code'] ?? -1) === 0, 'POST 收藏商家');
$res = req('POST', '/api/user/favorites/' . $visibleId, null, $jarUser);
checkStatus($res, 409, '重复收藏返回 409');
$res = req('POST', '/api/user/favorites/999999', null, $jarUser);
checkStatus($res, 404, '收藏不存在商家返回 404');

$res = req('GET', '/api/user/favorites', null, $jarUser);
$favoriteFound = false;
foreach ($res['json']['data']['list'] ?? [] as $item) {
    if ((int) $item['merchant_id'] === $visibleId) {
        $favoriteFound = true;
        check(array_key_exists('rating', $item) && array_key_exists('created_at', $item), '收藏列表项字段完整');
    }
}
check($favoriteFound, '我的收藏包含刚收藏的商家');

$res = req('DELETE', '/api/user/favorites/' . $visibleId, null, $jarUser);
check(($res['json']['code'] ?? -1) === 0, 'DELETE 取消收藏');
$res = req('DELETE', '/api/user/favorites/' . $visibleId, null, $jarUser);
checkStatus($res, 404, '取消未收藏商家返回 404');

// 浏览记录
$res = req('POST', '/api/user/history/' . $visibleId, null, $jarUser);
check(($res['json']['code'] ?? -1) === 0, 'POST 记录浏览');
$res = req('POST', '/api/user/history/' . $visibleId, null, $jarUser);
check(($res['json']['code'] ?? -1) === 0, '重复浏览去重刷新');
$res = req('GET', '/api/user/history', null, $jarUser);
$historyFound = false;
foreach ($res['json']['data']['list'] ?? [] as $item) {
    if ((int) $item['merchant_id'] === $visibleId) {
        $historyFound = true;
        check(array_key_exists('viewed_at', $item), '浏览记录含 viewed_at');
    }
}
check($historyFound && ($res['json']['data']['total'] ?? 0) === 1, '浏览记录去重后仅一条');
$res = req('DELETE', '/api/user/history', null, $jarUser);
check(($res['json']['code'] ?? -1) === 0, 'DELETE 清空浏览记录');
$res = req('GET', '/api/user/history', null, $jarUser);
check(($res['json']['data']['total'] ?? -1) === 0, '清空后浏览记录为 0');

// 修改资料
$res = req('PUT', '/api/user/profile', ['nickname' => '冒烟昵称', 'phone' => '13900001111'], $jarUser);
check(
    ($res['json']['data']['nickname'] ?? '') === '冒烟昵称'
        && ($res['json']['data']['phone'] ?? '') === '139****1111',
    'PUT /user/profile 修改昵称与手机号（脱敏返回）',
    $res['raw']
);
$res = req('PUT', '/api/user/profile', ['nickname' => '冒烟昵称', 'phone' => ''], $jarUser);
check(($res['json']['data']['phone'] ?? 'x') === '', '手机号传空串清除');

// 上传头像
$avatarFile = makeTempPng('A');
$tmpFiles[] = $avatarFile;
$res = req('POST', '/api/user/avatar', null, $jarUser, [
    'avatar' => new CURLFile($avatarFile, 'image/png', 'avatar.png'),
]);
$avatarPath = (string) ($res['json']['data']['avatar'] ?? '');
check(str_starts_with($avatarPath, '/uploads/avatars/'), 'POST /user/avatar 上传头像', $res['raw']);
check(is_file(PUBLIC_DIR . $avatarPath), '头像物理文件已保存');

// 评价
$res = req('POST', '/api/user/comments', ['merchant_id' => $visibleId, 'rating' => 6, 'content' => '好评好评好评'], $jarUser);
checkStatus($res, 400, '评分超出范围返回 400');
$res = req('POST', '/api/user/comments', ['merchant_id' => $visibleId, 'rating' => 5, 'content' => '短'], $jarUser);
checkStatus($res, 400, '评价内容过短返回 400');

$res = req('POST', '/api/user/comments', [
    'merchant_id' => $visibleId,
    'rating' => 5,
    'content' => '导航很准，店面很好找，五星好评！',
], $jarUser);
check(($res['json']['code'] ?? -1) === 0, 'POST /user/comments 发表评价', $res['raw']);
$userCommentId = (int) ($res['json']['data']['id'] ?? 0);

$res = req('POST', '/api/user/comments', [
    'merchant_id' => $visibleId,
    'rating' => 4,
    'content' => '再评一次试试是否重复',
], $jarUser);
checkStatus($res, 409, '重复评价同一商家返回 409');

$res = req('GET', '/api/user/comments', null, $jarUser);
$myCommentFound = false;
foreach ($res['json']['data']['list'] ?? [] as $item) {
    if ((int) $item['id'] === $userCommentId) {
        $myCommentFound = true;
        check(($item['merchant_name'] ?? '') !== '', '我的评价含商家名称');
    }
}
check($myCommentFound, 'GET /user/comments 包含刚发表的评价');

$res = req('GET', '/api/merchants/' . $visibleId . '/comments?page_size=50');
$publicCommentFound = false;
foreach ($res['json']['data']['list'] ?? [] as $item) {
    if ((int) $item['id'] === $userCommentId) {
        $publicCommentFound = true;
    }
}
check($publicCommentFound, '公开评价列表包含新评价');

/* ------------------------------------------------------------------ */
/* D. 商家后台（新注册商家账号）                                          */
/* ------------------------------------------------------------------ */
section('D. 商家后台');

$res = register($jarMerchant, [
    'username' => $merchantNewName,
    'password' => $password,
    'password_confirm' => $password,
    'nickname' => '冒烟店长',
    'role' => 'merchant',
]);
$merchantUserData = $res['json']['data'] ?? [];
check(
    ($res['json']['code'] ?? -1) === 0 && ($merchantUserData['role'] ?? '') === 'merchant',
    '注册商家账号并自动登录'
);
check(array_key_exists('merchant', $merchantUserData) && $merchantUserData['merchant'] === null, '未创建店铺时 merchant 为 null');

$res = req('GET', '/api/merchant/shop', null, $jarMerchant);
check(
    ($res['json']['code'] ?? -1) === 0 && array_key_exists('data', $res['json']) && $res['json']['data'] === null,
    'GET /merchant/shop 无资料返回 data:null'
);

$res = req('GET', '/api/merchant/stats', null, $jarMerchant);
check(
    ($res['json']['data']['favorite_count'] ?? -1) === 0
        && count($res['json']['data']['comment_trend_7d'] ?? []) === 7,
    '无店铺时商家统计返回 0 与 7 天趋势'
);

// 创建店铺：无效分类（店铺名带本次运行唯一后缀，避免与其他运行数据混淆）
$shopName = '冒烟奶茶铺' . substr($stamp, -6);
$shopPayload = [
    'name' => $shopName,
    'category_id' => 999999,
    'address' => '星光购物中心 1F',
    'floor_no' => '1F',
    'shop_no' => 'T-001',
    'lng' => 117.227100,
    'lat' => 31.851100,
    'opening_hours' => '10:00-22:00',
    'phone' => '0551-11112222',
    'description' => '冒烟测试店铺',
];
$res = req('PUT', '/api/merchant/shop', $shopPayload, $jarMerchant);
checkStatus($res, 400, '无效分类创建店铺返回 400');

$shopPayload['category_id'] = $categoryId;
$res = req('PUT', '/api/merchant/shop', $shopPayload, $jarMerchant);
$newShop = $res['json']['data'] ?? [];
$newShopId = (int) ($newShop['id'] ?? 0);
check($newShopId > 0 && ($newShop['audit_status'] ?? -1) === 0, '首次保存创建店铺 audit_status=0', $res['raw']);
check(($newShop['name'] ?? '') === $shopName, '店铺名称保存正确');

$res = req('GET', '/api/merchant/shop', null, $jarMerchant);
check(($res['json']['data']['id'] ?? 0) === $newShopId, 'GET /merchant/shop 返回完整店铺');

$res = req('PUT', '/api/merchant/shop', array_merge($shopPayload, ['phone' => '0551-33334444']), $jarMerchant);
check(($res['json']['data']['phone'] ?? '') === '0551-33334444', 'PUT /merchant/shop 更新店铺');

// 待审核店铺公开展示不可见
$res = req('GET', '/api/merchants/' . $newShopId);
checkStatus($res, 404, '待审核店铺公开详情返回 404');

// 未审核通过不能切换营业状态
$res = req('PUT', '/api/merchant/shop/status', ['status' => 0], $jarMerchant);
checkStatus($res, 422, '待审核店铺切换营业状态返回 422');

// Logo 上传与替换
$logo1File = makeTempPng('L1');
$tmpFiles[] = $logo1File;
$res = req('POST', '/api/merchant/shop/logo', null, $jarMerchant, [
    'logo' => new CURLFile($logo1File, 'image/png', 'logo1.png'),
]);
$logo1 = (string) ($res['json']['data']['logo'] ?? '');
check(str_starts_with($logo1, '/uploads/merchants/') && is_file(PUBLIC_DIR . $logo1), '上传店铺 Logo');

$logo2File = makeTempPng('L2');
$tmpFiles[] = $logo2File;
$res = req('POST', '/api/merchant/shop/logo', null, $jarMerchant, [
    'logo' => new CURLFile($logo2File, 'image/png', 'logo2.png'),
]);
$logo2 = (string) ($res['json']['data']['logo'] ?? '');
check($logo2 !== '' && $logo2 !== $logo1 && !is_file(PUBLIC_DIR . $logo1), '替换 Logo 时删除旧物理文件');

// 店铺图片
$imgA = makeTempPng('I1');
$imgB = makeTempPng('I2');
$tmpFiles[] = $imgA;
$tmpFiles[] = $imgB;
// 注意：Windows 构建的 cURL 不支持同一字段名绑定 CURLFile 数组（会抛类型转换错误），
// 因此多文件上传使用显式索引键 images[0]、images[1]，后端 Request::files 兼容两种写法。
$res = req('POST', '/api/merchant/shop/images', null, $jarMerchant, [
    'images[0]' => new CURLFile($imgA, 'image/png', 'a.png'),
    'images[1]' => new CURLFile($imgB, 'image/png', 'b.png'),
]);
$uploadedImages = $res['json']['data']['images'] ?? [];
check(($res['json']['code'] ?? -1) === 0 && count($uploadedImages) === 2, '批量上传店铺图片', $res['raw']);

$res = req('GET', '/api/merchant/shop/images', null, $jarMerchant);
$imageList = $res['json']['data'] ?? [];
check(count($imageList) === 2, 'GET /merchant/shop/images 图片列表');
$firstImageId = (int) ($imageList[0]['id'] ?? 0);
$firstImagePath = (string) ($imageList[0]['path'] ?? '');

$res = req('DELETE', '/api/merchant/shop/images/' . $firstImageId, null, $jarMerchant);
check(($res['json']['code'] ?? -1) === 0 && !is_file(PUBLIC_DIR . $firstImagePath), '删除店铺图片并删除物理文件');
$res = req('DELETE', '/api/merchant/shop/images/999999', null, $jarMerchant);
checkStatus($res, 404, '删除不存在图片返回 404');

// 单次超过 5 张
$sixFiles = [];
for ($i = 0; $i < 6; $i++) {
    $sixFiles['images[' . $i . ']'] = new CURLFile(makeTempPng('X' . $i), 'image/png', 'x' . $i . '.png');
}
$res = req('POST', '/api/merchant/shop/images', null, $jarMerchant, $sixFiles);
checkStatus($res, 400, '单次上传超过 5 张返回 400');

// 优惠 CRUD
$res = req('POST', '/api/merchant/promotions', [
    'title' => '开业优惠',
    'content' => '全场八折',
    'start_at' => '2026-13-01',
], $jarMerchant);
checkStatus($res, 400, '优惠日期非法返回 400');

$res = req('POST', '/api/merchant/promotions', [
    'title' => '开业优惠',
    'content' => '全场八折，欢迎品尝。',
    'start_at' => date('Y-m-d'),
    'end_at' => date('Y-m-d', strtotime('+30 days')),
], $jarMerchant);
$promotionId = (int) ($res['json']['data']['id'] ?? 0);
check(($res['json']['code'] ?? -1) === 0 && $promotionId > 0, 'POST /merchant/promotions 新增优惠', $res['raw']);

$res = req('GET', '/api/merchant/promotions', null, $jarMerchant);
check(($res['json']['data']['total'] ?? 0) === 1, 'GET /merchant/promotions 分页');

$res = req('PUT', '/api/merchant/promotions/' . $promotionId, [
    'title' => '开业大优惠',
    'content' => '全场七折，限时三天。',
    'start_at' => date('Y-m-d'),
    'end_at' => date('Y-m-d', strtotime('+10 days')),
    'status' => 1,
], $jarMerchant);
check(($res['json']['code'] ?? -1) === 0, 'PUT /merchant/promotions/{id} 修改优惠');

$res = req('GET', '/api/merchant/promotions', null, $jarMerchant);
check(($res['json']['data']['list'][0]['title'] ?? '') === '开业大优惠', '优惠修改已生效');

$res = req('DELETE', '/api/merchant/promotions/' . $promotionId, null, $jarMerchant);
check(($res['json']['code'] ?? -1) === 0, 'DELETE /merchant/promotions/{id} 删除优惠');
$res = req('PUT', '/api/merchant/promotions/' . $promotionId, [
    'title' => 'x',
    'content' => 'y',
], $jarMerchant);
checkStatus($res, 404, '修改已删除优惠返回 404');

// 统计
$res = req('GET', '/api/merchant/stats', null, $jarMerchant);
$merchantStats = $res['json']['data'] ?? [];
check(
    isset(
        $merchantStats['favorite_count'],
        $merchantStats['comment_count'],
        $merchantStats['unreplied_count'],
        $merchantStats['avg_rating'],
        $merchantStats['promotion_count'],
        $merchantStats['image_count'],
        $merchantStats['comment_trend_7d']
    ) && count($merchantStats['comment_trend_7d']) === 7,
    'GET /merchant/stats 返回完整统计'
);

/* ------------------------------------------------------------------ */
/* E. 商家回复（seed 商家 shop1）                                        */
/* ------------------------------------------------------------------ */
section('E. 商家回复');

// 先以用户身份给海底捞补一条评价（用于管理员隐藏 / 删除与跨店越权）
$shop3CommentId = 0;
if ($shop3Id > 0) {
    $res = req('POST', '/api/user/comments', [
        'merchant_id' => $shop3Id,
        'rating' => 5,
        'content' => '海底捞服务很好，等位小吃丰富。',
    ], $jarUser);
    $shop3CommentId = (int) ($res['json']['data']['id'] ?? 0);
    check($shop3CommentId > 0, '为第二家商家补充评价', $res['raw']);
}

$res = login($jarM1, 'shop1', 'shop123');
$shop1 = $res['json']['data']['merchant'] ?? [];
check(($res['json']['code'] ?? -1) === 0 && (int) ($shop1['id'] ?? 0) > 0, 'shop1 商家登录（merchant 摘要返回）');
$res = req('GET', '/api/merchant/shop', null, $jarM1);
$shop1ShopId = (int) ($res['json']['data']['id'] ?? 0);
check($shop1ShopId > 0, 'shop1 读取本店资料');

// “首屏商家”不一定属于 shop1：若不是，则在本店下另补一条评价，保证回复用例针对本店评价
$replyCommentId = $userCommentId;
if ($shop1ShopId !== $visibleId) {
    $res = req('POST', '/api/user/comments', [
        'merchant_id' => $shop1ShopId,
        'rating' => 5,
        'content' => '本店回复用例专用评价：味道不错，下次再来。',
    ], $jarUser);
    $replyCommentId = (int) ($res['json']['data']['id'] ?? 0);
}
check($replyCommentId > 0, '准备本店待回复评价');

$res = req('GET', '/api/merchant/comments?page_size=50', null, $jarM1);
$merchantCommentTotal = (int) ($res['json']['data']['total'] ?? 0);
check($merchantCommentTotal >= 1, 'GET /merchant/comments 本店评价列表');

$res = req('POST', '/api/merchant/comments/' . $replyCommentId . '/reply', [
    'reply' => '感谢您的评价，期待再次光临！',
], $jarM1);
check(($res['json']['code'] ?? -1) === 0, 'POST 回复本店评价', $res['raw']);

$res = req('GET', '/api/merchants/' . $shop1ShopId . '/comments?page_size=50');
$replyFound = false;
foreach ($res['json']['data']['list'] ?? [] as $item) {
    if ((int) $item['id'] === $replyCommentId) {
        $replyFound = ($item['reply'] ?? '') === '感谢您的评价，期待再次光临！' && ($item['replied_at'] ?? null) !== null;
    }
}
check($replyFound, '公开评价列表展示商家回复与时间');

$res = req('POST', '/api/merchant/comments/' . $replyCommentId . '/reply', ['reply' => ''], $jarM1);
checkStatus($res, 400, '空回复返回 400');

$res = req('POST', '/api/merchant/comments/999999/reply', ['reply' => 'test'], $jarM1);
checkStatus($res, 404, '回复不存在评价返回 404');

if ($shop3CommentId > 0 && $shop3Id !== $shop1ShopId) {
    $res = req('POST', '/api/merchant/comments/' . $shop3CommentId . '/reply', ['reply' => '越权回复'], $jarM1);
    checkStatus($res, 404, '回复其他店铺评价返回 404（越权防护）');
}

// 用户删除自己的评价
$res = req('GET', '/api/user/comments', null, $jarUser);
$replyVisible = false;
foreach ($res['json']['data']['list'] ?? [] as $item) {
    if ((int) $item['id'] === $replyCommentId && ($item['reply'] ?? '') !== '') {
        $replyVisible = true;
    }
}
check($replyVisible, '我的评价展示商家回复');

$res = req('DELETE', '/api/user/comments/' . $replyCommentId, null, $jarUser);
check(($res['json']['code'] ?? -1) === 0, 'DELETE 删除自己的评价');
$res = req('DELETE', '/api/user/comments/' . $replyCommentId, null, $jarUser);
checkStatus($res, 404, '重复删除评价返回 404');
$res = req('DELETE', '/api/user/comments/999999', null, $jarUser);
checkStatus($res, 404, '删除不存在评价返回 404');

$res = req('GET', '/api/merchants/' . $shop1ShopId . '/comments?page_size=50');
$deletedGone = true;
foreach ($res['json']['data']['list'] ?? [] as $item) {
    if ((int) $item['id'] === $replyCommentId) {
        $deletedGone = false;
    }
}
check($deletedGone, '公开评价列表不再包含已删除评价');

/* ------------------------------------------------------------------ */
/* F. 管理后台                                                          */
/* ------------------------------------------------------------------ */
section('F. 管理后台');

$res = login($jarAdmin, 'admin', 'admin123');
$adminData = $res['json']['data'] ?? [];
$adminId = (int) ($adminData['id'] ?? 0);
check(
    ($res['json']['code'] ?? -1) === 0 && ($adminData['role'] ?? '') === 'admin'
        && array_key_exists('merchant', $adminData) && $adminData['merchant'] === null,
    '管理员登录'
);

// 角色守卫
$res = req('GET', '/api/admin/stats', null, $jarUser);
checkStatus($res, 403, '普通用户访问管理后台返回 403');
$res = req('GET', '/api/merchant/shop', null, $jarAdmin);
checkStatus($res, 403, '管理员访问商家后台返回 403');

// 40. 统计
$res = req('GET', '/api/admin/stats', null, $jarAdmin);
$stats = $res['json']['data'] ?? [];
check(
    isset(
        $stats['user_count'],
        $stats['merchant_count'],
        $stats['pending_audit_count'],
        $stats['comment_count'],
        $stats['favorite_count'],
        $stats['category_dist'],
        $stats['comment_trend_7d'],
        $stats['top_merchants']
    ),
    'GET /admin/stats 字段完整',
    $res['raw']
);
check(count($stats['comment_trend_7d'] ?? []) === 7, '统计近 7 天趋势为 7 条');
check(($stats['user_count'] ?? 0) >= 6, '统计用户总数 >= 6');

// 41. 商家分页（按本次运行唯一店铺名搜索）
$res = req('GET', '/api/admin/merchants?keyword=' . rawurlencode($shopName), null, $jarAdmin);
$adminMerchantItem = $res['json']['data']['list'][0] ?? [];
check(
    ($res['json']['data']['total'] ?? 0) >= 1 && isset(
        $adminMerchantItem['audit_status'],
        $adminMerchantItem['audit_remark'],
        $adminMerchantItem['user_id'],
        $adminMerchantItem['created_at']
    ),
    'GET /admin/merchants 含审核与归属字段',
    $res['raw']
);

// 42. 审核：驳回未填备注 → 422
$res = req('PUT', '/api/admin/merchants/' . $newShopId . '/audit', ['audit_status' => 2], $jarAdmin);
checkStatus($res, 422, '驳回未填备注返回 422');

$res = req('PUT', '/api/admin/merchants/' . $newShopId . '/audit', [
    'audit_status' => 2,
    'audit_remark' => '请补充门头照片',
], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, 'PUT 审核驳回成功');

$res = req('GET', '/api/merchant/shop', null, $jarMerchant);
check(
    (int) ($res['json']['data']['audit_status'] ?? -1) === 2
        && ($res['json']['data']['audit_remark'] ?? '') === '请补充门头照片',
    '商家可见驳回状态与备注'
);

// 商家修改资料后审核备注清空、审核状态不变
$res = req('PUT', '/api/merchant/shop', array_merge($shopPayload, ['description' => '补充资料后的简介']), $jarMerchant);
check(
    ($res['json']['data']['audit_remark'] ?? 'x') === ''
        && (int) ($res['json']['data']['audit_status'] ?? -1) === 2,
    '修改资料清空审核备注且不改变审核状态'
);

$res = req('PUT', '/api/admin/merchants/' . $newShopId . '/audit', [
    'audit_status' => 1,
    'audit_remark' => '',
], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, 'PUT 审核通过成功');

$res = req('GET', '/api/merchants/' . $newShopId);
check(($res['json']['data']['id'] ?? 0) === $newShopId, '审核通过后商家公开可见');

// 审核通过后可切换营业状态
$res = req('PUT', '/api/merchant/shop/status', ['status' => 0], $jarMerchant);
check(($res['json']['data']['status'] ?? -1) === 0, '审核通过后切换为休息');
$res = req('GET', '/api/merchants/' . $newShopId);
checkStatus($res, 404, '休息中商家公开详情返回 404');
$res = req('PUT', '/api/merchant/shop/status', ['status' => 1], $jarMerchant);
check(($res['json']['data']['status'] ?? -1) === 1, '切换回营业');

// 有效优惠公开展示
$res = req('POST', '/api/merchant/promotions', [
    'title' => '新店开业礼',
    'content' => '开业首周全场九折。',
    'start_at' => date('Y-m-d'),
    'end_at' => date('Y-m-d', strtotime('+7 days')),
], $jarMerchant);
$activePromoId = (int) ($res['json']['data']['id'] ?? 0);
$res = req('GET', '/api/merchants/' . $newShopId);
$promoTitles = array_column($res['json']['data']['promotions'] ?? [], 'title');
check(in_array('新店开业礼', $promoTitles, true), '公开详情含有效优惠');
$res = req('DELETE', '/api/merchant/promotions/' . $activePromoId, null, $jarMerchant);
check(($res['json']['code'] ?? -1) === 0, '清理新增优惠');

// 43. 管理员维护商家（部分字段更新）
$res = req('PUT', '/api/admin/merchants/' . $newShopId, [
    'phone' => '0551-55556666',
    'description' => '管理员维护简介',
], $jarAdmin);
check(
    ($res['json']['data']['phone'] ?? '') === '0551-55556666'
        && ($res['json']['data']['description'] ?? '') === '管理员维护简介',
    'PUT /admin/merchants/{id} 部分字段更新',
    $res['raw']
);
$res = req('PUT', '/api/admin/merchants/' . $newShopId, [], $jarAdmin);
checkStatus($res, 400, '无更新字段返回 400');

// 45. 用户分页
$res = req('GET', '/api/admin/users?keyword=' . rawurlencode($userAName), null, $jarAdmin);
$adminUserItem = $res['json']['data']['list'][0] ?? [];
check(
    ($res['json']['data']['total'] ?? 0) === 1 && ($adminUserItem['username'] ?? '') === $userAName,
    'GET /admin/users 关键字筛选'
);
check(!array_key_exists('password_hash', $adminUserItem), '用户列表不含密码字段');
$res = req('GET', '/api/admin/users?role=merchant&page_size=50', null, $jarAdmin);
$rolesOk = true;
foreach ($res['json']['data']['list'] ?? [] as $item) {
    if (($item['role'] ?? '') !== 'merchant') {
        $rolesOk = false;
    }
}
check($rolesOk && ($res['json']['data']['total'] ?? 0) >= 3, '用户按角色筛选');

// 46. 启用/禁用
$res = req('PUT', '/api/admin/users/' . $adminId . '/status', ['status' => 0], $jarAdmin);
checkStatus($res, 409, '禁用自己返回 409');

$res = req('PUT', '/api/admin/users/' . $userAId . '/status', ['status' => 0], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, '禁用普通用户');
$res = req('GET', '/api/auth/me', null, $jarUser);
checkStatus($res, 403, '被禁用账号访问返回 403');
$res = login($jarExtra, $userAName, $password);
checkStatus($res, 403, '被禁用账号登录返回 403');
$res = req('PUT', '/api/admin/users/' . $userAId . '/status', ['status' => 1], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, '重新启用用户');
$res = req('GET', '/api/auth/me', null, $jarUser);
check(($res['json']['code'] ?? -1) === 0, '启用后原会话恢复可用');

// 47-50. 分类管理
$res = req('GET', '/api/admin/categories?page=1&page_size=20', null, $jarAdmin);
check(
    ($res['json']['data']['total'] ?? 0) >= 8
        && array_key_exists('merchant_count', $res['json']['data']['list'][0] ?? []),
    'GET /admin/categories 分页含商家数量'
);

$newCategoryName = '冒烟分类' . $stamp;
$res = req('POST', '/api/admin/categories', ['name' => $newCategoryName, 'icon' => 'test', 'sort' => 99], $jarAdmin);
$newCategoryId = (int) ($res['json']['data']['id'] ?? 0);
check(($res['json']['code'] ?? -1) === 0 && $newCategoryId > 0, 'POST /admin/categories 新增分类');
$res = req('POST', '/api/admin/categories', ['name' => $newCategoryName], $jarAdmin);
checkStatus($res, 409, '重复分类名返回 409');

$res = req('PUT', '/api/admin/categories/' . $newCategoryId, [
    'name' => $newCategoryName . '改',
    'icon' => 'test2',
    'sort' => 98,
], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, 'PUT /admin/categories/{id} 修改分类');
$res = req('DELETE', '/api/admin/categories/' . $newCategoryId, null, $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, 'DELETE /admin/categories/{id} 删除空分类');
$res = req('DELETE', '/api/admin/categories/' . $newCategoryId, null, $jarAdmin);
checkStatus($res, 404, '删除不存在分类返回 404');
$res = req('DELETE', '/api/admin/categories/' . $categoryId, null, $jarAdmin);
checkStatus($res, 409, '删除有商家的分类返回 409');

// 51-53. 评价管理
$res = req('GET', '/api/admin/comments?page_size=50', null, $jarAdmin);
$adminCommentItem = $res['json']['data']['list'][0] ?? [];
check(
    ($res['json']['data']['total'] ?? 0) >= 1
        && isset($adminCommentItem['merchant_name'], $adminCommentItem['nickname']),
    'GET /admin/comments 含商家名与用户昵称',
    $res['raw']
);

if ($shop3CommentId > 0) {
    $res = req('PUT', '/api/admin/comments/' . $shop3CommentId . '/status', ['status' => 0], $jarAdmin);
    check(($res['json']['code'] ?? -1) === 0, 'PUT 隐藏评价');
    $res = req('GET', '/api/merchants/' . $shop3Id . '/comments?page_size=50');
    $hiddenGone = true;
    foreach ($res['json']['data']['list'] ?? [] as $item) {
        if ((int) $item['id'] === $shop3CommentId) {
            $hiddenGone = false;
        }
    }
    check($hiddenGone, '隐藏评价不出现在公开评价列表');

    $res = req('PUT', '/api/admin/comments/' . $shop3CommentId . '/status', ['status' => 1], $jarAdmin);
    check(($res['json']['code'] ?? -1) === 0, 'PUT 显示评价');
    $res = req('GET', '/api/merchants/' . $shop3Id . '/comments?page_size=50');
    $shownAgain = false;
    foreach ($res['json']['data']['list'] ?? [] as $item) {
        if ((int) $item['id'] === $shop3CommentId) {
            $shownAgain = true;
        }
    }
    check($shownAgain, '显示后评价重新出现');

    $res = req('DELETE', '/api/admin/comments/' . $shop3CommentId, null, $jarAdmin);
    check(($res['json']['code'] ?? -1) === 0, 'DELETE /admin/comments/{id} 删除评价');
    $res = req('DELETE', '/api/admin/comments/' . $shop3CommentId, null, $jarAdmin);
    checkStatus($res, 404, '删除不存在评价返回 404');
}

// 54-57. 公告管理
$res = req('POST', '/api/admin/notices', [
    'title' => '冒烟公告' . $stamp,
    'content' => '这是一条冒烟测试公告内容。',
    'status' => 1,
], $jarAdmin);
$noticeId = (int) ($res['json']['data']['id'] ?? 0);
check(($res['json']['code'] ?? -1) === 0 && $noticeId > 0, 'POST /admin/notices 新增公告');

$res = req('GET', '/api/notices?page_size=50');
$publicNoticeIds = array_column($res['json']['data']['list'] ?? [], 'id');
check(in_array($noticeId, array_map('intval', $publicNoticeIds), true), '公告出现在前台列表');

$res = req('GET', '/api/notices/' . $noticeId);
check(($res['json']['data']['content'] ?? '') === '这是一条冒烟测试公告内容。', '前台公告详情内容正确');

$res = req('PUT', '/api/admin/notices/' . $noticeId, [
    'title' => '冒烟公告已更新',
    'content' => '更新后的公告内容。',
    'status' => 0,
], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, 'PUT /admin/notices/{id} 修改并隐藏公告');

$res = req('GET', '/api/notices/' . $noticeId);
checkStatus($res, 404, '隐藏公告前台详情返回 404');

$res = req('GET', '/api/admin/notices?page=1&page_size=50', null, $jarAdmin);
$adminNoticeIds = array_map('intval', array_column($res['json']['data']['list'] ?? [], 'id'));
check(in_array($noticeId, $adminNoticeIds, true), '后台公告列表包含隐藏公告');

$res = req('DELETE', '/api/admin/notices/' . $noticeId, null, $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, 'DELETE /admin/notices/{id} 删除公告');
$res = req('DELETE', '/api/admin/notices/' . $noticeId, null, $jarAdmin);
checkStatus($res, 404, '删除不存在公告返回 404');

// 58-59. 系统设置
$res = req('GET', '/api/admin/settings', null, $jarAdmin);
$originSettings = $res['json']['data'] ?? [];
check(isset($originSettings['mall_name'], $originSettings['entrance_lng']), 'GET /admin/settings 读取设置');

$res = req('PUT', '/api/admin/settings', [
    'mall_name' => '冒烟商城',
    'mall_address' => '测试地址 1 号',
    'entrance_lng' => 117.123456,
    'entrance_lat' => 31.654321,
], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, 'PUT /admin/settings 保存设置');

$res = req('GET', '/api/settings/public');
check(
    ($res['json']['data']['mall_name'] ?? '') === '冒烟商城'
        && abs(($res['json']['data']['entrance_lng'] ?? 0) - 117.123456) < 0.000001,
    '前台设置同步更新'
);

$res = req('PUT', '/api/admin/settings', [
    'mall_name' => '冒烟商城',
    'mall_address' => '测试地址 1 号',
    'entrance_lng' => 200,
    'entrance_lat' => 31.654321,
], $jarAdmin);
checkStatus($res, 400, '非法经度返回 400');

// 还原初始设置
$res = req('PUT', '/api/admin/settings', [
    'mall_name' => (string) ($originSettings['mall_name'] ?? ''),
    'mall_address' => (string) ($originSettings['mall_address'] ?? ''),
    'entrance_lng' => (float) ($originSettings['entrance_lng'] ?? 0),
    'entrance_lat' => (float) ($originSettings['entrance_lat'] ?? 0),
], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, '还原商场设置');

// 60. 商家 CSV 导出
$res = req('GET', '/api/admin/export/merchants.csv', null, $jarAdmin);
check(
    $res['status'] === 200 && str_contains($res['headers'], 'text/csv')
        && str_contains($res['headers'], 'attachment'),
    'GET /admin/export/merchants.csv 响应为 CSV 附件',
    substr($res['headers'], 0, 200)
);
check(str_starts_with($res['raw'], "\xEF\xBB\xBF"), '商家 CSV 带 UTF-8 BOM');
$csvLines = array_values(array_filter(explode("\n", trim(substr($res['raw'], 3)))));
$merchantHeader = str_getcsv($csvLines[0] ?? '');
check(
    $merchantHeader === ['ID', '名称', '分类', '楼层', '铺位', '地址', '营业时间', '评分', '收藏数', '审核状态', '创建时间'],
    '商家 CSV 列顺序符合契约',
    implode(',', $merchantHeader)
);
check(count($csvLines) >= 2, '商家 CSV 含数据行');

// 临时驳回本店，制造已驳回数据以校验筛选（随后恢复通过）
$res = req('PUT', '/api/admin/merchants/' . $newShopId . '/audit', [
    'audit_status' => 2,
    'audit_remark' => 'CSV 筛选测试驳回',
], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, '临时驳回本店用于 CSV 筛选');

$res = req('GET', '/api/admin/export/merchants.csv?audit_status=2', null, $jarAdmin);
$csvLines = array_values(array_filter(explode("\n", trim(substr($res['raw'], 3)))));
$rejectedOk = count($csvLines) >= 2;
foreach (array_slice($csvLines, 1) as $rowLine) {
    $cells = str_getcsv($rowLine);
    if (($cells[9] ?? '') !== '已驳回') {
        $rejectedOk = false;
    }
}
check($rejectedOk, '商家 CSV 审核状态筛选生效');

$res = req('PUT', '/api/admin/merchants/' . $newShopId . '/audit', [
    'audit_status' => 1,
    'audit_remark' => '',
], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, '恢复本店审核通过');

// 61. 评价 CSV 导出
$res = req('GET', '/api/admin/export/comments.csv', null, $jarAdmin);
check(
    $res['status'] === 200 && str_contains($res['headers'], 'text/csv'),
    'GET /admin/export/comments.csv 响应为 CSV'
);
check(str_starts_with($res['raw'], "\xEF\xBB\xBF"), '评价 CSV 带 UTF-8 BOM');
$csvLines = array_values(array_filter(explode("\n", trim(substr($res['raw'], 3)))));
$commentHeader = str_getcsv($csvLines[0] ?? '');
check(
    $commentHeader === ['ID', '商家', '用户', '评分', '内容', '商家回复', '状态', '时间'],
    '评价 CSV 列顺序符合契约',
    implode(',', $commentHeader)
);

/* ------------------------------------------------------------------ */
/* H. 商品模块（商家上架 / 管理员审核 / 按商品搜店）                        */
/* ------------------------------------------------------------------ */
section('H. 商品模块');

// 上传商品图片：合法图片成功、伪装图片 400
$pImgFile = makeTempPng('P1');
$tmpFiles[] = $pImgFile;
$res = req('POST', '/api/merchant/products/image', null, $jarMerchant, [
    'image' => new CURLFile($pImgFile, 'image/png', 'p1.png'),
]);
$productImage = (string) ($res['json']['data']['image'] ?? '');
check(str_starts_with($productImage, '/uploads/products/') && is_file(PUBLIC_DIR . $productImage), '上传商品图片');

$badFile = tempnam(sys_get_temp_dir(), 'mallnav_txt_') . '.png';
file_put_contents($badFile, 'not an image');
$tmpFiles[] = $badFile;
$res = req('POST', '/api/merchant/products/image', null, $jarMerchant, [
    'image' => new CURLFile($badFile, 'image/png', 'bad.png'),
]);
checkStatus($res, 400, '伪装图片上传返回 400');

// 新增商品：参数校验 + 待审核状态
$res = req('POST', '/api/merchant/products', [
    'name' => '冒烟特调茶',
    'price' => -1,
], $jarMerchant);
checkStatus($res, 400, '商品价格为负返回 400');

$productPayload = [
    'name' => '冒烟特调茶' . substr($stamp, -4),
    'price' => 9.90,
    'description' => '冒烟测试用商品，含茶字便于搜索验证。',
    'image' => $productImage,
    'status' => 1,
];
$res = req('POST', '/api/merchant/products', $productPayload, $jarMerchant);
$productId = (int) ($res['json']['data']['id'] ?? 0);
check(($res['json']['code'] ?? -1) === 0 && $productId > 0, 'POST /merchant/products 新增商品', $res['raw']);

$badImgPayload = $productPayload;
$badImgPayload['image'] = '/uploads/../etc/passwd';
$res = req('POST', '/api/merchant/products', $badImgPayload, $jarMerchant);
checkStatus($res, 400, '商品图片路径穿越拦截');

// 待审核商品：商家可见、前台不展示、搜索不命中
$res = req('GET', '/api/merchant/products?keyword=' . rawurlencode($productPayload['name']), null, $jarMerchant);
$merchantProductItem = $res['json']['data']['list'][0] ?? [];
check(
    ($res['json']['data']['total'] ?? 0) === 1 && (int) ($merchantProductItem['audit_status'] ?? -1) === 0,
    '商家商品分页返回待审核商品',
    $res['raw']
);
$res = req('GET', '/api/merchants/' . $newShopId . '/products');
check(($res['json']['code'] ?? -1) === 0 && count($res['json']['data'] ?? []) === 0, '待审核商品不出现在前台在售列表');
$res = req('GET', '/api/merchants?keyword=' . rawurlencode($productPayload['name']));
check(($res['json']['data']['total'] ?? -1) === 0, '待审核商品不参与搜索');

// 管理员商品分页与审核闭环
$res = req('GET', '/api/admin/products?keyword=' . rawurlencode($productPayload['name']), null, $jarAdmin);
$adminProductItem = $res['json']['data']['list'][0] ?? [];
check(
    ($res['json']['data']['total'] ?? 0) === 1
        && ($adminProductItem['merchant_name'] ?? '') === $shopName
        && isset($adminProductItem['floor_no'], $adminProductItem['shop_no']),
    'GET /admin/products 含商家与铺位信息',
    $res['raw']
);

$res = req('PUT', '/api/admin/products/' . $productId . '/audit', ['audit_status' => 2], $jarAdmin);
checkStatus($res, 422, '商品驳回未填备注返回 422');

$res = req('PUT', '/api/admin/products/' . $productId . '/audit', [
    'audit_status' => 2,
    'audit_remark' => '请补充规格说明',
], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, '商品驳回成功');
$res = req('GET', '/api/merchant/products?keyword=' . rawurlencode($productPayload['name']), null, $jarMerchant);
check(($res['json']['data']['list'][0]['audit_remark'] ?? '') === '请补充规格说明', '商家可见商品驳回原因');

$res = req('PUT', '/api/admin/products/' . $productId . '/audit', [
    'audit_status' => 1,
    'audit_remark' => '',
], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, '商品审核通过');

// 审核通过后：前台在售可见 + 按商品名搜索命中商家
$res = req('GET', '/api/merchants/' . $newShopId . '/products');
$publicProductNames = array_column($res['json']['data'] ?? [], 'name');
check(in_array($productPayload['name'], $publicProductNames, true), '审核通过后前台在售列表可见');

$res = req('GET', '/api/merchants?keyword=' . rawurlencode($productPayload['name']));
$searchItem = $res['json']['data']['list'][0] ?? [];
check(
    ($res['json']['data']['total'] ?? 0) === 1
        && (int) ($searchItem['id'] ?? 0) === $newShopId
        && in_array($productPayload['name'], $searchItem['matched_products'] ?? [], true),
    '按商品名搜索命中商家并返回 matched_products',
    $res['raw']
);

// 上下架状态直接影响前台展示与搜索
$res = req('PUT', '/api/merchant/products/' . $productId . '/status', ['status' => 0], $jarMerchant);
check(($res['json']['data']['status'] ?? -1) === 0, '商品下架');
$res = req('GET', '/api/merchants/' . $newShopId . '/products');
check(count($res['json']['data'] ?? []) === 0, '下架商品不出现在前台在售列表');
$res = req('GET', '/api/merchants?keyword=' . rawurlencode($productPayload['name']));
check(($res['json']['data']['total'] ?? -1) === 0, '下架商品不参与搜索');
$res = req('PUT', '/api/merchant/products/' . $productId . '/status', ['status' => 1], $jarMerchant);
check(($res['json']['data']['status'] ?? -1) === 1, '商品重新上架');

// 修改商品：重置为待审核，前台立即隐藏
$res = req('PUT', '/api/merchant/products/' . $productId, [
    'name' => $productPayload['name'],
    'price' => 10.50,
    'description' => '修改后的简介。',
    'image' => $productImage,
    'status' => 1,
], $jarMerchant);
check(($res['json']['code'] ?? -1) === 0, 'PUT /merchant/products/{id} 修改商品');
$res = req('GET', '/api/merchant/products?keyword=' . rawurlencode($productPayload['name']), null, $jarMerchant);
check((int) ($res['json']['data']['list'][0]['audit_status'] ?? -1) === 0, '修改后商品重置为待审核');
$res = req('GET', '/api/merchants/' . $newShopId . '/products');
check(count($res['json']['data'] ?? []) === 0, '重新待审核商品前台不可见');

// 越权：其他商家不能操作本店商品
$res = req('PUT', '/api/merchant/products/' . $productId . '/status', ['status' => 0], $jarM1);
checkStatus($res, 404, '跨商家操作商品返回 404');

// 管理员重新审核通过（供 G 节级联删除校验商品图片清理）
$res = req('PUT', '/api/admin/products/' . $productId . '/audit', ['audit_status' => 1], $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, '管理员重新审核通过');

// 删除商品
$res = req('POST', '/api/merchant/products', [
    'name' => '待删商品' . substr($stamp, -4),
    'price' => 1,
    'status' => 1,
], $jarMerchant);
$deleteProductId = (int) ($res['json']['data']['id'] ?? 0);
$res = req('DELETE', '/api/merchant/products/' . $deleteProductId, null, $jarMerchant);
check(($res['json']['code'] ?? -1) === 0, 'DELETE /merchant/products/{id} 删除商品');
$res = req('DELETE', '/api/merchant/products/' . $deleteProductId, null, $jarMerchant);
checkStatus($res, 404, '删除已删除商品返回 404');

// 角色守卫
$res = req('GET', '/api/merchant/products', null, $jarUser);
checkStatus($res, 403, '普通用户访问商家商品接口返回 403');
$res = req('GET', '/api/admin/products', null, $jarMerchant);
checkStatus($res, 403, '商家访问管理员商品接口返回 403');

/* ------------------------------------------------------------------ */
/* G. 删除商家（级联 + 物理文件）                                        */
/* ------------------------------------------------------------------ */
section('G. 删除商家（级联）');

$res = req('GET', '/api/merchant/shop', null, $jarMerchant);
$shopBeforeDelete = $res['json']['data'] ?? [];
$finalLogo = (string) ($shopBeforeDelete['logo'] ?? '');
$res = req('GET', '/api/merchant/shop/images', null, $jarMerchant);
$finalImages = array_column($res['json']['data'] ?? [], 'path');
$res = req('GET', '/api/merchant/products?page_size=50', null, $jarMerchant);
$finalProductImages = array_values(array_filter(array_column($res['json']['data']['list'] ?? [], 'image')));

$res = req('DELETE', '/api/admin/merchants/' . $newShopId, null, $jarAdmin);
check(($res['json']['code'] ?? -1) === 0, 'DELETE /admin/merchants/{id} 删除商家');

$filesRemoved = true;
foreach (array_merge([$finalLogo], $finalImages, $finalProductImages) as $path) {
    if ($path !== '' && is_file(PUBLIC_DIR . $path)) {
        $filesRemoved = false;
        echo "    未删除文件：{$path}\n";
    }
}
check($filesRemoved, '商家 Logo、店铺图片与商品图片物理文件已删除');

$res = req('GET', '/api/merchants/' . $newShopId);
checkStatus($res, 404, '删除后商家公开详情返回 404');

$res = req('GET', '/api/admin/merchants?keyword=' . rawurlencode($shopName), null, $jarAdmin);
check(($res['json']['data']['total'] ?? -1) === 0, '删除后后台商家列表不再包含');

$res = req('GET', '/api/auth/me', null, $jarMerchant);
checkStatus($res, 401, '删除后商家账号会话失效');

$res = login($jarExtra, $merchantNewName, $password);
checkStatus($res, 401, '删除后商家账号无法登录');

$res = req('GET', '/api/admin/users?keyword=' . rawurlencode($merchantNewName), null, $jarAdmin);
check(($res['json']['data']['total'] ?? -1) === 0, '删除后商家账号已从用户表移除');

$res = req('DELETE', '/api/admin/merchants/999999', null, $jarAdmin);
checkStatus($res, 404, '删除不存在商家返回 404');

/* ------------------------------------------------------------------ */
/* 清理临时文件并输出总结                                                 */
/* ------------------------------------------------------------------ */
foreach (array_merge($tmpFiles, glob(sys_get_temp_dir() . '/mallnav_test_*.txt') ?: []) as $file) {
    if (is_string($file) && is_file($file)) {
        @unlink($file);
    }
}

$total = (int) $GLOBALS['total_checks'];
$passed = (int) $GLOBALS['passed_checks'];
$failed = $total - $passed;

echo PHP_EOL . str_repeat('=', 60) . PHP_EOL;
echo "测试完成：共 {$total} 项，通过 {$passed} 项，失败 {$failed} 项" . PHP_EOL;
if ($failed > 0) {
    echo "失败清单：" . PHP_EOL;
    foreach ($GLOBALS['failed_list'] as $index => $item) {
        echo '  ' . ($index + 1) . '. ' . $item . PHP_EOL;
    }
    exit(1);
}
echo "全部通过 ✔" . PHP_EOL;
exit(0);
