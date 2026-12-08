---
description: think-auth 公开类型与 API 文档导航。
---

# API 参考

## 公开类型

| 类型 | FQCN | 说明 |
| --- | --- | --- |
| [Auth](./auth.md) | `Initearth\ThinkAuth\Auth` | 无状态认证服务 |
| [facade\Auth](./auth.md) | `Initearth\ThinkAuth\facade\Auth` | Auth 的可选静态门面 |
| [Service](./service.md) | `Initearth\ThinkAuth\Service` | ThinkPHP 服务注册入口 |
| [AuthCheck](./service.md) | `Initearth\ThinkAuth\adapter\think\AuthCheck` | 认证中间件 |
| [AuthContext](./types.md) | `Initearth\ThinkAuth\auth\AuthContext` | 请求级鉴权上下文 |
| [ConditionParser](./types.md) | `Initearth\ThinkAuth\auth\ConditionParser` | 条件与参数解析器 |
| [AuthConfig](./types.md) | `Initearth\ThinkAuth\config\AuthConfig` | 核心配置类型 |
| [MiddlewareConfig](./types.md) | `Initearth\ThinkAuth\config\MiddlewareConfig` | 中间件配置类型 |
| [AuthCache](./types.md) | `Initearth\ThinkAuth\contract\AuthCache` | 鉴权缓存契约 |
| [RuleSource](./types.md) | `Initearth\ThinkAuth\contract\RuleSource` | RBAC 数据源契约 |
| [ResponseFactory](./types.md) | `Initearth\ThinkAuth\contract\ResponseFactory` | 拒绝响应契约 |
| [ResponseCode](./types.md) | `Initearth\ThinkAuth\contract\ResponseCode` | 认证业务码契约 |
| [AuthErrorCode](./types.md) | `Initearth\ThinkAuth\enum\AuthErrorCode` | 认证业务码枚举 |
| [AuthType](./types.md) | `Initearth\ThinkAuth\enum\AuthType` | 认证类型枚举 |
| [CheckMode](./types.md) | `Initearth\ThinkAuth\enum\CheckMode` | 校验模式枚举 |
| [RuleRelation](./types.md) | `Initearth\ThinkAuth\enum\RuleRelation` | 多规则关系枚举 |
| [AppDecision](./types.md) | `Initearth\ThinkAuth\enum\AppDecision` | 中间件应用决策枚举 |
| [RuleName](./types.md) | `Initearth\ThinkAuth\value\RuleName` | 规则名值对象 |
| [RoleSet](./types.md) | `Initearth\ThinkAuth\value\RoleSet` | 角色标识集合值对象 |

## 快速浏览

```php
use Initearth\ThinkAuth\Auth;
use Initearth\ThinkAuth\auth\AuthContext;
use Initearth\ThinkAuth\enum\RuleRelation;

final class Controller
{
    public function __construct(private Auth $auth)
    {
    }

    public function index(int $uid)
    {
        $context = new AuthContext();

        if (!$this->auth->check('user/index', $uid, context: $context)) {
            return '403 未授权访问';
        }

        return $this->auth->rules($uid, context: $context);
    }
}
```

## 稳定契约

对外公开方法、配置键与契约类型视为稳定契约。`Auth::roles()` 已标记弃用，将在下一主版本移除，请改用 `roleIds()` 或 `roleRecords()`。
