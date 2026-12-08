---
description: think-auth 完整配置参考与默认值说明。
---

# 配置参考

发布后的配置文件位于 `config/auth.php`。服务注册时会把包内 `src/config.php` 与宿主配置递归合并。

```php
<?php

declare(strict_types=1);

return [
    'auth_on'           => 1,
    'auth_type'         => 1,
    'auth_user'         => 'auth_user',
    'auth_user_pk'      => 'id',
    'auth_role'         => 'auth_role',
    'auth_rule'         => 'auth_rule',
    'auth_role_user'    => 'auth_role_user',
    'auth_role_rule'    => 'auth_role_rule',
    'auth_super_admins' => [],
    'auth_cache_prefix' => '',
    'auth_cache_ttl'    => 0,

    'middleware' => [
        'apps'        => [],
        'fail_closed' => true,
        'allow'       => [],
        'user_id'     => 'uid',
        'rule'        => null,
        'deny'        => null,
    ],
];
```

## 核心配置

| 配置项 | 默认值 | 说明 |
| --- | --- | --- |
| `auth_on` | `1` | 总开关。`0` 时 `check()` 直接返回 `true` |
| `auth_type` | `1` | `1` 实时查询；`2` 查询后写入缓存 |
| `auth_user` | `auth_user` | 用户表名（不含前缀），默认由 `auth:install` 创建，可指向宿主已有表 |
| `auth_user_pk` | `id` | 用户表主键字段，用于按 UID 读取用户数据 |
| `auth_role` | `auth_role` | 角色表名（不含前缀），可与用户表一样指向宿主已有表 |
| `auth_rule` | `auth_rule` | 规则表名（不含前缀） |
| `auth_role_user` | `auth_role_user` | 用户-角色关系表名（不含前缀） |
| `auth_role_rule` | `auth_role_rule` | 角色-规则关系表名（不含前缀） |
| `auth_super_admins` | `[]` | 超级管理员 UID 列表，直接通过 `check()` |
| `auth_cache_prefix` | `''` | 缓存键前缀，多应用/多租户应分别设置 |
| `auth_cache_ttl` | `0` | 缓存秒数，`0` 使用缓存驱动默认策略 |

四张 RBAC 表名均可通过配置替换（不含数据库前缀）。同一系统需要并存多套权限体系时，为每套体系分别设置表名与缓存前缀，例如管理员侧使用 `admin_role` / `admin_rule` / `admin_role_user` / `admin_role_rule`，会员侧保留默认值。`auth:install` 会按当前配置创建表和外键，模型查询、关联预加载及删除事件也统一使用配置表名。

## 中间件配置

| 配置项 | 默认值 | 说明 |
| --- | --- | --- |
| `middleware.apps` | `[]` | 只鉴权指定应用；留空或 `['*']` 表示全部应用 |
| `middleware.fail_closed` | `true` | 配置了 `apps` 但无法解析应用名时是否拒绝访问 |
| `middleware.allow` | `[]` | 白名单，支持完整匹配、前缀通配和 `*` |
| `middleware.user_id` | `'uid'` | 用户 ID 来源：闭包从可信登录态返回；字符串作为缓存键名 |
| `middleware.rule` | `null` | 规则名生成闭包 |
| `middleware.deny` | `null` | 未授权响应闭包 |

## 配置发布命令

```bash
php think vendor:publish            # 发布 config/auth.php
php think vendor:publish --force    # 覆盖已有配置
php think auth:config               # 快捷发布配置
php think auth:config --force       # 快捷覆盖配置
```

闭包配置写在 `config/auth.php` 中即可，服务构造时会完成类型归一化。相关类型见 [枚举、类型与契约](../api/types.md)。
