<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Adapter\Think\Middleware;

use Closure;
use Initearth\ThinkJwt\Adapter\Think\Middleware\Authenticate;
use think\Request;

/**
 * JWT 认证 + RBAC 鉴权组合中间件。
 */
final class JwtAuth
{
    public function __construct(
        private readonly Authenticate $jwt,
        private readonly AuthCheck $auth,
    ) {
    }

    public function handle(Request $request, Closure $next): object
    {
        return $this->jwt->handle(
            $request,
            fn (Request $req): object => $this->auth->handle($req, $next)
        );
    }
}
