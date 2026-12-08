---
description: 用 ThinkPHP 8 项目演示建规则、分配角色与执行第一次权限判断。
---

# 快速开始

下面用 ThinkPHP 8 项目演示最小闭环：安装 → 建表 → 写入规则与角色 → 判断权限 → 挂载中间件。

## 1. 安装与建表

```bash
composer require initearth/think-auth
php think service:discover
php think vendor:publish
php think auth:install
```

## 2. 写入用户、规则与角色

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

规则名是权限判断的唯一标识，详见 [权限模型与数据表](./model.md)。

## 3. 判断权限

推荐显式注入 `Initearth\ThinkAuth\Auth`：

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

门面只做容器转发，实例仍由 ThinkPHP 容器解析。

## 4. 挂载认证中间件

```php
use Initearth\ThinkAuth\adapter\think\AuthCheck;
use think\facade\Route;

Route::group('admin', function () {
    Route::get('user/index', 'admin/user/index');
})->middleware(AuthCheck::class);
```

中间件不从请求参数读取登录 UID；`middleware.user_id` 默认值为 `null`，此时解析不到 UID，中间件会拒绝访问。生产项目请在可复制配置中显式提供可信登录态闭包，从会话或令牌解析结果返回 `int`：

```php
// config/auth.php
return [
    // ...
    'middleware' => [
        'user_id' => static fn (\think\Request $request): int => (int) $request->uid,
    ],
];
```

`$request->uid` 应由宿主在可信登录态校验后写入，不要从普通请求参数读取。默认规则名为 `{控制器}/{方法}`。如需固定短名，可配置 `middleware.rule`。详见 [认证中间件](./middleware.md)。

## 5. 验证结果

直接调用 `check()` 时（例如第 3 步的服务或门面），UID 由代码显式传入：

- 用户 `1` 的 `check('user/index', 1)` 与 `check('user/edit', 1)` 应返回 `true`。
- 未分配角色的用户执行 `check('user/edit', $uid)` 应返回 `false`。
- 超级管理员 UID 在 `auth_super_admins` 中时直接通过 `check()`。

经中间件访问受限路由时：

- 中间件按第 4 步的 `middleware.user_id` 解析 UID，再执行 `check()`；若 `user_id` 保持默认 `null`，解析不到正数 UID，会直接拒绝。
- 用户 `1` 访问 `user/index` 与 `user/edit` 应通过。
- 未分配角色的用户访问受限路由时返回 `403000` 统一业务响应（HTTP 403，默认文案“没有访问权限”）；自定义拒绝响应见 [认证中间件](./middleware.md)。

后续可继续了解：[权限判断](./check.md)、[条件规则](./conditions.md)、[缓存](./cache.md)。
