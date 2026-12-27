# 08 · 模型层与 SQL（11 个 Model 逐个讲）

> `backend/app/Models/` 是**唯一写 SQL 的地方**（例外只有 `AdminController::stats/merchantDelete` 两处直接用 `Database` 做聚合/级联删除，07 文档已说明）。
> 一个 Model 对应一张表。Model 的活是：**拼 SQL → 调 `Database` → 把数据库行「整形」成接口要的结构返回给 Controller**。

---

## 1. 先掌握 Model 层的 5 个固定套路

### 套路 1：全部 `public static function`

不 `new`，直接 `Merchant::findById(5)`。因为 Model 没有实例状态，每次都是「拿参数 → 查库 → 返回数组」。

### 套路 2：所有 SQL 都走 `Database::*`，SQL 里只出现 `?`，绝不拼用户数据

```php
Database::fetchOne('SELECT * FROM merchants WHERE id = ?', 'i', [$id]);
//                       ↑ SQL 模板（固定字符串）      ↑ 类型 ↑ 参数数组
```

### 套路 3：分页返回统一结构 `{list, total, page, page_size}`

```php
// 第一步：先查总数（带同样的 WHERE 条件）
$total = (int) Database::fetchValue('SELECT COUNT(*) FROM ... WHERE ' . $whereSql, $types, $params);
// 第二步：再查当前页
$rows = Database::fetchAll('SELECT ... WHERE ' . $whereSql . ' ORDER BY ... LIMIT ? OFFSET ?',
    $types . 'ii', array_merge($params, [$pageSize, ($page - 1) * $pageSize]));
// 第三步：整形并返回
return ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize];
```

**`LIMIT ? OFFSET ?`**：`LIMIT` 是"这一页取几条"（= page_size），`OFFSET` 是"跳过前几条"（= `(page-1)*pageSize`）。第 1 页 OFFSET 0，第 2 页 OFFSET 10……
⚠️ 坑：`$types` 和 `$params` 必须**同时**在末尾追加；因为 SQL 里 `?` 的顺序是 `WHERE 里的参数 → LIMIT → OFFSET`。

### 套路 4：动态 WHERE 的标准写法（"三件套"一起走）

```php
$where = ['1 = 1'];          // 初始恒真条件，方便后面统一用 AND 拼接
$types = '';                 // 类型串，'s'、'i'…
$params = [];                // 参数数组

if ($keyword !== null && $keyword !== '') {
    $where[] = '(u.username LIKE ? OR u.nickname LIKE ?)';
    $like = '%' . $keyword . '%';
    $types .= 'ss';
    $params[] = $like;
    $params[] = $like;
}
if ($status !== null) {
    $where[] = 'u.status = ?';
    $types .= 'i';
    $params[] = $status;
}
$whereSql = implode(' AND ', $where);
```

**铁律：每写一个 `?`，就必须按同样顺序往 `$types` 加一个字符、往 `$params` 加一个值。** 顺序错了就会把参数绑到错误的位置（比如把 keyword 绑到 status 上）。

### 套路 5：`shapeXxx()` 整形方法

数据库字段名是下划线（`floor_no`）、值是字符串（mysqli 默认把数字也返回成字符串 `"5"`）。接口返回前统一转类型：`(int) $row['id']`、`(float) $row['price']`、`round(..., 2)`、null 处理（`shapeRating`：AVG 无评价时是 null → 0.0）。

---

## 2. 模型 1：`User.php`（users 表）

| 方法 | SQL 要点 | 说明 |
| --- | --- | --- |
| `findById($id)` | `SELECT 常量列 FROM users WHERE id = ?` | 返回整行（**含 password_hash**，只给内部用） |
| `findByUsername($username)` | `... WHERE username = ?`（`'s'`） | 登录时用 |
| `existsByUsername($username)` | `SELECT COUNT(*) ...` → `> 0` | 注册查重 |
| `create($username,$hash,$nickname,$phoneCipher,$role)` | `INSERT INTO users (username, password_hash, nickname, phone, role, status) VALUES (?,?,?,?,?,1)`，类型 `'sssss'` | 返回自增 id；`status` 固定 1 |
| `updateProfile($id,$nickname,?$phoneCipher)` | 有手机号时 `UPDATE users SET nickname=?, phone=? WHERE id=?`；`$phoneCipher === null` 时只 `SET nickname=?` | **两个 SQL 分支**：null 表示"不改手机号" |
| `updatePassword` / `updateAvatar` / `updateStatus` | 各自一条 `UPDATE ... WHERE id = ?` | |
| `paginate($keyword,$role,$status,$page,$pageSize)` | WHERE：username/nickname LIKE、role=、status=；`ORDER BY id DESC LIMIT/OFFSET`；**SELECT 不查 password/phone** | 管理后台用户列表 |
| `toPublic(array $row)` | 不查库（除了商家角色会再查一次店铺摘要） | 把行转成接口返回：`id, username, nickname, avatar, phone(解密→脱敏), role, status, merchant` |

**`toPublic` 的关键 3 行**：

```php
'phone' => Crypto::maskPhone(Crypto::decrypt((string) $row['phone'])),   // 密文 → 明文 → 脱敏
$shop = Database::fetchOne('SELECT id, name, audit_status, status FROM merchants WHERE user_id = ?', 'i', [(int)$row['id']]);
// 只有 role === 'merchant' 才查；查不到（没开店）merchant = null
```

> 为什么 `Auth::current()` 查出来的行直接丢给 `toPublic` 能行？因为 `current()` 的 SELECT 列是 `id, username, nickname, avatar, phone, role, status`，`toPublic` 需要的列都在。

---

## 3. 模型 2：`Merchant.php`（merchants 表，最复杂的一个）

| 方法 | 要点 |
| --- | --- |
| `findById` / `findByUserId` | `SELECT * FROM merchants WHERE id = ?` / `WHERE user_id = ?`（`user_id` 有唯一索引：**一个商家账号只能有一家店**） |
| `isVisible(array $m)` | `audit_status === 1 && status === 1`（纯 PHP 判断，不查库） |
| `create(array $data)` | 15 列 INSERT，类型串 `'isisssddssssiis'`：user_id(i)、name(s)、category_id(i)、address(s)、floor_no(s)、shop_no(s)、lng(d)、lat(d)、opening_hours(s)、phone(s)、description(s)、logo(s)、status(i)、audit_status(i)、audit_remark(s) |
| `update(int $id, array $fields)` | **白名单动态 SET**：内置 `$columnTypes` 表，只把 `$fields` 里出现且在表里的列拼成 `col = ?`；类型按列定义取；最后追加 `WHERE id = ?`；字段全空返回 0 |
| `updateStatus($id,$status)` | 只改营业状态 |
| `updateAudit($id,$auditStatus,$remark)` | 只改审核状态 + 备注 |
| `findDetailRow($id)` | **详情行**：`m.*` + `c.name AS category_name` + 3 个**标量子查询**（评分、评论数、收藏数） |
| `paginatePublic(...)` | 公开分页（见下） |
| `paginateAdmin(...)` | 后台分页：条件由 `adminFilters` 拼（`name/address/shop_no LIKE`、`category_id`、`audit_status`）；`ORDER BY m.id DESC`；`shapeAdminList` 附审核/归属字段 |
| `rowsForExport(...)` | 不分页导出：同样 `adminFilters`，`ORDER BY m.id ASC`，列够 CSV 用 |
| `adminFilters(...)`（private） | 后台列表 & 导出共用 WHERE 构造，返回 `[whereSql, types, params]` |
| `shapeList` / `shapeAdminList` / `shapeDetail` / `shapeRating` | 整形 |

### 3.1 `findDetailRow` 的 SQL（看懂标量子查询）

```sql
SELECT m.*, c.name AS category_name,
       (SELECT ROUND(AVG(cm.rating), 1) FROM comments cm
         WHERE cm.merchant_id = m.id AND cm.status = 1) AS rating,
       (SELECT COUNT(*) FROM comments cm
         WHERE cm.merchant_id = m.id AND cm.status = 1) AS comment_count,
       (SELECT COUNT(*) FROM favorites f WHERE f.merchant_id = m.id) AS favorite_count
FROM merchants m
JOIN categories c ON c.id = m.category_id
WHERE m.id = ?
```

- `JOIN categories c ON c.id = m.category_id`：内连接，用 `category_id` 把分类名带出来，前端不用再查一次分类。
- `(SELECT ...)` 在 SELECT 列表里叫**标量子查询**：对每一行返回一个值；`ROUND(AVG(...),1)` 平均分保留 1 位；`cm.status = 1` 只算显示中的评价（隐藏的不影响评分）；无评价时 `AVG` 返回 NULL，到 PHP 里 `shapeRating` 变 0.0。
- 用 JOIN 和子查询**一次查询拿全**，避免在控制器里发 4 条 SQL。

### 3.2 `paginatePublic` 的 SQL（同义词搜索 + EXISTS）

WHERE 固定两个条件：`m.audit_status = 1 AND m.status = 1`（**公开只有审核通过且营业中的商家**）。

有 `keyword` 时（先 `SearchTerms::expand` 扩展为 `$terms`，再用 `likeAny` 生成 3 段条件）：

```sql
(  ((m.name LIKE ? OR m.address LIKE ? OR ...) OR
   EXISTS (SELECT 1 FROM products p
            WHERE p.merchant_id = m.id AND p.audit_status = 1 AND p.status = 1
              AND ((p.name LIKE ? OR p.description LIKE ? OR p.search_tags LIKE ?) OR ...)) OR
   EXISTS (SELECT 1 FROM categories c2
            WHERE c2.id = m.category_id AND ((c2.name LIKE ?) OR ...))
)
```

人话：**「商家自己的名称/地址/铺位/简介/搜索标签 命中** 或 **它有一个在售商品命中** 或 **它的分类名命中**」都算搜到了这家店。
`EXISTS (子查询)` 不关心子查询返回什么，只关心"有没有行"，而且一旦找到就停——比 `IN` 更适合这类"存在性"判断。

`ORDER BY`（`match` 表达式）：

| sort | 排序 | 说明 |
| --- | --- | --- |
| `default` | `favorite_count DESC, m.id DESC` | 默认按人气（被收藏数） |
| `rating` | `rating DESC, m.id DESC` | 评分高的在前（可以用 SELECT 里子查询的别名） |
| `newest` | `m.created_at DESC, m.id DESC` | 最新入驻 |

`LIMIT ? OFFSET ?` 绑定 `'ii'`。返回 list 时每个商家额外带 `lng/lat`（给前端算"离我多远"）。

### 3.3 `update` 的白名单动态 SET（安全点）

```php
$columnTypes = ['name'=>'s','category_id'=>'i',...,'audit_remark'=>'s'];
foreach ($columnTypes as $column => $type) {
    if (!array_key_exists($column, $fields)) continue;
    $sets[] = $column . ' = ?';
    $types .= $type;
    $params[] = $fields[$column];
}
...
Database::execute('UPDATE merchants SET ' . implode(', ', $sets) . ' WHERE id = ?', $types, $params);
```

**列名永远来自代码里写死的 `$columnTypes`，不来自用户输入** → 表名/列名不会被注入。`AdminController::merchantUpdate` 只能传白名单里的字段，想改 `user_id`/`audit_status` 都改不了（`audit_status` 虽在表里，但控制器不接收它作为可改项）。

### 3.4 `shapeDetail($row,$images,$promotions,$favorited,$withAudit=false)`

返回：`id,name,category_id,category_name,address,floor_no,shop_no,logo,opening_hours,rating,comment_count,favorite_count,lng,lat,phone,description,status,images[],promotions[],favorited`；`withAudit=true`（商家后台/管理后台）再追加 `audit_status,audit_remark,user_id,created_at`。**公开接口 `withAudit=false`**，不暴露审核信息。

---

## 4. 模型 3：`Product.php`（products 表）

| 方法 | 要点 |
| --- | --- |
| `findById` | 原始行 |
| `findForMerchant($id,$merchantId)` | `SELECT * FROM products WHERE id = ? AND merchant_id = ?` —— **越权隔离的核心**：不是本店商品直接查不到 → 控制器 404 |
| `pathsByMerchant` | `SELECT image ... WHERE merchant_id = ? AND image <> ''` → 删商家前收集文件路径 |
| `activeByMerchant($merchantId)` | 公开：`audit_status=1 AND status=1 ORDER BY sort DESC, id DESC` → `{id,name,price,description,image}` |
| `matchNamesByMerchants($ids,$keyword,$limit=3)` | `WHERE merchant_id IN (?,?,...) AND audit_status=1 AND status=1 AND <likeAny>` → 用 PHP 按商家分组，每家最多取 3 个商品**名** |
| `paginatePublic(...)` | 公开商品搜索（见下） |
| `topByMerchants($ids,$limit=6)` | 商家卡片商品带：`... AND image <> ''`，PHP 分组每家最多 6 个 `{id,name,price,image}`——**一次 SQL 查回所有商家的，避免每家查一次（N+1）** |
| `paginateByMerchant($shopId,$keyword,$auditStatus,$page,$pageSize)` | 商家后台：`WHERE merchant_id = ?` + 可选 `name/description LIKE` + `audit_status`；**`ORDER BY audit_status = 0 DESC, id DESC`**（待审核优先：表达式 `audit_status = 0` 为真=1 排前面） |
| `paginateAdmin($keyword,$auditStatus,$page,$pageSize)` | 后台：JOIN merchants 带商家名/楼层/铺位；待审核优先 |
| `create(array $data)` | INSERT（含 `audit_status`），返回 id |
| `update($id, array $fields)` | 白名单 `COLUMN_TYPES` 动态 SET（同 Merchant 套路） |
| `delete($id)` / `updateAudit($id,$status,$remark)` / `countByMerchant($id)` | 常规 |
| `shape($row)`（private） | 整形（价格 `round((float),2)`） |

### 4.1 `paginatePublic` 的 WHERE

```sql
p.audit_status = 1 AND p.status = 1 AND m.audit_status = 1 AND m.status = 1
```
**四重闸门**：商品要过审 + 上架，且商品所属商家也要过审 + 营业中——少了任何一个，商家下架/休息时商品还在，就会出现"能搜到商品但点进店铺 404"的尴尬。
keyword 时：商品字段（`p.name/p.description/p.search_tags`）OR 商家字段（`m.name/m.description/m.search_tags`）OR 分类名（`c.name`）。
sort：`default`=`p.sort DESC, p.id DESC`；`price_asc` / `price_desc` / `newest`。
JOIN：`products p JOIN merchants m ON m.id = p.merchant_id JOIN categories c ON c.id = m.category_id`。
返回每条商品带商家摘要字段（`merchant_name/merchant_logo/floor_no/shop_no/category_name/lng/lat`），前端商品卡能直接显示"哪家店、几楼几号铺"。

### 4.2 `IN` 占位符的动态生成（必会）

```php
$placeholders = implode(',', array_fill(0, count($merchantIds), '?'));   // [1,2,3] → "?,?,?"
$types = str_repeat('i', count($merchantIds));                            // → "iii"
Database::fetchAll("... WHERE merchant_id IN ($placeholders) ...", $types, $merchantIds);
```
**为什么不用 `IN (1,2,3)` 拼字符串？** 一样是为了预处理——不拼任何值进 SQL。

---

## 5. 模型 4：`Comment.php`（comments 表，方法最多）

| 方法 | 要点 |
| --- | --- |
| `findById` / `exists($userId,$merchantId)` | `exists`：`SELECT COUNT(*) FROM comments WHERE user_id=? AND merchant_id=?`（注意：查重时**不区分 status**——隐藏的评价也算"已评价过"） |
| `create($userId,$merchantId,$rating,$content)` | INSERT，`reply` 用表默认 `''`，`status` 默认 1 |
| `delete($id)` | 物理删除 |
| `updateReply($id,$reply)` | `UPDATE comments SET reply = ?, replied_at = NOW() WHERE id = ?` |
| `updateStatus($id,$status)` | 显示 1 / 隐藏 0 |
| `paginatePublic($merchantId,$page,$pageSize)` | `WHERE cm.merchant_id = ? AND cm.status = 1` + JOIN users 取 `nickname, avatar`；`ORDER BY cm.created_at DESC, cm.id DESC`；每条经过 `shapeView` 变 `{id,rating,content,reply,replied_at,created_at,user:{id,nickname,avatar}}` |
| `paginateMerchant($merchantId,?bool $replied,$page,$pageSize)` | 商家后台：**含隐藏的评价**；`$replied === true` → `reply <> ''`；`false` → `reply = ''`；`null` → 不筛 |
| `paginateUser($userId,$page,$pageSize)` | 我的评价：`WHERE cm.user_id = ?` + JOIN merchants 取 `merchant_name` |
| `paginateAdmin($merchantId,$keyword,$status,$page,$pageSize)` | 后台：`adminFilters`：`merchant_id`、`content LIKE`、`status` |
| `rowsForExport($merchantId,$status)` | 导出：JOIN merchants + users 取商家名/昵称 |
| `countByMerchant` / `countUnreplied` / `avgRating` | 统计：`COUNT(*) ... AND status=1`；`... AND status=1 AND reply = ''`；`ROUND(AVG(rating),1)` 无评价返回 0.0 |
| `trend7d($merchantId=0,$global=false)` | 近 7 天趋势（见下） |
| `adminFilters` / `shapeView`（private） | 条件拼装 / 整形 |

### 5.1 `trend7d` 的 SQL 与 PHP 补零

```sql
SELECT DATE(created_at) AS day, COUNT(*) AS total
FROM comments
WHERE merchant_id = ? AND status = 1 AND created_at >= ?
GROUP BY DATE(created_at)
```
- `$start = date('Y-m-d', strtotime('-6 days')) . ' 00:00:00'` → 从 6 天前的 0 点开始（含今天一共 7 天）；
- `GROUP BY DATE(created_at)`：按天分组计数；
- 有的天没有评价就**不会出现在结果里**，所以 PHP 里再循环 7 次（`-6` 天到 `0` 天），用 `$map[$day] ?? 0` 补 0，保证前端拿到的永远是**连续 7 条** `{date, count}`（ECharts 画折线图需要）；
- `$global=true`（管理后台）：去掉 `merchant_id` 过滤统计全站；
- `$merchantId=0`（商家还没开店）：查不到 → 7 条全 0。

### 5.2 评论相关的状态联动（答辩会问）

| 动作 | 公开评价列表 | 商家平均分/评论数 | 商家后台 | 管理员后台 |
| --- | --- | --- | --- | --- |
| 用户发评价（status=1） | 出现 | 计入 | 出现（未回复） | 出现 |
| 商家回复 | 出现回复 | 不变 | 变已回复 | 出现 |
| 管理员隐藏（status=0） | **消失** | **不计入** | 仍可见 | 可见 |
| 用户/管理员删除 | 消失 | 不计入 | 消失 | 消失 |

---

## 6. 其余 7 个模型（简表）

### 6.1 `Setting.php`（settings 键值表）
- `all()`：`SELECT skey, svalue FROM settings` → PHP 拼成 `['mall_name'=>'...', ...]` 映射；
- `publicSettings()`：从 map 取 4 个键：`mall_name`、`mall_address`、`entrance_lng`(float)、`entrance_lat`(float)；
- `save(array $values)`：对每个键执行
  ```sql
  INSERT INTO settings (skey, svalue) VALUES (?, ?) AS new
  ON DUPLICATE KEY UPDATE svalue = new.svalue
  ```
  **upsert（有则更新、无则插入）**：`skey` 是唯一索引，冲突时走 `ON DUPLICATE KEY UPDATE`。`AS new` 是 MySQL 8.0.19+ 的新别名语法（老写法 `VALUES(svalue)` 已废弃）。

### 6.2 `Category.php`（categories 表）
- `allPublic()`：分类列表 + **子查询**统计每个分类下可见商家数（`audit_status=1 AND status=1`）；
- `paginateAdmin($page,$pageSize)`：分页 + 子查询统计全部商家数 + `total`；
- `findById`、`existsByName($name, ?$exceptId=null)`（更新时排除自己：`WHERE name = ? AND id <> ?`）、`merchantCount($id)`、`create`、`update`、`delete`。

### 6.3 `Notice.php`（notices 表）
- `paginatePublic`（`status=1`）、`findVisible($id)`（`status=1` 或 null）、`findById`、`paginateAdmin`（全部含隐藏）、`create($adminId,$title,$content,$status)`、`update($id,$title,$content,$status)`、`delete`。

### 6.4 `Promotion.php`（promotions 表）
- `paginateByMerchant($merchantId,$page,$pageSize)`：商家后台分页，`ORDER BY id DESC`；
- `activeByMerchant($merchantId)`：公开详情页的**有效优惠**：
  ```sql
  WHERE merchant_id = ? AND status = 1
    AND (start_at IS NULL OR start_at <= CURDATE())
    AND (end_at IS NULL OR end_at >= CURDATE())
  ORDER BY id DESC
  ```
  起止日期允许为空（NULL 表示不限），`CURDATE()` 是数据库今天的日期——**"有效"由数据库判断，不依赖前端时间**；
- `findById`、`create`、`update`、`delete`、`countByMerchant`。

### 6.5 `MerchantImage.php`（merchant_images 表）
- `listByMerchant`（`ORDER BY sort ASC, id ASC`，返回 `{id,path,sort,created_at}`）；
- `pathsByMerchant`（只取 `path` 的字符串数组，供详情页/删商家收集）；
- `countByMerchant`、`maxSort`（`COALESCE(MAX(sort),0)`，新图排序号接着往后排）、`add($merchantId,$path,$sort)`、`findById`、`delete`。

### 6.6 `Favorite.php`（favorites 表）
- `isFavorited($userId,$merchantId)`：`COUNT(*) > 0`；
- `add`：`INSERT INTO favorites (user_id, merchant_id) VALUES (?, ?)`；
- `remove`：`DELETE FROM favorites WHERE user_id = ? AND merchant_id = ?` → **返回受影响行数**（控制器靠它判断"是否真的取消了" → 0 行 404）；
- `countByMerchant`；
- `paginate($userId,$page,$pageSize)`：JOIN merchants 取 `name, logo, floor_no, shop_no`，用子查询算评分，`ORDER BY f.created_at DESC`，返回 `merchant_id, name, logo, floor_no, shop_no, rating, created_at`。

### 6.7 `BrowseHistory.php`（browse_history 表）
- `touch($userId,$merchantId)`：
  ```sql
  INSERT INTO browse_history (user_id, merchant_id, viewed_at) VALUES (?, ?, NOW())
  ON DUPLICATE KEY UPDATE viewed_at = NOW()
  ```
  靠唯一索引 `uk_user_merchant(user_id, merchant_id)`：第一次 = 插入；之后再浏览 = 只刷新 `viewed_at`（不会无限重复记录）；
- `paginate($userId,$page,$pageSize)`：JOIN merchants，`ORDER BY h.viewed_at DESC`；
- `clear($userId)`：`DELETE FROM browse_history WHERE user_id = ?`，返回受影响行数。

---

## 7. 本项目 SQL 知识点速查（老师可能抽查）

| 知识点 | 项目里的真实句子 |
| --- | --- |
| 预处理占位符 | `WHERE id = ?`、`LIMIT ? OFFSET ?` |
| INNER JOIN | `JOIN categories c ON c.id = m.category_id` |
| LEFT JOIN（保留左表全部行） | `FROM categories c LEFT JOIN merchants m ON m.category_id = c.id`（没商家的分类也要显示 count=0） |
| 标量子查询（SELECT 里的子查询） | `(SELECT ROUND(AVG(cm.rating),1) FROM comments cm WHERE ...) AS rating` |
| EXISTS 子查询（WHERE 里的子查询） | `EXISTS (SELECT 1 FROM products p WHERE p.merchant_id = m.id AND ...)` |
| IN + 动态占位符 | `WHERE merchant_id IN (?,?,?)` + `str_repeat('i', n)` |
| GROUP BY + 聚合 | `SELECT DATE(created_at) AS day, COUNT(*) AS total ... GROUP BY DATE(created_at)` |
| 聚合函数 | `COUNT(*)`、`AVG(rating)`、`MAX(sort)`、`COALESCE(MAX(sort),0)` |
| 排序 + 空值兜底 | `ORDER BY audit_status = 0 DESC, id DESC`（待审核优先） |
| 分页 | `LIMIT 每页条数 OFFSET 跳过条数` |
| upsert | `INSERT ... ON DUPLICATE KEY UPDATE viewed_at = NOW()` / `... AS new ON DUPLICATE KEY UPDATE svalue = new.svalue` |
| 当前日期 | `CURDATE()`、`NOW()` |
| 模糊搜索 | `LIKE ?` + 参数 `'%词%'`（通配符已转义） |
| 事务 | `begin_transaction()` / `commit()` / `rollback()` |
| 外键级联 | `ON DELETE CASCADE`、`ON DELETE RESTRICT`（见 09 文档） |

### 什么是 N+1 问题？项目怎么避免？

如果商家列表有 10 家店，在 `foreach` 里每家执行一次 `SELECT 商品 FROM products WHERE merchant_id=?`，就是 **1 次列表查询 + N 次子查询 = N+1 次**，数据库压力大。
本项目的做法：`Product::topByMerchants($ids)`、`Product::matchNamesByMerchants($ids,$keyword)` 都是把本页所有商家 id **一次性 `IN (...)` 查回来**，再在 PHP 里按 `merchant_id` 分组，总共只有 2~3 条 SQL。

---

## 8. 本篇自检

1. Model 里的 `paginate` 为什么查两次（COUNT + 列表）？返回结构是什么？
2. 动态 WHERE 的三件套是什么？为什么 `$types/$params` 顺序不能乱？
3. `findForMerchant($id,$merchantId)` 为什么把 `merchant_id` 条件写进 SQL，而不是查出来再用 PHP 判断？
4. `Merchant::findDetailRow` 里的三个 `(SELECT ...)` 分别算什么？`ROUND(AVG(...),1)` 和 `cm.status=1` 起什么作用？
5. 公开商家搜索的 `keyword` 可以匹配哪些地方？`EXISTS` 子查询在做什么？
6. 公开商品搜索为什么有 4 个过滤条件？
7. `topByMerchants` 解决了什么问题？
8. `BrowseHistory::touch` 和 `Setting::save` 分别怎么实现 upsert？
9. `trend7d` 为什么要在 PHP 里补 7 天？
10. `Merchant::update` 的动态 SET 为什么不怕 SQL 注入？

下一篇 → [09-数据库表结构详解.md](09-数据库表结构详解.md)