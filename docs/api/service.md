---
description: Service 注册、容器绑定、命令与认证中间件的公开接口。
---

# 服务与中间件

## Service

`Initearth\ThinkAuth\Service` 继承 `think\Service`，由 `extra.think.services` 声明，执行 `php think service:discover` 后生效。

### register()

注册阶段完成配置合并与容器绑定。包内 `src/config.php` 与宿主 `config/auth.php` 通过 `array_replace_recursive()` 合并。

| 抽象 | 默认实现 | 说明 |
| --- | --- | --- |
| `AuthConfig` | 实例 | 由配置数组构造的只读配置对象 |
| `MiddlewareConfig` | 实例 | 由 `middleware` 配置构造 |
| `AuthCache` | `adapter\think\Cache` | 基于 ThinkPHP 缓存驱动 |
| `RuleSource` | `auth\RuleRepository` | 基于 ThinkPHP ORM |
| `ResponseFactory` | `adapter\think\Response` | 创建 403 响应 |
| `AuthContext` | 工厂绑定 | 每次解析返回新实例 |
| `Auth` | 显式绑定 | 构造过程固定，门面与注入走同一路径 |
| `AuthCheck` | 显式绑定 | 认证中间件 |

### boot()

- 控制台环境下注册 `auth:config` 与 `auth:install` 命令。
- 尝试把别名 `auth` 指向 `AuthCheck`；宿主未注册 middleware 服务时跳过，不影响核心认证。

## 替换实现

宿主服务中可覆盖任意契约绑定：

```php
use Initearth\ThinkAuth\contract\AuthCache;
use Initearth\ThinkAuth\contract\ResponseFactory;
use Initearth\ThinkAuth\contract\RuleSource;

$this->app->bind(RuleSource::class, MyRuleSource::class);
$this->app->bind(AuthCache::class, MyAuthCache::class);
$this->app->bind(ResponseFactory::class, MyResponseFactory::class);
```

自定义实现需满足对应契约的方法签名，见 [枚举、类型与契约](./types.md#契约)。

若宿主已使用 `think-response`，可把 `ResponseFactory` 绑定到可选适配器 `Initearth\ThinkAuth\adapter\thinkresponse\ResponseFactory`，将拒绝响应渲染为 `403000` 统一业务响应。该适配器需要宿主自行安装 `think-response`，详见 [统一响应集成](../guide/response-integration.md)。

## 命令

| 命令 | 说明 |
| --- | --- |
| `php think vendor:publish` | 发布 `config/auth.php` |
| `php think vendor:publish --force` | 覆盖已有配置 |
| `php think auth:config` | 快捷发布配置 |
| `php think auth:config --force` | 快捷覆盖配置 |
| `php think auth:install` | 创建认证数据表，已存在的表不会重建 |

`auth:install` 读取 `src/database/auth.sql`，按当前数据库连接前缀替换 `__PREFIX__`，并在可用时幂等补充外键。

## 认证中间件

`Initearth\ThinkAuth\adapter\think\AuthCheck`：

```php
__construct(
    Auth $auth,
    MiddlewareConfig $config,
    AuthCache $cache,
    \think\App $app,
    ResponseFactory $responses
)

handle(\think\Request $request, \Closure $next): \think\Response
```

处理顺序：

1. 按 `middleware.apps` 与 `fail_closed` 得到 `AppDecision::Authorize`、`Skip` 或 `Deny`。
2. 生成规则名，命中 `middleware.allow` 则放行。
3. 从闭包或缓存键读取 UID，执行 `Auth::check()`。
4. 通过则继续执行后续中间件，否则返回拒绝响应。

每次 `handle()` 创建新 `AuthContext`。使用方式与配置示例见 [认证中间件](../guide/middleware.md)。
