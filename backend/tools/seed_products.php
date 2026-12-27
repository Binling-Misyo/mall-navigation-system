<?php

declare(strict_types=1);

/**
 * 演示商品数据生成脚本（CLI）
 * 用法：php backend/tools/seed_products.php
 * 说明：以「云朵奶绿」为幂等标记，已存在商品数据时自动跳过；
 *       商品图片使用 GD 生成占位图，写入 public/uploads/products。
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
    $bg = imagecolorallocate($img, random_int(60, 120), random_int(80, 140), random_int(150, 220));
    imagefilledrectangle($img, 0, 0, $width, $height, $bg);
    $fg = imagecolorallocate($img, 255, 255, 255);
    $textWidth = imagefontwidth(5) * strlen($text);
    imagestring($img, 5, (int) (($width - $textWidth) / 2), (int) (($height - imagefontheight(5)) / 2), $text, $fg);
    imagepng($img, $absolute);
    imagedestroy($img);
}

$marker = Database::fetchValue("SELECT COUNT(*) FROM products WHERE name = '云朵奶绿'");
if ((int) $marker > 0) {
    echo "商品演示数据已存在，跳过。\n";
    exit(0);
}

$stamp = date('Ymd');
$merchantIds = [];
foreach (Database::fetchAll('SELECT id, name FROM merchants') as $row) {
    $merchantIds[$row['name']] = (int) $row['id'];
}

function merchantId(array $map, string $name): int
{
    if (!isset($map[$name])) {
        fwrite(STDERR, "缺少商家：{$name}，请先执行 seed.php / demo_seed.php\n");
        exit(1);
    }
    return $map[$name];
}

echo "[1/3] 生成商品占位图...\n";

/** 商家 => 商品列表：名称, 价格, 简介, 图片文字, 审核状态, 驳回原因 */
$catalog = [
    '茶百道（星光店）' => [
        ['云朵奶绿', 15.00, '招牌奶绿配绵密云朵奶盖，茶香清爽不腻。', 'NAICHA', 1, ''],
        ['杨枝甘露', 18.00, '芒果西柚椰浆，层次丰富，冰爽解暑。', 'MANGO', 1, ''],
        ['茉莉花茶', 12.00, '茉莉窨制绿茶，清香回甘，冷热皆宜。', 'JASMINE', 1, ''],
        ['桂花乌龙茶（新品）', 16.00, '桂花香气与乌龙茶底交融，限定上新。', 'OOLONG', 0, ''],
    ],
    '星巴克（星光店）' => [
        ['抹茶星冰乐', 38.00, '抹茶与冰沙经典组合，奶香浓郁。', 'FRAPPE', 1, ''],
        ['红茶拿铁', 35.00, '锡兰红茶搭配蒸奶，醇香顺滑。', 'TEA LATTE', 1, ''],
        ['经典美式', 30.00, '阿拉比卡浓缩加水，冷热可选。', 'AMERICANO', 1, ''],
    ],
    '瑞幸咖啡（星光店）' => [
        ['生椰拿铁', 19.00, '椰香浓郁，招牌必点。', 'COCONUT', 1, ''],
        ['茉莉花香轻乳茶', 18.00, '茉莉花茶底，轻盈奶香更清爽。', 'MILK TEA', 1, ''],
        ['限定咖啡礼盒', 168.00, '节日限定挂耳组合装。', 'GIFTBOX', 2, '缺少商品实拍图与规格说明，请补充后重新提交。'],
    ],
    '海底捞火锅（星光店）' => [
        ['番茄锅底', 59.00, '酸甜开胃，老少皆宜。', 'TOMATO', 1, ''],
        ['精品肥牛', 48.00, '雪花纹理，涮煮即熟。', 'BEEF', 1, ''],
    ],
    '老乡鸡（星光店）' => [
        ['招牌鸡汤套餐', 26.00, '农家土鸡炖汤，配米饭与小菜。', 'CHICKEN', 1, ''],
        ['农家小炒肉饭', 22.00, '辣椒炒肉，下饭神器。', 'PORK', 1, ''],
    ],
    '优衣库（星光店）' => [
        ['摇粒绒外套', 199.00, '轻暖摇粒绒，多色可选。', 'FLEECE', 1, ''],
        ['UT 印花 T 恤', 79.00, '联名印花，纯棉舒适。', 'TEE', 1, ''],
    ],
    '屈臣氏（星光店）' => [
        ['保湿面膜（十片装）', 69.00, '玻尿酸保湿，敏感肌可用。', 'MASK', 1, ''],
    ],
    '华为授权体验店（星光店）' => [
        ['HUAWEI Mate 70', 5499.00, '旗舰影像，鸿蒙操作系统。', 'MATE70', 1, ''],
    ],
    '小米之家（星光店）' => [
        ['米家空气净化器 4', 899.00, '高效滤芯，智能联动。', 'AIRPURE', 1, ''],
    ],
    '名创优品（星光店）' => [
        ['白茶香薰蜡烛', 25.00, '白茶香调，持久留香。', 'CANDLE', 1, ''],
    ],
    '万达影城（星光店）' => [
        ['2D 电影兑换券', 45.00, '热映影片任选，现场取票。', 'CINEMA', 1, ''],
    ],
    '安踏运动（星光店）' => [
        ['轻质缓震跑鞋', 329.00, '缓震回弹，透气网面。', 'RUNNING', 1, ''],
    ],
];

$seq = 0;
$rows = [];
foreach ($catalog as $merchantName => $items) {
    $mid = merchantId($merchantIds, $merchantName);
    foreach ($items as [$name, $price, $desc, $label, $audit, $remark]) {
        $seq++;
        $image = '/uploads/products/' . $stamp . '/p' . $seq . '.png';
        makePng($image, 600, 600, $label);
        $rows[] = [$mid, $name, $price, $desc, $image, 1, $audit, $remark];
    }
}

echo "[2/3] 写入商品数据（共 " . count($rows) . " 条）...\n";
foreach ($rows as [$mid, $name, $price, $desc, $image, $status, $audit, $remark]) {
    Database::execute(
        'INSERT INTO products (merchant_id, name, price, description, image, status, audit_status, audit_remark)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        'isdssiis',
        [$mid, $name, $price, $desc, $image, $status, $audit, $remark]
    );
}

echo "[3/3] 完成！商品分布：\n";
foreach (Database::fetchAll(
    'SELECT m.name, COUNT(p.id) AS total,
            SUM(p.audit_status = 0) AS pending,
            SUM(p.audit_status = 1 AND p.status = 1) AS on_shelf
     FROM merchants m JOIN products p ON p.merchant_id = m.id
     GROUP BY m.id, m.name ORDER BY m.id ASC'
) as $row) {
    printf("  %-24s 共 %d 件（待审 %d，在售 %d）\n", $row['name'], (int) $row['total'], (int) $row['pending'], (int) $row['on_shelf']);
}
