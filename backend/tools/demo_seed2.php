<?php

declare(strict_types=1);

/**
 * 第二批演示富数据脚本（CLI，在 seed.php + demo_seed.php 之上追加）
 * 用法：php backend/tools/demo_seed2.php
 * 内容：演示数据翻倍 —— 新增 12 家已审核商家、22 件在售商品、12 条优惠、24 条评价、
 *       4 个演示用户、收藏 / 浏览记录 / 公告，并为全部商家与商品刷新 search_tags 搜索标签。
 * 幂等：重复执行只刷新搜索标签，不会重复插入。
 * 图片：先用 GD 生成占位图（20261209 目录，与第一批一致），随后可用本地 MOSS 工作流出图同名覆盖；
 *       覆盖后切勿再次执行任何 seed 脚本，否则占位图会回来。
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

const SEED2_DATE_DIR = '20261209';

function makePng2(string $relativePath, int $width, int $height, string $text): void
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

/* ---------------- 搜索标签（商家 / 商品） ---------------- */

$merchantTags = [
    '茶百道（星光店）'             => '奶茶 饮品 果茶 珍珠 奶绿 茶百道',
    '苏宁易购（星光店）'           => '手机 数码 家电 电脑 空调 苏宁',
    '海底捞火锅（星光店）'         => '火锅 川味 聚餐 美食 海底捞',
    '星巴克（星光店）'             => '咖啡 拿铁 下午茶 饮品 星巴克',
    '优衣库（星光店）'             => '衣服 服装 服饰 T恤 外套 优衣库',
    '屈臣氏（星光店）'             => '美妆 护肤 面膜 洗护 屈臣氏',
    '华为授权体验店（星光店）'     => '手机 华为 HUAWEI 数码 5G 平板 电脑 智能手表',
    '小米之家（星光店）'           => '手机 小米 XIAOMI 数码 智能家居 电视 电脑',
    '名创优品（星光店）'           => '百货 香薰 盲盒 生活用品 家居 名创优品',
    '万达影城（星光店）'           => '电影 影院 观影 IMAX 爆米花 休闲娱乐',
    '安踏运动（星光店）'           => '运动 跑鞋 运动鞋 服装 衣服 安踏',
    '瑞幸咖啡（星光店）'           => '咖啡 拿铁 饮品 生椰 瑞幸',
    '老乡鸡（星光店）'             => '快餐 中餐 鸡汤 美食 午餐 老乡鸡',
    'OPPO 授权体验店（星光店）'    => '手机 OPPO 数码 5G 耳机 平板 智能手表',
    '荣耀体验店（星光店）'         => '手机 荣耀 数码 5G 平板 笔记本',
    '联想体验店（星光店）'         => '电脑 笔记本 台式机 平板 数码 手机 联想',
    '李宁运动（星光店）'           => '运动 跑鞋 运动鞋 服装 衣服 篮球 李宁',
    '耐克（星光店）'               => '运动 跑鞋 运动鞋 篮球鞋 服装 衣服 耐克',
    '西树泡芙（星光店）'           => '甜品 面包 泡芙 烘焙 小吃 西树',
    '巴黎贝甜（星光店）'           => '面包 蛋糕 甜品 烘焙 咖啡 巴黎贝甜',
    '呷哺呷哺（星光店）'           => '火锅 小火锅 餐饮 美食 聚餐 呷哺',
    '西塔老太太烤肉（星光店）'     => '烤肉 烧烤 餐饮 美食 聚餐 西塔',
    '西西弗书店（星光店）'         => '书店 图书 书籍 阅读 咖啡 文创 西西弗',
    '泡泡玛特（星光店）'           => '盲盒 潮玩 玩具 手办 礼物 泡泡玛特',
    '亮视眼镜（星光店）'           => '眼镜 配镜 墨镜 隐形眼镜 验光 亮视',
];

$productTags = [
    '云朵奶绿'               => '奶茶 饮品 奶绿 茶百道',
    '杨枝甘露'               => '奶茶 果茶 甜品 饮品 杨枝甘露',
    '茉莉花茶'               => '奶茶 花茶 饮品 茉莉',
    '桂花乌龙茶（新品）'     => '奶茶 乌龙茶 饮品 桂花',
    '抹茶星冰乐'             => '咖啡 抹茶 星冰乐 饮品 星巴克',
    '红茶拿铁'               => '咖啡 拿铁 饮品 星巴克',
    '经典美式'               => '咖啡 美式 饮品 星巴克',
    '生椰拿铁'               => '咖啡 拿铁 生椰 饮品 瑞幸',
    '茉莉花香轻乳茶'         => '奶茶 轻乳茶 饮品 瑞幸',
    '限定咖啡礼盒'           => '咖啡 礼盒 咖啡豆 瑞幸',
    '番茄锅底'               => '火锅 锅底 海底捞',
    '精品肥牛'               => '火锅 肥牛 配菜 海底捞',
    '招牌鸡汤套餐'           => '快餐 鸡汤 中餐 老乡鸡 套餐',
    '农家小炒肉饭'           => '快餐 盖饭 中餐 老乡鸡 午餐',
    '摇粒绒外套'             => '衣服 外套 服装 优衣库',
    'UT 印花 T 恤'           => '衣服 T恤 服装 优衣库',
    '保湿面膜（十片装）'     => '美妆 护肤 面膜 屈臣氏',
    'HUAWEI Mate 70'         => '手机 华为 HUAWEI Mate 5G 数码',
    '米家空气净化器 4'       => '家电 空气净化器 米家 小米 数码',
    '白茶香薰蜡烛'           => '香薰 蜡烛 家居 名创优品',
    '2D 电影兑换券'          => '电影 观影 兑换券 万达 影城',
    '轻质缓震跑鞋'           => '跑鞋 运动鞋 运动 安踏 鞋',
    'OPPO Find X8 手机'      => '手机 OPPO 5G 数码 Find',
    'OPPO Enco Air4 无线耳机' => '耳机 蓝牙 OPPO 数码 降噪',
    '荣耀 Magic7 手机'       => '手机 荣耀 5G 数码 Magic',
    '荣耀平板 X9'            => '平板 荣耀 数码 学习 护眼',
    '联想小新 Pro 14 笔记本电脑' => '电脑 笔记本 联想 数码 办公 小新',
    '联想无线鼠标'           => '鼠标 电脑 配件 联想 办公',
    '李宁超轻 21 跑鞋'       => '跑鞋 运动 鞋 李宁 缓震',
    '李宁连帽运动卫衣'       => '卫衣 运动 衣服 服装 李宁',
    '耐克 Air Zoom 运动鞋'   => '运动鞋 跑鞋 耐克 篮球鞋 鞋',
    '耐克 Dri-FIT 速干 T 恤' => 'T恤 衣服 速干 运动 耐克',
    '香草奶油泡芙'           => '泡芙 甜品 面包 烘焙 西树',
    '抹茶红豆泡芙'           => '泡芙 抹茶 甜品 烘焙 西树',
    '法式牛角包'             => '面包 牛角包 烘焙 早餐 巴黎贝甜',
    '草莓奶油蛋糕'           => '蛋糕 甜品 草莓 生日蛋糕 巴黎贝甜',
    '单人小火锅套餐'         => '火锅 小火锅 套餐 呷哺',
    '精品肥牛卷'             => '肥牛 火锅 配菜 呷哺',
    '招牌五花肉'             => '烤肉 五花肉 烧烤 西塔',
    '韩式冷面'               => '冷面 韩餐 烤肉 主食 西塔',
    '畅销文学小说'           => '图书 小说 书 阅读 西西弗',
    '精品手冲咖啡'           => '咖啡 手冲 饮品 西西弗',
    '盲盒手办（随机款）'     => '盲盒 手办 潮玩 玩具 泡泡玛特',
    '防蓝光近视眼镜'         => '眼镜 防蓝光 配镜 墨镜 亮视',
];

echo "[1/6] 刷新搜索标签...\n";
foreach ($merchantTags as $name => $tags) {
    Database::execute('UPDATE merchants SET search_tags = ? WHERE name = ?', 'ss', [$tags, $name]);
}
foreach ($productTags as $name => $tags) {
    Database::execute('UPDATE products SET search_tags = ? WHERE name = ?', 'ss', [$tags, $name]);
}

$exists = (int) Database::fetchValue('SELECT COUNT(*) FROM merchants WHERE name = ?', 's', ['OPPO 授权体验店（星光店）']);
if ($exists > 0) {
    echo "第二批演示数据已存在（搜索标签已刷新），跳过插入。\n";
    exit(0);
}

$hash = static fn (string $pwd): string => password_hash($pwd, PASSWORD_DEFAULT);

/* ---------------- 演示用户 ---------------- */

echo "[2/6] 新增演示用户...\n";
$newUsers = [
    ['user7', '数码小达人'],
    ['user8', '运动少年阿杰'],
    ['user9', '甜品收集者'],
    ['user10', '周末观影人'],
];
foreach ($newUsers as [$uname, $nick]) {
    $existsUser = (int) Database::fetchValue('SELECT COUNT(*) FROM users WHERE username = ?', 's', [$uname]);
    if ($existsUser === 0) {
        Database::insert(
            'INSERT INTO users (username, password_hash, nickname, role, status) VALUES (?, ?, ?, ?, 1)',
            'ssss',
            [$uname, $hash('user123'), $nick, 'user']
        );
    }
}

$userIds = [];
foreach (['user1', 'user2', 'user3', 'user4', 'user5', 'user6', 'user7', 'user8', 'user9', 'user10'] as $uname) {
    $userIds[$uname] = (int) Database::fetchValue('SELECT id FROM users WHERE username = ?', 's', [$uname]);
}
$categoryIds = [];
foreach (Database::fetchAll('SELECT id, name FROM categories', '', []) as $row) {
    $categoryIds[$row['name']] = (int) $row['id'];
}

/* ---------------- 商家 ---------------- */

echo "[3/6] 生成商家图片并创建 12 家商家...\n";
$shops = [
    // [username, nick, name, catName, floor, shopNo, lng, lat, hours, phone, desc, logoTxt, imgTxt]
    ['shop14', 'OPPO店长', 'OPPO 授权体验店（星光店）', '数码家电', '2F', 'B-210', 114.68196, 33.63172, '10:00-21:30', '0394-66660011', 'OPPO 手机、平板、耳机与智能手表现场体验，购机享多重好礼。', 'OPPO', 'OPPO STORE'],
    ['shop15', '荣耀店长', '荣耀体验店（星光店）', '数码家电', '2F', 'B-212', 114.68202, 33.63164, '10:00-21:30', '0394-66660012', '荣耀手机、平板与笔记本新品体验，AI 智慧互联。', 'HONOR', 'HONOR STORE'],
    ['shop16', '联想店长', '联想体验店（星光店）', '数码家电', '2F', 'B-216', 114.68190, 33.63160, '09:30-21:30', '0394-66660013', '小新笔记本、拯救者游戏本与办公外设现货体验。', 'LENOVO', 'LENOVO STORE'],
    ['shop17', '李宁店长', '李宁运动（星光店）', '运动户外', '3F', 'C-310', 114.68188, 33.63176, '10:00-21:30', '0394-66660014', '跑鞋、篮球鞋与国潮运动服饰，专业运动装备一站购。', 'LINING', 'LI-NING STORE'],
    ['shop18', '耐克店长', '耐克（星光店）', '运动户外', '3F', 'C-312', 114.68194, 33.63152, '10:00-22:00', '0394-66660015', 'Air Zoom 跑鞋、篮球鞋与 Dri-FIT 速干系列。', 'NIKE', 'NIKE STORE'],
    ['shop19', '泡芙店长', '西树泡芙（星光店）', '饮品甜点', '1F', 'A-108', 114.68240, 33.63158, '09:30-21:30', '0394-66660016', '现烤酥皮泡芙，香草奶油与抹茶红豆人气口味。', 'CHEZ CHOUX', 'CHEZ CHOUX'],
    ['shop20', '贝甜店长', '巴黎贝甜（星光店）', '饮品甜点', '1F', 'A-110', 114.68248, 33.63152, '08:00-22:00', '0394-66660017', '法式面包与蛋糕西点，早餐下午茶都合适。', 'PARIS BAGUETTE', 'PARIS BAGUETTE'],
    ['shop21', '呷哺店长', '呷哺呷哺（星光店）', '餐饮美食', '4F', 'C-405', 114.68280, 33.63144, '10:00-22:00', '0394-66660018', '一人一锅小火锅，套餐实惠，午市人气之选。', 'XIABU', 'XIABU HOTPOT'],
    ['shop22', '西塔店长', '西塔老太太烤肉（星光店）', '餐饮美食', '4F', 'C-408', 114.68290, 33.63158, '11:00-22:30', '0394-66660019', '泥炉烤肉配秘制麻酱，招牌五花肉与韩式冷面。', 'XITA', 'XITA BBQ'],
    ['shop23', '西西弗店长', '西西弗书店（星光店）', '休闲娱乐', '3F', 'C-320', 114.68228, 33.63148, '10:00-22:00', '0394-66660020', '图书、文创与矢量咖啡，安静的阅读角落。', 'SISYPHE', 'SISYPHE BOOKS'],
    ['shop24', '泡泡店长', '泡泡玛特（星光店）', '休闲娱乐', '2F', 'B-220', 114.68242, 33.63174, '10:00-22:00', '0394-66660021', '热门盲盒、手办与毛绒挂件，拆盒惊喜不断。', 'POPMART', 'POP MART'],
    ['shop25', '亮视店长', '亮视眼镜（星光店）', '生活服务', '1F', 'A-130', 114.68226, 33.63158, '09:30-21:00', '0394-66660022', '专业验光配镜，防蓝光镜片与太阳镜款式齐全。', 'LISION', 'LISION OPTICAL'],
];

$merchantIds = [];
foreach ($shops as [$uname, $nick, $mname, $catName, $floor, $shopNo, $lng, $lat, $hours, $phone, $desc, $logoTxt, $imgTxt]) {
    $uid = Database::insert(
        'INSERT INTO users (username, password_hash, nickname, role, status) VALUES (?, ?, ?, ?, 1)',
        'ssss',
        [$uname, $hash('shop123'), $nick, 'merchant']
    );
    $logoPath = '/uploads/merchants/' . SEED2_DATE_DIR . '/' . $uname . '_logo.png';
    $imgPath = '/uploads/merchants/' . SEED2_DATE_DIR . '/' . $uname . '_1.png';
    makePng2($logoPath, 400, 400, $logoTxt);
    makePng2($imgPath, 800, 600, $imgTxt);
    $mid = Database::insert(
        'INSERT INTO merchants (user_id, name, category_id, address, floor_no, shop_no, lng, lat, opening_hours, phone, description, search_tags, logo, status, audit_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1)',
        'isisssddsssss',
        [
            $uid, $mname, $categoryIds[$catName], '文昌大道中段6号星光购物中心 ' . $floor, $floor, $shopNo,
            $lng, $lat, $hours, $phone, $desc, $merchantTags[$mname] ?? '', $logoPath,
        ]
    );
    $merchantIds[$mname] = $mid;
    Database::execute('INSERT INTO merchant_images (merchant_id, path, sort) VALUES (?, ?, 0)', 'is', [$mid, $imgPath]);
}

/* ---------------- 商品 ---------------- */

echo "[4/6] 生成商品图片并创建 22 件商品...\n";
$products = [
    // [mname, name, price, description, imgTxt]
    ['OPPO 授权体验店（星光店）', 'OPPO Find X8 手机', 4499.00, '天玑旗舰芯片，哈苏影像，5630mAh 长续航。', 'FIND X8'],
    ['OPPO 授权体验店（星光店）', 'OPPO Enco Air4 无线耳机', 299.00, '主动降噪，44 小时长续航，蓝牙 5.4。', 'ENCO AIR4'],
    ['荣耀体验店（星光店）', '荣耀 Magic7 手机', 4599.00, 'AI 鹰眼相机，青海湖电池，旗舰性能。', 'MAGIC7'],
    ['荣耀体验店（星光店）', '荣耀平板 X9', 1299.00, '11 英寸高刷护眼屏，学习办公两相宜。', 'PAD X9'],
    ['联想体验店（星光店）', '联想小新 Pro 14 笔记本电脑', 5299.00, '高能轻薄本，2.8K 高刷屏，长续航办公。', 'XIAOXIN PRO'],
    ['联想体验店（星光店）', '联想无线鼠标', 99.00, '静音按键，人体工学设计，双模连接。', 'WIRELESS MOUSE'],
    ['李宁运动（星光店）', '李宁超轻 21 跑鞋', 499.00, '轻质缓震中底，透气鞋面，日常慢跑首选。', 'SUPER LIGHT'],
    ['李宁运动（星光店）', '李宁连帽运动卫衣', 299.00, '亲肤棉质面料，宽松版型，秋冬百搭。', 'LINING HOODIE'],
    ['耐克（星光店）', '耐克 Air Zoom 运动鞋', 799.00, 'Zoom Air 缓震，轻质网面，跑步训练皆宜。', 'AIR ZOOM'],
    ['耐克（星光店）', '耐克 Dri-FIT 速干 T 恤', 199.00, '速干排汗面料，轻盈透气，运动必备。', 'DRI-FIT TEE'],
    ['西树泡芙（星光店）', '香草奶油泡芙', 18.00, '现烤酥皮，香草奶油内馅，一口爆浆。', 'CREAM PUFF'],
    ['西树泡芙（星光店）', '抹茶红豆泡芙', 22.00, '宇治抹茶奶油配蜜红豆，清甜不腻。', 'MATCHA PUFF'],
    ['巴黎贝甜（星光店）', '法式牛角包', 12.00, '层层酥脆，黄油香气浓郁，早餐好搭档。', 'CROISSANT'],
    ['巴黎贝甜（星光店）', '草莓奶油蛋糕', 68.00, '新鲜草莓配动物奶油，生日聚会人气款。', 'STRAWBERRY CAKE'],
    ['呷哺呷哺（星光店）', '单人小火锅套餐', 59.00, '锅底 + 荤素拼盘 + 主食，一人食刚刚好。', 'HOTPOT SET'],
    ['呷哺呷哺（星光店）', '精品肥牛卷', 32.00, '雪花纹理均匀，涮煮鲜嫩，火锅必点。', 'BEEF ROLLS'],
    ['西塔老太太烤肉（星光店）', '招牌五花肉', 58.00, '肥瘦相间，炭火烤至焦香，配麻酱更地道。', 'PORK BELLY'],
    ['西塔老太太烤肉（星光店）', '韩式冷面', 26.00, '酸甜冰爽汤底，筋道荞麦面，解腻首选。', 'COLD NOODLES'],
    ['西西弗书店（星光店）', '畅销文学小说', 59.00, '店长推荐榜单精选，精装典藏版。', 'NOVEL BOOK'],
    ['西西弗书店（星光店）', '精品手冲咖啡', 32.00, '当季单品豆现磨手冲，书店限定风味。', 'POUR OVER'],
    ['泡泡玛特（星光店）', '盲盒手办（随机款）', 69.00, '热门系列随机款式，拆盒有惊喜。', 'BLIND BOX'],
    ['亮视眼镜（星光店）', '防蓝光近视眼镜', 399.00, '防蓝光镜片，轻量镜架，长时间用眼更舒适。', 'BLUE LIGHT GLASSES'],
];

$seq = 22;
foreach ($products as $i => [$mname, $pname, $price, $desc, $imgTxt]) {
    $seq++;
    $imgPath = '/uploads/products/' . SEED2_DATE_DIR . '/p' . $seq . '.png';
    makePng2($imgPath, 600, 600, $imgTxt);
    Database::insert(
        'INSERT INTO products (merchant_id, name, price, description, search_tags, image, status, audit_status, sort)
         VALUES (?, ?, ?, ?, ?, ?, 1, 1, ?)',
        'isdsssi',
        [
            $merchantIds[$mname],
            $pname,
            $price,
            $desc,
            $productTags[$pname] ?? '',
            $imgPath,
            60 - $i,
        ]
    );
}

/* ---------------- 优惠 ---------------- */

echo "[5/6] 优惠、评价、收藏...\n";
$promos = [
    ['OPPO 授权体验店（星光店）', '购机赠碎屏险', '活动期间购 Find 系列赠一年碎屏保障，数量有限。', date('Y-m-d'), date('Y-m-d', strtotime('+45 days'))],
    ['荣耀体验店（星光店）', '平板开学季立减 100', '凭学生证购买荣耀平板 X9 立减 100 元。', date('Y-m-d'), date('Y-m-d', strtotime('+30 days'))],
    ['联想体验店（星光店）', '学生认证笔记本 95 折', '学生认证购买小新系列享 95 折，赠电脑包。', date('Y-m-d'), date('Y-m-d', strtotime('+60 days'))],
    ['李宁运动（星光店）', '满 499 减 60', '全场运动鞋服满 499 减 60，可叠加会员券。', date('Y-m-d'), date('Y-m-d', strtotime('+25 days'))],
    ['耐克（星光店）', '会员专享 9 折', '注册会员购鞋服享 9 折，新品同享。', null, null],
    ['西树泡芙（星光店）', '泡芙买三送一', '工作日 14:00-17:00，全场泡芙买三送一。', date('Y-m-d'), date('Y-m-d', strtotime('+20 days'))],
    ['巴黎贝甜（星光店）', '晚 8 点面包 7 折', '每日 20:00 后，当日现烤面包 7 折出清。', null, null],
    ['呷哺呷哺（星光店）', '双人套餐 128 元', '双人小火锅套餐 128 元，含双拼锅底与饮品。', date('Y-m-d'), date('Y-m-d', strtotime('+40 days'))],
    ['西塔老太太烤肉（星光店）', '午市烤肉 88 折', '工作日 11:00-14:00 烤肉单品 88 折。', date('Y-m-d'), date('Y-m-d', strtotime('+30 days'))],
    ['西西弗书店（星光店）', '购书满 100 赠咖啡券', '购书满 100 元赠矢量咖啡 10 元券一张。', date('Y-m-d'), date('Y-m-d', strtotime('+50 days'))],
    ['泡泡玛特（星光店）', '新客抽盒立减 10 元', '新会员首次购买盲盒立减 10 元。', null, null],
    ['亮视眼镜（星光店）', '学生配镜 8 折', '凭学生证配镜全场 8 折，免费验光。', date('Y-m-d'), date('Y-m-d', strtotime('+60 days'))],
];
foreach ($promos as [$mname, $title, $content, $start, $end]) {
    Database::execute(
        'INSERT INTO promotions (merchant_id, title, content, start_at, end_at, status) VALUES (?, ?, ?, ?, ?, 1)',
        'issss',
        [$merchantIds[$mname], $title, $content, $start, $end]
    );
}

$comments = [
    // [username, mname, rating, content, reply|null, daysAgo]
    ['user7', 'OPPO 授权体验店（星光店）', 5, 'Find X8 手感很轻，拍照色彩比想象中好。', '感谢支持，欢迎到店体验新品！', 2],
    ['user4', 'OPPO 授权体验店（星光店）', 4, '店员讲解耐心，耳机降噪效果不错。', null, 1],
    ['user7', '荣耀体验店（星光店）', 5, 'Magic7 续航很顶，AI 功能好玩。', '谢谢认可，欢迎常来体验～', 1],
    ['user1', '荣耀体验店（星光店）', 4, '平板屏幕很护眼，适合上网课。', null, 0],
    ['user7', '联想体验店（星光店）', 4, '小新 Pro 14 很轻，办公完全够用。', null, 3],
    ['user6', '联想体验店（星光店）', 5, '店员帮忙装好了办公软件，服务贴心。', '很高兴帮到您，欢迎再来！', 2],
    ['user8', '李宁运动（星光店）', 5, '超轻 21 跑鞋脚感很弹，五公里毫无压力。', '感谢信任，新品跑鞋持续到店！', 2],
    ['user5', '李宁运动（星光店）', 4, '卫衣版型好看，价格也实在。', null, 1],
    ['user8', '耐克（星光店）', 4, '鞋款尺码齐全，就是热门款要早点来。', null, 2],
    ['user1', '耐克（星光店）', 5, '速干 T 恤跑步穿很舒服，凉快。', '谢谢支持，会员日更划算哦～', 1],
    ['user9', '西树泡芙（星光店）', 5, '香草泡芙一口爆浆，奶油不腻！', '谢谢喜爱，现烤更好吃～', 1],
    ['user3', '西树泡芙（星光店）', 5, '抹茶红豆口味很有层次，回购三次了。', null, 0],
    ['user9', '巴黎贝甜（星光店）', 5, '牛角包很酥，草莓蛋糕颜值高。', '感谢光临，祝您生活甜甜的～', 2],
    ['user2', '巴黎贝甜（星光店）', 4, '晚上八点后打折很划算。', null, 1],
    ['user10', '呷哺呷哺（星光店）', 4, '一人食很友好，套餐份量足。', null, 2],
    ['user5', '呷哺呷哺（星光店）', 5, '麻酱小料好吃，肥牛很新鲜。', '谢谢支持，欢迎下次再来！', 1],
    ['user10', '西塔老太太烤肉（星光店）', 5, '五花肉烤得焦香，配麻酱一绝。', '感谢认可，招牌五花肉每日新鲜备货～', 3],
    ['user6', '西塔老太太烤肉（星光店）', 4, '排队有点久，但冷面很解腻。', null, 1],
    ['user9', '西西弗书店（星光店）', 5, '环境安静，买书还能顺手喝杯手冲。', null, 2],
    ['user1', '西西弗书店（星光店）', 5, '文创区很好逛，适合周末来坐一下午。', '谢谢喜欢，欢迎常来阅读～', 1],
    ['user3', '泡泡玛特（星光店）', 5, '抽到了隐藏款！店员还帮忙挑盒。', null, 1],
    ['user8', '泡泡玛特（星光店）', 4, '款式很全，就是周末人有点多。', null, 0],
    ['user7', '亮视眼镜（星光店）', 4, '验光很专业，防蓝光镜片戴着不累。', null, 2],
    ['user4', '亮视眼镜（星光店）', 4, '镜架款式多，配镜速度也快。', '感谢光临，欢迎随时回来调整镜架～', 1],
];
foreach ($comments as [$uname, $mname, $rating, $content, $reply, $daysAgo]) {
    $replyAt = $reply ? date('Y-m-d H:i:s', strtotime('-' . max(0, $daysAgo - 1) . ' days')) : null;
    Database::execute(
        'INSERT INTO comments (user_id, merchant_id, rating, content, reply, replied_at, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, ?)',
        'iiissss',
        [$userIds[$uname], $merchantIds[$mname], $rating, $content, $reply ?? '', $replyAt, date('Y-m-d H:i:s', strtotime('-' . $daysAgo . ' days'))]
    );
}

$favorites = [
    ['user7', 'OPPO 授权体验店（星光店）'],
    ['user7', '联想体验店（星光店）'],
    ['user8', '李宁运动（星光店）'],
    ['user8', '耐克（星光店）'],
    ['user9', '西树泡芙（星光店）'],
    ['user9', '巴黎贝甜（星光店）'],
    ['user10', '呷哺呷哺（星光店）'],
    ['user10', '西塔老太太烤肉（星光店）'],
    ['user1', '西西弗书店（星光店）'],
    ['user3', '泡泡玛特（星光店）'],
    ['user2', '西树泡芙（星光店）'],
    ['user5', '呷哺呷哺（星光店）'],
    ['user6', '耐克（星光店）'],
];
foreach ($favorites as [$uname, $mname]) {
    Database::execute('INSERT IGNORE INTO favorites (user_id, merchant_id) VALUES (?, ?)', 'ii', [$userIds[$uname], $merchantIds[$mname]]);
}
foreach ([
    ['user1', '西西弗书店（星光店）', '-40 minutes'],
    ['user2', '巴黎贝甜（星光店）', '-2 hours'],
    ['user7', 'OPPO 授权体验店（星光店）', '-1 hour'],
    ['user8', '李宁运动（星光店）', '-3 hours'],
    ['user9', '西树泡芙（星光店）', '-50 minutes'],
] as [$uname, $mname, $ago]) {
    Database::execute(
        'INSERT IGNORE INTO browse_history (user_id, merchant_id, viewed_at) VALUES (?, ?, ?)',
        'iis',
        [$userIds[$uname], $merchantIds[$mname], date('Y-m-d H:i:s', strtotime($ago))]
    );
}

echo "[6/6] 公告...\n";
$adminId = (int) Database::fetchValue('SELECT id FROM users WHERE username = ?', 's', ['admin']);
foreach ([
    ['冬季美食节开幕', "12 月 22 日起，4F 美食广场开启冬季美食节，呷哺呷哺、西塔老太太烤肉等商户推出限定套餐。"],
    ['新店开业福利汇总', "OPPO、荣耀、联想、李宁、耐克、西树泡芙等 12 家新店已开业，到店消费享开业优惠。"],
] as [$title, $content]) {
    Database::execute('INSERT INTO notices (admin_id, title, content, status) VALUES (?, ?, ?, 1)', 'iss', [$adminId, $title, $content]);
}

echo "完成！新增商家 12 家（shop14-shop25 / shop123），新增商品 22 件，新增用户 4 个（user7-user10 / user123）。\n";
