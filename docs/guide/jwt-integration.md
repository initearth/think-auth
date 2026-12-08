---
description: 用 think-jwt 完成认证，用 think-auth 完成 RBAC 鉴权，并让两者通过可信 UID 衔接。
---

# JWT 集成

`think-jwt` 负责回答“你是谁”，`think-auth` 负责回答“你能不能做”。推荐把 JWT 作为登录态载体，把 RBAC 规则留在数据库，由 `think-auth` 按 UID 实时判断。

不要把角色、规则或权限列表写进 JWT。否则权限变更后，旧 Token 仍会携带过期权限，直到 Token 过期或重新签发。

## 职责划分

| 关注点 | 负责方 |
| --- | --- |
| 登录签发 Token | `think-jwt` |
| Token 验签、刷新、撤销 | `think-jwt` |
| 从 Token 取得可信 UID | `think-jwt` 中间件写入请求 |
| 角色与规则判定 | `think-auth` |
| 权限不足响应 | `think-auth`，默认 `403000` |

## 安装

```bash
composer require initearth/think-jwt initearth/think-auth
php think service:discover
php think jwt:secret
php think auth:install
```

把 `jwt:secret` 输出的密钥写入 `.env`：

```dotenv
[JWT]
JWT_SECRET = <生成的密钥>
```

## 签发 Token

登录接口校验账号密码后，把用户 ID 作为 `sub`，并显式写入 `user_id` 业务字段：

```php
use Initearth\ThinkJwt\adapter\thinkresponse\ResultRenderer;
use Initearth\ThinkJwt\application\JwtService;

final class LoginService
{
    public function __construct(
        private readonly JwtService $jwt,
        private readonly ResultRenderer $renderer,
    ) {
    }

    public function login(int $uid): \think\Response
    {
        // 账号密码已在本方法之外校验通过
        return $this->renderer->render(
            $this->jwt->issue((string) $uid, ['user_id' => $uid])
        );
    }
}
```

`user_id` 是后续 `think-auth` 读取的可信 UID。

## 挂载中间件

JWT 中间件必须在鉴权中间件之前执行。登录接口不要放在这组受保护路由中。

```php
use Initearth\ThinkJwt\adapter\think\middleware\Authenticate as JwtAuthenticate;
use Initearth\ThinkAuth\adapter\think\AuthCheck;
use think\facade\Route;

Route::group('api', function () {
    Route::get('user/index', 'api/user/index');
    Route::post('user/edit', 'api/user/edit');
})->middleware([
    JwtAuthenticate::class,
    AuthCheck::class,
]);
```

`JwtAuthenticate` 验签成功后会写入：

- `$request->auth`：Token 的 `data` 业务数据。
- `$request->jwtClaims`：不可变的 `Claims` 对象。

## 配置 UID 来源

`think-auth` 的 `middleware.user_id` 默认是 `null`。接入 JWT 时，用闭包从 `$request->auth` 读取 `user_id`：

```php
// config/auth.php
use think\Request;

return [
    // ...
    'middleware' => [
        'apps'        => [],
        'fail_closed' => true,
        'allow'       => [],
        'user_id'     => static function (Request $request): int {
            $data = $request->auth;

            if (!is_array($data)) {
                return 0;
            }

            $uid = $data['user_id'] ?? null;

            return is_int($uid) && $uid > 0 ? $uid : 0;
        },
        'rule' => null,
        'deny' => null,
    ],
];
```

如果签发时把 `sub` 固定为数字 UID，也可以读取 `$request->jwtClaims->subject`。仍建议显式写入 `user_id`，避免 subject 格式变化影响鉴权。

## 注册响应枚举

两个包都使用 `think-response` 渲染响应。发布配置后，在 `config/think_response.php` 注册枚举：

```php
'enum' => [
    \Initearth\ThinkAuth\enum\AuthErrorCode::class,
    \Initearth\ThinkJwt\enum\JwtErrorCode::class,
],
```

配置文件名是 `think_response.php`，不是 `response.php`。未发布配置时由 `think-response` 包内默认值兜底。

## 权限变更与登出

两类失效要分别处理：

```php
// 角色或规则变更后，清理 RBAC 缓存
$auth->clearCache($uid);

// 删除用户权限关联并清理缓存
$auth->deleteUserData($uid);

// 用户登出时撤销当前 Token
$jwt->revoke($token);
```

禁用用户时，除了更新用户状态，还应撤销其有效 Token 或等待 Token 到期；仅清理 `think-auth` 缓存不会让 JWT 自动失效。

## 错误语义

| 场景 | 响应来源 |
| --- | --- |
| Token 缺失、过期、签名错误、已撤销 | `think-jwt` 的 JWT 错误码 |
| Token 有效但角色或规则不满足 | `think-auth` 的 `AuthErrorCode::Forbidden`（`403000`） |

这样 401 与 403 的边界清晰：JWT 判断身份有效性，RBAC 判断权限是否足够。

相关文档见 [认证中间件](./middleware.md)、[缓存](./cache.md) 与 [统一响应与错误码](./response-integration.md)。
