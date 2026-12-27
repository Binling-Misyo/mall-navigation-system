<?php

declare(strict_types=1);

/**
 * 演示数据生成脚本（CLI）
 * 用法：php backend/tools/seed.php
 * 内容：管理员、演示用户、商家（已审/待审/休息）、优惠、评价、收藏、浏览记录、公告
 * 图片：使用 GD 自动生成占位 Logo/店铺图/头像，写入 public/uploads
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

function makePng(string $relativePath, int $width, int $height, string $text): void
{
    $absolute = BASE_PATH . '/public' . $relativePath;
    $dir = dirname($absolute);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $img = imagecreatetruecolor($width, $height);
    $bg = imagecolorallocate($img, random_int(40, 90), random_int(60, 120), random_int(120, 200));
    imagefilledrectangle($img, 0, 0, $width, $height, $bg);
    $fg = imagecolorallocate($img, 255, 255, 255);
    $fontSize = (int) min(5, max(3, $width / 80));
    $textWidth = imagefontwidth($fontSize) * strlen($text);
    imagestring($img, $fontSize, (int) (($width - $textWidth) / 2), (int) (($height - imagefontheight($fontSize)) / 2), $text, $fg);
    imagepng($img, $absolute);
    imagedestroy($img);
}

echo "[1/6] 清空业务数据...\n";
Database::conn()->query('SET FOREIGN_KEY_CHECKS = 0');
foreach (['browse_history', 'comments', 'favorites', 'promotions', 'merchant_images', 'merchants', 'notices', 'users'] as $table) {
    Database::conn()->query('TRUNCATE TABLE ' . $table);
}
Database::conn()->query('SET FOREIGN_KEY_CHECKS = 1');

echo "[2/6] 创建账号...\n";
$hash = static fn (string $pwd): string => password_hash($pwd, PASSWORD_DEFAULT);

$adminId = Database::insert(
    'INSERT INTO users (username, password_hash, nickname, role, status) VALUES (?, ?, ?, ?, 1)',
    'ssss',
    ['admin', $hash('admin123'), '系统管理员', 'admin']
);
$user1 = Database::insert(
    'INSERT INTO users (username, password_hash, nickname, role, status) VALUES (?, ?, ?, ?, 1)',
    'ssss',
    ['user1', $hash('user123'), '爱逛街的小雨', 'user']
);
$user2 = Database::insert(
    'INSERT INTO users (username, password_hash, nickname, role, status) VALUES (?, ?, ?, ?, 1)',
    'ssss',
    ['user2', $hash('user123'), '奶茶星人', 'user']
);
$m1User = Database::insert(
    'INSERT INTO users (username, password_hash, nickname, role, status) VALUES (?, ?, ?, ?, 1)',
    'ssss',
    ['shop1', $hash('shop123'), '茶百道店长', 'merchant']
);
$m2User = Database::insert(
    'INSERT INTO users (username, password_hash, nickname, role, status) VALUES (?, ?, ?, ?, 1)',
    'ssss',
    ['shop2', $hash('shop123'), '苏宁易购店长', 'merchant']
);
$m3User = Database::insert(
    'INSERT INTO users (username, password_hash, nickname, role, status) VALUES (?, ?, ?, ?, 1)',
    'ssss',
    ['shop3', $hash('shop123'), '海底捞店长', 'merchant']
);

echo "[3/6] 生成占位图片...\n";
$stamp = date('Ymd');
makePng('/uploads/avatars/' . $stamp . '/u1.png', 200, 200, 'U1');
makePng('/uploads/avatars/' . $stamp . '/u2.png', 200, 200, 'U2');
makePng('/uploads/merchants/' . $stamp . '/m1_logo.png', 400, 400, 'TEA');
makePng('/uploads/merchants/' . $stamp . '/m2_logo.png', 400, 400, 'SUNING');
makePng('/uploads/merchants/' . $stamp . '/m3_logo.png', 400, 400, 'HOTPOT');
makePng('/uploads/merchants/' . $stamp . '/m1_1.png', 800, 600, 'TEA SHOP');
makePng('/uploads/merchants/' . $stamp . '/m1_2.png', 800, 600, 'MILK TEA');
makePng('/uploads/merchants/' . $stamp . '/m3_1.png', 800, 600, 'HOT POT');
Database::execute('UPDATE users SET avatar = ? WHERE id = ?', 'si', ['/uploads/avatars/' . $stamp . '/u1.png', $user1]);
Database::execute('UPDATE users SET avatar = ? WHERE id = ?', 'si', ['/uploads/avatars/' . $stamp . '/u2.png', $user2]);

echo "[4/6] 创建商家...\n";
$merchant1 = Database::insert(
    'INSERT INTO merchants (user_id, name, category_id, address, floor_no, shop_no, lng, lat, opening_hours, phone, description, logo, status, audit_status)
     VALUES (?, ?, 2, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1)',
    'issssddssss',
    [
        $m1User, '茶百道（星光店）', '文昌大道中段6号星光购物中心 3F', '3F', 'A-312',
        114.68257, 33.63170, '10:00-22:00', '0394-66668888',
        '招牌云朵奶绿、杨枝甘露，扫码点单免排队，欢迎光临。',
        '/uploads/merchants/' . $stamp . '/m1_logo.png',
    ]
);
$merchant2 = Database::insert(
    'INSERT INTO merchants (user_id, name, category_id, address, floor_no, shop_no, lng, lat, opening_hours, phone, description, logo, status, audit_status)
     VALUES (?, ?, 4, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0)',
    'issssddssss',
    [
        $m2User, '苏宁易购（星光店）', '文昌大道中段6号星光购物中心 2F', '2F', 'B-205',
        114.68198, 33.63182, '09:30-21:30', '0394-88889999',
        '手机数码、家用电器一站购齐。',
        '/uploads/merchants/' . $stamp . '/m2_logo.png',
    ]
);
$merchant3 = Database::insert(
    'INSERT INTO merchants (user_id, name, category_id, address, floor_no, shop_no, lng, lat, opening_hours, phone, description, logo, status, audit_status)
     VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1)',
    'issssddssss',
    [
        $m3User, '海底捞火锅（星光店）', '文昌大道中段6号星光购物中心 4F', '4F', 'C-401',
        114.68286, 33.63148, '10:00-23:00', '0394-95555222',
        '服务周到，锅底多样，等位区小吃免费。',
        '/uploads/merchants/' . $stamp . '/m3_logo.png',
    ]
);

foreach ([
    [$merchant1, '/uploads/merchants/' . $stamp . '/m1_1.png', 0],
    [$merchant1, '/uploads/merchants/' . $stamp . '/m1_2.png', 1],
    [$merchant3, '/uploads/merchants/' . $stamp . '/m3_1.png', 0],
] as [$mid, $path, $sort]) {
    Database::execute('INSERT INTO merchant_images (merchant_id, path, sort) VALUES (?, ?, ?)', 'isi', [$mid, $path, $sort]);
}

echo "[5/6] 优惠、评价、收藏、浏览记录...\n";
Database::execute(
    'INSERT INTO promotions (merchant_id, title, content, start_at, end_at, status) VALUES (?, ?, ?, ?, ?, 1)',
    'issss',
    [$merchant1, '第二杯半价', '每周一至周五 14:00-17:00，全场饮品第二杯半价。', date('Y-m-d'), date('Y-m-d', strtotime('+30 days'))]
);
Database::execute(
    'INSERT INTO promotions (merchant_id, title, content, start_at, end_at, status) VALUES (?, ?, ?, ?, ?, 1)',
    'issss',
    [$merchant3, '学生证 88 折', '凭本人学生证全单 88 折（节假日除外）。', null, null]
);
Database::execute(
    'INSERT INTO promotions (merchant_id, title, content, start_at, end_at, status) VALUES (?, ?, ?, ?, ?, 1)',
    'issss',
    [$merchant2, '以旧换新补贴', '家电以旧换新最高补贴 500 元。', date('Y-m-d', strtotime('-3 days')), date('Y-m-d', strtotime('+10 days'))]
);

Database::execute(
    'INSERT INTO comments (user_id, merchant_id, rating, content, reply, replied_at, status, created_at) VALUES (?, ?, 5, ?, ?, ?, 1, ?)',
    'iissss',
    [$user1, $merchant1, '导航很准，从正门进来上三楼右手边就是，云朵奶绿好喝！', '谢谢支持，期待再次光临～', date('Y-m-d H:i:s', strtotime('-1 day')), date('Y-m-d H:i:s', strtotime('-2 days'))]
);
Database::execute(
    'INSERT INTO comments (user_id, merchant_id, rating, content, reply, replied_at, status, created_at) VALUES (?, ?, 4, ?, ?, ?, 1, ?)',
    'iissss',
    [$user2, $merchant1, '排队人有点多，味道不错。', '', null, date('Y-m-d H:i:s', strtotime('-3 hours'))]
);
Database::execute(
    'INSERT INTO comments (user_id, merchant_id, rating, content, reply, replied_at, status, created_at) VALUES (?, ?, 5, ?, ?, ?, 1, ?)',
    'iissss',
    [$user1, $merchant3, '服务真的没话说，等位还有免费小吃。', '感谢认可，欢迎常来！', date('Y-m-d H:i:s', strtotime('-5 hours')), date('Y-m-d H:i:s', strtotime('-1 day'))]
);

Database::execute('INSERT INTO favorites (user_id, merchant_id) VALUES (?, ?)', 'ii', [$user1, $merchant1]);
Database::execute('INSERT INTO favorites (user_id, merchant_id) VALUES (?, ?)', 'ii', [$user1, $merchant3]);
Database::execute('INSERT INTO favorites (user_id, merchant_id) VALUES (?, ?)', 'ii', [$user2, $merchant1]);

Database::execute('INSERT INTO browse_history (user_id, merchant_id, viewed_at) VALUES (?, ?, ?)', 'iis', [$user1, $merchant1, date('Y-m-d H:i:s', strtotime('-2 hours'))]);
Database::execute('INSERT INTO browse_history (user_id, merchant_id, viewed_at) VALUES (?, ?, ?)', 'iis', [$user1, $merchant3, date('Y-m-d H:i:s', strtotime('-1 day'))]);
Database::execute('INSERT INTO browse_history (user_id, merchant_id, viewed_at) VALUES (?, ?, ?)', 'iis', [$user2, $merchant1, date('Y-m-d H:i:s', strtotime('-30 minutes'))]);

echo "[6/6] 公告...\n";
Database::execute(
    'INSERT INTO notices (admin_id, title, content, status) VALUES (?, ?, ?, 1)',
    'iss',
    [$adminId, '星光购物中心冬季营业时间调整公告', "自 12 月 15 日起，商场营业时间调整为 10:00-22:00，请合理安排出行时间。"]
);
Database::execute(
    'INSERT INTO notices (admin_id, title, content, status) VALUES (?, ?, ?, 1)',
    'iss',
    [$adminId, '圣诞主题活动预告', "12 月 20 日-25 日，中庭将举办圣诞市集，参与商家优惠多多，欢迎打卡。"]
);

echo "完成！演示账号：\n";
echo "  管理员 admin / admin123\n";
echo "  用户   user1 / user123\n";
echo "  商家   shop1 / shop123（茶百道，已审核）\n";
echo "  商家   shop2 / shop123（苏宁易购，待审核）\n";
