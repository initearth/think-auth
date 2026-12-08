---
description: think-auth 内置 think-response 与 think-enums：统一业务码、拒绝响应与枚举文案。
---

# 统一响应与错误码

`think-auth` 直接依赖 `initearth/think-response ^9.0` 与 `initearth/think-enums ^2.0`。认证拒绝响应由 `think-response` 统一渲染，认证业务码与枚举文案由 `think-enums` 提供能力。

## 内置业务码

`Initearth\ThinkAuth\enum\AuthErrorCode` 是六位业务码枚举，前三位对应 HTTP 状态：

| 成员 | 码值 | HTTP | 说明 |
| --- | --- | --- | --- |
| `Unauthorized` | `401000` | 401 | 未登录或登录已过期 |
| `Forbidden` | `403000` | 403 | 没有访问权限 |
| `RuleDenied` | `403001` | 403 | 规则未授权 |
| `RoleDenied` | `403002` | 403 | 角色未授权 |
| `ConfigInvalid` | `500100` | 500 | 认证配置无效 |
| `StorageFailure` | `500101` | 500 | 权限数据读取失败 |

该枚举实现 `ResponseCode`、`EnhancedEnum` 与 `DescribedEnum`，内置文案按 case 名索引，可由语言包覆盖。

## 拒绝响应

默认 `ResponseFactory` 实现 `Initearth\ThinkAuth\adapter\think\Response` 通过构造函数注入 `Initearth\ThinkResponse\Response`，并调用：

```php
$response->error(null, $message, AuthErrorCode::Forbidden);
```

中间件 `deny` 闭包返回 `think\Response` 时原样保留；未配置或返回其他对象时，回落到 `403000` 统一响应。

如需让语言包覆盖错误码文案，发布 `think-response` 配置后登记枚举：

```php
// config/think_response.php
'enum' => [
    \Initearth\ThinkAuth\enum\AuthErrorCode::class,
],
```

> 配置文件名和配置键是 `think_response`，不是 `response`。未发布配置时由 `think-response` 包内默认配置兜底。

## 枚举增强

`AuthType`、`CheckMode`、`RuleRelation`、`AppDecision` 与 `AuthErrorCode` 均使用 `EnumEnhance` 并实现 `EnhancedEnum`，可获得：

- `label()`：读取语言包或内置文案
- `options()` / `toSelectArray()`：供管理端生成选项
- `fromValue()` / `resolve()`：按值解析
- `defaultMessages()`：按 case 名提供内置文案

## 注意事项

- 只做权限拒绝响应时，建议保持 `think-response` 的 `exception.enable = false`，避免接管宿主异常处理器。
- `think-response` 会传递引入 `topthink/think-view`；`ext-json`、`ext-mbstring` 现在是 `think-auth` 的运行时要求。
- 这属于破坏性变更：默认拒绝响应不再是 HTML 文本，而是 `403000` 统一业务响应。

相关 API 见 [服务与中间件](../api/service.md) 与 [枚举、类型与契约](../api/types.md)。
