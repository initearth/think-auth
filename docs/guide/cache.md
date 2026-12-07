---
description: think-auth 的规则缓存键、失效方式与请求级上下文。
---

# 缓存

## 启用缓存

`auth_type = 2` 时启用规则缓存：首次鉴权查询数据库后写入缓存，后续读取缓存中的规则列表。

```php
// config/auth.php
'auth_type'         => 2,
'auth_cache_prefix' => 'admin',
'auth_cache_ttl'    => 3600,
```

- `auth_type = 1`：实时查询，不读写共享缓存。
- `check()` / `rules()` 不传 `$type` 时会自动使用配置的 `auth_type`，无需手动传 `AuthType::Cached`。
- `auth_cache_prefix`：缓存键前缀，多应用或多租户应分别设置。
- `auth_cache_ttl`：缓存秒数，`0` 使用缓存驱动默认策略。

## 缓存键

| 键 | 格式 | 说明 |
| --- | --- | --- |
| 规则列表 | `<前缀>_auth_list_<uid>:<type>` | `type` 为 `AuthType` 的整数值（1 或 2） |
| 键索引 | `<前缀>_auth_keys_<uid>` | 记录该用户所有规则列表键，便于批量清理 |

前缀会去除首尾空白与尾部下划线。缓存内容结构损坏时视为未命中，回落到数据库查询。

## 清理缓存

权限变更后必须清理缓存：

```php
use Initearth\ThinkAuth\enum\AuthType;

$auth->clearCache($uid);                   // 清理该用户所有分组
$auth->clearCache($uid, AuthType::Cached); // 只清理 auth_type = 2 分组
```

使用门面时：

```php
use Initearth\ThinkAuth\facade\Auth as AuthFacade;

AuthFacade::clearCache($uid);
```

`deleteUserData($uid)` 会在删除用户角色关联后自动调用 `clearCache($uid)`。

## 请求级上下文

`AuthContext` 保存单次请求内的规则列表、规则索引、角色记录与用户数据。每次 `check()` 默认新建上下文；一次请求内多次判断可显式复用：

```php
use Initearth\ThinkAuth\auth\AuthContext;

$context = new AuthContext();

$auth->check('user/index', $uid, context: $context);
$auth->check('user/edit', $uid, context: $context);
```

不要跨请求共享 `AuthContext`。容器中的绑定是工厂实例，每次解析都会得到新对象；中间件每次 `handle()` 也会创建独立上下文。这使服务可安全用于 Think-Swoole 常驻 worker。

`clearCache()` 同时清理传入上下文中该 UID 的缓存，便于同一请求内后续判断立即生效。

## 多应用隔离

多应用或共用缓存时，请为各应用设置不同的 `auth_cache_prefix`，并设置非零 `auth_cache_ttl` 作为失效兜底。否则相同 UID 在不同应用中可能读到彼此的缓存规则。
