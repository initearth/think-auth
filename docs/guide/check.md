---
description: 使用 Auth 服务执行权限判断、查询规则与角色，并理解请求级上下文。
---

# 权限判断

## 获取服务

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

## check() 签名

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

- `$names`：规则名。字符串中的逗号会拆成多个规则；数组元素会转成字符串并去除首尾空白。
- `$type`：规则列表的缓存分组，是否启用缓存由 `auth_type` 配置决定。
- `$mode`：`CheckMode::Url` 同时校验规则名与 GET 参数；`CheckMode::Node` 只校验规则名。
- `$relation`：`RuleRelation::Any` 满足任一规则；`RuleRelation::All` 要求全部规则通过。
- `$context`：请求级上下文，同一请求多次校验时建议复用。

### 示例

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

命名参数更易读：

```php
$auth->check('user/edit', $uid, relation: RuleRelation::All);
```

### 返回值语义

- `auth_on = 0` 时 `check()` 直接返回 `true`。
- UID 位于 `auth_super_admins` 时直接返回 `true`。
- 传入的规则名为空、用户没有启用规则、或规则条件不通过时返回 `false`。

## 查询规则与角色

```php
$rules   = $auth->rules($uid);        // list<string>
$records = $auth->roleRecords($uid);  // list<array<string, 标量>>
$roleIds = $auth->roleIds($uid);      // list<int>

$auth->hasRole($uid, 2);
$auth->hasRole($uid, '编辑');
$auth->hasAnyRole($uid, [2, 3]);
$auth->hasAllRoles($uid, [2, 3]);
```

`hasRole()` 同时支持角色 ID 与角色名称。也可以使用值对象：

```php
use Initearth\ThinkAuth\value\RoleSet;

$auth->hasAllRoles($uid, new RoleSet([2, '编辑']));
```

> `roles()` 已弃用，请改用 `roleIds()` 或 `roleRecords()`；下一主版本会移除。

## 请求级上下文

`AuthContext` 保存单次请求内的规则列表、规则索引、角色、用户数据缓存。默认每次 `check()` 都会创建独立上下文；同一请求多次校验时显式复用可减少重复查询：

```php
use Initearth\ThinkAuth\auth\AuthContext;

$context = new AuthContext();

$auth->check('user/index', $uid, context: $context);
$auth->check('user/edit', $uid, context: $context);
$auth->hasRole($uid, '编辑', $context);
```

不要跨请求共享 `AuthContext`。容器绑定的 `AuthContext` 是工厂实例，每次解析都是新对象。详见 [缓存](./cache.md)。
