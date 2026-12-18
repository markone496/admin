# lz-admin（markone496/admin）

<p align="center">lz-admin 是基于 Laravel 8 + Layui 的管理后台构建器，可通过配置文件用少量代码构建 CRUD 后台。</p>

## 要求

- PHP >= 7.3.0（需扩展：curl、fileinfo、gd、mbstring、openssl、pdo_mysql、zip）
- Laravel >= 8.5.0
- Redis（默认使用 `predis/predis`，需配置 `REDIS_CLIENT=predis`；缓存、权限、配置均依赖 Redis）
- MySQL >= 5.7（`json` 字段与 `JSON_CONTAINS` 查询）

## 功能

- 后台管理员账号、角色，角色可视化权限设置
- 自定义菜单配置
- 表单配置（单行文本、多行文本、下拉框、多选下拉、单选、复选、日期时间、单图/多图上传、文件上传、富文本等）
- 列表配置（内置增删改查，支持自定义按钮；支持按月分表查询：`/model/{模型ID}?month=YYYY-MM`）
- 模型配置驱动 CRUD，支持主子表同步写入

## 安装

```bash
composer create-project laravel/laravel admin   # 已有项目可跳过
composer require markone496/admin
```

发布配置、前端资源与视图（按需选择 tag）：

```bash
php artisan vendor:publish --provider="lz\admin\LzAdminProvider" --tag=lzadmin-config   # config/admin.php
php artisan vendor:publish --provider="lz\admin\LzAdminProvider" --tag=lzadmin-assets   # public/{asset_path}，默认 public/assets
php artisan vendor:publish --provider="lz\admin\LzAdminProvider" --tag=lzadmin-views    # resources/views/vendor/lzadmin
```

> 发布后修改 `public/assets` 或 `config/admin.php` 可覆盖包内默认实现；视图发布到 `resources/views/vendor/lzadmin` 后优先于包内视图（包内视图统一使用 `lzadmin::` 视图命名空间，如 `lzadmin::login.index`）。
> 若希望静态资源不与宿主 `public/assets` 混在一起，可把 `config/admin.php` 的 `asset_path` 改为 `vendor/lz-admin`，再执行 `--tag=lzadmin-assets` 发布（`customAsset()` 会自动把前缀拼到资源地址上）。

### 环境变量（.env）

```dotenv
APP_DEBUG=true
ADMIN_URL=admin.com
ASSET_VERSION=
UPLOAD_CONNECTION=
MODEL_DELETE=false
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
```

- 开发者账号相关配置：仅在 `APP_DEBUG=true` 且账号与密码密文均非空时启用；值为 `md5(md5(明文).明文)` 后的结果，生产环境（`APP_DEBUG=false`）不会启用开发者登录。字段名与示例见 `config/admin.php` 注释。
- 阿里云 OSS 上传所需的访问密钥与域名同样在 `config/admin.php` 的 `upload.connections` 中按连接名配置。
- `ADMIN_URL` 只填主机名（不带协议与路径）；留空表示不限制域名。
- Redis 需配置连接信息与客户端方式（默认 `predis`），权限/配置/菜单缓存依赖 Redis。

### 注册中间件

中间件别名会由 `LzAdminProvider::boot()` 自动注册（`admin.login`、`admin.superuser`、`admin.auth`、`option.log`），**无需**手动修改 `app/Http/Kernel.php`。

如因项目约定希望显式注册，也可在 `app/Http/Kernel.php` 的 `$routeMiddleware` 中写同名别名，结果一致：

```php
'admin.login' => \lz\admin\Middleware\AdminLogin::class,
'admin.superuser' => \lz\admin\Middleware\AdminSuperUser::class,
'admin.auth' => \lz\admin\Middleware\AdminAuth::class,
'option.log' => \lz\admin\Middleware\OptionLog::class,
```

### 初始化数据与缓存

```bash
php artisan lzadmin:db            # 导入系统表（sys_user/sys_role/sys_menu/sys_function/sys_model/sys_option/sys_config/sys_log）
php artisan lzadmin:db --force    # 系统表已存在时强制删除并重新导入（会二次确认，确认后才删除；请先备份）
php artisan lzadmin:refresh       # 刷新系统缓存（菜单、权限、角色、用户、模型、选项、配置、表结构）
```

导入后建议立即执行 `php artisan lzadmin:refresh`，并确保 `storage` 与 `bootstrap/cache` 可写。

### 登录与访问

- 后台路由按路径匹配，`ADMIN_URL` 为空时不限制域名（如设置了 `ADMIN_URL` 则只允许该域名访问）。使用 `sys_user` 表中的后台账号登录（首次部署需先在 `sys_user` 与 `sys_role` 中创建账号和角色）。
- 开发者账号需在配置中设置且 `APP_DEBUG=true` 时才可使用。
- 登录失败次数限制由 `config/admin.php` 的 `login_max_error`（默认 3 次）控制，超限当天禁止该账号登录。
- 登录页验证码位数跟随 `captcha.default.length`（默认 4 位，字母数字），登录校验会按该长度匹配。

### 配置说明（config/admin.php）

| 配置项 | 说明 |
| --- | --- |
| `name` | 后台名称（留空时页面显示「管理后台」） |
| `domain` | 后台访问域名，留空表示不限制域名；默认读取 `ADMIN_URL` |
| `asset_version` | 静态资源版本号，默认读取 `ASSET_VERSION` |
| `asset_path` | 静态资源发布目录，默认 `assets`（即 `public/assets`） |
| `login_max_error` | 同一账号每日密码错误上限，默认 3 |
| `password_rules` | 密码规则（长度区间、允许的特殊字符） |
| `upload` | 上传配置（连接名、目录、CDN 域名、`max_size`、`sign_expire`、扩展名白名单 `image_ext`/`file_ext`） |

## 自定义事件

模型自定义事件时，在 `resources/views/vendor/lzadmin/script/{模型ID}.blade.php` 中写入脚本，并实现对应方法。

## 技术支持

- [Laravel](https://learnku.com/docs/laravel/10.x)
- [Layui](https://layui.itze.cn/)
- [WangEditor](https://www.wangeditor.com/)
