---
description: 可选地把 think-auth 的拒绝响应接入 think-response 的统一业务码与枚举文案。
---

# 统一响应集成

`think-auth` 默认不依赖 `think-response` / `think-enums`，拒绝响应是 `403 未授权访问`。项目已使用 `think-response` 时，可绑定可选适配器，把拒绝响应渲染成统一业务响应。

## 安装宿主依赖

```bash
composer require initearth/think-response:^9.0
php think service:discover
php think vendor:publish
```

`think-response` 9 会传递依赖 `initearth/think-enums ^2.0`，并引入 `ext-json`、`ext-mbstring` 与 `topthink/think-view ^2.0`。这些依赖只存在于宿主项目，`think-auth` 本身不声明它们。

## 绑定适配器

在宿主服务的 `register()` 中覆盖响应契约：

```php
use Initearth\ThinkAuth\adapter\thinkresponse\ResponseFactory as ThinkResponseFactory;
use Initearth\ThinkAuth\contract\ResponseFactory;

$this->app->bind(ResponseFactory::class, ThinkResponseFactory::class);
```

适配器通过构造函数注入 `Initearth\ThinkResponse\Response`，因此需要先注册 `think-response` 的服务，通常执行 `php think service:discover` 即可。

## 业务码与文案

适配器的 `forbidden()` 使用 `ResponseCode::FORBIDDEN`（`403000`）调用 `Response::error()`。若希望使用枚举内置文案或多语言覆盖，发布配置后登记枚举：

```php
// config/think_response.php
'enum' => [
    \Initearth\ThinkResponse\enums\ResponseCode::class,
],
```

> 配置文件名和配置键是 `think_response`，不是 `response`。未发布配置时由 `think-response` 包内默认配置兜底。

## 行为边界

- 中间件 `deny` 闭包返回 `think\Response` 时原样保留；其他返回值回落到 403 统一响应。
- 适配器只替换响应渲染，不改变 `Auth::check()` 的 `bool` 语义。
- 若只需要统一 403 响应，建议保持 `think-response` 的 `exception.enable = false`，避免接管宿主异常处理器。
- 未安装 `think-response` 时不要绑定该适配器，默认响应工厂继续工作。

相关契约见 [服务与中间件](../api/service.md#替换实现)，容器绑定见 [Service](../api/service.md)。
