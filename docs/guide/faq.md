---
description: think-auth 安装、鉴权、缓存与多应用配置的常见问题。
---

# 常见问题

## 安装后调用认证服务提示表不存在

安装扩展不会自动建表。请执行：

```bash
php think auth:install
```

该命令可重复执行，已存在的表不会被重建，并会创建默认 `auth_user` 用户表。详见 [安装](./installation.md)。

## 已有用户系统如何接入

`auth:install` 默认创建 `auth_user`。如已有用户表，在 `config/auth.php` 中把 `auth_user` 改为现有表名，并用 `auth_user_pk` 指定主键；条件规则中的 `{字段名}` 按现有表列名引用。

`$auth->deleteUserData($uid)` 只删除 `auth_role_user` 关联并清理缓存，不会删除用户表记录。

## 为什么 `check()` 总是返回 `true`

检查以下配置：

- `auth_on` 是否为 `1`。为 `0` 时所有 `check()` 直接返回 `true`。
- 当前 UID 是否在 `auth_super_admins` 中。
- 判断是否误用了白名单或 `CheckMode::Node`。

## 为什么中间件总是返回 403

中间件不会从请求参数读取 UID。请确认 `middleware.user_id`：

- 已配置闭包并从可信登录态返回正数 UID；或
- 配置的缓存键中存在登录 UID。

另外检查规则名是否与 `auth_rule.name` 一致：默认是 `{控制器}/{方法}`，会转成小写。详见 [认证中间件](./middleware.md)。

## 修改角色或规则后权限没有变化

启用 `auth_type = 2` 后规则会被缓存。请调用：

```php
$auth->clearCache($uid);
```

同时建议设置非零 `auth_cache_ttl` 作为失效兜底。详见 [缓存](./cache.md)。

## 角色可以继承吗

不支持。角色关系是扁平的：用户属于多个角色时，任意角色拥有目标规则即通过。

## 同一规则如何区分 GET 参数

在规则名后附加查询参数，例如 `user/index?type=admin`，并使用默认的 `CheckMode::Url`。详见 [URL 参数认证](./url-params.md)。

## 条件规则能调用 PHP 函数吗

不能。条件表达式只支持字段占位符、比较运算符、`and` / `or`、括号与基础字面量，不会执行 PHP 代码。无法识别的表达式判定为不通过。详见 [条件规则](./conditions.md)。

## 多应用如何避免缓存串号

为不同应用设置不同的 `auth_cache_prefix`，并通过 `middleware.apps` 限定鉴权范围。无法解析应用名时，`fail_closed` 决定拒绝还是放行。

## 可以在常驻进程中使用吗

可以。`Auth` 服务无状态，`AuthContext` 按请求创建。不要在多次请求之间复用同一个 `AuthContext`。

## 如何替换数据库或缓存实现

通过容器重绑契约：

```php
use Initearth\ThinkAuth\contract\AuthCache;
use Initearth\ThinkAuth\contract\RuleSource;

$this->app->bind(RuleSource::class, MyRuleSource::class);
$this->app->bind(AuthCache::class, MyAuthCache::class);
```

详见 [服务与中间件](../api/service.md)。
