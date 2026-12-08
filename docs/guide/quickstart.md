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

中间件默认从配置 `middleware.user_id` 指定的缓存键读取登录 UID，不从请求参数读取。生产项目建议改为可信登录态闭包：

```php
// config/auth.php
'middleware' => [
    'user_id' => static fn (\think\Request $request): int => (int) $request->uid,
],
```

默认规则名为 `{控制器}/{方法}`。如需固定短名，可配置 `middleware.rule`。详见 [认证中间件](./middleware.md)。

## 5. 验证结果

- 用户 `1` 应通过 `user/index` 与 `user/edit`。
- 未分配角色的用户访问受限路由时返回 `403 未授权访问`。
- 超级管理员 UID 在 `auth_super_admins` 中时直接通过 `check()`。

后续可继续了解：[权限判断](./check.md)、[条件规则](./conditions.md)、[缓存](./cache.md)。
