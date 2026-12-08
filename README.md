# think-auth

ThinkPHP 8 的 RBAC 权限认证扩展。规则、角色、用户三层模型，支持控制器/方法、接口、按钮级权限，以及基于用户字段的条件规则和 URL 参数校验。

[完整文档](https://initearth.github.io/think-auth/) · [GitHub](https://github.com/initearth/think-auth) · [Packagist](https://packagist.org/packages/initearth/think-auth)

## 特性

- 规则、角色、用户三层 RBAC 模型，支持一个用户多个角色。
- 控制器/方法、接口、按钮级权限，通过规则名统一描述。
- 条件规则：用 `{字段}` 按用户表字段限制规则生效范围。
- URL 参数认证：规则名可携带 GET 参数，在节点匹配之外追加校验。
- 认证中间件支持多应用、白名单、可信登录态取 UID 与自定义拒绝响应。
- `Auth` 服务无状态，`AuthContext` 按请求创建，适合 Think-Swoole 常驻 worker。
- 数据源、缓存与响应策略通过契约解耦，可替换；内置 `think-response` 统一响应与 `think-enums` 错误码文案。

## 文档

- [文档首页](https://initearth.github.io/think-auth/)
- [快速开始](https://initearth.github.io/think-auth/guide/quickstart)
- [环境要求](https://initearth.github.io/think-auth/guide/requirements)
- [安装](https://initearth.github.io/think-auth/guide/installation)
- [权限模型与数据表](https://initearth.github.io/think-auth/guide/model)
- [权限判断](https://initearth.github.io/think-auth/guide/check)
- [认证中间件](https://initearth.github.io/think-auth/guide/middleware)
- [条件规则](https://initearth.github.io/think-auth/guide/conditions)
- [URL 参数认证](https://initearth.github.io/think-auth/guide/url-params)
- [缓存](https://initearth.github.io/think-auth/guide/cache)
- [配置参考](https://initearth.github.io/think-auth/guide/configuration)
- [统一响应与错误码](https://initearth.github.io/think-auth/guide/response-integration)
- [JWT 集成](https://initearth.github.io/think-auth/guide/jwt-integration)
- [API 参考](https://initearth.github.io/think-auth/api/)
- [常见问题](https://initearth.github.io/think-auth/guide/faq)
- [更新日志](https://github.com/initearth/think-auth/blob/main/CHANGELOG.md)

## 环境要求

- PHP `^8.4`
- `ext-json`、`ext-mbstring`
- `topthink/framework` `^8.1`
- `initearth/think-response` `^9.0`
- `initearth/think-enums` `^2.0`
- PDO 扩展及目标数据库驱动（MySQL 为 `pdo_mysql`）
- MySQL 8+（建表语句使用 MySQL 语法，外键补充依赖 `information_schema`）

## 安装

```bash
composer require initearth/think-auth
php think service:discover
php think vendor:publish
php think auth:install
```

- `service:discover`：刷新 ThinkPHP 服务发现缓存，通常安装后执行一次。
- `vendor:publish`：通过 ThinkPHP 原生机制发布配置到 `config/auth.php`。
- `auth:install`：创建五张认证表（含默认用户表），重复执行安全，已存在的表不会被重建。

也可以只发布配置或只安装数据表：

```bash
php think vendor:publish --force
php think auth:install
```

> 安装扩展不会自动建表。调用任何认证接口前，请先执行 `php think auth:install`。

## 快速开始

### 1. 写入用户、规则与角色

以下示例假设表前缀为空；如项目配置了前缀，请相应调整表名。

```sql
INSERT INTO `auth_user` (`id`, `username`, `password_hash`, `status`, `score`) VALUES
  (1, 'editor', '<password-hash>', 1, 150);

INSERT INTO `auth_rule` (`name`, `title`, `status`) VALUES
  ('user/index', '用户列表', 1),
  ('user/edit',  '编辑用户', 1);

INSERT INTO `auth_role` (`title`, `status`) VALUES ('编辑', 1);
SET @role_id = LAST_INSERT_ID();

INSERT INTO `auth_role_rule` (`rule_id`, `role_id`)
SELECT `id`, @role_id FROM `auth_rule` WHERE `name` IN ('user/index', 'user/edit');

INSERT INTO `auth_role_user` (`user_id`, `role_id`) VALUES (1, @role_id);
```

### 2. 判断权限

```php
use Initearth\ThinkAuth\Auth;

final class SomeService
{
    public function __construct(private readonly Auth $auth)
    {
    }

    public function canEdit(int $uid): bool
    {
        return $this->auth->check('user/edit', $uid);
    }
}
```

也可以使用门面：

```php
use Initearth\ThinkAuth\facade\Auth as AuthFacade;

AuthFacade::check('user/index', 1);
AuthFacade::roleIds(1);
```

### 3. 挂载中间件

```php
use Initearth\ThinkAuth\adapter\think\AuthCheck;
use think\facade\Route;

Route::get('user/index', 'admin/user/index')
    ->middleware(AuthCheck::class);
```

中间件默认从配置 `middleware.user_id` 指定的缓存键读取 UID，不从请求参数读取。生产项目建议改为可信登录态：

```php
'middleware' => [
    'user_id' => static fn (\think\Request $request): int => (int) $request->uid,
],
```

完整步骤见 [快速开始](https://initearth.github.io/think-auth/guide/quickstart)。

## 配置

发布后的配置位于 `config/auth.php`：

```php
<?php

declare(strict_types=1);

return [
    'auth_on'           => 1,
    'auth_type'         => 1,
    'auth_user'         => 'auth_user',
    'auth_user_pk'      => 'id',
    'auth_role'         => 'auth_role',
    'auth_rule'         => 'auth_rule',
    'auth_role_user'    => 'auth_role_user',
    'auth_role_rule'    => 'auth_role_rule',
    'auth_super_admins' => [],
    'auth_cache_prefix' => '',
    'auth_cache_ttl'    => 0,

    'middleware' => [
        'apps'        => [],
        'fail_closed' => true,
        'allow'       => [],
        'user_id'     => 'uid',
        'rule'        => null,
        'deny'        => null,
    ],
];
```

| 配置项 | 默认值 | 说明 |
| --- | --- | --- |
| `auth_on` | `1` | 总开关。`0` 时 `check()` 直接返回 `true` |
| `auth_type` | `1` | `1` 实时查询；`2` 查询后写入缓存 |
| `auth_user` | `auth_user` | 用户表名（不含前缀），默认由 `auth:install` 创建，可指向宿主已有表 |
| `auth_user_pk` | `id` | 用户表主键，用于按 UID 读取用户数据 |
| `auth_role` | `auth_role` | 角色表名（不含前缀），可指向宿主已有表 |
| `auth_rule` | `auth_rule` | 规则表名（不含前缀） |
| `auth_role_user` | `auth_role_user` | 用户-角色关系表名（不含前缀） |
| `auth_role_rule` | `auth_role_rule` | 角色-规则关系表名（不含前缀） |
| `auth_super_admins` | `[]` | 超级管理员 UID 列表，直接通过 `check()` |
| `auth_cache_prefix` | `''` | 缓存键前缀，多应用/多租户应分别设置 |
| `auth_cache_ttl` | `0` | 缓存秒数，`0` 使用缓存驱动默认策略 |
| `middleware.apps` | `[]` | 只鉴权指定应用；留空或 `['*']` 表示全部应用 |
| `middleware.fail_closed` | `true` | 配置了 `apps` 但无法解析应用名时是否拒绝 |
| `middleware.allow` | `[]` | 白名单，支持完整匹配、前缀通配和 `*` |
| `middleware.user_id` | `'uid'` | 用户 ID 来源：可信登录态闭包或缓存键名 |
| `middleware.rule` | `null` | 规则名生成闭包 |
| `middleware.deny` | `null` | 未授权响应闭包 |

完整说明见 [配置参考](https://initearth.github.io/think-auth/guide/configuration)。

## 使用认证服务

### 权限判断

```php
use Initearth\ThinkAuth\enum\RuleRelation;

$auth->check('user/index', $uid);

$auth->check('user/add,user/edit', $uid); // 满足其一

$auth->check(
    ['user/add', 'user/edit'],
    $uid,
    relation: RuleRelation::All
);
```

签名：

```php
check(
    string|array $names,
    int $uid,
    ?AuthType $type = null,
    CheckMode $mode = CheckMode::Url,
    RuleRelation $relation = RuleRelation::Any,
    ?AuthContext $context = null
): bool
```

- `CheckMode::Url`：同时校验规则名和 GET 参数；`CheckMode::Node`：只校验规则名。
- `RuleRelation::Any` / `RuleRelation::All`：任一规则 / 全部规则。
- `AuthType`：指定缓存分组；不传时跟随 `auth_type` 配置。
- `auth_on = 0` 或 UID 位于 `auth_super_admins` 时直接返回 `true`。

### 查询规则与角色

```php
$rules   = $auth->rules($uid);        // list<string>
$records = $auth->roleRecords($uid);  // list<array<string, 标量>>
$roleIds = $auth->roleIds($uid);      // list<int>

$auth->hasRole($uid, 2);
$auth->hasRole($uid, '编辑');
$auth->hasAnyRole($uid, [2, 3]);
$auth->hasAllRoles($uid, [2, 3]);
```

也可以使用值对象：

```php
use Initearth\ThinkAuth\value\RoleSet;

$auth->hasAllRoles($uid, new RoleSet([2, '编辑']));
```

### 请求级上下文

```php
use Initearth\ThinkAuth\auth\AuthContext;

$context = new AuthContext();

$auth->check('user/index', $uid, context: $context);
$auth->check('user/edit', $uid, context: $context);
$auth->hasRole($uid, '编辑', $context);
```

不要跨请求共享 `AuthContext`。详见 [权限判断](https://initearth.github.io/think-auth/guide/check)。

## 认证中间件

别名 `auth` 由服务注册；更推荐直接使用类名：

```php
use Initearth\ThinkAuth\adapter\think\AuthCheck;

Route::group('admin', function () {
    Route::get('user/index', 'admin/user/index');
})->middleware(AuthCheck::class);
```

全局中间件：

```php
// app/middleware.php
return [
    \Initearth\ThinkAuth\adapter\think\AuthCheck::class,
];
```

中间件不会从请求参数读取用户 ID。推荐从可信登录态返回：

```php
'middleware' => [
    'user_id' => static fn (\think\Request $request): int => (int) $request->uid,
],
```

多应用与白名单：

```php
'middleware' => [
    'apps'        => ['admin', 'backend'],
    'fail_closed' => true,
    'allow'       => ['user/login', 'index/*'],
],
```

自定义拒绝响应：

```php
'middleware' => [
    'deny' => static fn (\think\Request $request) =>
        \think\Response::create('Forbidden', 'html', 403),
],
```

详见 [认证中间件](https://initearth.github.io/think-auth/guide/middleware)。

## 权限模型与数据表

认证按规则进行：

1. 在 `auth_rule` 中定义规则，例如 `user/edit`。
2. 在 `auth_role` 中创建角色。
3. 通过 `auth_role_rule` 给角色分配规则。
4. 通过 `auth_role_user` 给用户分配角色。

一个用户可以属于多个角色，任意角色拥有目标规则即通过。角色关系是扁平的，不支持角色继承。

`php think auth:install` 按当前数据库连接前缀创建以下表：

| 表 | 说明 |
| --- | --- |
| `auth_user` | 默认用户表，`id` 主键，`mobile` / `email` 可空且唯一，`score` 等字段供条件规则使用 |
| `auth_rule` | 规则表，`name` 唯一，`status = 1` 有效，`condition` 保存条件表达式 |
| `auth_role` | 角色表，`status = 1` 有效 |
| `auth_role_user` | 用户与角色关系表，`(user_id, role_id)` 唯一 |
| `auth_role_rule` | 角色与规则关系表，`(rule_id, role_id)` 主键 |

默认 `auth_user` 由 `auth:install` 创建；已有用户系统可把 `auth_user`、`auth_user_pk` 改成现有表和主键。删除用户时调用：

```php
$auth->deleteUserData($uid); // 删除角色关联并清理缓存
```

详见 [权限模型与数据表](https://initearth.github.io/think-auth/guide/model)。

## 条件规则与 URL 参数

`auth_rule.condition` 可按用户表字段限制规则生效范围，字段用花括号包裹：

| 规则名 | 条件 |
| --- | --- |
| `grade1` | `{score}<100` |
| `grade2` | `{score}>=100 and {score}<200` |
| `grade3` | `{score}>=200` |

支持比较运算符、`and` / `or`、括号分组、字符串与布尔/null 字面量。条件表达式不会执行 PHP 代码，无法识别的表达式判定为不通过。详见 [条件规则](https://initearth.github.io/think-auth/guide/conditions)。

规则名带查询参数时，`CheckMode::Url`（默认）会校验当前请求的 GET 参数：

```text
user/index?type=admin
```

只有请求包含 `type = admin` 时通过。POST 与路由参数不参与校验。详见 [URL 参数认证](https://initearth.github.io/think-auth/guide/url-params)。

## 缓存

`auth_type = 2` 时启用规则缓存：

- 规则列表键：`<auth_cache_prefix>_auth_list_<uid>:<type>`
- 键索引：`<auth_cache_prefix>_auth_keys_<uid>`

权限变更后必须清理缓存：

```php
use Initearth\ThinkAuth\enum\AuthType;

$auth->clearCache($uid);                   // 清理该用户所有分组
$auth->clearCache($uid, AuthType::Cached); // 只清理 auth_type = 2 分组
```

多应用或共用缓存时，请为各应用设置不同的 `auth_cache_prefix`，并设置非零 `auth_cache_ttl`。详见 [缓存](https://initearth.github.io/think-auth/guide/cache)。

## 统一响应与错误码

`think-auth` 直接依赖 `initearth/think-response ^9.0` 与 `initearth/think-enums ^2.0`，默认拒绝响应由 `think-response` 渲染为 `AuthErrorCode::Forbidden`（`403000`）统一业务响应，无需再绑定适配器。仍可通过 `ResponseFactory` 契约覆盖实现。

这是破坏性变更：默认拒绝响应不再是 HTML 文本。详见 [统一响应与错误码](https://initearth.github.io/think-auth/guide/response-integration)。

## 命令行

| 命令 | 说明 |
| --- | --- |
| `php think vendor:publish` | 发布 `config/auth.php` |
| `php think vendor:publish --force` | 覆盖已有配置 |
| `php think auth:install` | 创建认证数据表，已存在的表不会重建 |
| `php think auth:config` | 快捷发布配置 |
| `php think auth:config --force` | 快捷覆盖配置 |

## 替换实现

扩展通过容器契约解耦，可在宿主服务中覆盖任意绑定：

```php
use Initearth\ThinkAuth\contract\AuthCache;
use Initearth\ThinkAuth\contract\ResponseFactory;
use Initearth\ThinkAuth\contract\RuleSource;

$this->app->bind(RuleSource::class, MyRuleSource::class);
$this->app->bind(AuthCache::class, MyAuthCache::class);
$this->app->bind(ResponseFactory::class, MyResponseFactory::class);
```

| 契约 | 职责 |
| --- | --- |
| `RuleSource` | 角色 ID、角色记录、启用规则、用户字段、删除用户关联 |
| `AuthCache` | 规则列表、键索引、标量值、缓存删除 |
| `ResponseFactory` | 创建拒绝响应 |

详见 [API 参考](https://initearth.github.io/think-auth/api/)。

## 架构

```text
src/
├── Auth.php                   主认证服务
├── Service.php                ThinkPHP 服务注册
├── config.php                 默认配置
├── adapter/think/             ThinkPHP 适配层：Cache / Response / AuthCheck
├── auth/                      AuthContext / ConditionParser / RuleRepository
├── command/                   auth:config / auth:install
├── config/                    AuthConfig / MiddlewareConfig
├── contract/                  AuthCache / RuleSource / ResponseFactory / ResponseCode
├── database/auth.sql
├── enum/                      AuthType / CheckMode / RuleRelation / AppDecision / AuthErrorCode
├── facade/Auth.php
├── model/
└── value/
```

- `Auth` 无状态，业务不依赖全局助手或静态服务。
- `AuthContext` 显式持有请求级缓存，适合常驻 worker。
- `AuthConfig`、`MiddlewareConfig` 在构造时完成类型归一化。
- `RuleName`、`RoleSet` 为不可变值对象。
- `ConditionParser` 为纯函数式解析器。

## 测试

```bash
composer validate --strict
composer qa                 # PHPStan + Pest
composer test               # 全部 Pest 测试
composer test:unit          # tests/auth
composer test:structure     # tests/structure
composer test:integration   # tests/integration
composer phpstan
```

CI 在 PHP 8.4 上执行 Composer 校验、PHPStan Level 9 与 Pest；推送 `v*` tag 时还会构建并发布文档站。

## 许可证

Apache-2.0
