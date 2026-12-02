# think-auth

ThinkPHP 8 的 RBAC 授权扩展。规则、角色、用户三层模型，支持控制器/方法、接口、按钮级权限、条件规则与 URL 参数校验。

认证身份来自 `initearth/think-jwt`，枚举语义来自 `initearth/think-enum`，HTTP 输出统一由 `initearth/think-response` 渲染。

## 环境要求

- PHP `^8.4`
- `topthink/framework` `^8.1`
- `ext-json`
- MySQL 8+（建表语句使用 MySQL 语法，外键补充依赖 `information_schema`）

## 安装

```bash
composer require initearth/think-auth
php think service:discover
php think vendor:publish
php think jwt:secret
php think auth:install
```

- `service:discover`：刷新 ThinkPHP 服务发现缓存。
- `vendor:publish`：发布 `config/auth.php`、`config/jwt.php`、`config/response.php` 等配置。
- `jwt:secret`：生成 `JWT_SECRET` 并写入 `.env`。
- `auth:install`：创建认证数据表，重复执行安全。

## 核心链路

```text
HTTP Request
  → JwtAuth
      → think-jwt Authenticate
      → AuthCheck
          → JwtIdentityResolver
          → Auth::check()
          → think-response Response
  → JSON
```

`think-auth` 只负责 RBAC 判定。Token 签发、刷新、验签与注销由 `think-jwt` 负责；响应结构与异常渲染由 `think-response` 负责。

## 目录结构

```text
src/
├── Enum/                  # 业务枚举，接入 think-enum
├── Value/                 # RuleName / RoleSet
├── Contract/              # AuthCache / RuleSource / IdentityResolver
├── Config/                # AuthConfig / MiddlewareConfig
├── Domain/                # Auth / AuthContext / ConditionParser
├── Repository/            # RuleRepository
├── Adapter/
│   ├── Cache/             # ThinkAuthCache
│   ├── Jwt/               # JwtIdentityResolver
│   └── Think/
│       ├── Service.php
│       ├── Middleware/    # AuthCheck / JwtAuth
│       ├── Command/       # auth:config / auth:install
│       └── Model/         # ThinkPHP ORM 模型
├── Facade/
│   └── Auth.php
└── config.php
```

命名空间统一为 `Initearth\ThinkAuth\`。

## 数据表

| 表 | 说明 |
| --- | --- |
| `auth_rule` | 规则表，`name` 唯一，`status = 1` 有效 |
| `auth_role` | 角色表，`status = 1` 有效 |
| `auth_role_user` | 用户与角色关系表，`(user_id, role_id)` 唯一 |
| `auth_role_rule` | 角色与规则关系表，`(rule_id, role_id)` 主键 |

用户表由宿主应用管理。删除用户时调用：

```php
$auth->deleteUserData($uid);
```

## 配置

发布后的 `config/auth.php`：

```php
<?php

declare(strict_types=1);

use Initearth\ThinkAuth\Adapter\Jwt\JwtIdentityResolver;

return [
    'auth_on'           => 1,
    'auth_type'         => 1,
    'auth_user'         => 'member',
    'auth_user_pk'      => 'id',
    'auth_super_admins' => [],
    'auth_cache_prefix' => '',
    'auth_cache_ttl'    => 0,

    'middleware' => [
        'apps'                      => [],
        'fail_closed'               => true,
        'allow'                     => [],
        'identity'                  => JwtIdentityResolver::class,
        'identity_claim'            => 'user_id',
        'identity_subject_fallback' => false,
        'rule'                      => null,
        'deny'                      => null,
    ],
];
```

| 配置项 | 默认值 | 说明 |
| --- | --- | --- |
| `auth_on` | `1` | 总开关。`0` 时 `check()` 返回 `true` |
| `auth_type` | `1` | `1` 实时查询；`2` 查询后写入缓存 |
| `auth_user` | `member` | 用户表名（不含前缀），用于解析 `{字段}` 条件 |
| `auth_user_pk` | `id` | 用户表主键字段 |
| `auth_super_admins` | `[]` | 超级管理员 UID 列表 |
| `auth_cache_prefix` | `''` | 缓存键前缀，多应用/多租户应分别设置 |
| `auth_cache_ttl` | `0` | 缓存秒数，`0` 使用驱动默认策略 |
| `middleware.apps` | `[]` | 只鉴权指定应用；留空或 `['*']` 表示全部应用 |
| `middleware.fail_closed` | `true` | 配置了 `apps` 但无法解析应用名时是否拒绝 |
| `middleware.allow` | `[]` | 白名单，支持完整匹配、前缀通配和 `*` |
| `middleware.identity` | `JwtIdentityResolver::class` | 用户 ID 解析器 |
| `middleware.identity_claim` | `user_id` | JWT claims 中的 uid 字段 |
| `middleware.identity_subject_fallback` | `false` | 是否允许 `subject` 作为数字 uid |
| `middleware.rule` | `null` | 规则名生成闭包 |
| `middleware.deny` | `null` | 自定义拒绝响应闭包 |

## 使用认证服务

推荐构造器注入：

```php
use Initearth\ThinkAuth\Domain\Auth;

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

门面入口：

```php
use Initearth\ThinkAuth\Facade\Auth as AuthFacade;

AuthFacade::check('user/index', 1);
AuthFacade::roleIds(1);
```

门面只做容器转发。

### 权限判断

```php
use Initearth\ThinkAuth\Enum\AuthType;
use Initearth\ThinkAuth\Enum\CheckMode;
use Initearth\ThinkAuth\Enum\RuleRelation;

$auth->check('user/index', $uid);

$auth->check('user/add,user/edit', $uid);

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
    AuthType $type = AuthType::Realtime,
    CheckMode $mode = CheckMode::Url,
    RuleRelation $relation = RuleRelation::Any,
    ?AuthContext $context = null
): bool
```

- `CheckMode::Url`：同时校验规则名和 GET 参数。
- `CheckMode::Node`：只校验规则名。
- `RuleRelation::Any` / `RuleRelation::All`：任一规则 / 全部规则。
- `AuthType`：用于区分缓存分组；是否启用缓存由 `auth_type` 配置决定。

### 查询规则与角色

```php
$rules   = $auth->rules($uid);
$records = $auth->roleRecords($uid);
$roleIds = $auth->roleIds($uid);

$auth->hasRole($uid, 2);
$auth->hasRole($uid, '编辑');
$auth->hasAnyRole($uid, [2, 3]);
$auth->hasAllRoles($uid, [2, 3]);
```

值对象：

```php
use Initearth\ThinkAuth\Value\RoleSet;

$auth->hasAllRoles($uid, new RoleSet([2, '编辑']));
```

### 请求级上下文

```php
use Initearth\ThinkAuth\Domain\AuthContext;

$context = new AuthContext();

$auth->check('user/index', $uid, context: $context);
$auth->check('user/edit', $uid, context: $context);
$auth->hasRole($uid, '编辑', $context);
```

不要跨请求共享 `AuthContext`。

## JWT 身份解析

`JwtIdentityResolver` 从 `think-jwt` 写入的 `$request->jwtClaims` 与 `$request->auth` 中读取 uid：

- 仅接受 Access Token
- 优先读取 `data['user_id']`
- 可选通过 `subject` 回退
- 不读取请求参数

宿主签发 Token 时写入 uid：

```php
$result = $jwt->issue((string) $uid, ['user_id' => $uid]);

return $renderer->render($result);
```

自定义身份来源：

```php
use Initearth\ThinkAuth\Contract\IdentityResolver;

final class MyIdentityResolver implements IdentityResolver
{
    public function resolve(\think\Request $request): int
    {
        return (int) $request->uid;
    }
}
```

配置：

```php
'middleware' => [
    'identity' => MyIdentityResolver::class,
],
```

## 认证中间件

别名：

| 别名 | 类 |
| --- | --- |
| `auth` | `AuthCheck` |
| `auth.jwt` | `JwtAuth` |

全局接入 JWT + RBAC：

```php
// app/middleware.php
return [
    \Initearth\ThinkAuth\Adapter\Think\Middleware\JwtAuth::class,
];
```

单独使用 RBAC：

```php
return [
    \Initearth\ThinkAuth\Adapter\Think\Middleware\AuthCheck::class,
];
```

路由接入：

```php
use think\facade\Route;

Route::group('admin', function () {
    Route::get('user/index', 'admin/user/index');
})->middleware('auth.jwt');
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

- `apps` 为空或 `['*']` 时所有应用都鉴权。
- 应用名依次取自 `Request::app` 与 `Http::getName()`，比较时忽略大小写。
- 配置了 `apps` 但无法解析应用名时，`fail_closed = true` 拒绝。
- `allow` 支持完整匹配、前缀通配和 `*`。

### 自定义拒绝响应

```php
'middleware' => [
    'deny' => static fn (\think\Request $request) =>
        \think\Response::create('Forbidden', 'html', 403),
],
```

标准拒绝响应由 `think-response` 渲染：

```json
{
  "status": "error",
  "code": 403001,
  "message": "没有访问权限",
  "data": {},
  "error": {}
}
```

身份缺失时返回 `401101`。

## 枚举

所有业务枚举接入 `think-enum`：

- `AuthType`
- `CheckMode`
- `RuleRelation`
- `AppDecision`
- `AuthErrorCode`

能力：

```php
AuthType::values();
AuthType::names();
AuthType::tryFromValue(2);
AuthType::tryFromName('Cached');
AuthType::fromConfig('cached');
AuthType::Realtime->describe($descriptions);
AuthErrorCode::Forbidden->responseDescription($descriptions);
```

业务码文案已内置在枚举的 `defaultMessages()` 中。需要覆盖时，在宿主应用开启 `lang.allow_group`，并在 `app/lang/zh-cn/enums.php` 中按 `EnumTranslationKey` 规则配置：

```php
// app/lang/zh-cn/enums.php
return [
    'enums' => [
        \Initearth\ThinkAuth\Enum\AuthErrorCode::class . '.i:403001' => '没有访问权限',
    ],
];
```

## 权限模型

1. 在 `auth_rule` 中定义规则，例如 `user/edit`。
2. 在 `auth_role` 中创建角色。
3. 通过 `auth_role_rule` 给角色分配规则。
4. 通过 `auth_role_user` 给用户分配角色。

一个用户可以属于多个角色，任意角色拥有目标规则即通过。角色关系是扁平的，不支持角色继承。

`auth_super_admins` 中的 UID 会跳过 `check()` 的规则查询。

## 条件规则

`auth_rule.condition` 可按用户表字段限制规则生效范围：

| 规则名 | 条件 |
| --- | --- |
| `grade1` | `{score}<100` |
| `grade2` | `{score}>=100 and {score}<200` |
| `grade3` | `{score}>=200` |

支持：

- 运算符：`>`、`>=`、`<`、`<=`、`=`、`==`、`!=`、`<>`
- `and`、`or` 组合，`and` 优先级高于 `or`
- 括号分组
- 数字、单/双引号字符串、`true`、`false`、`null`
- 字符串中的 `and` / `or`，转义使用 `\'` 或 `\"`
- `{字段}` 单独使用时，表示字段非 null 且非空字符串

无法识别的表达式判定为不通过。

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

权限变更后清理缓存：

```php
$auth->clearCache($uid);
$auth->clearCache($uid, AuthType::Cached);
```

## 命令行

| 命令 | 说明 |
| --- | --- |
| `php think vendor:publish` | 发布全部配置 |
| `php think jwt:secret` | 生成 JWT 密钥 |
| `php think auth:install` | 创建认证数据表 |
| `php think auth:config` | 快捷发布 `config/auth.php` |
| `php think auth:config --force` | 覆盖已有配置 |

## 可替换契约

| 契约 | 职责 |
| --- | --- |
| `RuleSource` | 角色 ID、角色记录、启用规则、用户字段、删除用户关联 |
| `AuthCache` | 规则列表、键索引、标量值、缓存删除 |
| `IdentityResolver` | 从请求中解析可信用户 ID |

```php
$this->app->bind(RuleSource::class, MyRuleSource::class);
$this->app->bind(AuthCache::class, MyAuthCache::class);
$this->app->bind(IdentityResolver::class, MyIdentityResolver::class);
```

## 测试

```bash
composer validate --strict --no-check-publish
composer analyse
composer test
composer test:unit
composer test:integration
```

CI 在 PHP 8.4 上执行 Composer 校验、PHPStan Level 9 与 Pest，并安装 `openssl` / `sodium`。

## 许可证

Apache-2.0
