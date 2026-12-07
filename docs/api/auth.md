---
description: Auth 认证服务与门面的公开方法签名和行为说明。
---

# Auth

`Initearth\ThinkAuth\Auth` 是无状态认证服务。依赖由构造函数注入；请求级缓存只保存在显式传入的 `AuthContext` 中。

## 构造函数

```php
__construct(
    AuthConfig $config,
    RuleSource $source,
    AuthCache $cache,
    ConditionParser $parser,
    \think\Request $request
)
```

通常无需手动构造，由 ThinkPHP 容器解析。参见 [Service](./service.md)。

## 权限判断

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

- 字符串 `$names` 按逗号拆分；数组元素转字符串并去除首尾空白。
- `AuthType` 决定缓存分组；是否启用共享缓存由 `auth_type` 配置决定。
- `CheckMode::Url` 读取当前请求的 GET 参数；`CheckMode::Node` 不读取。
- `RuleRelation::Any` 满足任一规则即通过；`RuleRelation::All` 要求全部规则通过。
- `auth_on = 0` 或 UID 在 `auth_super_admins` 中时直接返回 `true`。
- 规则名为空、用户无启用规则或条件规则不通过时返回 `false`。

```php
use Initearth\ThinkAuth\enum\AuthType;
use Initearth\ThinkAuth\enum\CheckMode;
use Initearth\ThinkAuth\enum\RuleRelation;

$auth->check('user/add,user/edit', $uid);
$auth->check(['user/add', 'user/edit'], $uid, relation: RuleRelation::All);
$auth->check('user/index', $uid, AuthType::Cached, CheckMode::Node);
```

## 规则与角色查询

```php
rules(int $uid, AuthType $type = AuthType::Realtime, ?AuthContext $context = null): array
// list<string>

roleRecords(int $uid, ?AuthContext $context = null): array
// list<array<string, bool|float|int|string|null>>

roleIds(int $uid, ?AuthContext $context = null): array
// list<int>

roles(int $uid, string $field = '', ?AuthContext $context = null): array
// 已弃用：改用 roleIds() 或 roleRecords()
```

`rules()` 会过滤未启用角色、未启用规则与条件不通过的规则，并返回去重后的规则名列表。

## 角色判断

```php
hasRole(int $uid, int|string $role, ?AuthContext $context = null): bool

hasAnyRole(int $uid, array|RoleSet $roles, ?AuthContext $context = null): bool

hasAllRoles(int $uid, array|RoleSet $roles, ?AuthContext $context = null): bool
```

角色标识同时支持角色 ID 与角色标题，`hasAllRoles()` 传入空集合时返回 `false`。

```php
use Initearth\ThinkAuth\value\RoleSet;

$auth->hasRole($uid, '编辑');
$auth->hasAnyRole($uid, [2, 3]);
$auth->hasAllRoles($uid, new RoleSet([2, '编辑']));
```

## 缓存与用户数据

```php
clearCache(int $uid, ?AuthType $type = null, ?AuthContext $context = null): void

deleteUserData(int $uid): int

cacheKey(int $uid, AuthType $type): string

cacheIndexKey(int $uid): string
```

- `clearCache()` 不传 `$type` 时清理该用户全部缓存分组，传入时只清理指定分组。
- `deleteUserData()` 删除用户角色关联并清理缓存，返回删除行数；不删除用户表记录。
- `cacheKey()` 返回 `<前缀>_auth_list_<uid>:<type>`。
- `cacheIndexKey()` 返回 `<前缀>_auth_keys_<uid>`。

## 门面

`Initearth\ThinkAuth\facade\Auth` 转发上述公开方法，实例仍由容器解析：

```php
use Initearth\ThinkAuth\facade\Auth as AuthFacade;

AuthFacade::check('user/index', 1);
AuthFacade::rules(1);
AuthFacade::clearCache(1);
```
