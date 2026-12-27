# 星光购物中心 · 线下购物导航系统

> 软件工程课程设计项目：面向线下商场的「逛店 + 导航」一站式 Web 系统。
> 后端：原生 PHP 8.3（自研轻量 MVC，无框架）；前端：Vue 3 + Vite + Element Plus + ECharts + 高德地图 JS API；数据库：MySQL 8/9。

## 功能概览

| 角色 | 主要功能 |
| --- | --- |
| 游客 | 首页（商场信息、分类逛店、热门商家、公告）、搜索商家/商品（全部/商品/店铺切换）、商家详情（在售商品、实景图、位置地图、评价）、查看优惠 |
| 普通用户 | 注册/登录（图形验证码）、个人资料、收藏店铺、浏览记录、发表/删除评价、步行路线导航（起点：我的位置/商场入口，终点：店铺坐标） |
| 商家 | 入驻申请、商家控制台（店铺概览、店铺管理/地图选点、优惠管理、商品管理、评价回复） |
| 管理员 | 数据统计（ECharts）、商家审核（驳回须填备注）、商品审核、用户管理（启用/禁用）、分类管理、评价管理（显示/隐藏/删除）、公告管理、系统设置（商场信息与入口坐标、地图选点） |

## 技术栈

- **后端**：PHP 8.3（Apache mod_fcgid）、MySQL（PDO，预处理防注入）、自研 Router / Request / Response / Auth / Validator / Upload / Captcha / Crypto 等核心类；AES 加密敏感字段、bcrypt 存储密码、Session 登录态、CSV 导出、图片上传（GD 处理）。
- **前端**：Vue 3（`<script setup>`）、Vue Router 4、Pinia、Element Plus、Axios、ECharts、高德地图 JS API（`@amap/amap-jsapi-loader`）。
- **部署**：前后端同源，前端 `npm run build` 直接输出到 `backend/public`，由 Apache 统一托管（`/api/*` 走 PHP，其余走静态资源）。

## 目录结构

```
phpExamProject/
├── backend/                    # PHP 后端
│   ├── app/
│   │   ├── Core/               # 核心：路由、请求响应、数据库、鉴权、验证码、加密、上传、校验
│   │   ├── Controllers/        # 控制器：Auth / Public / User / MerchantConsole / Admin / Comment / Export
│   │   ├── Models/             # 模型：User、Merchant、Product、Category、Comment、Favorite 等
│   │   └── bootstrap.php       # 应用启动：加载配置、注册路由、全局异常处理
│   ├── config/
│   │   ├── config.example.php  # 配置模板（复制为 config.php 后修改）
│   │   └── config.php          # 本地配置（已 gitignore，含数据库口令与 AES 密钥）
│   ├── routes/api.php          # 全部 REST API 路由表
│   ├── public/                 # 站点根目录：index.php 入口、.htaccess、上传目录、前端构建产物
│   ├── storage/tmp/            # 运行期临时目录
│   └── tools/                  # 种子/测试脚本（seed.php 等）
├── frontend/                   # Vue 3 前端
│   ├── src/                    # 页面、组件、路由、状态、接口封装
│   ├── scripts/                # 构建前清理旧资源的脚本
│   ├── .env.example            # 高德地图 Key 配置模板
│   └── vite.config.js          # 开发代理 + 构建输出到 backend/public
├── docs/                       # 文档：设计报告、接口文档、环境搭建指南、演示视频、分镜、截图等
├── learn/                      # 答辩学习教程与 50 问自测问卷
├── mall_navigation.sql         # 数据库结构 + 演示数据（导入即可运行）
└── 指导书与报告/                # 课程要求与报告模板
```

## 快速开始

### 1. 环境要求

- PHP >= 8.1（开启 `pdo_mysql`、`mysqli`、`gd`、`fileinfo`、`mbstring`、`openssl`、`curl`）
- MySQL >= 8.0
- Node.js >= 18（仅前端构建需要）
- 本机可用 phpstudy 搭建 Apache + PHP 虚拟站点，也可用 PHP 内置服务器开发（见下）

### 2. 导入数据库

```bash
mysql -uroot -p < mall_navigation.sql
```

### 3. 后端配置

```bash
cp backend/config/config.example.php backend/config/config.php
```

编辑 `backend/config/config.php`，填写数据库账号密码和 `aes_key`（生成方式：`php -r "echo base64_encode(random_bytes(32));"`）。

### 4. 前端构建 / 开发

```bash
cd frontend
npm install
npm run build     # 产物输出到 backend/public，由后端同源托管
# 或开发模式
npm run dev       # http://localhost:5173，/api 与 /uploads 代理到后端
```

高德地图 Key：复制 `frontend/.env.example` 为 `frontend/.env`，填写 `VITE_AMAP_KEY` 与 `VITE_AMAP_SECURITY_CODE`（未配置时地图区域降级为文字地址，不影响其他功能）。

### 5. 配置 Web 站点

将站点根目录指向 `backend/public`，确保 `AllowOverride All`（启用 `mod_rewrite`）且 `backend/public/uploads`、`backend/storage/tmp` 可写。

- Apache 虚拟主机示例（phpstudy）：见 [`docs/环境搭建指南.md`](docs/环境搭建指南.md)
- 站点需要把除静态文件外的所有请求重写到 `backend/public/index.php`，仓库中的 `backend/public/.htaccess` 已包含该规则。

## 演示账号

| 角色 | 账号 | 密码 | 说明 |
| --- | --- | --- | --- |
| 管理员 | admin | admin123 | 后管入口：`/admin`（登录后自动跳转） |
| 普通用户 | user1 / user2 | user123 | 前台个人中心 |
| 商家（已审核） | shop1（茶百道）/ shop3（海底捞） | shop123 | 商家控制台 `/merchant-console` |
| 商家（待审核） | shop2（苏宁易购） | shop123 | 用于演示审核流程 |

## 接口约定

- 所有接口以 `/api` 为前缀，返回统一 JSON：`{"code": 0, "message": "ok", "data": ...}`；`code != 0` 表示业务错误。
- 认证方式：Session Cookie（`withCredentials`），按角色区分 `user` / `merchant` / `admin`。
- 完整接口列表见 [`docs/接口文档.md`](docs/接口文档.md) 与 `backend/routes/api.php`。

## 项目文档

- [`docs/项目设计报告.docx`](docs/项目设计报告.docx) — 课程设计报告
- [`docs/接口文档.md`](docs/接口文档.md) — 后端 API 说明
- [`docs/环境搭建指南.md`](docs/环境搭建指南.md) — phpstudy / Apache / MySQL 配置步骤
- [`docs/架构与开发计划.md`](docs/架构与开发计划.md) — 架构与数据流设计
- [`docs/演示视频-带字幕.mp4`](docs/演示视频-带字幕.mp4) — 全流程演示视频
- [`learn/`](learn/) — 答辩学习教程（含 50 问自测问卷）

## 说明

- `backend/config/config.php`、`frontend/.env` 含本地口令与密钥，未纳入版本库，克隆后请按上文第 3、4 步自行创建。
- 本项目仅用于课程学习与演示，请勿将演示账号密码用于生产环境。