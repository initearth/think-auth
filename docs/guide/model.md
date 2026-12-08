---
description: think-auth 的规则、角色、用户三层 RBAC 模型与五张认证数据表。
---

# 权限模型与数据表

## RBAC 关系

认证按规则进行：

1. 在 `auth_rule` 中定义规则，例如 `user/edit`。
2. 在 `auth_role` 中创建角色。
3. 通过 `auth_role_rule` 给角色分配规则。
4. 通过 `auth_role_user` 给用户分配角色。

一个用户可以属于多个角色，任意角色拥有目标规则即通过。角色关系是扁平的，不支持角色继承。

`auth_super_admins` 中的 UID 会跳过 `check()` 的规则查询；`rules()`、`roleIds()` 与角色判断仍按实际分配的数据返回。

## 数据表

`php think auth:install` 按当前数据库连接前缀创建以下五张表；表名可通过 `config/auth.php` 的 `auth_user` 与四个 RBAC 配置项修改：

| 表 | 配置项 | 说明 |
| --- | --- | --- |
| `auth_user` | `auth_user` | 默认用户表，`id` 主键，`mobile` / `email` 可空且唯一，`score` 等字段供条件规则使用 |
| `auth_rule` | `auth_rule` | 规则表，`name` 唯一，`status = 1` 有效，`condition` 保存条件表达式 |
| `auth_role` | `auth_role` | 角色表，`status = 1` 有效 |
| `auth_role_user` | `auth_role_user` | 用户与角色关系表，`(user_id, role_id)` 唯一 |
| `auth_role_rule` | `auth_role_rule` | 角色与规则关系表，`(rule_id, role_id)` 主键 |

表名配置对查询、关联预加载、删除事件和安装命令同时生效；多套权限体系并存时还需分别设置 `auth_cache_prefix` 以避免缓存串号。

### 字段要点

- `auth_rule.name`：规则唯一标识，统一按小写匹配；可带 GET 参数，见 [URL 参数认证](./url-params.md)。
- `auth_rule.status`、`auth_role.status`：`1` 为启用，其他值不参与鉴权。
- `auth_rule.condition`：按用户表字段限制规则生效范围，见 [条件规则](./conditions.md)。
- `auth_role_user.role_id`、`auth_role_rule.role_id`：外键引用 `auth_role.id`，级联删除。
- `auth_role_rule.rule_id`：外键引用 `auth_rule.id`，级联删除。

## 用户表

默认 `auth_user` 由 `auth:install` 创建，`id` 是 `auth_user_pk` 的默认值。`username`、`password_hash`、`nickname`、`status` 是基础字段；`mobile`、`email` 可空且唯一；`department_id`、`score` 是条件规则示例字段，可按需要增删。已有用户系统可把 `auth_user`、`auth_user_pk` 指向现有表和主键。

删除用户时调用：

```php
$auth->deleteUserData($uid); // 删除角色关联并清理缓存
```

该方法只删除 `auth_role_user` 中的关联并同步清理缓存，不会删除用户表记录。
