---
description: think-auth 运行所需的 PHP、ThinkPHP、数据库与缓存环境。
---

# 环境要求

## 运行环境

| 依赖 | 要求 | 说明 |
| --- | --- | --- |
| PHP | `^8.4` | 使用枚举、属性钩子与只读属性等语言特性 |
| PHP 扩展 | `pdo` 及目标数据库驱动（MySQL 为 `pdo_mysql`） | `auth:install` 通过 PDO 执行建表语句 |
| PHP 扩展 | `ext-json`、`ext-mbstring` | 统一 JSON 响应与枚举文案 |
| topthink/framework | `^8.1` | ThinkPHP 8.1 服务发现与容器机制 |
| initearth/think-response | `^9.0` | 统一响应与业务码渲染 |
| initearth/think-enums | `^2.0` | 枚举增强与多语言描述 |
| MySQL | 8+ | 安装命令使用 MySQL 建表语法，外键补充依赖 `information_schema` |

## 可选条件

- 使用 `auth_type = 2`（缓存模式）时，项目需配置可用的 ThinkPHP 缓存驱动。
- 使用条件规则时，用户表字段由 `{字段名}` 引用；`auth:install` 默认创建 `auth_user`，也可通过 `auth_user`、`auth_user_pk` 指向宿主已有用户表。
- 使用多应用鉴权时，应用名来自 `Request::app` 或 `Http::getName()`。

## 服务发现

扩展通过 `composer.json` 的 `extra.think.services` 声明 `Initearth\ThinkAuth\Service`。安装后执行：

```bash
php think service:discover
php think vendor:publish
php think auth:install
```

未刷新服务发现时，命令与容器绑定可能不会生效。详见 [安装](./installation.md)。
