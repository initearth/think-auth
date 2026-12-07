# think-auth

ThinkPHP 8 的 RBAC 权限认证扩展。规则、角色、用户三层模型，支持控制器/方法、接口、按钮级权限，以及基于用户字段的条件规则和 URL 参数校验。

## 环境要求

- PHP `^8.4`
- PDO 扩展及目标数据库驱动（MySQL 为 `pdo_mysql`）
- `topthink/framework` `^8.1`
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
- `auth:install`：创建四张认证表，重复执行安全，已存在的表不会被重建。

也可以只发布配置或只安装数据表：

```bash
php think vendor:publish --force
php think auth:install
```

> 安装扩展不会自动建表。调用任何认证接口前，请先执行 `php think auth:install`。

## 数据表

命令会按当前数据库连接前缀创建以下表：

| 表 | 说明 |
| --- | --- |
| `auth_rule` | 规则表，`name` 唯一，`status = 1` 有效，`condition` 保存条件表达式 |
| `auth_role` | 角色表，`status = 1` 有效 |
| `auth_role_user` | 用户与角色关系表，`(user_id, role_id)` 唯一 |
| `auth_role_rule` | 角色与规则关系表，`(rule_id, role_id)` 主键 |

用户表由宿主应用管理。删除用户时调用：

```php
$auth->deleteUserData($uid); // 删除角色关联并清理缓存
```

## 配置文件

发布后的配置文件位于 `config/auth.php`：

```php
<?php

declare(strict_types=1);

return [
    'auth_on'           => 1,
    'auth_type'         => 1,
    'auth_user'         => 'member',
    'auth_user_pk'      => 'id',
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
| `auth_user` | `member` | 用户表名（不含前缀），用于解析 `{字段}` 条件 |
| `auth_user_pk` | `id` | 用户表主键字段，用于按 uid 读取用户数据 |
| `auth_super_admins` | `[]` | 超级管理员 UID 列表，直接通过 `check()` |
| `auth_cache_prefix` | `''` | 缓存键前缀，多应用/多租户应分别设置 |
| `auth_cache_ttl` | `0` | 缓存秒数，`0` 使用缓存驱动默认策略 |
| `middleware.apps` | `[]` | 只鉴权指定应用；留空或 `['*']` 表示全部应用 |
| `middleware.fail_closed` | `true` | 配置了 `apps` 但无法解析应用名时，是否拒绝访问 |
| `middleware.allow` | `[]` | 白名单，支持完整匹配、前缀通配和 `*` |
| `middleware.user_id` | `'uid'` | 用户 ID 来源：闭包从可信登录态返回；字符串作为缓存键名 |
| `middleware.rule` | `null` | 规则名生成闭包 |
| `middleware.deny` | `null` | 未授权响应闭包 |

## 使用认证服务

推荐显式注入 `Initearth\ThinkAuth\Auth`。服务本身无状态，可安全注入长生命周期对象。

```php
use Initearth\ThinkAuth\Auth;

final class SomeService
{
    public function __construct(private readonly Auth $auth)
    {
    }

    public function run(int $uid): bool
    {
        return $this->auth->check('user/index', $uid);
    }
}
```

如果项目使用 ThinkPHP 门面，也可以选择：

```php
use Initearth\ThinkAuth\facade\Auth as AuthFacade;

AuthFacade::check('user/index', 1);
AuthFacade::roleIds(1);
```

门面仅做容器转发；实例仍由 ThinkPHP 容器解析。

### 权限判断

```php
use Initearth\ThinkAuth\enum\AuthType;
use Initearth\ThinkAuth\enum\CheckMode;
use Initearth\ThinkAuth\enum\RuleRelation;

$auth->check('user/index', $uid);

$auth->check('user/add,user/edit', $uid); // 满足其一

$auth->check(
    ['user/add', 'user/edit'],
    $uid,
    AuthType::Realtime,
    CheckMode::Url,
    RuleRelation::All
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

- `CheckMode::Url`：同时校验规则名和 GET 参数。
- `CheckMode::Node`：只校验规则名。
- `RuleRelation::Any` / `RuleRelation::All`：任一规则 / 全部规则。
- `AuthType`：指定缓存分组；不传时跟随 `auth_type` 配置，是否启用缓存也由该配置决定。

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

`AuthContext` 保存单次请求内的规则、索引和用户数据缓存。默认每次 `check()` 都会创建独立上下文；同一请求多次校验时显式复用：

```php
use Initearth\ThinkAuth\auth\AuthContext;

$context = new AuthContext();

$auth->check('user/index', $uid, context: $context);
$auth->check('user/edit', $uid, context: $context);
$auth->hasRole($uid, '编辑', $context);
```

不要跨请求共享 `AuthContext`。

## 认证中间件

中间件类为 `Initearth\ThinkAuth\adapter\think\AuthCheck`，服务注册时会绑定别名 `auth`。

```php
use think\facade\Route;

Route::group('admin', function () {
    Route::get('user/index', 'admin/user/index');
})->middleware('auth');
```

更推荐直接使用类名：

```php
use Initearth\ThinkAuth\adapter\think\AuthCheck;
use think\facade\Route;

Route::get('user/index', 'admin/user/index')
    ->middleware(AuthCheck::class);
```

全局中间件：

```php
// app/middleware.php
return [
    \Initearth\ThinkAuth\adapter\think\AuthCheck::class,
];
```

按路由排除：

```php
Route::get('site/index', 'site/index')
    ->withoutMiddleware([AuthCheck::class]);
```

### 用户 ID 来源

中间件不会从请求参数读取用户 ID。推荐从可信登录态返回：

```php
'middleware' => [
    'user_id' => static fn (\think\Request $request): int => (int) $request->uid,
],
```

也可以传缓存键名，由 `AuthCache::value()` 读取：

```php
'middleware' => [
    'user_id' => 'login_uid',
],
```

### 自定义规则名

默认规则名为 `{控制器}/{方法}`。ThinkPHP 8.1 的多级控制器会反映在规则名中；如需固定短名：

```php
'middleware' => [
    'rule' => static fn (\think\Request $request): string =>
        $request->controller(base: true) . '/' . $request->action(),
],
```

### 白名单与多应用

```php
'middleware' => [
    'apps'        => ['admin', 'backend'],
    'fail_closed' => true,
    'allow'       => ['user/login', 'index/*'],
],
```

- `apps` 为空或 `['*']` 时所有应用都鉴权；配置后只鉴权列表中的应用。
- 应用名依次取自 `Request::app` 与 `Http::getName()`，比较时忽略大小写。
- 配置了 `apps` 但无法解析应用名时，`fail_closed = true` 拒绝，`false` 放行。
- `allow` 支持完整匹配、前缀通配和 `*`。

### 自定义拒绝响应

```php
'middleware' => [
    'deny' => static fn (\think\Request $request) =>
        \think\Response::create('Forbidden', 'html', 403),
],
```

未配置时返回 `403 未授权访问`。

## 权限模型

认证按规则进行：

1. 在 `auth_rule` 中定义规则，例如 `user/edit`。
2. 在 `auth_role` 中创建角色。
3. 通过 `auth_role_rule` 给角色分配规则。
4. 通过 `auth_role_user` 给用户分配角色。

一个用户可以属于多个角色，任意角色拥有目标规则即通过。角色关系是扁平的，不支持角色继承。

`auth_super_admins` 中的 UID 会跳过 `check()` 的规则查询。`rules()`、`roleIds()` 与角色判断仍按实际分配的数据返回。

## 条件规则

`auth_rule.condition` 可按用户表字段限制规则生效范围，字段用花括号包裹。

| 规则名 | 条件 |
| --- | --- |
| `grade1` | `{score}<100` |
| `grade2` | `{score}>=100 and {score}<200` |
| `grade3` | `{score}>=200` |

支持：

- 比较运算符：`>`、`>=`、`<`、`<=`、`=`、`==`、`!=`、`<>`
- `and`、`or` 组合，`and` 优先级高于 `or`
- 括号分组，例如 `{a}=1 and ({b}=2 or {c}=3)`
- 数字、单/双引号字符串、`true`、`false`、`null`
- 字符串中的 `and` / `or`，转义使用 `\'` 或 `\"`
- `{字段}` 单独使用时，表示字段非 null 且非空字符串

相等比较按类型处理：`null` 只等于 `null`，布尔只等于布尔，数值与数值字符串按数值比较。条件表达式不会执行 PHP 代码，无法识别的表达式判定为不通过。

## URL 参数认证

规则名带查询参数时，`CheckMode::Url` 会校验当前请求的 GET 参数：

```text
user/index?type=admin
```

只有请求同时包含 `type = admin` 时通过。POST 与路由参数不参与校验。规则名、参数名和字符串参数值统一按小写比较。

## 缓存

`auth_type = 2` 时启用规则缓存：

- 规则列表键：`<auth_cache_prefix>_auth_list_<uid>:<type>`
- 键索引：`<auth_cache_prefix>_auth_keys_<uid>`

权限变更后必须清理缓存：

```php
$auth->clearCache($uid);                   // 清理该用户所有分组
$auth->clearCache($uid, AuthType::Cached); // 只清理 auth_type = 2 分组
```

多应用或共用缓存时，请为各应用设置不同的 `auth_cache_prefix`，并设置非零 `auth_cache_ttl` 作为失效兜底。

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

可替换契约：

| 契约 | 职责 |
| --- | --- |
| `RuleSource` | 角色 ID、角色记录、启用规则、用户字段、删除用户关联 |
| `AuthCache` | 规则列表、键索引、标量值、缓存删除 |
| `ResponseFactory` | 创建拒绝响应 |

### 接入 think-response（可选）

项目已使用 `think-response` 时，可把拒绝响应接入统一业务码与枚举文案，无需修改 `think-auth` 的依赖：

```php
use Initearth\ThinkAuth\adapter\thinkresponse\ResponseFactory as ThinkResponseFactory;
use Initearth\ThinkAuth\contract\ResponseFactory;

$this->app->bind(ResponseFactory::class, ThinkResponseFactory::class);
```

适配器使用 `ResponseCode::FORBIDDEN`（`403000`）调用 `Initearth\ThinkResponse\Response::error()`。宿主需自行安装 `think-response ^9.0` 并注册其服务；未安装时不要绑定该适配器。详见 [统一响应集成](docs/guide/response-integration.md)。

## 架构

目录与命名参考 `topthink/think-orm`：根级主类使用 PascalCase，子系统使用小写目录，契约、枚举与值对象分层存放。

```text
src/
├── Auth.php                  主认证服务
├── Service.php               ThinkPHP 服务注册
├── config.php                默认配置
├── adapter/think/            ThinkPHP 适配层：Cache / Response / AuthCheck
├── adapter/thinkresponse/    可选：think-response 拒绝响应桥接
├── auth/                     AuthContext / ConditionParser / RuleRepository
├── command/                  auth:config / auth:install
├── config/                   AuthConfig / MiddlewareConfig
├── contract/                 AuthCache / RuleSource / ResponseFactory
├── database/auth.sql
├── enum/
├── facade/Auth.php
├── model/
└── value/
```

- `Auth` 无状态，业务不依赖全局助手或静态服务。
- `AuthContext` 显式持有请求级缓存，适合 Think-Swoole 常驻 worker。
- `AuthConfig`、`MiddlewareConfig` 在构造时完成类型归一化。
- `RuleName`、`RoleSet` 为不可变值对象。
- `ConditionParser` 为纯函数式解析器。
- 门面 `Initearth\ThinkAuth\facade\Auth` 可选，仅做容器转发。

## 测试

```bash
composer validate --strict
composer qa              # PHPStan + Pest
composer test            # 全部 Pest 测试
composer test:unit       # tests/auth
composer test:structure  # tests/structure
composer test:integration  # tests/integration
composer phpstan
```

CI 在 PHP 8.4 上执行 Composer 校验、PHPStan Level 9 与 Pest。

## 许可证

Apache-2.0
