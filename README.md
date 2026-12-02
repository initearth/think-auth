# think-auth

ThinkPHP 8 的 RBAC 权限认证扩展。基于「规则 → 角色 → 用户」三层模型，支持控制器/方法、接口、按钮级权限，并可按用户表字段配置条件规则。

## 环境要求

- PHP >= 8.4
- ThinkPHP >= 8.1
- 数据表默认使用 MySQL 语法；关系表外键的幂等补充依赖 MySQL `information_schema`，其他数据库由建表语句本身保证

> 架构约束：业务实现无全局助手、无静态门面、无 `mixed`；可选门面 `Initearth\auth\facade\Auth` 仅做容器转发。认证服务本身完全无状态，请求级缓存通过显式传入的 `AuthContext` 管理，可在 Think-Swoole 常驻 worker 中安全复用。

## 安装

```bash
composer require initearth/think-auth
```

服务与配置通过 `extra.think.services` 自动注册。若未生效，可执行：

```bash
php think service:discover
php think vendor:publish
```

> Composer 安装与应用启动都**不会自动创建数据表**。必须先执行 `php think auth:install`，再调用认证接口。

## 快速上手

### 1. 发布配置（可选）

```bash
php think auth:config
```

覆盖已有配置：

```bash
php think auth:config --force
```

### 2. 创建数据表

```bash
php think auth:install
```

命令会创建四张表，表名自动拼接数据库配置中的前缀：

| 表名 | 说明 |
| --- | --- |
| `auth_rule` | 规则表，`name` 唯一标识，`status=1` 有效，`condition` 为条件表达式 |
| `auth_role` | 角色表 |
| `auth_role_user` | 用户与角色关系表 |
| `auth_role_rule` | 角色与规则关系表 |

关系表配置了 `ON DELETE CASCADE`：删除角色或规则时，关联记录由数据库级联清理；模型删除钩子也会清理关联记录，以兼容未建立外键的旧表。重复执行 `auth:install` 是安全的，已存在的表不会重建，缺失的外键会被幂等补充。

用户表不由本包管理，也未设置外键。删除用户时可调用：

```php
use Initearth\auth\service\Auth;

$auth->deleteUserData($uid); // 删除关联记录并同步清理缓存
```

### 3. 分配权限并判断

例如给用户 `1` 分配「用户列表」权限：

```sql
INSERT INTO auth_rule (name, title, status) VALUES ('user/index', '用户列表', 1);
INSERT INTO auth_role (title, status) VALUES ('内容管理员', 1);
INSERT INTO auth_role_rule (role_id, rule_id) VALUES (1, 1);
INSERT INTO auth_role_user (user_id, role_id) VALUES (1, 1);
```

从容器注入 `Auth` 服务后判断（服务无状态，可安全注入长生命周期对象）：

```php
use Initearth\auth\service\Auth;

if ($this->auth->check('user/index', 1)) {
    // 有权限
}
```

## 配置

配置文件位于 `config/auth.php`。

| 配置项 | 默认值 | 说明 |
| --- | --- | --- |
| `auth_on` | `1` | 总开关。`0` 时 `check()` 一律返回 `true` |
| `auth_type` | `1` | `1` 实时认证；`2` 首次查询后将规则列表写入 Cache |
| `auth_user` | `member` | 用户表名（不含前缀），用于解析 `{字段}` 条件 |
| `auth_user_pk` | `id` | 用户表主键字段名，按 uid 读取用户数据时使用 |
| `auth_super_admins` | `[]` | 超级管理员 UID 列表，直接通过 `check()` |
| `auth_cache_prefix` | `''` | 鉴权缓存键前缀，多应用/多租户设为不同值避免串号 |
| `auth_cache_ttl` | `0` | 缓存有效期（秒），`0` 用驱动默认策略；建议设正数 |
| `middleware.apps` | `[]` | 只鉴权指定应用，留空或 `['*']` 表示全部应用 |
| `middleware.fail_closed` | `true` | 配置了 `apps` 但无法解析应用名时：`true` 拒绝，`false` 放行 |
| `middleware.allow` | `[]` | 白名单规则，支持完整匹配与前缀通配，如 `user/login`、`user/*` |
| `middleware.user_id` | `'uid'` | 用户 ID 来源：闭包从可信来源返回（推荐）；字符串作为 Cache 键名 |
| `middleware.rule` | `null` | 规则名生成闭包，留空使用 `{控制器}/{方法}` |
| `middleware.deny` | `null` | 未授权响应闭包，留空返回 403 文本 |

## 权限检查

```php
use Initearth\auth\service\Auth;

$auth->check('user/index', 1);                                                       // 单规则
$auth->check('user/add,user/edit', 1);                                               // 默认 or，满足其一
$auth->check('user/add,user/edit', 1, AuthType::Realtime, CheckMode::Url, RuleRelation::All); // 同时满足
$auth->check(['user/add', 'user/edit'], 1);                                          // 数组形式
```

方法签名：

```php
$auth->check(
    string|array $names,
    int $uid,
    AuthType $type = AuthType::Realtime,
    CheckMode $mode = CheckMode::Url,
    RuleRelation $relation = RuleRelation::Any,
    ?AuthContext $context = null
): bool;
```

- `CheckMode::Url` 会额外校验规则名中的 GET 参数；`CheckMode::Node` 只比较规则名。
- `RuleRelation::Any` / `RuleRelation::All` 对应原来的 `or` / `and`。
- `AuthType` 只用于区分缓存分组，不影响认证结果；是否启用缓存由 `auth_type` 配置决定。
- `$context` 为可选的请求级 `AuthContext`。中间件每次 `handle()` 自动创建；同一请求内多次校验可复用同一个实例。

### 查询规则与角色

```php
$rules   = $auth->rules(1);        // list<string>
$records = $auth->roleRecords(1);  // list<array<string, 标量>>
$roleIds = $auth->roleIds(1);      // list<int>

$auth->hasRole(1, 2);            // 是否拥有角色 ID 2
$auth->hasRole(1, '编辑');        // 是否拥有名为「编辑」的角色
$auth->hasAnyRole(1, [2, 3]);     // 拥有其中任意一个
$auth->hasAllRoles(1, [2, 3]);    // 是否同时拥有全部
$auth->hasAnyRole(1, new RoleSet([2, 3])); // 也可传值对象
```

> `roles()` 已标记 `#[\Deprecated]`，请改用 `roleIds()` 或 `roleRecords()`。
> 包内不再提供全局函数。可选门面 `Initearth\auth\facade\Auth` 提供完整 `@method` 补全，实例由容器解析；显式依赖注入仍使用 `Initearth\auth\service\Auth`：
>
> ```php
> use Initearth\auth\facade\Auth as AuthFacade;
>
> AuthFacade::check('user/index', 1);
> AuthFacade::roleIds(1);
> ```

## 认证中间件

包内提供 `Initearth\auth\middleware\AuthCheck`，默认以 `{控制器}/{方法}` 作为规则名，从可信来源读取用户 ID，未授权返回 403。

服务已在容器中绑定该中间件，并注册别名 `auth`。可以按需选择接入方式：

**路由别名**

```php
use think\facade\Route;

Route::group('admin', function () {
    Route::get('user/index', 'admin/user/index');
})->middleware('auth');
```

**路由类名（推荐）**

```php
Route::get('user/index', 'admin/user/index')
    ->middleware(\Initearth\auth\middleware\AuthCheck::class);
```

> 别名 `auth` 依赖宿主应用的 middleware 服务；不确定时直接使用类名更稳妥。

**控制器中间件**

```php
class AdminController extends Controller
{
    protected $middleware = ['auth'];
    // 或：protected $middleware = [\Initearth\auth\middleware\AuthCheck::class];
}
```

**全局中间件**：在 `app/middleware.php` 中加入：

```php
return [
    \Initearth\auth\middleware\AuthCheck::class,
];
```

### 用户 ID 来源

中间件**不从请求参数读取用户 ID**，避免客户端伪造。推荐用闭包从登录态、网关注入属性或 JWT 解析结果返回：

```php
'middleware' => [
    'user_id' => fn ($request) => (int) $request->uid,
],
```

也可以传字符串，此时该字符串会被当作 Cache 键名读取用户 ID：

```php
'middleware' => [
    'user_id' => 'login_uid',
],
```

### 白名单与多应用

```php
'middleware' => [
    'apps'        => ['admin', 'backend'], // 只鉴权这些应用
    'fail_closed' => true,
    'allow'       => ['user/login', 'index/*'],
    'user_id'     => fn ($request) => (int) $request->uid,
    'rule'        => null,
    'deny'        => null,
],
```

- `apps` 留空或 `['*']` 时所有应用都鉴权；配置列表后只鉴权列表中的应用，其余放行（大小写不敏感）。
- 应用名依次从 `Request::app`（多应用包写入）和 `Http::getName()` 获取。
- 配置了 `apps` 但无法解析应用名时，默认拒绝访问；如确需放行，设置 `fail_closed = false`。
- `allow` 支持完整匹配与前缀通配，`*` 表示全部放行。

### ThinkPHP 8.1+ 注意事项

- **多级控制器规则名**：8.1 起 `Request::controller()` 会包含控制器分级，默认规则名可能从 `blog/index` 变成 `admin/blog/index`。如果规则库按短名编写，请用 `middleware.rule` 闭包固定规则名；8.1 起可用 `controller(base: true)`：
  ```php
  'rule' => fn (\think\Request $request) =>
      $request->controller(base: true) . '/' . $request->action(),
  ```
- **按路由跳过鉴权**：除全局白名单外，8.1 起 `withoutMiddleware()` 可在路由上精确排除：
  ```php
  Route::group('blog', function () {
      Route::get(':id', 'blog/read')->withoutMiddleware(['auth']);
      Route::put(':id', 'blog/update');
  })->middleware('auth');
  ```
- **参数绑定**：8.1 新增 `action_bind_param`，默认只绑定 GET 与路由变量。本包的 URL 参数认证始终只读取 GET，不受该配置影响。
- **缓存容错**：建议在宿主 `config/cache.php` 中开启 `fail_delete`，避免损坏的缓存值持续影响鉴权。

## 权限模型

认证按规则进行：先定义规则，再分配给角色，最后把用户加入角色。

1. 在 `auth_rule` 中添加规则，例如 `user/edit`。
2. 在 `auth_role` 中创建角色。
3. 在 `auth_role_rule` 中关联角色与规则。
4. 在 `auth_role_user` 中关联用户与角色。

一个用户可以属于多个角色，任意一个角色拥有目标规则即通过。角色关系是扁平的，**不支持角色继承**。

`auth_super_admins` 中的 UID 会跳过规则查询直接通过 `check()`；超级管理员身份仅作用于 `check()`，`rules()` 与角色判断仍按其实际分配的数据返回。

## 条件规则

规则的 `condition` 字段可按用户表字段附加条件，字段用花括号包裹。例如用户表含 `score` 字段：

| name | condition |
| --- | --- |
| `grade1` | `{score}<100` |
| `grade2` | `{score}>=100 and {score}<200` |
| `grade3` | `{score}>=200` |

支持的语法：

- 比较运算符：`>`、`>=`、`<`、`<=`、`=`、`==`、`!=`、`<>`
- `and`、`or` 组合条件，`and` 优先级高于 `or`
- 括号分组，例如 `{a}=1 and ({b}=2 or {c}=3)`
- 值支持数字、单/双引号字符串、`true`、`false`、`null`；字符串内可用 `and`/`or`，转义用 `\'` 或 `\"`
- 仅写 `{字段}` 表示该字段非 null 且非空字符串即通过，数字 `0` 视为有值
- 相等比较类型安全：`null` 只等于 `null`，布尔只等于布尔，数值与数值字符串按数值比较

> 条件解析不执行 PHP 代码，无法识别的表达式一律判定为不通过；不支持函数调用和四则运算。

## URL 参数认证

规则名带查询参数时，认证会校验当前请求的 **GET** 参数。例如规则：

```text
user/index?type=admin
```

只有当前请求同时包含 `type=admin` 时才通过。POST 与路由参数不参与校验。规则名与参数值统一按小写比较，编写规则时直接使用小写即可。

## 缓存

只有 `auth_type = 2` 会写入 Cache：

- 规则缓存键：`<auth_cache_prefix>_auth_list_<uid>:<type>`
- 键索引：`<auth_cache_prefix>_auth_keys_<uid>`

权限变更后必须调用：

```php
$auth->clearCache($uid);                      // 清理该用户所有分组
$auth->clearCache($uid, AuthType::Cached);    // 只清理 auth_type=2 的分组
```

多应用或在共用缓存时，请为各应用设置不同的 `auth_cache_prefix`，并设置非零 `auth_cache_ttl` 作为失效兜底。

## 命令行

| 命令 | 说明 |
| --- | --- |
| `php think auth:config` | 生成 `config/auth.php` |
| `php think auth:config --force` | 覆盖已有配置 |
| `php think auth:install` | 创建认证数据表，已存在的表不会重复创建 |

## 目录结构

```text
src/
├── Service.php          容器绑定（无状态）
├── config.php           默认配置
├── enum/                Backed Enum：类型/模式/关系/决策
├── contract/            AuthCache / RuleSource / ResponseFactory 契约
├── config/              AuthConfig / MiddlewareConfig（属性钩子 + 不对称可见性）
├── value/               RuleName / RoleSet 值对象
├── cache/               AuthCache 的 ThinkPHP 实现
├── response/            ResponseFactory 的 ThinkPHP 实现
├── command/
│   ├── Config.php       发布配置命令
│   └── Install.php      创建数据表命令
├── database/
│   └── auth.sql         建表语句
├── middleware/
│   └── AuthCheck.php    认证中间件（全构造函数注入）
├── model/
│   ├── Role.php
│   ├── RoleRule.php
│   ├── RoleUser.php
│   ├── Rule.php
│   └── User.php
└── service/
    ├── Auth.php         无状态认证编排
    ├── AuthContext.php  显式请求级上下文
    ├── ConditionParser.php 纯条件解析
    └── RuleRepository.php  RBAC 数据访问

tests/
├── verify.php           自包含验证脚本（无需 vendor）
└── integration.php      ThinkPHP 真实运行时集成测试
```

## 安全建议

- 规则名称应来自后端定义或固定白名单，不要直接使用未经校验的用户输入。
- 用户 ID 必须来自可信登录态，不要读取请求参数中的用户 ID。
- 生产环境优先使用 `auth_type = 1`，权限变更即时生效；使用 `auth_type = 2` 时，权限变更后务必调用 `$auth->clearCache($uid)`。

## 验证

```bash
composer test              # 单元验证 + 真实框架集成测试
composer test:unit         # 仅自包含验证（无需 vendor）
composer test:integration  # 仅集成测试（需要先 composer install）
```

测试脚本覆盖：

- `tests/verify.php`：composer 声明、严格类型与旧式全局调用的结构性回归、枚举映射、属性钩子与不对称可见性、条件解析、参数匹配、`check()` 的 or/and 逻辑、超级管理员绕过、角色判断、缓存清理与键前缀隔离、请求级上下文隔离、中间件白名单/应用决策/用户 ID 闭包/拒绝响应。
- `tests/integration.php`：真实 `think\App` 容器自动装配、`think\Cache` 文件驱动、think-orm + SQLite 端到端鉴权、`think\Response` 拒绝响应、模型删除钩子与用户数据清理。测试使用临时目录与 SQLite 文件，结束后自动清理。

## 许可证

Apache-2.0
