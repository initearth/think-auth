---
description: 配置 think-auth 认证中间件：应用范围、白名单、用户 ID 来源、规则名与拒绝响应。
---

# 认证中间件

中间件类为 `Initearth\ThinkAuth\adapter\think\AuthCheck`，服务注册时会绑定别名 `auth`。

## 挂载方式

使用别名：

```php
use think\facade\Route;

Route::group('admin', function () {
    Route::get('user/index', 'admin/user/index');
})->middleware('auth');
```

更推荐直接使用类名：

```php
use Initearth\ThinkAuth\adapter\think\AuthCheck;
use think\facade\Route;

Route::get('user/index', 'admin/user/index')
    ->middleware(AuthCheck::class);
```

全局中间件：

```php
// app/middleware.php
return [
    \Initearth\ThinkAuth\adapter\think\AuthCheck::class,
];
```

按路由排除：

```php
Route::get('site/index', 'site/index')
    ->withoutMiddleware([AuthCheck::class]);
```

每个 `handle()` 都会创建独立的 `AuthContext`，请求结束后随局部变量回收，不污染常驻单例。

## 用户 ID 来源

中间件不从请求参数读取用户 ID。推荐从可信登录态返回：

```php
'middleware' => [
    'user_id' => static fn (\think\Request $request): int => (int) $request->uid,
],
```

也可以传缓存键名，由 `AuthCache::value()` 读取：

```php
'middleware' => [
    'user_id' => 'login_uid',
],
```

解析不到正数 UID 时直接拒绝。不要把 `uid` 等请求参数当作用户 ID 来源，否则可能被伪造。

## 自定义规则名

默认规则名为 `{控制器}/{方法}`。ThinkPHP 8.1 的多级控制器会反映在规则名中；如需固定短名：

```php
'middleware' => [
    'rule' => static fn (\think\Request $request): string =>
        $request->controller(base: true) . '/' . $request->action(),
],
```

规则名会统一转成小写并去除首尾空白。要与 `auth_rule.name` 保持一致。

## 白名单与多应用

```php
'middleware' => [
    'apps'        => ['admin', 'backend'],
    'fail_closed' => true,
    'allow'       => ['user/login', 'index/*'],
],
```

- `apps` 为空或 `['*']` 时所有应用都鉴权；配置后只鉴权列表中的应用。
- 应用名依次取自 `Request::app` 与 `Http::getName()`，比较时忽略大小写。
- 配置了 `apps` 但无法解析应用名时，`fail_closed = true` 拒绝，`false` 放行。
- `allow` 支持完整匹配、前缀通配和 `*`。

白名单在读取 UID 之前判断，命中后直接进入后续中间件。

## 自定义拒绝响应

```php
'middleware' => [
    'deny' => static fn (\think\Request $request) =>
        \think\Response::create('Forbidden', 'html', 403),
],
```

未配置时返回 `403000` 统一业务响应（HTTP 403，默认文案“没有访问权限”）。统一响应口径见 [统一响应与错误码](./response-integration.md)。

## 鉴权流程

1. 根据 `apps` 与 `fail_closed` 决定当前应用：鉴权、跳过或拒绝。
2. 生成规则名，命中 `allow` 白名单则放行。
3. 从可信来源读取 UID，执行 `Auth::check()`。
4. 通过则进入下一个中间件，否则返回拒绝响应。

完整配置项见 [配置参考](./configuration.md)。
