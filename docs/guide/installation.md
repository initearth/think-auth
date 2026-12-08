---
description: 安装 think-auth、发布配置并创建认证数据表。
---

# 安装

## 完整安装

```bash
composer require initearth/think-auth
php think service:discover
php think vendor:publish
php think auth:install
```

各步骤作用：

- `service:discover`：刷新 ThinkPHP 服务发现缓存，通常安装后执行一次。
- `vendor:publish`：通过 ThinkPHP 原生机制发布配置到 `config/auth.php`。
- `auth:install`：创建五张认证表（含默认用户表），重复执行安全，已存在的表不会被重建。

> 安装扩展不会自动建表。调用任何认证接口前，请先执行 `php think auth:install`。

## 只执行部分步骤

也可以只发布配置或只安装数据表：

```bash
php think vendor:publish --force
php think auth:install
```

包内还提供快捷命令：

```bash
php think auth:config
php think auth:config --force
```

## 安装后检查

发布后的配置位于 `config/auth.php`，默认开启认证、使用实时查询：

```php
'auth_on'   => 1,
'auth_type' => 1,
'auth_user' => 'auth_user',
'auth_user_pk' => 'id',
```

默认 `auth_user` 用户表由 `auth:install` 创建；已有用户系统可修改 `auth_user` / `auth_user_pk` 指向现有表和主键。

数据表按当前数据库连接前缀创建，详见 [权限模型与数据表](./model.md)。

下一步：[快速开始](./quickstart.md)。
