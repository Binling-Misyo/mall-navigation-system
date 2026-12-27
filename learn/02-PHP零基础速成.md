# 02 · PHP 零基础速成（只为看懂这个项目）

> 假设你完全没写过 PHP。本篇不追求把 PHP 讲全，只讲**看懂并讲清本项目后端代码所需的那一小部分语法**，每一条都配项目里的真实代码。
> 你主修 C++，所以会频繁用「和 C++ 对比」的方式帮你建立直觉。

---

## 1. 一个 PHP 文件长什么样

```php
<?php                       // PHP 代码必须在 <?php 之后，纯 PHP 文件结尾不写 ?>
declare(strict_types=1);    // 严格类型模式：类型写错会直接报错，而不是偷偷转换

namespace App\Core;         // 命名空间：相当于给类加"姓"，避免重名，对应目录 app/Core

use mysqli;                 // 导入别的命名空间里的类（类似 C++ 的 using）

class Router                // 定义一个类
{
    private array $routes = [];   // 属性（成员变量），private 表示只在本类内可见
}
```

**和 C++ 对比**：

| 概念 | C++ | PHP |
| --- | --- | --- |
| 文件单位 | `.cpp` + `.h` | 一个 `.php` 文件（类和函数都在里面，省了头文件） |
| 入口函数 | `int main()` | 没有 `main`；**直接从上到下执行** `index.php`，其它文件被 `require` 进来后执行 |
| 命名空间 | `namespace a::b` | `namespace App\Core;`（用反斜杠 `\`） |
| 引入文件 | `#include` | `require 'path';` 或 `require __DIR__.'/xx.php';` |
| 变量 | 必须有类型 | 变量以 `$` 开头，类型可自动推断（但可用类型声明约束） |

**怎么"执行"一个 PHP 文件**：由 PHP 解释器（本机 `D:\phpstudy_pro\Extensions\php\php8.3.37nts\php.exe`）执行；网站里则是 Apache 通过 Fcgid 把 `.php` 交给 PHP 执行。

---

## 2. 变量、字符串、数组

### 2.1 变量与字符串拼接

```php
$max = strlen(self::CHARS) - 1;                     // 普通赋值
$code = '';                                          // 空字符串
$code .= self::CHARS[random_int(0, $max)];           // .= 追加（像 C++ 的 +=）
$t = '文件大小不能超过 ' . $maxBytes . ' 字节';        // 用点号 . 拼字符串，不是 +
```

⚠️ 重要差异：**PHP 里 `.` 才是字符串拼接，`+` 是数字加法**。

```php
$relativeDir = 'uploads/' . trim($subdir, '/') . '/' . date('Ymd');
```

双引号字符串会解析变量，单引号不会：

```php
'SELECT * FROM merchants WHERE id = ?'   // 单引号：原样（本项目写 SQL 基本都用单引号，防止 $ 被误解析）
"ID {$row['id']}"                        // 双引号里可以写 {$变量}（本项目只在少数需要插值的地方用）
```

### 2.2 数组（PHP 的数组是"万能的"）

PHP 只有一种数组结构，既可以当**索引数组**（像 C++ `vector`），也可以当**关联数组**（像 Python 的 dict / C++ 的 `map<string, ...>`），而且**同一个数组里可以混着用**。

```php
// 索引数组（下标是整数）
$paths = ['/uploads/a.png', '/uploads/b.png'];
$first = $paths[0];                      // 取第一个

// 关联数组（下标是字符串，像键值表）
$user = [
    'id'       => (int) $row['id'],
    'username' => $row['username'],
    'role'     => $row['role'],
];
$user['role'];                            // 'user' | 'merchant' | 'admin'
```

- 箭头 `=>` 是「键 => 值」（C++ 里的 `pair` 写法不同）。
- 判断键是否存在：`array_key_exists('phone', $json)`；取不到时给默认值：`$json['id'] ?? 0`（`??` = 空合并运算符：为空或未定义就用右边）。
- 本项目里**几乎所有数据都用关联数组**传递：请求 JSON、数据库一行记录、接口返回的 `data`。

常用数组函数（项目里出现过的）：

```php
array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY)  // 过滤数组：只保留"键是字符串"的元素（Router 用来拿 URL 参数）
array_map(fn ($row) => (int) $row['id'], $rows)            // 把每个元素映射成新数组（类似 std::transform）
array_merge($params, [$pageSize, $offset])                  // 合并数组（类似 concat）
implode(', ', $sets)                                        // 把数组拼成字符串（用 ", " 连接）
explode('.', 'db.host')                                     // 按 "." 拆成数组 → ['db','host']（Config 用）
in_array($user['role'], ['user','merchant','admin'], true)  // 查找元素，true=严格比较
count($files)                                               // 元素个数
```

---

## 3. 控制流、函数、常见运算符

```php
if ($plain === '') { return ''; }               // 判断
for ($i = 0; $i < self::LENGTH; $i++) { ... }    // for 循环
foreach ($rows as $row) { ... }                  // 增强 for（遍历数组的值）
foreach ($matches as $name => $value) { ... }    // 同时拿键和值
```

**=== 和 == 的区别**（高频考点）：`===` 要求**类型和值都相同**，`==` 只比值（会偷偷类型转换）。本项目几乎全用 `===`。

```php
if ((int) $row['status'] !== 1) { ... }          // (int) 是强制转成整数（类似 static_cast<int>）
(int) $value   (float) $value   (string) $value  // 常见强制转换
```

**三元与空合并**：

```php
$pageSize = min(50, max(1, $pageSize));                    // min/max 内置
$maxBytes = (int) Config::get('upload.avatar_max', 2 * 1024 * 1024);  // 第二个参数是默认值
$type = $row['type'] ?? 'default';
```

**函数**：

```php
function parseId(string $value): int {                     // 参数类型 string，返回值类型 int
    if (!ctype_digit($value) || (int) $value <= 0) {
        throw new HttpException(404, '资源不存在');
    }
    return (int) $value;
}
```

**箭头函数 / 闭包**（就是匿名函数，类似 C++ 的 lambda）：

```php
static fn (array $m): string => '(?P<' . $m[1] . '>[^/]+)'      // 单表达式箭头函数
array_map(static function (array $row): array { ... }, $rows);    // 普通匿名函数
spl_autoload_register(static function (string $class): void { ... });  // 把函数当参数传（回调）
```

**match 表达式**（PHP 8 的「加强版 switch」）：

```php
// Core/Upload.php
return match ($code) {
    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => '文件大小超出限制',
    UPLOAD_ERR_PARTIAL => '文件仅部分上传',
    default => '上传失败',
};

// Models/Merchant.php：根据排序参数选 ORDER BY 子句
$orderSql = match ($sort) {
    'rating' => 'rating DESC, m.id DESC',
    'newest' => 'm.created_at DESC, m.id DESC',
    default  => 'favorite_count DESC, m.id DESC',
};
```

> 注意：`match` 的结果是"值"，可以直接赋给变量，比 `switch + break` 更简洁。

---

## 4. 面向对象（本项目代码的骨架）

### 4.1 类、属性、方法、静态方法

```php
namespace App\Core;

class Config
{
    private static ?array $data = null;          // 静态属性：全类共享一份（?array 表示"数组或 null"）

    public static function load(string $file): void   // 静态方法：用 类名::方法() 调用
    {
        self::$data = require $file;             // self:: 指本类；require 会把被加载文件的 return 值拿到
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        ...
    }
}
```

- `self::$data`：访问本类的静态属性；`$this->routes`：访问**对象**的属性（非静态）。
- 本项目**大多数类都是"静态工具类"**（Config、Database、Auth、Crypto、Captcha、Upload、Validator、所有 Model），调用形式 `Database::fetchOne(...)`，不需要 `new`。
- 只有 **Controller** 需要 `new`（`new $class()` 然后 `$controller->{$methodName}($params)`），因为 Router 要按路由表动态实例化。

### 4.2 类型声明速查（你在代码里会看到这些写法）

| 写法 | 含义 |
| --- | --- |
| `string` / `int` / `float` / `bool` / `array` | 基本类型 |
| `?array` | 数组或 `null`（可空） |
| `mixed` | 任意类型 |
| `void` | 没有返回值 |
| `never` | 永不返回（因为函数内部一定 `exit` 或 `throw`，如 `Response::ok()`） |
| `callable\|array` | 联合类型：可以是可调用对象或数组（Router 的 handler） |
| `static fn (array $row): array => ...` | `static` 修饰闭包，表示闭包不绑定 `$this` |

### 4.3 继承与异常

```php
// Core/HttpException.php
class HttpException extends \RuntimeException        // 继承 PHP 内置的运行时异常
{
    public function __construct(int $code, string $message)
    {
        parent::__construct($message, $code);         // 调父类构造函数：code 就是 HTTP 状态码
    }
}
```

**抛异常 / 捕获异常**（本项目错误处理的核心套路）：

```php
throw new HttpException(404, '商家不存在');            // 控制器里：发现问题就 throw

try {
    ...
} catch (HttpException $e) {                          // Router::dispatch 里统一捕获
    Response::error($e->getCode(), $e->getMessage()); // 把 code 当 HTTP 状态码，输出 JSON
} catch (\Throwable $e) {                             // 其它任何错误
    Response::error(500, '服务器内部错误');
}
```

> 记住这个设计：**业务代码只管 `throw new HttpException(状态码, 中文提示)`**，不需要在每个方法里写返回错误；Router 在最外层统一兜底转成 JSON。这就是「统一异常处理」。

### 4.4 魔术方法/小语法

- 构造函数 `__construct(...)`（两个下划线）。
- 空类体里写 `private function __construct() {}` 表示**禁止外部 new**（Database 单例就是）。
- `new \finfo(FILEINFO_MIME_TYPE)`：带前导 `\` 表示从全局命名空间找内置类。
- 字符串里的 `->` 用在对象/PDO 风格上，如 `$stmt->execute()`、`$e->getMessage()`。

---

## 5. PHP 处理 HTTP 请求的"超全局变量"

这是写后端**必须**懂的：PHP 把请求信息放在几个全局数组里。

| 变量 | 装的是什么 | 本项目在哪用 |
| --- | --- | --- |
| `$_SERVER['REQUEST_METHOD']` | 请求方法 GET/POST/PUT/DELETE | `Request::method()` |
| `$_SERVER['REQUEST_URI']` | 请求 URL 路径+参数，如 `/api/merchants/3?x=1` | `Request::path()` 用 `parse_url` 取路径 |
| `$_GET` | URL 上的查询参数 `?page=2&keyword=茶` | `Request::query()`、`Request::intQuery()`、`Validator::page()` |
| `$_POST` | 表单提交的字段（`application/x-www-form-urlencoded` 或 `multipart/form-data` 的表单字段） | `Request::input()` 兜底之一 |
| `$_FILES` | 上传的文件（`<input type="file">` / FormData 上传） | `Request::file()`、`Request::files()` |
| `$_SESSION` | 服务端会话数据（PHP 自动用 Cookie 里的 ID 找回） | `Auth`、`Captcha` |
| `$_COOKIE` | 浏览器带来的 Cookie | 其实我们用 `$_SESSION` 就够了，`session_start()` 自动读 Cookie |
| `php://input` | **原始请求体**（当请求是 JSON 时，`$_POST` 是空的，必须读这里） | `Request::json()` |

**JSON 请求体怎么读**：

```php
$raw = file_get_contents('php://input');          // 读出原始 JSON 字符串
$data = json_decode($raw, true);                  // true：转成关联数组（false 会转成对象）
// 前端 axios 发 JSON 时，Content-Type 是 application/json，PHP 不会自动解析到 $_POST，所以要自己 json_decode
```

**上传文件长什么样（`$_FILES`）**：

```php
$_FILES['avatar'] = [
    'name'     => 'me.png',        // 用户电脑上的原文件名（不可信）
    'type'     => 'image/png',     // 浏览器报的类型（不可信）
    'tmp_name' => 'C:\...\phpXXXX.tmp', // 临时文件路径（服务端）
    'error'    => 0,               // 0=成功；其他值代表失败原因
    'size'     => 12345,           // 字节数
];
```

`Request::files('images')` 是处理**多文件**（字段名 `images[]`）的：PHP 会把每个字段拆成数组形式 `$_FILES['images']['name'][0..n]`，类里把它重新拼成"每个文件一个小数组"的列表。

---

## 6. header、exit、require

```php
header('Content-Type: application/json; charset=utf-8');  // 设置响应头（必须在输出内容之前）
http_response_code(200);                                   // 设置 HTTP 状态码
echo json_encode([...]);                                   // 输出响应体
exit;                                                      // 结束脚本（Response::ok 内部 exit，所以函数返回类型是 never）
```

- `require 'file.php';` 引入文件；`require` 找不到会**致命错误**，`include` 只会警告——项目里全用 `require`。
- `require` 一个 `return [...]` 的文件会返回那个数组（`config.php`、`routes/api.php` 都是这么用的）：

```php
$router = require dirname(__DIR__) . '/routes/api.php';   // public/index.php
```

- `__DIR__`：当前文件所在目录；`dirname(__DIR__)`：上一级目录。

---

## 7. 文件、字符串、时间等常用内置函数（项目里实际用到的）

| 用途 | 函数 | 例子（项目位置） |
| --- | --- | --- |
| JSON 编解码 | `json_encode($data, JSON_UNESCAPED_UNICODE)` / `json_decode($raw, true)` | Response.php / Request.php |
| 正则 | `preg_match('/^1[3-9]\d{9}$/', $phone)`、`preg_replace_callback(...)` | Validator::phone / Router::add |
| 字符串判断 | `str_starts_with($class, 'App\\')`、`str_contains($path, '..')` | bootstrap / Upload 校验 |
| 截取/长度/大小写 | `substr($phone, 0, 3)`、`mb_strlen($s,'UTF-8')`、`strtoupper`、`trim` | Crypto::maskPhone / Validator::str |
| 随机数 | `random_int(0, $max)`、`random_bytes(16)`、`bin2hex(...)` | Captcha 生成 / AES 的 IV / 上传随机文件名 |
| 时间 | `date('Ymd')`、`time()`、`strtotime('-6 days')`、`checkdate(...)` | Upload 目录 / Captcha 过期 / Comment::trend7d |
| 文件系统 | `is_file`、`is_dir`、`mkdir($d,0777,true)`、`move_uploaded_file`、`unlink`、`is_uploaded_file`、`realpath`、`is_uploaded_file` | Upload::save/delete、ExportController |
| 图像（GD） | `imagecreatetruecolor`、`imagefilledrectangle`、`imageline`、`imagesetpixel`、`imagettftext`、`imagepng` | Captcha::generate |
| 加密/哈希 | `password_hash($pwd, PASSWORD_DEFAULT)`、`password_verify($pwd,$hash)`、`openssl_encrypt/decrypt`、`base64_encode/decode`、`hash_equals`? | AuthController / Crypto |
| 会话 | `session_start()`、`session_name()`、`session_set_cookie_params()`、`session_regenerate_id(true)`、`session_destroy()` | Auth::start/login/logout |
| 类/函数检查 | `class_exists`?（本项目直接用自动加载）、`function_exists`、`is_string`、`is_array`、`is_numeric`、`ctype_digit` | Request / Validator / Auth |
| 类型过滤 | `filter_var($val, FILTER_VALIDATE_INT)` | Request::intQuery |
| 输出缓冲/缓冲 | `flush`? 无 | — |

**几个容易混淆的点**：

- `password_hash('123456', PASSWORD_DEFAULT)` 每次加的盐不同，所以同一密码两次哈希**不一样**；校验必须用 `password_verify($明文, $数据库里的哈希)`，不能直接比字符串。
- `random_bytes` / `random_int` 是**密码学安全随机**，比 `rand()` 安全。
- `in_array($v, $arr, true)` 第三个参数 `true` 是严格比较（`'0'` 和 `0` 不相等）。

---

## 8. 把本篇套到一个真实文件上读一遍

拿最短的 `backend/app/Core/Config.php` 逐行读（理解「怎么用」）：

```php
<?php
declare(strict_types=1);
namespace App\Core;                                  // 这个类叫 App\Core\Config

class Config
{
    private static ?array $data = null;              // 静态属性，存整个配置数组；初始 null

    public static function load(string $file): void
    {
        self::$data = require $file;                 // 执行 config.php 并拿到它 return 的数组
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$data === null) return $default;   // 没加载过配置 → 返回默认值
        $value = self::$data;
        foreach (explode('.', $key) as $segment) {   // 'db.host' → ['db','host']
            if (!is_array($value) || !array_key_exists($segment, $value)) return $default;
            $value = $value[$segment];               // 一层层往里取
        }
        return $value;                               // 取到了
    }
}
```

对应调用：`Config::load(BASE_PATH.'/config/config.php')` 在 `bootstrap.php` 里执行一次；之后任何地方 `Config::get('db.host')` 都能拿到 `'127.0.0.1'`。

---

## 9. 自检（能答出来就进入下一篇）

1. `$a === $b` 和 `$a == $b` 有什么区别？
2. PHP 里字符串拼接用什么符号？`=>` 是什么含义？
3. 关联数组和索引数组的区别？`$row['name'] ?? ''` 是什么意思？
4. `namespace App\Core;` 和 `use App\Models\User;` 分别起什么作用？
5. `throw new HttpException(404, '商家不存在')` 之后是谁在接住它？怎么变成 JSON 的？
6. 为什么读 JSON 请求体要用 `file_get_contents('php://input')`，而不是 `$_POST`？
7. `$_SESSION` 靠什么把"同一个浏览器"的多次请求关联起来？

下一篇 → [03-后端骨架-入口与启动流程.md](03-后端骨架-入口与启动流程.md)