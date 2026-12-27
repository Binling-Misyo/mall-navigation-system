<?php

declare(strict_types=1);

/**
 * 演示富数据脚本（CLI，在基线 seed.php 之上追加）
 * 用法：php backend/tools/demo_seed.php
 * 内容：新增休闲娱乐分类、5 个用户、10 家已审核商家（含 Logo/门店图/优惠/评价/收藏/公告）
 * 幂等：检测到"星巴克（星光店）"已存在时直接退出，可安全重复执行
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

$exists = Database::fetchValue('SELECT COUNT(*) FROM merchants WHERE name = ?', 's', ['星巴克（星光店）']);
if ((int) $exists > 0) {
    echo "演示数据已存在（星巴克（星光店）），跳过。\n";
    exit(0);
}

$hash = static fn (string $pwd): string => password_hash($pwd, PASSWORD_DEFAULT);
$stamp = date('Ymd');

echo "[1/5] 新增分类...\n";
$funId = Database::fetchValue('SELECT id FROM categories WHERE name = ?', 's', ['休闲娱乐']);
if (!$funId) {
    $funId = Database::insert('INSERT INTO categories (name, icon, sort) VALUES (?, ?, ?)', 'ssi', ['休闲娱乐', 'fun', 9]);
}

echo "[2/5] 新增演示用户...\n";
$userIds = [];
foreach ([
    ['user3', '奶茶测评官'],
    ['user4', '数码控小凯'],
    ['user5', '减脂也要吃火锅'],
    ['user6', '周末探店家'],
] as [$name, $nick]) {
    $userIds[$name] = Database::insert(
        'INSERT INTO users (username, password_hash, nickname, role, status) VALUES (?, ?, ?, ?, 1)',
        'ssss',
        [$name, $hash('user123'), $nick, 'user']
    );
}
$u3 = $userIds['user3'];
$u4 = $userIds['user4'];
$u5 = $userIds['user5'];
$u6 = $userIds['user6'];
$user1 = (int) Database::fetchValue('SELECT id FROM users WHERE username = ?', 's', ['user1']);
$user2 = (int) Database::fetchValue('SELECT id FROM users WHERE username = ?', 's', ['user2']);

echo "[3/5] 生成商家图片并创建商家...\n";
$shops = [
    // [username, nick, name, cat, floor, shopNo, lng, lat, hours, phone, desc, logoTxt, imgTxt]
    ['shop4', '星巴克店长', '星巴克（星光店）', 2, '1F', 'A-101', 114.68231, 33.63162, '07:30-22:30', '0394-66660001', '臻选咖啡豆现磨现做，第三空间欢迎小坐。', 'STARBUCKS', 'STARBUCKS CAFE'],
    ['shop5', '优衣库店长', '优衣库（星光店）', 3, '1F', 'A-118', 114.68244, 33.63166, '10:00-22:00', '0394-66660002', '基础款服饰应有尽有，UT 联名款每周上新。', 'UNIQLO', 'UNIQLO STORE'],
    ['shop6', '屈臣氏店长', '屈臣氏（星光店）', 5, '1F', 'A-126', 114.68256, 33.63160, '09:30-21:30', '0394-66660003', '美妆个护一站购齐，会员积分当钱花。', 'WATSONS', 'WATSONS STORE'],
    ['shop7', '华为店长', '华为授权体验店（星光店）', 4, '2F', 'B-201', 114.68210, 33.63170, '10:00-21:30', '0394-66660004', 'Mate 系列、智选车与全屋智能现场体验。', 'HUAWEI', 'HUAWEI STORE'],
    ['shop8', '小米店长', '小米之家（星光店）', 4, '2F', 'B-208', 114.68222, 33.63166, '10:00-21:30', '0394-66660005', '手机、电视、生态链新品现货体验。', 'XIAOMI', 'XIAOMI STORE'],
    ['shop9', '名创店长', '名创优品（星光店）', 6, '2F', 'B-215', 114.68235, 33.63172, '10:00-22:00', '0394-66660006', '香氛、盲盒、居家小物，好逛不贵。', 'MINISO', 'MINISO STORE'],
    ['shop10', '影城经理', '万达影城（星光店）', $funId, '5F', 'D-501', 114.68270, 33.63154, '10:00-24:00', '0394-66660007', 'IMAX 厅、杜比全景声，会员日半价观影。', 'WANDA CINEMA', 'WANDA IMAX'],
    ['shop11', '安踏店长', '安踏运动（星光店）', 8, '3F', 'C-305', 114.68184, 33.63168, '10:00-21:30', '0394-66660008', '跑鞋、篮球鞋与国潮运动服专区。', 'ANTA', 'ANTA STORE'],
    ['shop12', '瑞幸店长', '瑞幸咖啡（星光店）', 2, '1F', 'A-105', 114.68204, 33.63156, '07:00-21:00', '0394-66660009', '生椰拿铁点单自提，新客首杯立减。', 'LUCKIN', 'LUCKIN COFFEE'],
    ['shop13', '老乡鸡店长', '老乡鸡（星光店）', 1, '3F', 'C-318', 114.68218, 33.63152, '10:00-21:00', '0394-66660010', '现炒家常菜，肥西老母鸡汤招牌必点。', 'LAOXIANGJI', 'LAOXIANGJI'],
];

$merchantIds = [];
foreach ($shops as [$uname, $nick, $mname, $cat, $floor, $shopNo, $lng, $lat, $hours, $phone, $desc, $logoTxt, $imgTxt]) {
    $uid = Database::insert(
        'INSERT INTO users (username, password_hash, nickname, role, status) VALUES (?, ?, ?, ?, 1)',
        'ssss',
        [$uname, $hash('shop123'), $nick, 'merchant']
    );
    $logoPath = '/uploads/merchants/' . $stamp . '/' . $uname . '_logo.png';
    $imgPath = '/uploads/merchants/' . $stamp . '/' . $uname . '_1.png';
    makePng($logoPath, 400, 400, $logoTxt);
    makePng($imgPath, 800, 600, $imgTxt);
    $mid = Database::insert(
        'INSERT INTO merchants (user_id, name, category_id, address, floor_no, shop_no, lng, lat, opening_hours, phone, description, logo, status, audit_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1)',
        'isssssddssss',
        [
            $uid, $mname, $cat, '文昌大道中段6号星光购物中心 ' . $floor, $floor, $shopNo,
            $lng, $lat, $hours, $phone, $desc, $logoPath,
        ]
    );
    $merchantIds[$mname] = $mid;
    Database::execute('INSERT INTO merchant_images (merchant_id, path, sort) VALUES (?, ?, 0)', 'is', [$mid, $imgPath]);
}

echo "[4/5] 优惠与评价...\n";
$promos = [
    ['星巴克（星光店）', '下午茶第二杯半价', '工作日 14:00-17:00，手工调制饮品第二杯半价。', date('Y-m-d'), date('Y-m-d', strtotime('+45 days'))],
    ['优衣库（星光店）', '满 399 减 50', '秋冬新品满 399 减 50，可叠加会员券。', date('Y-m-d', strtotime('-5 days')), date('Y-m-d', strtotime('+20 days'))],
    ['屈臣氏（星光店）', '会员日全场 8 折', '每月 8 日会员日，护肤彩妆 8 折起。', null, null],
    ['华为授权体验店（星光店）', '以旧换新最高补贴 800 元', '旧机回收估价透明，当场抵扣新机款。', date('Y-m-d'), date('Y-m-d', strtotime('+60 days'))],
    ['小米之家（星光店）', '生态链新品首发 9 折', '发布会当周新品享 9 折，数量有限。', date('Y-m-d'), date('Y-m-d', strtotime('+7 days'))],
    ['万达影城（星光店）', '周二会员半价日', '每周二会员购票半价，节假日顺延。', null, null],
    ['老乡鸡（星光店）', '工作日午市套餐 19.9 元', '11:00-13:30 凭工牌享一荤一素套餐 19.9 元。', date('Y-m-d'), date('Y-m-d', strtotime('+30 days'))],
];
foreach ($promos as [$mname, $title, $content, $start, $end]) {
    Database::execute(
        'INSERT INTO promotions (merchant_id, title, content, start_at, end_at, status) VALUES (?, ?, ?, ?, ?, 1)',
        'issss',
        [$merchantIds[$mname], $title, $content, $start, $end]
    );
}

$comments = [
    // [userId, mname, rating, content, reply|null, daysAgo]
    [$user1, '星巴克（星光店）', 5, '拿铁味道很稳，靠窗位置适合办公。', '谢谢喜爱，随时欢迎来坐坐～', 2],
    [$u3, '星巴克（星光店）', 4, '人有点多但出杯很快，燕麦拿铁推荐。', null, 1],
    [$u6, '星巴克（星光店）', 5, '圣诞红杯太好看了，拍照打卡圣地。', null, 0],
    [$user2, '优衣库（星光店）', 5, '基础款价格实惠，Heattech 系列必囤。', '感谢光临，冬季新品持续上新中！', 3],
    [$u5, '优衣库（星光店）', 4, '试衣间排队略久，衣服本身不错。', null, 1],
    [$u4, '屈臣氏（星光店）', 3, '导购有点热情过头，自助购物体验一般。', '抱歉给您带来困扰，我们会优化服务方式。', 2],
    [$u3, '屈臣氏（星光店）', 4, '面膜经常有活动价，比网上还划算。', null, 1],
    [$u4, '华为授权体验店（星光店）', 5, '问界展车可以试坐，店员讲解专业。', '感谢认可，欢迎预约试驾体验！', 1],
    [$u6, '华为授权体验店（星光店）', 5, 'Mate 新机上手很顺滑，排队体验有序。', null, 0],
    [$u4, '小米之家（星光店）', 4, '新品齐全，就是热门型号经常缺货。', null, 2],
    [$user1, '万达影城（星光店）', 5, 'IMAX 厅效果震撼，爆米花偏甜。', '谢谢支持，会员日观影更划算哦～', 4],
    [$u5, '万达影城（星光店）', 4, '周二半价很香，停车也方便。', null, 2],
    [$u5, '安踏运动（星光店）', 5, '跑鞋缓震不错，店员帮我做了足型测试。', '感谢信任，新品跑鞋已到店！', 3],
    [$u6, '瑞幸咖啡（星光店）', 4, '生椰拿铁还是熟悉的味道，出杯快。', null, 1],
    [$user2, '瑞幸咖啡（星光店）', 5, '9.9 券叠加会员价，真香。', '谢谢支持，每周优惠券记得领取～', 0],
    [$user2, '老乡鸡（星光店）', 5, '鸡汤还是那个味，工作餐首选。', null, 1],
    [$u3, '名创优品（星光店）', 4, '香薰味道高级，就是店里有点挤。', null, 2],
];
foreach ($comments as [$uid, $mname, $rating, $content, $reply, $daysAgo]) {
    $replyAt = $reply ? date('Y-m-d H:i:s', strtotime('-' . max(0, $daysAgo - 1) . ' days')) : null;
    Database::execute(
        'INSERT INTO comments (user_id, merchant_id, rating, content, reply, replied_at, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, ?)',
        'iiissss',
        [$uid, $merchantIds[$mname], $rating, $content, $reply ?? '', $replyAt, date('Y-m-d H:i:s', strtotime('-' . $daysAgo . ' days'))]
    );
}

echo "[5/5] 收藏、浏览记录、公告与评分回填...\n";
foreach ([
    [$user1, '星巴克（星光店）'],
    [$user1, '优衣库（星光店）'],
    [$user2, '华为授权体验店（星光店）'],
    [$u3, '万达影城（星光店）'],
    [$u5, '老乡鸡（星光店）'],
] as [$uid, $mname]) {
    Database::execute('INSERT INTO favorites (user_id, merchant_id) VALUES (?, ?)', 'ii', [$uid, $merchantIds[$mname]]);
}
foreach ([
    [$user1, '星巴克（星光店）', '-30 minutes'],
    [$user1, '优衣库（星光店）', '-3 hours'],
    [$user1, '万达影城（星光店）', '-1 day'],
    [$user2, '瑞幸咖啡（星光店）', '-20 minutes'],
    [$u3, '星巴克（星光店）', '-2 hours'],
] as [$uid, $mname, $ago]) {
    Database::execute(
        'INSERT INTO browse_history (user_id, merchant_id, viewed_at) VALUES (?, ?, ?)',
        'iis',
        [$uid, $merchantIds[$mname], date('Y-m-d H:i:s', strtotime($ago))]
    );
}

$adminId = (int) Database::fetchValue('SELECT id FROM users WHERE username = ?', 's', ['admin']);
foreach ([
    ['元旦营业安排公告', "2027 年 1 月 1 日商场营业时间调整为 10:00-21:00，部分餐饮商户延长至 22:00。"],
    ['会员积分翻倍活动', "12 月 20 日-31 日，会员消费积分双倍累计，可在前台服务台兑换停车券与礼品。"],
] as [$title, $content]) {
    Database::execute('INSERT INTO notices (admin_id, title, content, status) VALUES (?, ?, ?, 1)', 'iss', [$adminId, $title, $content]);
}

echo "完成！新增商家：" . count($shops) . " 家，新增用户 4 个（user3-user6 / user123）。\n";
echo "商家账号均为 shopXXX / shop123。\n";
