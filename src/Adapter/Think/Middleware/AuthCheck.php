<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Adapter\Think\Middleware;

use Closure;
use Initearth\ThinkAuth\Config\MiddlewareConfig;
use Initearth\ThinkAuth\Contract\IdentityResolver;
use Initearth\ThinkAuth\Domain\Auth;
use Initearth\ThinkAuth\Domain\AuthContext;
use Initearth\ThinkAuth\Enum\AppDecision;
use Initearth\ThinkAuth\Enum\AuthErrorCode;
use Initearth\ThinkResponse\Response;
use think\App;
use think\Request;
use think\Response as ThinkResponse;

/**
 * RBAC 认证中间件。
 */
final class AuthCheck
{
    public function __construct(
        private readonly Auth $auth,
        private readonly MiddlewareConfig $config,
        private readonly IdentityResolver $identity,
        private readonly App $app,
        private readonly Response $response,
    ) {
    }

    public function handle(Request $request, Closure $next): ThinkResponse
    {
        $context = new AuthContext();

        return match ($this->config->decisionFor($this->resolveAppName($request))) {
            AppDecision::Deny      => $this->deny($request),
            AppDecision::Skip      => $next($request),
            AppDecision::Authorize => $this->authorize($request, $next, $context),
        };
    }

    private function authorize(Request $request, Closure $next, AuthContext $context): ThinkResponse
    {
        $rule = $this->resolveRule($request);

        if ($this->config->isAllowed($rule)) {
            return $next($request);
        }

        $uid = $this->identity->resolve($request);

        if ($uid <= 0) {
            return $this->deny($request, AuthErrorCode::IdentityMissing);
        }

        if ($this->auth->check($rule, $uid, context: $context)) {
            return $next($request);
        }

        return $this->deny($request);
    }

    /**
     * 优先取多应用包写入的 Request::app，其次取 Http::getName()。
     */
    private function resolveAppName(Request $request): string
    {
        $name = $request->app ?? null;

        if (is_string($name) && $name !== '') {
            return strtolower($name);
        }

        try {
            $httpName = $this->app->http->getName();

            if ($httpName !== '') {
                return strtolower($httpName);
            }
        } catch (\Throwable) {
            // 非多应用场景忽略
        }

        return '';
    }

    private function resolveRule(Request $request): string
    {
        $resolver = $this->config->ruleResolver;

        return strtolower(trim($resolver instanceof Closure
            ? (string) $resolver($request)
            : $request->controller() . '/' . $request->action()));
    }

    private function deny(
        Request $request,
        AuthErrorCode $code = AuthErrorCode::Forbidden
    ): ThinkResponse {
        $resolver = $this->config->denyResolver;

        if ($resolver instanceof Closure) {
            $response = $resolver($request);

            if ($response instanceof ThinkResponse) {
                return $response;
            }
        }

        return $this->response->fail('', $code);
    }
}
