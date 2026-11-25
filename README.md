# think-auth

ThinkPHP 8 权限认证扩展，基于规则（Rule）、角色（Role）、用户组关系（RoleUser、RoleRule）实现 RBAC 权限控制。支持按钮级、接口级、控制器/方法级认证，并可按用户字段设置条件规则。

## 环境要求

- PHP >= 8.0
- ThinkPHP >= 8.0

## 安装

```bash
composer require initearth/think-auth
```

安装完成后，服务与配置文件会自动注册。如果配置未生成或服务未生效，可执行：

```bash
php think service:discover
php think vendor:publish
```

> Composer 安装与应用启动阶段**不会自动创建任何数据表**。认证表只有在使用者手动执行 `php think auth:install` 后才会建立；执行前请勿调用认证接口。

## 配置

配置文件位于 `config/auth.php`，也可以执行以下命令生成：

```bash
php think auth:config
```

如果文件已存在需要覆盖，追加 `--force`：

```bash
php think auth:config --force
```

配置项说明：

| 配置项 | 默认值 | 说明 |
| --- | --- | --- |
| `auth_on` | `1` | 权限认证总开关。`1` 开启，`0` 关闭；关闭后 `check()` 一律返回 `true` |
| `auth_type` | `1` | 认证方式。`1` 实时认证，每次认证都查询数据库；`2` 登录认证，规则列表在首次查询后缓存到 Cache |
| `auth_user` | `member` | 用户表名（不含数据库前缀），用于读取用户字段并解析规则中的 `{字段}` 条件 |
| `auth_user_pk` | `id` | 用户表主键字段名，按 uid 读取用户数据时使用 |
| `auth_super_admins` | `[]` | 超级管理员 UID 列表，列表内用户直接通过 `check()`，无需分配规则 |
| `auth_cache_prefix` | `''` | 鉴权缓存键前缀，多应用/多租户设为不同值避免 uid 相同时缓存串号 |
| `auth_cache_ttl` | `0` | 鉴权缓存有效期（秒），`0` 使用缓存驱动默认策略；建议设正数作为失效兜底 |
| `middleware.apps` | `[]` | 只鉴权指定应用（多应用模式），留空或 `['*']` 表示全部应用；如 `['admin', 'backend']` |
| `middleware.fail_closed` | `true` | 配置了 `apps` 但无法解析应用名时：`true` 拒绝访问，`false` 放行 |
| `middleware.allow` | `[]` | 中间件白名单规则，支持完整匹配与前缀通配，如 `user/login`、`user/*` |
| `middleware.user_id` | `uid` | 中间件用户 ID 来源：闭包从项目可信来源返回（推荐）；字符串为 Cache 键名 |
| `middleware.rule` | `null` | 中间件规则名生成闭包，留空使用 `{控制器}/{方法}` |
| `middleware.deny` | `null` | 中间件未授权响应闭包，留空返回 403 文本 |

> 使用 `auth_type = 2` 时，鉴权规则列表会写入 Cache，无需启用 Session。权限变更后调用 `Auth::clearCache($uid)` 可清理该用户所有认证类型的缓存；传入第二个参数 `Auth::clearCache($uid, 2)` 则只清理指定分组。缓存键由 `auth_cache_prefix` 隔离，有效期由 `auth_cache_ttl` 控制；多应用或高并发场景建议设置非零 TTL，避免缓存键索引在极端并发下漏键导致权限撤销不及时生效。

## 初始化数据表

数据表不会在安装阶段自动创建，需要由使用者手动执行以下命令。命令会创建规则表、角色表及关系表，表名会自动拼接数据库配置中的前缀：

```bash
php think auth:install
```

创建的数据表：

| 表名 | 说明 |
| --- | --- |
| `auth_rule` | 权限规则表，`name` 为规则唯一标识，`status` 为 `1` 时有效，`condition` 为条件表达式 |
| `auth_role` | 权限角色表 |
| `auth_role_user` | 用户与角色关系表 |
| `auth_role_rule` | 角色与规则关系表 |

关系表通过外键关联主表，均配置 `ON DELETE CASCADE`：删除角色或规则时，对应的关系记录会被数据库级联清理。模型删除钩子也会清理关联记录，以兼容未建立外键的旧表。重复执行 `auth:install` 是安全的：已存在的表不会重建，缺失的外键会被幂等补充（依赖 MySQL 的 `information_schema`，其他数据库由建表语句保证）。

> 用户表（`auth_user`）未设置外键，因为用户表由主项目自行管理，且可能不在同一数据库。删除用户时可调用 `User::deleteAuthData($uid)` 清理 `auth_role_user` 中的关联记录并刷新该用户的鉴权缓存：
>
> ```php
> use Initearth\auth\model\User;
>
> User::deleteAuthData($uid); // 返回删除的关联记录数
> ```

## 快速开始

### 方法签名

```php
// 检查权限：$name 支持逗号分隔字符串或数组；$type 为认证类型；
// $mode 为 url 时同时校验规则中的请求参数；$relation 支持 or / and
Auth::check(string|array $name, int $uid, int $type = 1, string $mode = 'url', string $relation = 'or'): bool;

// 获取用户满足条件的全部规则
Auth::rules(int $uid, int $type = 1): array;

// 获取用户所属角色；传入 $field 时仅返回该字段
Auth::roles(int $uid, string $field = '');
```

### 权限判断

```php
use Initearth\auth\Auth;

if (Auth::check('admin/user/index', 1)) {
    // 拥有该规则权限
} else {
    // 无权限
}
```

也可以通过全局函数判断：

```php
if (auth_check('admin/user/index', 1)) {
    // 拥有该规则权限
}
```

### 多规则认证

多个规则默认按 `or` 关系认证，满足任意一个即通过：

```php
Auth::check('user/add,user/edit', 1);
```

将第五个参数 `$relation` 指定为 `and` 时，需要同时满足所有规则：

```php
Auth::check('user/add,user/edit', 1, 1, 'url', 'and');
```

规则传入数组同样有效：

```php
Auth::check(['user/add', 'user/edit'], 1);
```

### 内置认证中间件

包内提供 `Initearth\auth\middleware\AuthCheck`，默认以 `{控制器}/{方法}` 作为规则名，从项目配置的可信来源读取用户 ID，未授权返回 403。

**自动注册**：`composer.json` 通过 `extra.think.services` 声明了 `Initearth\auth\Service`，安装后 ThinkPHP 会自动加载（若未生效可执行 `php think service:discover`）。服务在容器中绑定了 `AuthCheck`，自动注入认证服务与 `auth.middleware` 配置，并注册了中间件别名 `auth`。主项目无需手动引入。

主项目可通过以下方式接入：

**路由中间件（别名）**

```php
use think\facade\Route;

Route::group('admin', function () {
    Route::get('user/index', 'admin/user/index');
})->middleware('auth');
```

**路由中间件（类名，推荐）**

```php
Route::get('user/index', 'admin/user/index')
    ->middleware(\Initearth\auth\middleware\AuthCheck::class);
```

> 别名 `auth` 依赖宿主应用的 middleware 服务可用；不确定时直接使用类名更稳妥。

**控制器中间件**

```php
class AdminController extends Controller
{
    protected $middleware = ['auth'];
    // 或：protected $middleware = [\Initearth\auth\middleware\AuthCheck::class];
}
```

**全局中间件**：在主项目 `app/middleware.php` 中加入：

```php
return [
    \Initearth\auth\middleware\AuthCheck::class,
];
```

白名单与用户来源在 `config/auth.php` 的 `middleware` 段配置。项目已有可信 uid 来源时，直接用闭包返回即可：

```php
'middleware' => [
    'apps'    => ['admin', 'backend'], // 只鉴权这些应用；留空或 ['*'] 表示全部
    'allow'   => ['user/login', 'index/*'],
    'user_id' => fn ($request) => (int) $request->uid, // 网关注入的请求属性、JWT 解析结果等
    'rule'    => null,
    'deny'    => null,
],
```

**多应用：只鉴权指定应用**

`apps` 用于限定鉴权范围。留空或 `['*']` 时所有应用都鉴权；配置列表后只鉴权列表中的应用，其余应用直接放行（大小写不敏感）。应用名依次从 `Request::app`（多应用包写入）和 `Http::getName()` 获取。若配置了列表但当前应用名无法解析，默认拒绝访问（`fail_closed = true`），避免受保护路由意外放行；若确需放行，设置 `fail_closed = false`。

Cache 只用于 `auth_type = 2` 时的鉴权规则缓存，规则键按 `<auth_cache_prefix>_auth_list_<uid>:<type>` 生成，与用户 ID 的来源无关。多应用共用缓存时请为各应用设置不同的 `auth_cache_prefix`，避免 uid 相同时权限缓存串号。如果项目没有可信的 uid 来源，`user_id` 也可以传字符串，此时该字符串会被当作 Cache 键名读取用户 ID。

> 中间件不从请求参数读取用户 ID，避免客户端伪造；请通过闭包或服务端可信存储返回登录用户 ID。

### 获取用户权限与角色

```php
use Initearth\auth\Auth;

// 用户拥有的全部规则
$rules = Auth::rules(1);

// 用户所属的角色数据
$roles = Auth::roles(1);

// 用户所属的角色 ID
$roleIds = Auth::roles(1, 'id');
```

角色判断（角色 ID 或角色名均可）：

```php
Auth::hasRole(1, 2);            // 是否拥有角色 ID 2
Auth::hasRole(1, '编辑');        // 是否拥有名为「编辑」的角色
Auth::hasAnyRole(1, [2, 3]);     // 拥有其中任意一个
Auth::hasAllRoles(1, [2, 3]);    // 是否同时拥有全部
```

对应的全局函数：

```php
get_auth_rules(1);               // 全部规则
get_auth_roles(1);               // 全部角色
get_auth_role_ids(1);            // 全部角色 ID
auth_has_role(1, 2);             // 拥有指定角色
auth_has_any_role(1, [2, 3]);    // 拥有任意一个
auth_has_all_roles(1, [2, 3]);   // 拥有全部
auth_clear_cache(1);             // 清理该用户全部认证类型的缓存
auth_clear_cache(1, 2);          // 只清理 auth_type=2 的缓存分组
```

## 权限模型

权限认证按规则进行。先定义规则，再将规则分配给角色，最后将用户加入角色：

1. 在 `auth_rule` 表中添加规则，例如 `user/edit`。
2. 在 `auth_role` 表中创建角色，例如「内容管理员」。
3. 在 `auth_role_rule` 表中关联角色与规则。
4. 在 `auth_role_user` 表中关联用户与角色。

一个用户可以属于多个角色，只要其中任意一个角色拥有目标规则，认证即通过。角色关系是扁平的，**不支持角色继承**：父角色的规则不会自动传递给子角色，需要显式分配。

在 `config/auth.php` 的 `auth_super_admins` 中列出 UID 后，这些用户会跳过规则查询直接通过 `check()`。超级管理员身份仅作用于 `check()`；`rules()` 与角色判断仍按其实际分配的规则和角色返回。

## 条件规则

规则的 `condition` 字段可根据用户表字段设置附加条件。字段使用花括号包裹，例如用户表包含 `score` 字段：

| name | condition |
| --- | --- |
| `grade1` | `{score}<100` |
| `grade2` | `{score}>=100 and {score}<200` |
| `grade3` | `{score}>=200` |

支持的语法：

- 比较运算符：`>`、`>=`、`<`、`<=`、`=`、`==`、`!=`、`<>`
- 多个条件使用 `and`、`or` 组合，`and` 优先级高于 `or`
- 使用括号分组改变优先级，例如 `{a}=1 and ({b}=2 or {c}=3)`
- 值支持数字、单引号或双引号字符串、`true`、`false`、`null`；字符串内可用 `and`/`or`，转义引号用 `\'` 或 `\"`
- 仅写 `{字段}` 表示该字段非 null 且非空字符串即通过，数字 `0` 视为有值
- 相等比较为类型安全比较：`null` 只等于 `null`、布尔只等于布尔、数值与数值字符串按数值比较

> 条件解析不执行 PHP 代码，无法识别的表达式直接判定为不通过。不支持函数调用和四则运算。

## URL 参数认证

当规则名称中带有查询参数时，认证还会校验当前请求的 **GET** 参数，例如规则：

```text
user/index?type=admin
```

只有当前请求同时包含 `type=admin` 时，该规则才会被认为通过。POST 与路由参数不参与校验。规则名与参数值统一按小写比较：编写规则时直接使用小写即可。

## 兼容说明

- `$type` 参数仅用于区分缓存分组，不影响认证结果；常规使用保持默认值 `1`。`clearCache($uid)` 默认清理该用户所有分组，`clearCache($uid, $type)` 只清理指定分组。
- `auth_rule.type` 字段为建表兼容字段，当前认证逻辑未使用。

## 命令行

| 命令 | 说明 |
| --- | --- |
| `php think auth:config` | 生成 `config/auth.php` 配置文件 |
| `php think auth:config --force` | 覆盖已存在的配置文件 |
| `php think auth:install` | 创建认证数据表，已存在的表不会重复创建 |

## 目录结构

```text
src/
├── Auth.php             静态入口
├── Service.php          服务注册
├── config.php           默认配置
├── helper.php           全局函数
├── command/
│   ├── Config.php       发布配置命令
│   └── Install.php      创建数据表命令
├── database/
│   └── auth.sql         建表语句
├── middleware/
│   └── AuthCheck.php    认证中间件
├── model/
│   ├── Role.php
│   ├── RoleRule.php
│   ├── RoleUser.php
│   ├── Rule.php
│   └── User.php
└── service/
    └── Auth.php         认证核心逻辑

tests/
└── verify.php           自包含验证脚本
```

## 安全建议

- 规则名称应来自后端定义或固定白名单，不要直接使用未经校验的用户输入。
- 用户 ID 必须来自可信的登录态，不要使用请求参数中的用户 ID。
- 生产环境建议使用 `auth_type = 1`，权限变更可即时生效；使用 `auth_type = 2` 时权限变更后调用 `Auth::clearCache($uid)`。

## 验证

```bash
composer test
```

或直接运行：

```bash
php tests/verify.php
```

验证脚本会检查 composer 声明、配置、目录结构与服务注册，并通过桩类和反射直接验证条件解析、参数匹配、`check()` 的 or/and 逻辑、超级管理员绕过、角色标识比较、缓存清理与中间件白名单，无需启动 ThinkPHP 应用。